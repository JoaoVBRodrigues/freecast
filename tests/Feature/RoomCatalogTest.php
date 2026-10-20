<?php

namespace Tests\Feature;

use App\Models\{Room, RoomFavorite, RoomMembership, RoomVisit, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoomCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function room(User $owner, string $title, bool $public = false): Room
    {
        $room = Room::create(['owner_id' => $owner->id, 'title' => $title, 'system' => 'Sistema', 'is_public' => $public]);
        $room->memberships()->create(['user_id' => $owner->id, 'role' => RoomMembership::ROLE_OWNER]);

        return $room;
    }

    public function test_sections_enforce_ownership_membership_and_public_privacy_on_the_server(): void
    {
        [$a, $b] = User::factory()->count(2)->create()->all();
        $mine = $this->room($a, 'Minha privada');
        $friend = $this->room($b, 'Amiga privada');
        $hidden = $this->room($b, 'Outra privada');
        $public = $this->room($b, 'Publica', true);
        $friend->memberships()->create(['user_id' => $a->id, 'role' => RoomMembership::ROLE_PLAYER]);
        // Stale personal references must not grant discovery after access is lost.
        foreach ([$mine, $friend, $hidden, $public] as $room) {
            RoomFavorite::create(['room_id' => $room->id, 'user_id' => $a->id]);
            RoomVisit::create(['room_id' => $room->id, 'user_id' => $a->id, 'seen_at' => now()]);
        }

        foreach (['online' => [$public->id], 'minhas' => [$mine->id], 'participo' => [$friend->id],
            'favoritas' => [$public->id, $friend->id, $mine->id], 'recentes' => [$public->id, $friend->id, $mine->id]] as $section => $ids) {
            $this->actingAs($a)->get(route('rooms.index', ['section' => $section, 'owner_id' => $b->id]))
                ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Rooms/Index')
                    ->where('rooms', fn ($rooms) => array_column($rooms->toArray(), 'id') === $ids)
                    ->where('pagination.total', count($ids))
                    ->where('counts', ['online' => 1, 'recentes' => 3, 'favoritas' => 3, 'minhas' => 1, 'participo' => 1]));
        }
        $this->actingAs($b)->get(route('rooms.index', ['section' => 'minhas', 'owner_id' => $a->id]))
            ->assertInertia(fn (Assert $page) => $page->has('rooms', 3)->where('counts.participo', 0));
        $this->actingAs($a)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('recent', 3)->has('favorites', 3)->where('owned.0.id', $mine->id)
            ->where('counts.minhas', 1));
    }

    public function test_search_pagination_counts_and_recent_order_are_server_side(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 14; $i++) {
            $this->room($user, 'Agulha '.$i, true);
        }
        $lastVisited = $this->room($user, 'Outro título', true);
        $olderId = Room::where('title', 'Agulha 0')->firstOrFail();
        RoomVisit::create(['user_id' => $user->id, 'room_id' => $lastVisited->id, 'seen_at' => now()->subDay()]);
        RoomVisit::create(['user_id' => $user->id, 'room_id' => $olderId->id, 'seen_at' => now()]);
        $this->actingAs($user)->get(route('rooms.index', ['section' => 'minhas', 'q' => 'aGuLhA', 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->has('rooms', 2)->where('pagination.total', 14)
                ->where('pagination.current_page', 2)->where('pagination.last_page', 2)
                ->where('counts.minhas', 14)->where('filters.q', 'aGuLhA'));
        $this->get(route('rooms.index', ['section' => 'recentes']))->assertInertia(fn (Assert $page) => $page
            ->has('rooms', 2)->where('rooms.0.id', $olderId->id)->where('rooms.1.id', $lastVisited->id));
        $this->get(route('rooms.index', ['q' => '%']))->assertInertia(fn (Assert $page) => $page
            ->has('rooms', 0)->where('pagination.total', 0)->where('counts.online', 0));
        $this->getJson(route('rooms.index', ['section' => 'invalid']))->assertUnprocessable();
        $this->getJson(route('rooms.index', ['page' => 0]))->assertUnprocessable();
    }

    public function test_owner_alone_has_one_persisted_member_and_no_invented_participants_or_messages(): void
    {
        $owner = User::factory()->create(['name' => 'Mestre sintético']);
        $room = $this->room($owner, 'Mesa vazia');
        $this->actingAs($owner)->get(route('rooms.show', $room))->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)->where('members.0.id', $owner->id)->where('members.0.name', $owner->name)
            ->where('members.0.role', 'owner')->has('messages', 0));
        $this->get(route('rooms.index', ['section' => 'minhas']))->assertInertia(fn (Assert $page) => $page
            ->where('rooms.0.member_count', 1)->where('counts.minhas', 1));
    }
}
