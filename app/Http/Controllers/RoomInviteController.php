<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomInvite;
use App\Models\RoomMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RoomInviteController extends Controller
{
    public function index(Request $request, Room $room): Response
    {
        Gate::authorize('manage', $room);

        $invites = RoomInvite::query()
            ->where('room_id', $room->id)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get()
            ->map(fn (RoomInvite $invite) => $this->summary($invite));

        return Inertia::render('Rooms/Invites', [
            'room' => $room->only('id', 'title'),
            'invites' => $invites,
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        $token = bin2hex(random_bytes(32));
        $invite = RoomInvite::query()->create([
            'room_id' => $room->id,
            'created_by' => $request->user()->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
        ]);

        return response()->json([
            ...$this->summary($invite),
            'path' => route('rooms.invites.show', $token, absolute: false),
        ], 201)->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, Room $room, int $invite): Response
    {
        Gate::authorize('manage', $room);

        DB::transaction(function () use ($request, $room, $invite) {
            $link = RoomInvite::query()
                ->where('room_id', $room->id)
                ->lockForUpdate()
                ->findOrFail($invite);

            if ($link->isAvailable()) {
                $link->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id]);
            }
        });

        return response()->noContent();
    }

    public function show(Request $request, string $token): Response
    {
        $invite = RoomInvite::query()->where('token_hash', hash('sha256', $token))->firstOrFail();
        $userId = $request->user()->id;
        abort_if($invite->room->bannedUsers()->whereKey($userId)->exists(), 403);
        if ($this->wasAcceptedByMember($invite, $userId)) {
            return to_route('rooms.show', $invite->room_id)->header('Referrer-Policy', 'no-referrer');
        }

        abort_unless($invite->isAvailable(), 404);

        return Inertia::render('Rooms/AcceptInvite', [
            'title' => $invite->room->title,
            'expires_at' => $invite->expires_at->toIso8601String(),
        ])->toResponse($request)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $userId = $request->user()->id;
        $roomId = DB::transaction(function () use ($userId, $token) {
            $current = RoomInvite::query()->where('token_hash', hash('sha256', $token))->firstOrFail();
            $room = Room::query()->whereKey($current->room_id)->lockForUpdate()->firstOrFail();
            $invite = RoomInvite::query()->whereKey($current->id)->lockForUpdate()->firstOrFail();
            abort_if($room->bannedUsers()->whereKey($userId)->exists(), 403);

            if ($this->wasAcceptedByMember($invite, $userId)) {
                return $invite->room_id;
            }

            abort_unless($invite->isAvailable(), 404);

            $membership = $room->memberships()->firstOrCreate(
                ['user_id' => $userId],
                ['role' => RoomMembership::ROLE_PLAYER],
            );

            if ($membership->wasRecentlyCreated) {
                $invite->update(['used_at' => now(), 'used_by' => $userId]);
            }

            return $invite->room_id;
        }, 3);

        return to_route('rooms.show', $roomId)->header('Referrer-Policy', 'no-referrer');
    }

    private function wasAcceptedByMember(RoomInvite $invite, int $userId): bool
    {
        return $invite->used_by === $userId
            && $invite->room->memberships()->where('user_id', $userId)->exists();
    }

    private function summary(RoomInvite $invite): array
    {
        return ['id' => $invite->id, 'expires_at' => $invite->expires_at->toIso8601String()];
    }
}
