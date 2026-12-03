<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomMembership;
use App\Services\ReverbConnectionTerminator;
use App\Services\RoomSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RoomAdministrationController extends Controller
{
    public function show(Request $request, Room $room): Response
    {
        Gate::authorize('administer', $room);

        return Inertia::render('Rooms/Settings', [
            'room' => $room->only('id', 'title', 'system', 'description', 'is_public', 'revision'),
            'members' => $this->members($room),
            'banned' => $room->bannedUsers()->orderBy('users.id')->get(['users.id', 'users.name'])
                ->map(fn ($user) => $user->only('id', 'name')),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function access(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        return response()->json([
            'can_manage' => Gate::allows('manage', $room),
            'members' => $this->members($room),
            'room' => $room->only('title', 'system', 'description'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Room $room, RoomSyncService $sync): JsonResponse
    {
        Gate::authorize('administer', $room);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'system' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:600'],
            'is_public' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            ...$this->commandRules(),
        ]);
        $password = $data['password'] ?? null;
        unset($data['password']);
        $input = [...$data, 'password_digest' => $password === null ? null : hash_hmac('sha256', $password, config('app.key'))];

        return response()->json($sync->execute($room, $request->user(), 'room-settings', $data['idempotency_key'], $input,
            function (string $commandId) use ($room, $data, $password, $sync) {
                $locked = $this->assertRevision($room, $data);
                $isPublic = (bool) $data['is_public'];
                if (! $isPublic && $password === null && ! $locked->password_hash) {
                    throw ValidationException::withMessages(['password' => 'Informe a senha de entrada da mesa privada.']);
                }
                $locked->update([
                    'title' => $data['title'], 'system' => $data['system'], 'description' => $data['description'] ?? '',
                    'is_public' => $isPublic, 'password_hash' => $isPublic ? null : ($password === null ? $locked->password_hash : Hash::make($password)),
                    'revision' => $locked->revision + 1,
                ]);
                $sync->record($locked, 'room', 'room.settings.changed', null, null, $commandId, $data['idempotency_key'], []);

                return ['revision' => $locked->revision];
            }));
    }

    public function participants(Request $request, Room $room, int $memberId, RoomSyncService $sync): JsonResponse
    {
        Gate::authorize('administer', $room);
        abort_if($room->owner_id === $memberId, 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(['role', 'remove', 'ban', 'unban'])],
            'role' => ['required_if:action,role', 'prohibited_unless:action,role', Rule::in([RoomMembership::ROLE_MASTER, RoomMembership::ROLE_PLAYER])],
            ...$this->commandRules(),
        ]);
        $result = $sync->execute($room, $request->user(), 'room-participants', $data['idempotency_key'], [...$data, 'target_user_id' => $memberId],
            function (string $commandId) use ($room, $memberId, $data, $sync, $request) {
                $locked = $this->assertRevision($room, $data);
                $action = $data['action'];
                $role = null;
                if ($action === 'unban') {
                    abort_unless($locked->bannedUsers()->detach($memberId), 404);
                } else {
                    $membership = $locked->memberships()->where('user_id', $memberId)->firstOrFail();
                    abort_if($membership->role === RoomMembership::ROLE_OWNER, 403);
                    if ($action === 'role') {
                        $role = $data['role'];
                        abort_if($membership->role === $role, 422, 'A pessoa já tem esse papel.');
                        $membership->update(['role' => $role, 'active_character_id' => null]);
                    } else {
                        if ($action === 'ban') {
                            $locked->bannedUsers()->attach($memberId, ['created_at' => now()]);
                        }
                        $membership->delete();
                    }
                }

                $locked->increment('revision');
                $key = $data['idempotency_key'];
                $sync->record($locked, 'user:'.$request->user()->id, 'room.members.audit', null, $locked->revision, $commandId, $key, [
                    'actor_user_id' => $request->user()->id, 'target_user_id' => $memberId, 'action' => $action, 'role' => $role,
                ]);
                $sync->record($locked, 'room', 'room.members.changed', null, null, $commandId, $key, []);
                if ($action !== 'unban') {
                    $sync->record($locked, 'user:'.$memberId, 'room.access.changed', null, null, $commandId, $key, []);
                }

                return ['revision' => $locked->revision];
            });
        if ($data['action'] !== 'unban') {
            $this->disconnect($memberId);
        }

        return response()->json($result);
    }

    public function removeLegacy(Request $request, Room $room, int $memberId, RoomSyncService $sync): RedirectResponse
    {
        $request->merge([
            'action' => 'remove',
            'role' => null,
            'expected_revision' => $request->input('expected_revision', $room->revision),
            'idempotency_key' => $request->input('idempotency_key', (string) Str::uuid()),
        ]);
        $this->participants($request, $room, $memberId, $sync);

        return back()->with('status', 'O acesso do participante foi revogado.');
    }

    private function disconnect(int $memberId): void
    {
        try {
            app(ReverbConnectionTerminator::class)->terminate($memberId);
        } catch (Throwable $error) {
            report($error);
            abort(503, 'A alteração foi registrada. Repita a operação para solicitar novamente o encerramento da conexão.');
        }
    }

    private function members(Room $room)
    {
        return $room->memberships()->with('user:id,name')->orderBy('id')->get()
            ->map(fn (RoomMembership $membership) => [
                'id' => $membership->user_id, 'name' => $membership->user->name, 'role' => $membership->role,
            ]);
    }

    private function commandRules(): array
    {
        return ['expected_revision' => ['required', 'integer', 'min:1'], 'idempotency_key' => ['required', 'uuid']];
    }

    private function assertRevision(Room $room, array $data): Room
    {
        $locked = $room->fresh();
        abort_unless($locked->revision === (int) $data['expected_revision'], 409, 'A mesa foi atualizada. Recarregue antes de editar.');

        return $locked;
    }
}
