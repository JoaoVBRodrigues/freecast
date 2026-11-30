<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomInvite;
use App\Models\RoomMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoomInviteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_private_room_link_grants_player_membership_once_after_confirmation(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create();
        $player = User::factory()->create();
        $otherPlayer = User::factory()->create();
        $room = $this->privateRoom($owner);

        $link = $this->actingAs($owner)->postJson(route('rooms.invites.store', $room))
            ->assertCreated()->assertHeader('Cache-Control', 'no-store, private')->json();
        $invite = RoomInvite::query()->findOrFail($link['id']);
        $this->assertSame(hash('sha256', basename($link['path'])), $invite->token_hash);
        $this->assertEquals($owner->id, $invite->created_by);

        $this->get(route('rooms.invites.index', $room))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Rooms/Invites')->has('invites', 1)
            ->where('invites.0.id', $invite->id)->missing('invites.0.path')->missing('invites.0.token_hash')
        );

        $this->actingAs($player)->get(route('rooms.show', $room))->assertForbidden();
        $this->get($link['path'])->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertInertia(fn (Assert $page) => $page->component('Rooms/AcceptInvite')->where('title', $room->title)
        );
        $this->assertDatabaseMissing('room_memberships', ['room_id' => $room->id, 'user_id' => $player->id]);

        $this->post($link['path'])->assertRedirect(route('rooms.show', $room));
        $this->post($link['path'])->assertRedirect(route('rooms.show', $room));
        $this->get(route('rooms.show', $room))->assertOk();
        $this->assertDatabaseHas('room_memberships', [
            'room_id' => $room->id, 'user_id' => $player->id, 'role' => RoomMembership::ROLE_PLAYER,
        ]);
        $this->assertDatabaseHas('room_invites', ['id' => $invite->id, 'used_by' => $player->id]);

        $this->actingAs($otherPlayer)->get($link['path'])->assertNotFound();
        $this->post($link['path'])->assertNotFound();
        $room->memberships()->where('user_id', $player->id)->delete();
        $this->actingAs($player)->post($link['path'])->assertNotFound();
        $this->assertDatabaseMissing('room_memberships', ['room_id' => $room->id, 'user_id' => $player->id]);
    }

    public function test_only_a_room_manager_can_manage_links_and_unavailable_links_are_rejected(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $player = User::factory()->create();
        $room = $this->privateRoom($owner);
        $otherRoom = $this->privateRoom($otherOwner);
        $room->memberships()->create(['user_id' => $player->id, 'role' => RoomMembership::ROLE_PLAYER]);

        $link = $this->actingAs($owner)->postJson(route('rooms.invites.store', $room))->assertCreated()->json();
        $expired = $this->postJson(route('rooms.invites.store', $room))->assertCreated()->json();
        RoomInvite::query()->whereKey($expired['id'])->update(['expires_at' => now()->subSecond()]);
        $revoke = route('rooms.invites.destroy', [$room, $link['id']]);

        $this->actingAs($player)->get(route('rooms.invites.index', $room))->assertForbidden();
        $this->postJson(route('rooms.invites.store', $room))->assertForbidden();
        $this->deleteJson($revoke)->assertForbidden();
        $this->actingAs($otherOwner)
            ->deleteJson(route('rooms.invites.destroy', [$otherRoom, $link['id']]))->assertNotFound();

        $this->actingAs($owner)->deleteJson($revoke)->assertNoContent();
        $this->deleteJson($revoke)->assertNoContent();
        $this->assertDatabaseHas('room_invites', ['id' => $link['id'], 'revoked_by' => $owner->id]);

        $this->actingAs($otherOwner)->get($link['path'])->assertNotFound();
        $this->post($link['path'])->assertNotFound();
        $this->get($expired['path'])->assertNotFound();
        $this->post($expired['path'])->assertNotFound();
        $this->assertDatabaseMissing('room_memberships', ['room_id' => $room->id, 'user_id' => $otherOwner->id]);
    }

    public function test_existing_member_keeps_role_and_invite_remains_available(): void
    {
        $owner = User::factory()->create();
        $master = User::factory()->create();
        $room = $this->privateRoom($owner);
        $room->memberships()->create(['user_id' => $master->id, 'role' => RoomMembership::ROLE_MASTER]);

        $link = $this->actingAs($master)->postJson(route('rooms.invites.store', $room))->assertCreated()->json();
        $this->post($link['path'])->assertRedirect(route('rooms.show', $room));
        $this->assertDatabaseHas('room_memberships', [
            'room_id' => $room->id, 'user_id' => $master->id, 'role' => RoomMembership::ROLE_MASTER,
        ]);
        $this->assertDatabaseHas('room_invites', ['id' => $link['id'], 'used_at' => null]);
    }

    public function test_a_guest_returns_to_the_invite_after_registering(): void
    {
        $room = $this->privateRoom(User::factory()->create());
        $token = str_repeat('a', 64);
        RoomInvite::query()->create([
            'room_id' => $room->id,
            'created_by' => $room->owner_id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);
        $link = route('rooms.invites.show', $token);

        $this->get($link)->assertRedirect(route('login'));
        $this->post(route('register'), [
            'name' => 'Convidada',
            'email' => 'convidada@example.test',
            'password' => 'senha-ficticia',
            'password_confirmation' => 'senha-ficticia',
        ])->assertRedirect($link);

        $this->assertDatabaseMissing('room_memberships', [
            'room_id' => $room->id, 'user_id' => User::query()->where('email', 'convidada@example.test')->value('id'),
        ]);
        $this->post($link)->assertRedirect(route('rooms.show', $room));
    }

    private function privateRoom(User $owner): Room
    {
        $room = Room::query()->create([
            'owner_id' => $owner->id,
            'title' => 'Mesa privada',
            'system' => 'Sistema Próprio',
            'is_public' => false,
            'password_hash' => Hash::make('senha-ficticia'),
        ]);
        $room->memberships()->create(['user_id' => $owner->id, 'role' => RoomMembership::ROLE_OWNER]);

        return $room;
    }
}
