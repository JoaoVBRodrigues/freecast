<?php

namespace Tests\Feature;

use App\Models\DiceRoll;
use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Dnd2024CycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_authoritative_sheet_checks_and_initiative_follow_saved_rules(): void
    {
        [$master, $player, $other, $room, $character] = $this->table();
        $this->actingAs($player)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.sheet_rules.proficiency', 3)
            ->assertJsonPath('characters.0.sheet_rules.abilities.strength', -2)
            ->assertJsonPath('characters.0.sheet_rules.skills.arcana', 9)
            ->assertJsonPath('characters.0.sheet_rules.saves.intelligence', 6)
            ->assertJsonPath('characters.0.sheet_rules.armor_class', 18)
            ->assertJsonPath('characters.0.sheet_rules.spell_dc', 14);
        $route = route('characters.command', $room);
        $check = $this->command([
            'action' => 'roll', 'character_id' => $character->id, 'expected_revision' => 1,
            'check_kind' => 'skill', 'check_key' => 'arcana', 'roll_mode' => 'advantage',
            'manual_adjustment' => -1, 'modifier' => 1000,
        ]);
        $this->actingAs($other)->postJson($route, $check)->assertForbidden();
        $this->actingAs($player)->postJson($route, $check)->assertOk()->assertJsonPath('result.expression', '2d20kh1+9-1');
        $this->postJson($route, $check)->assertOk()->assertJsonPath('replayed', true);
        $this->assertSame(1, DiceRoll::count());
        $this->actingAs($other)->getJson(route('rooms.events', $room))->assertDontSee('Arcanismo');
        $this->actingAs($master)->getJson(route('rooms.events', $room))->assertSee('Arcanismo');
        $combat = route('combat.command', $room);
        $this->postJson($combat, $this->command(['action' => 'add', 'expected_revision' => 1, 'character_id' => $character->id, 'initiative' => 0]))->assertOk();
        $participant = $this->getJson(route('characters.index', $room))->json('combat.participants.0.id');
        $this->postJson($combat, $this->command(['action' => 'roll-initiative', 'expected_revision' => 2, 'participant_id' => $participant]))->assertOk();
        $initiative = DiceRoll::latest('id')->firstOrFail();
        $this->assertSame('1d20+3', $initiative->expression);
        $this->getJson(route('characters.index', $room))->assertJsonPath('combat.participants.0.initiative', $initiative->total);
    }

    public function test_damage_and_healing_apply_saved_defenses_and_revision(): void
    {
        [, $player, $other, $room, $character] = $this->table();
        $url = route('characters.command', $room);
        $hit = $this->command([
            'action' => 'damage', 'character_id' => $character->id, 'expected_revision' => 1, 'amount' => 11, 'damage_type' => 'fire',
        ]);
        $this->actingAs($other)->postJson($url, $hit)->assertForbidden();
        $this->actingAs($player)->postJson($url, $hit)->assertOk()->assertJsonPath('revision', 2);
        $this->postJson($url, $hit)->assertOk()->assertJsonPath('replayed', true);
        $this->assertSame(18, $character->fresh()->hp_current);
        $this->assertSame(0, $character->fresh()->sheet_data['identity']['temp_hp']);
        $this->postJson($url, $this->command([...$hit, 'damage_type' => 'cold']))->assertConflict();
        $this->postJson($url, $this->command([...$hit, 'damage_type' => 'cold', 'expected_revision' => 2]))->assertOk();
        $this->assertSame(18, $character->fresh()->hp_current);
        $this->postJson($url, $this->command([...$hit, 'amount' => 4, 'damage_type' => 'acid', 'expected_revision' => 3]))->assertOk();
        $this->assertSame(10, $character->fresh()->hp_current);
        $this->postJson($url, $this->command([...$hit, 'action' => 'heal', 'amount' => 100, 'expected_revision' => 4]))->assertOk();
        $this->assertSame(20, $character->fresh()->hp_current);
        $this->actingAs($other)->getJson(route('rooms.events', $room))->assertDontSee('characters.health.changed');
    }

    private function table(): array
    {
        [$master, $player, $other] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Ficha 2024', 'system' => 'D&D']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$other, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }
        $id = $this->actingAs($master)->postJson(route('characters.command', $room), $this->command([
            'action' => 'create', 'name' => 'Navegadora', 'assigned_user_id' => $player->id, 'is_public' => true,
            'hp_current' => 20, 'hp_max' => 20, 'sheet_data' => [
                'template' => 'dnd5e-2024', 'identity' => ['temp_hp' => 3],
                'abilities' => ['strength' => 7, 'intelligence' => 16, 'dexterity' => 16],
                'saving_throws' => ['intelligence' => ['proficient' => true]],
                'spellcasting' => ['ability' => 'intelligence'],
                'rules_2024' => [
                    'level' => 5, 'skills' => ['arcana' => 'expertise'],
                    'armor' => 'medium', 'base_ac' => 14, 'shield' => true,
                    'damage_traits' => ['fire' => 'resistance', 'cold' => 'immunity', 'acid' => 'vulnerability'],
                ],
            ],
        ]))->assertOk()->json('characterId');

        return [$master, $player, $other, $room, RoomCharacter::findOrFail($id)];
    }

    private function command(array $fields): array
    {
        return [...$fields, 'idempotency_key' => (string) Str::uuid()];
    }
}
