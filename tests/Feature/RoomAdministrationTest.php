<?php

namespace Tests\Feature;

use App\Events\RoomObjectPreview;
use App\Events\RoomStateChanged;
use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomEvent;
use App\Models\RoomMembership;
use App\Models\User;
use App\Services\ReverbConnectionTerminator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Tests\TestCase;

class RoomAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_update_campaign_metadata_and_preserve_a_private_password(): void
    {
        [$room, $owner, $coMaster, $player] = $this->room();
        $url = route('rooms.settings.update', $room);
        $settings = [
            'title' => 'Expedição ao norte', 'description' => 'Exploração no inverno',
            'system' => 'Sistema Próprio', 'is_public' => false,
        ];

        $this->actingAs($coMaster)->get(route('rooms.settings', $room))->assertForbidden();
        $this->patchJson($url, $this->command($settings))->assertForbidden();
        $this->actingAs($player)->get(route('rooms.settings', $room))->assertForbidden();
        $this->actingAs($owner)->get(route('rooms.settings', $room))->assertInertia(fn (Assert $page) => $page
            ->component('Rooms/Settings')->where('room.revision', 1)->missing('room.password_hash')->has('members', 3));
        $this->patchJson($url, $this->command($settings))->assertUnprocessable()->assertJsonValidationErrors('password');

        $change = $this->command($settings + ['password' => 'senha-sintetica']);
        $this->patchJson($url, $change)->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson($url, $change)->assertOk()->assertJsonPath('replayed', true);
        $this->patchJson($url, $this->command($settings))->assertConflict();
        $this->patchJson($url, $this->command($settings + ['password' => null], 2))->assertOk()->assertJsonPath('revision', 3);
        $this->assertTrue(Hash::check('senha-sintetica', $room->fresh()->password_hash));

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->post(route('rooms.join', $room))->assertForbidden();
        $this->post(route('rooms.join', $room), ['password' => 'senha-sintetica'])->assertRedirect(route('rooms.show', $room));
        $this->getJson(route('rooms.members.access', $room))->assertOk()
            ->assertJsonPath('room.title', $settings['title'])->assertJsonMissingPath('room.password_hash');
        $this->assertSame([], RoomEvent::query()->where('event_type', 'room.settings.changed')->firstOrFail()->payload['payload']);
    }

    public function test_role_transitions_change_access_and_keep_the_owner_and_moderation_history_protected(): void
    {
        [$room, $owner, $coMaster, $player] = $this->room();
        $this->mock(ReverbConnectionTerminator::class, function (MockInterface $mock) use ($player) {
            $mock->shouldReceive('terminate')->with($player->id)->twice();
        });
        $url = route('rooms.members.update', [$room, $player->id]);
        $promote = $this->command(['action' => 'role', 'role' => 'master']);
        $this->actingAs($coMaster)->patchJson($url, $promote)->assertForbidden();
        $this->actingAs($owner)->patchJson(route('rooms.members.update', [$room, $owner->id]), $promote)->assertForbidden();
        $this->patchJson($url, $promote)->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson($url, $this->command(['action' => 'role', 'role' => 'player']))->assertConflict();

        $this->actingAs($player)->getJson(route('rooms.members.access', $room))
            ->assertOk()->assertJsonPath('can_manage', true)->assertJsonPath('members.2.role', 'master');
        $this->get(route('rooms.settings', $room))->assertForbidden();
        $this->getJson(route('rooms.events', $room))->assertOk()
            ->assertJsonMissing(['type' => 'room.members.audit']);

        $this->actingAs($owner)->patchJson($url, $this->command(['action' => 'role', 'role' => 'player'], 2))
            ->assertOk()->assertJsonPath('revision', 3);
        $this->actingAs($player)->getJson(route('rooms.members.access', $room))
            ->assertOk()->assertJsonPath('can_manage', false);
        $this->get(route('rooms.invites.index', $room))->assertForbidden();
        $this->getJson(route('rooms.events', $room))->assertOk()
            ->assertJsonMissing(['type' => 'room.members.audit']);
        $this->actingAs($owner)->getJson(route('rooms.events', $room))->assertOk()
            ->assertJsonFragment(['type' => 'room.members.audit', 'action' => 'role', 'role' => 'player']);
        $audit = RoomEvent::query()->where('event_type', 'room.members.audit')->firstOrFail();
        $broadcast = new RoomStateChanged($audit->audience, $audit->payload);
        $this->assertSame($audit->sequence, $broadcast->broadcastWith()['sequence']);
        $this->assertSame('room.restricted.changed', $broadcast->broadcastWith()['type']);
        $this->assertNull($broadcast->broadcastWith()['entityRevision']);
        $this->assertSame([], $broadcast->broadcastWith()['payload']);
        $preview = new RoomObjectPreview($room->id, 'masters', ['objectId' => 8, 'x' => 64, 'y' => 64]);
        $this->assertSame([], $preview->broadcastOn());
        $this->assertSame([], $preview->broadcastWith());
    }

    public function test_ban_revokes_access_and_blocks_both_entry_paths_until_the_owner_lifts_it(): void
    {
        [$room, $owner, $coMaster, $player] = $this->room();
        $this->mock(ReverbConnectionTerminator::class, function (MockInterface $mock) use ($player) {
            $mock->shouldReceive('terminate')->with($player->id)->twice();
        });
        $asset = RoomAsset::query()->create([
            'room_id' => $room->id, 'uploaded_by' => $owner->id, 'name' => 'Retrato',
            'kind' => 'token', 'path' => 'synthetic/picture.png', 'mime_type' => 'image/png',
            'size' => 1, 'width' => 1, 'height' => 1,
        ]);
        $path = $this->actingAs($owner)->postJson(route('rooms.invites.store', $room))->assertCreated()->json('path');
        $url = route('rooms.members.update', [$room, $player->id]);
        $this->patchJson($url, $this->command(['action' => 'ban']))->assertOk()->assertJsonPath('revision', 2);
        $this->assertDatabaseHas('room_bans', ['room_id' => $room->id, 'user_id' => $player->id]);
        $this->assertDatabaseMissing('room_memberships', ['room_id' => $room->id, 'user_id' => $player->id]);

        $this->actingAs($player)->getJson(route('rooms.members.access', $room))->assertForbidden();
        $this->getJson(route('rooms.events', $room))->assertForbidden();
        $this->get(route('maps.assets.show', [$room, $asset]))->assertForbidden();
        $this->post(route('rooms.join', $room))->assertForbidden();
        $this->get($path)->assertForbidden();
        $this->post($path)->assertForbidden();

        $this->actingAs($coMaster)->patchJson($url, $this->command(['action' => 'unban'], 2))->assertForbidden();
        $this->actingAs($owner)->patchJson($url, $this->command(['action' => 'unban'], 2))->assertOk();
        $this->actingAs($player)->post($path)->assertRedirect(route('rooms.show', $room));
        $this->actingAs($owner)->patchJson($url, $this->command(['action' => 'remove'], 3))->assertOk();
        $this->actingAs($player)->post($path)->assertNotFound();
        $this->post(route('rooms.join', $room))->assertRedirect(route('rooms.show', $room));
    }

    private function room(): array
    {
        [$owner, $coMaster, $player] = User::factory()->count(3)->create()->all();
        $room = Room::query()->create(['owner_id' => $owner->id, 'title' => 'Vigília', 'system' => 'D&D', 'is_public' => true]);
        foreach ([[$owner, RoomMembership::ROLE_OWNER], [$coMaster, RoomMembership::ROLE_MASTER], [$player, RoomMembership::ROLE_PLAYER]] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$room, $owner, $coMaster, $player];
    }

    private function command(array $body, int $revision = 1): array
    {
        return [...$body, 'expected_revision' => $revision, 'idempotency_key' => (string) Str::uuid()];
    }
}
