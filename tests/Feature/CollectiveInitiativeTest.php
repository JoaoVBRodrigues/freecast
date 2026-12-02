<?php

namespace Tests\Feature;

use App\Models\DiceRoll;
use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\RoomCombat;
use App\Models\User;
use App\Support\Dnd2024;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CollectiveInitiativeTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_roll_uses_saved_initiative_for_selected_sheets_and_replays_once(): void
    {
        [$owner, $player, $room] = $this->scene();
        $hero = $this->character($room, 'Batedora', true, ['sheet_data' => [
            'template' => Dnd2024::TEMPLATE, 'abilities' => ['dexterity' => 16],
        ]]);
        $npc = $this->character($room, 'NPC reservado', false, ['is_npc' => true, 'sheet_data' => [
            'template' => Dnd2024::TEMPLATE, 'rules_2024' => ['initiative_override' => 6],
        ]]);
        $legacy = $this->character($room, 'Ficha manual');

        $this->actingAs($owner);
        foreach ([$hero, $npc, $legacy] as $character) {
            $this->combat($room, 'add', ['character_id' => $character->id, 'initiative' => 30])->assertOk();
        }
        $participants = $this->state($room)->participants;
        [$heroId, $npcId, $legacyId] = array_column($participants, 'id');

        $this->actingAs($player);
        $this->combat($room, 'roll-initiative-group')->assertForbidden();
        $this->actingAs($owner);
        $this->combat($room, 'roll-initiative-group', ['participant_ids' => [Str::uuid()->toString()]])->assertNotFound();
        $this->combat($room, 'roll-initiative-group', ['participant_ids' => [$heroId, $legacyId]])->assertUnprocessable();
        $this->combat($room, 'roll-initiative-group', ['participant_ids' => [$npcId, $npcId]])->assertUnprocessable();
        $this->assertDatabaseCount('dice_rolls', 0);

        $single = $this->combat($room, 'roll-initiative-group', ['participant_ids' => [$npcId]])->assertOk()->json();
        $this->assertDatabaseHas('dice_rolls', [
            'command_id' => $single['commandId'], 'roll_index' => 0, 'expression' => '1d20+6',
        ]);
        $this->assertSame(30, collect($this->state($room)->participants)->firstWhere('id', $heroId)['initiative']);

        $revision = $this->state($room)->revision;
        $request = ['idempotency_key' => Str::uuid()->toString(), 'expected_revision' => $revision];
        $batch = $this->combat($room, 'roll-initiative-group', $request)->assertOk()->assertJsonPath('revision', $revision + 1)->json();
        $this->combat($room, 'roll-initiative-group', $request)->assertOk()
            ->assertJsonPath('replayed', true)->assertJsonPath('commandId', $batch['commandId']);
        $this->combat($room, 'roll-initiative-group', ['expected_revision' => $revision])->assertConflict();

        $rolls = DiceRoll::query()->where('command_id', $batch['commandId'])->orderBy('roll_index')->get();
        $this->assertSame([0, 1], $rolls->pluck('roll_index')->all());
        // The two 30s stay ahead of the first d20+6, so the next batch rolls the hero first.
        $this->assertSame(['1d20+3', '1d20+6'], $rolls->pluck('expression')->all());
        $results = collect($this->state($room)->participants)->pluck('initiative', 'id')->all();
        $this->assertSame($rolls[0]->total, $results[$heroId]);
        $this->assertSame($rolls[1]->total, $results[$npcId]);
        $this->assertSame(30, $results[$legacyId]);
        $this->assertDatabaseCount('dice_rolls', 3);

        $this->getJson(route('rooms.events', $room))->assertOk()->assertSee('NPC reservado');
        $this->actingAs($player)->getJson(route('characters.index', $room))->assertOk()
            ->assertJsonCount(2, 'combat.participants')->assertDontSee('NPC reservado');
        $this->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('NPC reservado');
    }

    public function test_tie_break_and_previous_turn_persist_without_reverting_expired_conditions_or_damage(): void
    {
        [$owner, $player, $room] = $this->scene();
        $first = $this->character($room, 'Primeira');
        $second = $this->character($room, 'Segunda', true, ['sheet_data' => ['template' => Dnd2024::TEMPLATE]]);
        $this->actingAs($owner);
        $this->combat($room, 'add', ['character_id' => $first->id, 'initiative' => 10])->assertOk();
        $this->combat($room, 'add', ['character_id' => $second->id, 'initiative' => '10'])->assertOk();
        [$firstId, $secondId] = array_column($this->state($room)->participants, 'id');

        $this->combat($room, 'tie-break', ['participant_id' => $secondId, 'direction' => 'earlier'])->assertOk();
        $this->assertSame([$secondId, $firstId], array_column($this->state($room)->participants, 'id'));
        $this->combat($room, 'tie-break', ['participant_id' => $secondId, 'direction' => 'earlier'])->assertUnprocessable();
        $this->combat($room, 'start')->assertOk();
        $this->combat($room, 'previous')->assertUnprocessable();
        $this->postJson(route('characters.command', $room), [
            'action' => 'apply-condition', 'idempotency_key' => Str::uuid()->toString(),
            'character_id' => $second->id, 'expected_revision' => 1, 'condition_key' => 'prone', 'duration_rounds' => 1,
        ])->assertOk();

        $this->combat($room, 'next')->assertOk();
        $this->assertSame($firstId, $this->state($room)->active_id);
        $this->combat($room, 'next')->assertOk();
        $this->assertSame(2, $this->state($room)->round);
        $this->assertDatabaseCount('room_character_conditions', 0);
        $this->postJson(route('characters.command', $room), [
            'action' => 'damage', 'idempotency_key' => Str::uuid()->toString(),
            'character_id' => $second->id, 'expected_revision' => $second->fresh()->revision, 'amount' => 3,
        ])->assertOk();

        $request = ['idempotency_key' => Str::uuid()->toString(), 'expected_revision' => $this->state($room)->revision];
        $before = $this->combat($room, 'previous', $request)->assertOk()->json();
        $this->combat($room, 'previous', $request)->assertOk()->assertJsonPath('replayed', true);
        $this->getJson(route('characters.index', $room))->assertOk()
            ->assertJsonPath('combat.round', 1)->assertJsonPath('combat.active_id', $firstId);
        $this->assertSame(7, $second->fresh()->hp_current);
        $this->assertDatabaseCount('room_character_conditions', 0);
        $turns = $room->events()->where('event_type', 'combat.turn.changed')->where('command_id', $before['commandId'])->get();
        $this->assertCount(1, $turns);
        $this->assertSame('masters', $turns->first()->audience);
        $this->getJson(route('rooms.events', $room))->assertOk()->assertSee('combat.turn.changed');
        $this->actingAs($player)->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('combat.turn.changed');
    }

    private function scene(): array
    {
        [$owner, $player] = User::factory()->count(2)->create()->all();
        $room = Room::query()->create(['owner_id' => $owner->id, 'title' => 'Iniciativa de teste', 'system' => 'D&D']);
        $room->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $room->memberships()->create(['user_id' => $player->id, 'role' => 'player']);

        return [$owner, $player, $room];
    }

    private function character(Room $room, string $name, bool $isPublic = true, array $fields = []): RoomCharacter
    {
        return RoomCharacter::query()->create([
            'room_id' => $room->id, 'name' => $name, 'is_public' => $isPublic, 'hp_current' => 10, 'hp_max' => 10,
            ...$fields,
        ]);
    }

    private function state(Room $room): RoomCombat
    {
        return RoomCombat::query()->where('room_id', $room->id)->firstOrFail();
    }

    private function combat(Room $room, string $action, array $fields = []): TestResponse
    {
        return $this->postJson(route('combat.command', $room), [
            'action' => $action, 'idempotency_key' => Str::uuid()->toString(),
            'expected_revision' => RoomCombat::query()->where('room_id', $room->id)->value('revision') ?? 1,
            ...$fields,
        ]);
    }
}
