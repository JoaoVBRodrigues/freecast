<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Dnd2024Cycle3Test extends TestCase
{
    use RefreshDatabase;

    public function test_saved_weapon_rolls_are_authoritative_idempotent_and_audience_scoped(): void
    {
        [$master, $player, $observer, $room, $character] = $this->table();
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonMissingPath('characters.0.sheet_data');
        $this->actingAs($player)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonPath('characters.0.sheet_data.rules_2024.weapons.0.name', 'Lamina das Cinzas');

        $attack = $this->command($character, 1, 'roll', [
            'check_kind' => 'weapon-attack', 'item_index' => 0, 'weapon_use' => 'thrown',
            'roll_mode' => 'disadvantage', 'manual_adjustment' => -1, 'modifier' => 1000,
        ]);
        $this->actingAs($observer)->submit($room, $attack)->assertForbidden();
        $this->actingAs($player)->submit($room, $attack)->assertOk()->assertJsonPath('result.expression', '2d20kl1+7-1');
        $this->submit($room, $attack)->assertOk()->assertJsonPath('replayed', true);
        $this->submit($room, [...$attack, 'manual_adjustment' => 0])->assertConflict();

        $critical = $this->command($character, 1, 'roll', [
            'check_kind' => 'weapon-critical', 'item_index' => 0, 'weapon_use' => 'versatile',
        ]);
        $roll = $this->submit($room, $critical)->assertOk()
            ->assertJsonPath('result.expression', '2d8+2+3')->json('rollId');
        $this->assertDatabaseCount('dice_rolls', 2);
        $this->assertSame(1, $character->fresh()->revision);

        foreach ([[$player, 'user'], [$master, 'masters']] as [$viewer, $stream]) {
            $event = collect($this->actingAs($viewer)->getJson(route('rooms.events', $room))->assertOk()->json('events'))
                ->first(fn (array $event) => $event['type'] === 'dice.rolled' && $event['entityId'] === (string) $roll);
            $this->assertNotNull($event);
            $this->assertSame($stream, $event['stream']);
            $this->assertSame('Lamina das Cinzas', $event['payload']['weapon_name']);
            $this->assertSame('fire', $event['payload']['damage_type']);
            $this->assertSame('damage', $event['payload']['roll_kind']);
            $this->assertTrue($event['payload']['critical']);
        }
        $this->actingAs($observer)->getJson(route('rooms.events', $room))->assertOk()
            ->assertDontSee('dice.rolled')->assertDontSee('Lamina das Cinzas');
    }

    public function test_master_applies_recorded_damage_once_and_can_undo_only_current_health_change(): void
    {
        [$master, $player, $observer, $room, $character] = $this->table();
        $rollCommand = $this->command($character, 1, 'roll', ['check_kind' => 'weapon-extra', 'item_index' => 0]);
        $roll = $this->actingAs($player)->submit($room, $rollCommand)->assertOk()->assertJsonPath('result.total', 10)->json('rollId');
        $attackRoll = $this->submit($room, $this->command($character, 1, 'roll', [
            'check_kind' => 'weapon-attack', 'item_index' => 0,
        ]))->assertOk()->json('rollId');

        $apply = $this->command($character, 1, 'apply-roll-damage', [
            'damage_roll_id' => $roll, 'amount' => 1000, 'damage_type' => 'acid',
        ]);
        $this->submit($room, $apply)->assertForbidden();
        $this->actingAs($master)->submit($room, [...$apply, 'damage_roll_id' => $attackRoll])->assertUnprocessable();
        $this->submit($room, $apply)->assertOk()->assertJsonPath('revision', 2)
            ->assertJsonPath('summary.adjusted', 5)->assertJsonPath('summary.hp', 18)->assertJsonPath('summary.temporary', 0);
        $this->submit($room, $apply)->assertOk()->assertJsonPath('replayed', true);
        $this->submit($room, $this->command($character, 2, 'apply-roll-damage', ['damage_roll_id' => $roll]))->assertConflict();

        $undo = $this->command($character, 2, 'undo-health');
        $this->actingAs($player)->submit($room, $undo)->assertForbidden();
        $this->actingAs($master)->submit($room, $undo)->assertOk()->assertJsonPath('revision', 3)
            ->assertJsonPath('summary.hp', 20)->assertJsonPath('summary.temporary', 3);
        $this->submit($room, $undo)->assertOk()->assertJsonPath('replayed', true);
        $this->submit($room, $this->command($character, 3, 'undo-health'))->assertConflict();

        $parts = [
            ['amount' => 3, 'type' => 'fire'], ['amount' => 3, 'type' => 'fire'],
            ['amount' => 100, 'type' => 'cold'], ['amount' => 2, 'type' => 'acid'], ['amount' => 1],
        ];
        $this->submit($room, $this->command($character, 3, 'damage', ['damage_parts' => $parts]))
            ->assertOk()->assertJsonPath('revision', 4)->assertJsonPath('summary.adjusted', 8)
            ->assertJsonPath('summary.hp', 15)->assertJsonPath('summary.temporary', 0);
        $this->submit($room, $this->command($character, 4, 'update', ['notes' => 'Entre os comandos de PV']))
            ->assertOk()->assertJsonPath('revision', 5);
        $this->submit($room, $this->command($character, 4, 'undo-health'))->assertConflict();
        $this->submit($room, $this->command($character, 5, 'undo-health'))->assertConflict();

        $this->actingAs($observer)->getJson(route('characters.index', $room))->assertOk()
            ->assertJsonPath('characters.0.hp_current', 15)->assertJsonMissingPath('characters.0.sheet_data');
        $this->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('characters.health.changed');
    }

    public function test_recovery_persists_with_owner_override_and_replays_without_repeating_mutations(): void
    {
        [$master, $player, $observer, $room, $character] = $this->table(10);
        $cast = $this->command($character, 1, 'cast-spell', ['spell_index' => 0, 'slot_level' => 2]);
        $this->actingAs($observer)->submit($room, $cast)->assertForbidden();
        $this->actingAs($player)->submit($room, $cast)->assertOk()->assertJsonPath('revision', 2)
            ->assertJsonPath('summary.slot_level', 2)->assertJsonPath('summary.slot_spent', true);
        $this->submit($room, $cast)->assertOk()->assertJsonPath('replayed', true);
        $this->submit($room, $this->command($character, 2, 'cast-spell', ['spell_index' => 1]))
            ->assertOk()->assertJsonPath('revision', 3)->assertJsonPath('summary.slot_spent', false);
        $this->assertSame(1, $character->fresh()->sheet_data['spell_slots'][0]['spent']);

        $spend = $this->command($character, 3, 'spend-resource', ['resource_index' => 0, 'resource_cost' => 1]);
        $this->submit($room, $spend)->assertOk()->assertJsonPath('revision', 4)->assertJsonPath('summary.resource_after', 1);
        $this->submit($room, $spend)->assertOk()->assertJsonPath('replayed', true);
        $overdraw = $this->command($character, 4, 'spend-resource', ['resource_index' => 0, 'resource_cost' => 3]);
        $this->submit($room, $overdraw)->assertUnprocessable()->assertJsonValidationErrors('resource_cost');
        $this->submit($room, [...$overdraw, 'override' => true])->assertForbidden();
        $this->actingAs($master)->submit($room, [...$overdraw, 'override' => true])->assertOk()
            ->assertJsonPath('revision', 5)->assertJsonPath('summary.override', true)->assertJsonPath('summary.resource_after', 0);

        $short = $this->command($character, 5, 'short-rest', ['hit_die_indices' => [0]]);
        $this->actingAs($player)->submit($room, $short)->assertOk()->assertJsonPath('revision', 6)
            ->assertJsonPath('summary.temporary_hp_after', 3)->assertJsonPath('summary.hit_dice_healing.0.modifier', 2)
            ->assertJsonPath('summary.resources_restored.0.resource_after', 4);
        $this->submit($room, $short)->assertOk()->assertJsonPath('replayed', true);
        $reloaded = $this->getJson(route('characters.index', $room))->assertOk()
            ->assertJsonPath('characters.0.sheet_data.rules_2024.hit_dice_pools.0.spent', 1)
            ->assertJsonPath('characters.0.sheet_data.spell_slots.0.spent', 1);
        $this->assertGreaterThanOrEqual(13, $reloaded->json('characters.0.hp_current'));

        $long = $this->command($character, 6, 'long-rest');
        $this->submit($room, $long)->assertOk()->assertJsonPath('revision', 7)->assertJsonPath('summary.hp_after', 20)
            ->assertJsonPath('summary.temporary_hp_after', 0)->assertJsonPath('summary.hit_dice_restored', 1)
            ->assertJsonPath('summary.spell_slots_restored', 1)->assertJsonPath('summary.resources_restored.0.resource_after', 3);
        $this->submit($room, $long)->assertOk()->assertJsonPath('replayed', true);
        $this->getJson(route('characters.index', $room))->assertOk()->assertJsonPath('characters.0.hp_current', 20)
            ->assertJsonPath('characters.0.sheet_data.identity.temp_hp', 0)
            ->assertJsonPath('characters.0.sheet_data.rules_2024.hit_dice_pools.0.spent', 0)
            ->assertJsonPath('characters.0.sheet_data.spell_slots.0.spent', 0)
            ->assertJsonPath('characters.0.resources.0.current', 4)->assertJsonPath('characters.0.resources.1.current', 3);
        $this->actingAs($observer)->getJson(route('rooms.events', $room))->assertOk()
            ->assertDontSee('characters.resources.changed')->assertDontSee('Feixe de Lava');
        $this->actingAs($master)->getJson(route('rooms.events', $room))->assertOk()
            ->assertSee('characters.resources.changed')->assertSee('Feixe de Lava');
    }

    private function table(int $hp = 20): array
    {
        [$master, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Ficha 2024 · Ciclo 3', 'system' => 'D&D']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        $id = $this->actingAs($master)->submit($room, [
            'idempotency_key' => (string) Str::uuid(), 'action' => 'create', 'name' => 'Navegadora',
            'assigned_user_id' => $player->id, 'is_public' => true, 'hp_current' => $hp, 'hp_max' => 20,
            'resources' => [
                ['name' => 'Foco', 'current' => 2, 'max' => 4, 'rest' => 'short', 'reset' => 'full'],
                ['name' => 'Reserva', 'current' => 0, 'max' => 5, 'rest' => 'long', 'reset' => 'half_up'],
            ],
            'sheet_data' => [
                'template' => 'dnd5e-2024', 'identity' => ['temp_hp' => 3],
                'abilities' => ['strength' => 7, 'dexterity' => 16, 'constitution' => 14],
                'spell_slots' => [['level' => 2, 'total' => 2, 'spent' => 0]],
                'spells' => [
                    ['name' => 'Feixe de Lava', 'level' => 1, 'prepared' => true],
                    ['name' => 'Centelha', 'level' => 0],
                ],
                'rules_2024' => [
                    'level' => 5, 'slot_recovery' => 'long',
                    'damage_traits' => ['fire' => 'resistance', 'cold' => 'immunity', 'acid' => 'vulnerability'],
                    'hit_dice_pools' => [['class_name' => 'Navegadora', 'sides' => 8, 'total' => 5, 'spent' => 0]],
                    'weapons' => [[
                        'name' => 'Lamina das Cinzas', 'category' => 'custom', 'attack_type' => 'melee',
                        'equipped' => true, 'proficient' => true, 'finesse' => true, 'thrown' => true,
                        'ability' => 'dexterity', 'attack_bonus' => 1, 'damage_type' => 'fire',
                        'damage_dice' => '1d6', 'versatile_dice' => '1d8+2', 'additional_dice' => '10',
                    ]],
                ],
            ],
        ])->assertOk()->json('characterId');

        return [$master, $player, $observer, $room, RoomCharacter::findOrFail($id)];
    }

    private function command(RoomCharacter $character, int $revision, string $action, array $fields = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(), 'action' => $action,
            'character_id' => $character->id, 'expected_revision' => $revision, ...$fields,
        ];
    }

    private function submit(Room $room, array $command): TestResponse
    {
        return $this->postJson(route('characters.command', $room), $command);
    }
}
