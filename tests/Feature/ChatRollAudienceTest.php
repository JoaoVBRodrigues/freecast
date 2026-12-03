<?php

namespace Tests\Feature;

use App\Events\RoomStateChanged;
use App\Models\Room;
use App\Models\RoomCommandReceipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatRollAudienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_chat_roll_is_replayed_only_to_its_audience(): void
    {
        [$room, $master, $author, $recipient, $other] = $this->fixture();
        $rolls = [
            ['room', 101, null],
            ['self', 202, null],
            ['author_masters', 303, null],
            ['masters', 404, null],
            ['recipient', 505, $recipient->id],
        ];
        foreach ($rolls as [$audience, $total, $recipientId]) {
            $response = $this->actingAs($author)->postJson(route('rooms.messages.store', $room), $this->roll($audience, $total, $recipientId))->assertOk();
            if ($audience !== 'room') {
                $response->assertJsonPath('accepted', true)->assertJsonMissingPath('result')->assertJsonMissingPath('rollId');
            } else {
                $response->assertJsonPath('result.total', $total);
            }
        }

        foreach ([[$master, [101, 303, 404]], [$author, [101, 202, 303, 505]], [$recipient, [101, 505]], [$other, [101]]] as [$reader, $totals]) {
            $response = $this->actingAs($reader)->getJson(route('rooms.events', $room))->assertOk();
            $this->assertEqualsCanonicalizing($totals, array_column(array_column($response->json('events'), 'payload'), 'total'));
            foreach ($response->json('events') as $event) {
                $this->assertSame('dice.rolled', $event['type']);
                $this->assertArrayNotHasKey('roll_membership_id', $event['payload']);
            }
        }
        $this->assertDatabaseCount('dice_rolls', count($rolls));
        $this->actingAs($other)->getJson(route('rooms.messages.history', $room))->assertOk()->assertJsonCount(0, 'messages');
        foreach ($room->events()->get() as $event) {
            $live = (new RoomStateChanged($event->audience, $event->payload))->broadcastWith();
            if ($event->audience === 'room') {
                $this->assertSame(101, $live['payload']['total']);
            } else {
                $this->assertSame('dice.changed', $live['type']);
                $this->assertSame([], $live['payload']);
                $this->assertNull($live['entityId']);
            }
        }
    }

    public function test_retry_reuses_roll_and_new_membership_cannot_read_a_previous_roll(): void
    {
        [$room, , $author, $recipient] = $this->fixture();
        $body = $this->roll('recipient', 808, $recipient->id);
        $endpoint = route('rooms.messages.store', $room);
        $first = $this->actingAs($author)->postJson($endpoint, $body)->assertOk()->assertJsonPath('replayed', false)->json();
        $receipt = RoomCommandReceipt::query()->where('command_id', $first['commandId'])->firstOrFail();
        $receipt->update(['response' => [...$receipt->response, 'result' => ['total' => 808]]]);
        $this->postJson($endpoint, $body)->assertOk()->assertJsonPath('replayed', true)->assertJsonPath('commandId', $first['commandId'])->assertJsonMissingPath('result');
        $this->postJson($endpoint, [...$this->roll('room', 808), 'idempotency_key' => $body['idempotency_key']])->assertConflict();
        $this->assertDatabaseCount('dice_rolls', 1);
        $this->assertDatabaseCount('room_events', 2);

        $events = route('rooms.events', $room);
        $this->actingAs($recipient)->getJson($events)->assertOk()->assertJsonPath('events.0.payload.total', 808);
        $room->memberships()->where('user_id', $recipient->id)->delete();
        $this->getJson($events)->assertForbidden();
        $room->memberships()->create(['user_id' => $recipient->id, 'role' => 'player']);
        $this->getJson($events)->assertOk()->assertJsonCount(0, 'events')->assertJsonPath('cursor.user', 1);
    }

    public function test_audience_requires_a_roll_and_recipient_membership(): void
    {
        [$room, , $author] = $this->fixture();
        $outsider = User::factory()->create();
        $endpoint = route('rooms.messages.store', $room);
        $this->actingAs($author)->postJson($endpoint, [...$this->roll('self', 202), 'body' => 'Fala comum'])
            ->assertUnprocessable()->assertJsonValidationErrors('roll_audience');
        $this->postJson($endpoint, $this->roll('recipient', 202, $outsider->id))
            ->assertUnprocessable()->assertJsonValidationErrors('roll_recipient_user_id');
        $this->postJson($endpoint, $this->roll('recipient', 202, $author->id))
            ->assertUnprocessable()->assertJsonValidationErrors('roll_recipient_user_id');
        $this->postJson($endpoint, $this->roll('recipient', 202))
            ->assertUnprocessable()->assertJsonValidationErrors('roll_recipient_user_id');
        $this->assertDatabaseCount('dice_rolls', 0);
    }

    private function roll(string $audience, int $total, ?int $recipient = null): array
    {
        return [
            'body' => '/r '.$total,
            'roll_audience' => $audience,
            ...($recipient === null ? [] : ['roll_recipient_user_id' => $recipient]),
            'idempotency_key' => (string) Str::uuid(),
        ];
    }

    private function fixture(): array
    {
        [$master, $author, $recipient, $other] = User::factory()->count(4)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Rolagens por audiência', 'system' => 'D&D', 'is_public' => true]);
        foreach ([$master, $author, $recipient, $other] as $member) {
            $room->memberships()->create(['user_id' => $member->id, 'role' => $member->is($master) ? 'owner' : 'player']);
        }

        return [$room, $master, $author, $recipient, $other];
    }
}
