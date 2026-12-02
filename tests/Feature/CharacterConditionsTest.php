<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CharacterConditionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_conditions_concentration_authority_visibility_expiration_and_replay(): void
    {
        [$master, $player, $observer, $room, $character] = $this->table();

        $apply = $this->command($character, 1, 'apply-condition', [
            'condition_key' => 'frightened',
            'intensity' => 2,
            'duration_rounds' => 2,
            'visibility' => 'public',
        ]);
        $response = $this->actingAs($player)->postJson(route('characters.command', $room), $apply);
        $this->assertSame(200, $response->status(), json_encode($response->json()));
        $response->assertJsonPath('revision', 2);
        $this->postJson(route('characters.command', $room), $apply)->assertOk()->assertJsonPath('replayed', true);

        $this->actingAs($player)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonPath('characters.0.conditions.0.name', 'Amedrontado');
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonPath('characters.0.conditions.0.name', 'Amedrontado');

        $secret = $this->command($character, 2, 'apply-condition', [
            'condition_key' => 'blinded',
            'visibility' => 'masters',
            'source' => 'Feitiço secreto',
        ]);
        $this->actingAs($master)->postJson(route('characters.command', $room), $secret)
            ->assertOk()->assertJsonPath('revision', 3);
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonMissingPath('characters.0.conditions.1');

        $this->actingAs($player)->postJson(route('characters.command', $room), $this->command($character, 3, 'start-concentration', [
            'source_name' => 'Proteção da chama',
            'spell_name' => 'Escudo do Inferno',
            'visibility' => 'public',
        ]))->assertOk()->assertJsonPath('revision', 4);

        $save = $this->command($character, 4, 'concentration-save', [
            'concentration_dc' => 100,
        ]);
        $this->actingAs($player)->postJson(route('characters.command', $room), $save)
            ->assertOk()->assertJsonPath('maintained', false);
        $this->postJson(route('characters.command', $room), $save)
            ->assertOk()->assertJsonPath('replayed', true);

        $restart = $this->command($character, 5, 'start-concentration', [
            'source_name' => 'Proteção renovada',
            'visibility' => 'public',
        ]);
        $this->actingAs($player)->postJson(route('characters.command', $room), $restart)
            ->assertOk()->assertJsonPath('revision', 6);
        $this->actingAs($master)->postJson(route('characters.command', $room), $this->command($character, 6, 'concentration-intervene', [
            'intervention' => 'maintain',
        ]))->assertOk()->assertJsonPath('status', 'active');

        $expire = $this->command($character, 7, 'expire-condition', ['round' => 3]);
        $this->actingAs($master)->postJson(route('characters.command', $room), $expire)
            ->assertOk();
        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertOk()->assertJsonCount(0, 'characters.0.conditions');

        $this->actingAs($observer)->postJson(route('characters.command', $room), $this->command($character, 7, 'apply-condition', [
            'condition_key' => 'prone',
        ]))->assertForbidden();
    }

    public function test_sheet_owner_cannot_change_hidden_master_state_or_expire_the_room(): void
    {
        [$master, $player, $observer, $room, $character] = $this->table();
        $url = route('characters.command', $room);
        $condition = $this->actingAs($master)->postJson($url, $this->command($character, 1, 'apply-condition', [
            'condition_key' => 'blinded', 'visibility' => 'masters', 'duration_rounds' => 1,
        ]))->assertOk()->json('conditionId');
        $this->postJson($url, $this->command($character, 2, 'start-concentration', [
            'source_name' => 'Proteção reservada', 'visibility' => 'masters',
        ]))->assertOk();

        $this->actingAs($player)->postJson($url, $this->command($character, 3, 'remove-condition', [
            'condition_id' => $condition,
        ]))->assertNotFound();
        $this->postJson($url, $this->command($character, 3, 'apply-condition', [
            'condition_key' => 'blinded',
        ]))->assertForbidden();
        $this->postJson($url, $this->command($character, 3, 'expire-condition', ['round' => 2]))->assertForbidden();
        $this->postJson($url, $this->command($character, 3, 'end-concentration'))->assertForbidden();
        $this->postJson($url, $this->command($character, 3, 'start-concentration', [
            'source_name' => 'Segunda concentração',
        ]))->assertForbidden();

        $this->actingAs($observer)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.revision', 3)
            ->assertJsonPath('characters.0.conditions', [])
            ->assertJsonPath('characters.0.concentration', null);
        $this->actingAs($master)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.conditions.0.id', $condition)
            ->assertJsonPath('characters.0.concentration.status', 'active');
    }

    private function table(): array
    {
        [$master, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Concentração sintética', 'system' => 'D&D']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }
        $character = RoomCharacter::create([
            'room_id' => $room->id,
            'assigned_user_id' => $player->id,
            'name' => 'Personagem de teste',
            'hp_current' => 20,
            'hp_max' => 20,
            'is_public' => true,
            'sheet_data' => [
                'template' => 'dnd5e-2024',
                'identity' => ['temp_hp' => 0],
                'abilities' => ['constitution' => 14, 'strength' => 10, 'dexterity' => 10],
                'saving_throws' => [],
                'rules_2024' => ['level' => 5, 'damage_traits' => []],
            ],
        ]);

        return [$master, $player, $observer, $room, $character];
    }

    private function command(RoomCharacter $character, int $revision, string $action, array $fields = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'action' => $action,
            'character_id' => $character->id,
            'expected_revision' => $revision,
            ...$fields,
        ];
    }
}
