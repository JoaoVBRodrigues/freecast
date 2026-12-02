<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PersonaChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_player_and_master_npc_personas_are_authorized_and_persisted(): void
    {
        [$master, $player, $observer, $room] = $this->table();
        $playerCharacter = RoomCharacter::create([
            'room_id' => $room->id,
            'assigned_user_id' => $player->id,
            'name' => 'Kael',
            'hp_current' => 20,
            'hp_max' => 20,
            'is_public' => true,
            'is_npc' => false,
        ]);
        $npc = RoomCharacter::create([
            'room_id' => $room->id,
            'name' => 'Guarda Sombrio',
            'hp_current' => 12,
            'hp_max' => 12,
            'is_public' => false,
            'is_npc' => true,
        ]);

        $this->actingAs($player)->postJson(route('characters.command', $room), [
            'action' => 'set-active-persona',
            'character_id' => $playerCharacter->id,
            'expected_revision' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->assertDatabaseHas('room_memberships', [
            'room_id' => $room->id,
            'user_id' => $player->id,
            'active_character_id' => $playerCharacter->id,
        ]);
        $this->getJson(route('characters.index', $room))->assertJsonPath('active_persona_id', $playerCharacter->id);
        $this->actingAs($observer)->getJson(route('characters.index', $room))->assertJsonPath('active_persona_id', null);

        $this->actingAs($player)->postJson(route('rooms.messages.store', $room), [
            'body' => 'abre a porta',
            'message_type' => 'action',
            'persona_character_id' => $playerCharacter->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk()->assertJsonStructure(['messageId']);

        $this->actingAs($observer)->postJson(route('rooms.messages.store', $room), [
            'body' => 'mesmo como observador',
            'message_type' => 'action',
            'persona_character_id' => $playerCharacter->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertForbidden();

        $this->actingAs($master)->postJson(route('characters.command', $room), [
            'action' => 'set-active-persona',
            'character_id' => $npc->id,
            'expected_revision' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();

        $this->actingAs($master)->postJson(route('rooms.messages.store', $room), [
            'body' => 'quem ousa entrar?',
            'message_type' => 'action',
            'persona_character_id' => $npc->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();

        $history = $this->actingAs($observer)->getJson(route('rooms.messages.history', $room))->assertOk();
        $history->assertJsonFragment(['persona_name' => 'Kael']);
        $history->assertJsonFragment(['persona_name' => 'Guarda Sombrio']);

        $this->actingAs($master)->postJson(route('characters.command', $room), [
            'action' => 'update', 'character_id' => $playerCharacter->id, 'expected_revision' => 1,
            'assigned_user_id' => $observer->id, 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->assertDatabaseHas('room_memberships', [
            'room_id' => $room->id, 'user_id' => $player->id, 'active_character_id' => null,
        ]);
        $this->actingAs($player)->getJson(route('characters.index', $room))->assertJsonPath('active_persona_id', null);
    }

    private function table(): array
    {
        [$master, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Personas sintéticas', 'system' => 'D&D']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$master, $player, $observer, $room];
    }
}
