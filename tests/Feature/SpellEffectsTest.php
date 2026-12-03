<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCharacterConcentration;
use App\Models\User;
use App\Services\DiceExpression;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpellEffectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_healing_card_uses_the_saved_effect_once_and_can_be_reversed(): void
    {
        [$master, $player, $observer, $room] = $this->table();
        $this->actingAs($master);
        $caster = $this->create($room, 'Tecelã', $player->id, [
            ['name' => 'Fôlego da aurora', 'level' => 1, 'prepared' => true, 'effect' => [
                'version' => 1, 'type' => 'heal', 'dice' => '1d4+10',
            ]],
        ]);
        $target = $this->create($room, 'Vigia', $observer->id);
        $cast = ['action' => 'cast-spell', 'character_id' => $caster, 'expected_revision' => 1, 'spell_index' => 0, 'slot_level' => 2, 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($observer)->send($room, $cast)->assertForbidden();
        $castId = $this->actingAs($player)->send($room, $cast)->assertOk()->assertJsonPath('summary.slot_level', 2)->json('commandId');
        $this->send($room, $cast)->assertOk()->assertJsonPath('replayed', true);
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.sheet_data.spell_slots.0.spent', 1);
        $this->getJson(route('rooms.events', $room))->assertJsonFragment(['spell_name' => 'Fôlego da aurora']);
        $this->actingAs($observer)->getJson(route('rooms.events', $room))->assertJsonMissing(['spell_cast_id' => $castId]);

        $apply = ['action' => 'apply-spell-effect', 'character_id' => $target, 'expected_revision' => 1, 'spell_cast_id' => $castId, 'idempotency_key' => (string) Str::uuid()];
        $this->send($room, $apply)->assertForbidden();
        $result = $this->actingAs($master)->send($room, $apply)->assertOk()->assertJsonPath('spell.roll.expression', '1d4+10');
        $this->assertSame(10 + $result->json('spell.roll.total'), $result->json('summary.hp'));
        $this->send($room, $apply)->assertOk()->assertJsonPath('replayed', true);
        $this->send($room, [...$apply, 'expected_revision' => 2, 'idempotency_key' => (string) Str::uuid()])->assertConflict();
        $this->send($room, ['action' => 'undo-health', 'character_id' => $target, 'expected_revision' => 2])
            ->assertOk()->assertJsonPath('summary.hp', 10);
    }

    public function test_saving_throw_and_concentration_are_bound_to_the_cast(): void
    {
        [$master, $player, $observer, $room] = $this->table();
        $this->actingAs($master);
        $caster = $this->create($room, 'Tecelã', $player->id, [
            ['name' => 'Brasa suspensa', 'level' => 0, 'effect' => [
                'version' => 1, 'type' => 'damage', 'dice' => '1d4+8', 'damage_type' => 'fire',
                'concentration' => true, 'save_ability' => 'dexterity',
            ]],
        ]);
        $target = $this->create($room, 'Vigia', null);
        $other = $this->create($room, 'Segundo vigia', null);
        $cast = ['action' => 'cast-spell', 'character_id' => $caster, 'expected_revision' => 1, 'spell_index' => 0];
        $initial = $this->actingAs($player)->send($room, $cast)->assertOk()->assertJsonPath('summary.slot_spent', false);
        $castId = $initial->json('commandId');
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.source_name', 'Brasa suspensa')
            ->assertJsonMissingPath('characters.0.concentration.effects.spell_cast_id');
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.concentration.source_name', 'Concentração')
            ->assertJsonPath('characters.0.concentration.spell_name', null);

        $apply = ['action' => 'apply-spell-effect', 'character_id' => $target, 'expected_revision' => 1, 'spell_cast_id' => $castId];
        $result = $this->actingAs($master)->send($room, $apply)->assertOk()
            ->assertJsonPath('spell.save.expression', '1d20+0')->assertJsonPath('spell.save.dc', 13);
        $total = $result->json('spell.roll.total');
        $expected = $result->json('spell.save.passed') ? intdiv($total, 2) : $total;
        $this->assertSame(max(0, 10 - $expected), $result->json('summary.hp'));
        $damage = $this->send($room, ['action' => 'damage', 'character_id' => $caster, 'expected_revision' => $initial->json('revision'), 'amount' => 30])->assertOk();
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_dc', 15);
        $undone = $this->send($room, ['action' => 'undo-health', 'character_id' => $caster, 'expected_revision' => $damage->json('revision')])
            ->assertOk()->assertJsonPath('summary.hp', 10);
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_dc', null);
        $damage = $this->send($room, ['action' => 'damage', 'character_id' => $caster, 'expected_revision' => $undone->json('revision'), 'amount' => 60])->assertOk();
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_dc', 30);
        $check = $this->actingAs($player)->send($room, [
            'action' => 'concentration-save', 'character_id' => $caster, 'expected_revision' => $damage->json('revision'),
            'concentration_dc' => 1, 'manual_adjustment' => 100,
        ])->assertOk()->assertJsonPath('maintained', false)->assertJsonPath('result.expression', '1d20+0');
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.status', 'ended');
        $this->actingAs($master)->send($room, [...$apply, 'character_id' => $other])->assertConflict();
        $intervened = $this->send($room, [
            'action' => 'concentration-intervene', 'character_id' => $caster, 'expected_revision' => $check->json('revision'), 'intervention' => 'maintain',
        ])->assertOk();
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.concentration.source_name', 'Concentração')
            ->assertJsonMissingPath('characters.0.concentration.effects.spell_cast_closed');
        $this->actingAs($master)->send($room, [...$apply, 'character_id' => $other])->assertConflict();
        $replacement = $this->actingAs($player)->send($room, [...$cast, 'expected_revision' => $intervened->json('revision')])->assertOk();
        $this->assertNotSame($castId, $replacement->json('commandId'));
        $this->actingAs($master)->send($room, [...$apply, 'character_id' => $other])->assertConflict();
    }

    public function test_each_damage_queues_a_check_and_undo_keeps_earlier_checks(): void
    {
        [$master, $player, $observer, $room] = $this->table();
        $this->actingAs($master);
        $caster = $this->create($room, 'Tecelã', $player->id);
        $start = $this->send($room, ['action' => 'start-concentration', 'character_id' => $caster, 'expected_revision' => 1, 'source_name' => 'Vigília'])->assertOk();

        // A save from Cycle 5 still contributes its outstanding check.
        RoomCharacterConcentration::query()->where('room_character_id', $caster)->firstOrFail()->update(['effects' => ['pending_dc' => 10]]);
        $damage = ['action' => 'damage', 'character_id' => $caster, 'expected_revision' => $start->json('revision'), 'amount' => 32, 'idempotency_key' => (string) Str::uuid()];
        $hit = $this->send($room, $damage)->assertOk();
        $this->send($room, $damage)->assertOk()->assertJsonPath('replayed', true);
        $newHit = $this->send($room, [...$damage, 'expected_revision' => $hit->json('revision'), 'amount' => 10, 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_count', 3);
        $undo = $this->send($room, ['action' => 'undo-health', 'character_id' => $caster, 'expected_revision' => $newHit->json('revision')])->assertOk();
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_count', 2)->assertJsonPath('characters.0.concentration.pending_dc', 10);
        $this->actingAs($observer)->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_count', 0)
            ->assertJsonPath('characters.0.concentration.pending_dc', null)->assertJsonMissingPath('characters.0.concentration.effects.pending_checks');

        $this->mock(DiceExpression::class)->shouldReceive('roll')->with('1d20+0')->times(2)->andReturn(['total' => 12, 'expression' => '1d20+0']);
        $save = ['action' => 'concentration-save', 'character_id' => $caster, 'expected_revision' => $undo->json('revision'), 'concentration_dc' => 1, 'manual_adjustment' => 100, 'idempotency_key' => (string) Str::uuid()];
        $first = $this->actingAs($player)->send($room, $save)->assertOk()->assertJsonPath('maintained', true);
        $this->send($room, $save)->assertOk()->assertJsonPath('replayed', true);
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_count', 1)->assertJsonPath('characters.0.concentration.pending_dc', 16);
        $this->send($room, [...$save, 'expected_revision' => $first->json('revision'), 'idempotency_key' => (string) Str::uuid()])->assertOk()->assertJsonPath('maintained', false);
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.concentration.pending_count', 0)->assertJsonPath('characters.0.concentration.status', 'ended');
    }

    public function test_only_prepared_rituals_cast_without_consuming_a_slot(): void
    {
        [$master, $player, , $room] = $this->table();
        $caster = $this->actingAs($master)->create($room, 'Tecelã', $player->id, [
            ['name' => 'Sinal da alvorada', 'level' => 1, 'prepared' => true, 'ritual' => true],
            ['name' => 'Rastro na areia', 'level' => 1, 'ritual' => true],
            ['name' => 'Brasa', 'level' => 1, 'prepared' => true],
        ]);
        $request = ['action' => 'cast-spell', 'character_id' => $caster, 'expected_revision' => 1, 'spell_index' => 0, 'ritual' => true];
        $this->actingAs($player);
        foreach ([['slot_level' => 2], ['spell_index' => 1], ['spell_index' => 2]] as $invalid) {
            $this->send($room, [...$request, ...$invalid])->assertUnprocessable()->assertJsonValidationErrors('ritual');
        }
        $request['idempotency_key'] = (string) Str::uuid();
        $this->send($room, $request)->assertOk()->assertJsonPath('summary.ritual', true)
            ->assertJsonPath('summary.additional_casting_minutes', 10)->assertJsonPath('summary.slot_spent', false);
        $this->send($room, $request)->assertOk()->assertJsonPath('replayed', true);
        $this->getJson(route('characters.index', $room))->assertJsonPath('characters.0.sheet_data.spell_slots.0.spent', 0);
    }

    private function table(): array
    {
        [$master, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Mesa de efeitos', 'system' => 'D&D']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$master, $player, $observer, $room];
    }

    private function create(Room $room, string $name, ?int $assignee, array $spells = []): int
    {
        return $this->send($room, [
            'action' => 'create', 'name' => $name, 'assigned_user_id' => $assignee, 'is_public' => true,
            'hp_current' => 10, 'hp_max' => 40,
            'sheet_data' => [
                'template' => 'dnd5e-2024', 'abilities' => ['wisdom' => 16], 'spellcasting' => ['ability' => 'wisdom'],
                'spells' => $spells, 'spell_slots' => [['level' => 2, 'total' => 1, 'spent' => 0]],
            ],
        ])->assertOk()->json('characterId');
    }

    private function send(Room $room, array $command): \Illuminate\Testing\TestResponse
    {
        return $this->postJson(route('characters.command', $room), ['idempotency_key' => (string) Str::uuid(), ...$command]);
    }
}
