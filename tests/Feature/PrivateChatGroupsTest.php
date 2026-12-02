<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PrivateChatGroupsTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        [$owner, $player, $observer, $master] = User::factory()->count(4)->create()->all();
        $room = Room::create(['owner_id' => $owner->id, 'title' => 'Grupos sintéticos', 'system' => 'Próprio', 'is_public' => true]);
        foreach ([[$owner, 'owner'], [$player, 'player'], [$observer, 'player'], [$master, 'master']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$owner, $player, $observer, $master, $room];
    }

    public function test_group_chat_and_dice_are_persisted_without_payload_in_any_event_stream(): void
    {
        [$owner, $player, $observer, $master, $room] = $this->fixture();
        $create = ['name' => 'Canal sintético reservado', 'member_ids' => [$owner->id, $player->id], 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($player)->postJson(route('rooms.private-groups.store', $room), $create)->assertForbidden();
        $group = $this->actingAs($owner)->postJson(route('rooms.private-groups.store', $room), $create)->assertOk()->json('groupId');
        $this->postJson(route('rooms.private-groups.store', $room), $create)->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('private_chat_groups', 1);

        $send = route('rooms.private-groups.send', [$room, $group]);
        $history = route('rooms.private-groups.history', [$room, $group]);
        $message = ['message_type' => 'thought', 'body' => 'SONDAGEM-DE-SIGILO', 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($player)->postJson($send, $message)->assertOk()->assertJsonPath('replayed', false);
        $this->postJson($send, $message)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson($send, [...$message, 'body' => 'Outro texto'])->assertConflict();
        $this->actingAs($owner)->postJson($send, ['message_type' => 'roll', 'body' => '7+5', 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->getJson($history)->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.body', $message['body'])
            ->assertJsonPath('messages.0.message_type', 'thought')->assertJsonPath('messages.1.roll.total', 12);
        $this->actingAs($player)->getJson($history)->assertOk()->assertJsonCount(2, 'messages');

        $this->actingAs($observer)->getJson(route('rooms.private-groups.index', $room))->assertOk()->assertJsonCount(0, 'groups');
        $this->getJson($history)->assertNotFound();
        $this->postJson($send, $message)->assertNotFound();
        $this->actingAs($master)->getJson(route('rooms.private-groups.index', $room))->assertOk()->assertJsonPath('groups.0.can_read', false);
        $this->getJson($history)->assertNotFound();

        foreach ([$owner, $player, $observer, $master] as $user) {
            $response = $this->actingAs($user)->getJson(route('rooms.events', $room))->assertOk()
                ->assertDontSee($message['body'])->assertDontSee($create['name']);
            foreach ($response->json('events') as $event) {
                $this->assertSame('private-chat.changed', $event['type']);
                $this->assertSame('user', $event['stream']);
                $this->assertSame([], $event['payload']);
                $this->assertNull($event['entityId']);
            }
            if ($user->id === $observer->id) {
                $response->assertJsonCount(0, 'events');
            }
            $this->getJson(route('rooms.messages.history', $room))->assertOk()->assertJsonCount(0, 'messages');
        }
    }

    public function test_join_leave_revocation_and_reentry_apply_only_to_the_current_membership_window(): void
    {
        [$owner, $player, $observer, $master, $room] = $this->fixture();
        $group = $this->actingAs($owner)->postJson(route('rooms.private-groups.store', $room), [
            'name' => 'Janela reservada', 'member_ids' => [$owner->id, $player->id], 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk()->json('groupId');
        $update = route('rooms.private-groups.update', [$room, $group]);
        $send = route('rooms.private-groups.send', [$room, $group]);
        $history = route('rooms.private-groups.history', [$room, $group]);

        $message = ['message_type' => 'speech', 'body' => 'Primeira janela', 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($player)->postJson($send, $message)->assertOk();
        $updateData = ['name' => 'Janela reservada', 'member_ids' => [$owner->id, $observer->id], 'expected_revision' => 1, 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($owner)->patchJson($update, $updateData)->assertOk();
        $this->patchJson($update, [...$updateData, 'idempotency_key' => (string) Str::uuid()])->assertConflict();
        $this->actingAs($player)->getJson($history)->assertNotFound();
        $this->postJson($send, $message)->assertNotFound();
        $this->getJson(route('rooms.private-groups.index', $room))->assertOk()->assertJsonCount(0, 'groups');
        $this->actingAs($observer)->getJson($history)->assertOk()->assertJsonCount(0, 'messages');
        $this->postJson($send, [...$message, 'body' => 'Segunda janela', 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->getJson($history)->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Segunda janela');
        $leave = route('rooms.private-groups.leave', [$room, $group]);
        $leaveData = [
            'expected_revision' => 2, 'idempotency_key' => (string) Str::uuid(),
        ];
        $this->deleteJson($leave, $leaveData)->assertOk();
        $this->deleteJson($leave, $leaveData)->assertOk()->assertJsonPath('replayed', true);
        $this->deleteJson($leave, [...$leaveData, 'idempotency_key' => (string) Str::uuid()])->assertNotFound();
        $this->getJson($history)->assertNotFound();

        $this->actingAs($owner)->patchJson($update, [
            ...$updateData, 'member_ids' => [$owner->id, $player->id], 'expected_revision' => 3, 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->actingAs($player)->getJson($history)->assertOk()->assertJsonCount(0, 'messages');

        $room->memberships()->where('user_id', $player->id)->delete();
        $this->getJson($history)->assertForbidden();
        $room->memberships()->create(['user_id' => $player->id, 'role' => 'player']);
        $this->getJson($history)->assertNotFound();
    }

    public function test_attachment_links_check_current_membership_and_current_library_visibility(): void
    {
        [$owner, $player, $observer, $master, $room] = $this->fixture();
        Storage::fake('local');
        Storage::disk('local')->put('group-attachment.png', 'arquivo sintético');
        $asset = RoomAsset::query()->create([
            'room_id' => $room->id, 'uploaded_by' => $owner->id, 'kind' => 'token', 'name' => 'Anexo de grupo.png',
            'path' => 'group-attachment.png', 'mime_type' => 'image/png', 'size' => 18, 'width' => 1, 'height' => 1,
        ]);
        $group = $this->actingAs($owner)->postJson(route('rooms.private-groups.store', $room), [
            'name' => 'Anexos reservados', 'member_ids' => [$owner->id, $player->id], 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk()->json('groupId');
        $this->postJson(route('rooms.private-groups.send', [$room, $group]), [
            'message_type' => 'action', 'asset_ids' => [$asset->id], 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $history = route('rooms.private-groups.history', [$room, $group]);
        $url = $this->actingAs($player)->getJson($history)->assertOk()->json('messages.0.assets.0.url');
        $this->get($url)->assertOk()->assertDownload('Anexo de grupo.png');
        $this->actingAs($observer)->get($url)->assertNotFound();
        $asset->update(['is_master_only' => true]);
        $this->actingAs($player)->getJson($history)->assertOk()->assertJsonCount(0, 'messages.0.assets');
        $this->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk();
        $asset->update(['is_master_only' => false]);
        $this->patchJson(route('rooms.private-groups.update', [$room, $group]), [
            'name' => 'Anexos reservados', 'member_ids' => [$owner->id], 'expected_revision' => 1, 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->actingAs($player)->get($url)->assertNotFound();
    }
}
