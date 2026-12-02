<?php

namespace App\Http\Controllers;

use App\Models\PrivateChatGroup;
use App\Models\PrivateChatGroupMessage;
use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomCharacter;
use App\Models\RoomMembership;
use App\Services\DiceExpression;
use App\Services\RoomCharacterData;
use App\Services\RoomSyncService;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateChatGroupController extends Controller
{
    private const KEY_RULES = ['required', 'string', 'min:16', 'max:128'];

    public function __construct(private RoomSyncService $sync) {}

    public function index(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('view', $room);
        $userId = $request->user()->id;
        $canManage = Gate::allows('manage', $room);
        $groups = PrivateChatGroup::query()
            ->where('room_id', $room->id)
            ->when(
                $canManage,
                fn ($query) => $query->with('members'),
                fn ($query) => $query->whereHas('members', fn ($query) => $query->where('user_id', $userId)),
            )
            ->orderBy('name')->orderBy('id')
            ->get()->map(fn (PrivateChatGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'revision' => $group->revision,
                'can_read' => ! $canManage || $group->members->contains('user_id', $userId),
                'member_ids' => $canManage ? $group->members->pluck('user_id')->values()->all() : [],
            ]);

        return $this->privateJson(['groups' => $groups]);
    }

    public function store(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);
        $data = $request->validate($this->groupRules());

        return $this->command($request, $room, 'create', $data, function (string $commandId) use ($room, $data) {
            $members = $this->selectMembers($room, $data['member_ids']);
            $group = new PrivateChatGroup(['name' => $data['name']]);
            $group->room_id = $room->id;
            $group->save();
            $group->members()->attach($members->modelKeys());
            $this->invalidate($room, [...$members->pluck('user_id'), ...$this->managerIds($room)], $commandId);

            return ['groupId' => $group->id];
        }, manage: true);
    }

    public function update(Request $request, Room $room, int $group): JsonResponse
    {
        Gate::authorize('manage', $room);
        $data = $request->validate([...$this->groupRules(), 'expected_revision' => ['required', 'integer', 'min:1']]);
        $data['group_id'] = $group;

        return $this->command($request, $room, 'update', $data, function (string $commandId) use ($room, $group, $data) {
            $group = $this->group($room, $group);
            $this->checkRevision($group, (int) $data['expected_revision']);
            $oldMembers = $group->members()->get();
            $newMembers = $this->selectMembers($room, $data['member_ids']);
            $added = $newMembers->diff($oldMembers);
            if ($added->isNotEmpty()) {
                $group->members()->attach($added->modelKeys(), ['joined_after_id' => $group->messages()->max('id') ?? 0]);
            }
            $group->members()->detach($oldMembers->diff($newMembers)->modelKeys());
            $group->name = $data['name'];
            $group->revision++;
            $group->save();
            $users = [...$oldMembers->pluck('user_id'), ...$newMembers->pluck('user_id'), ...$this->managerIds($room)];
            $this->invalidate($room, $users, $commandId);

            return ['groupId' => $group->id];
        }, manage: true, groupId: $group);
    }

    public function leave(Request $request, Room $room, int $group): JsonResponse
    {
        Gate::authorize('view', $room);
        $data = $request->validate(['idempotency_key' => self::KEY_RULES, 'expected_revision' => ['required', 'integer', 'min:1']]);
        $data['group_id'] = $group;

        return $this->command($request, $room, 'leave', $data, function (string $commandId) use ($request, $room, $group, $data) {
            $group = $this->group($room, $group);
            $memberId = $group->members()->where('user_id', $request->user()->id)->value('room_memberships.id');
            abort_unless($memberId, 404);
            $this->checkRevision($group, (int) $data['expected_revision']);
            $group->members()->detach($memberId);
            $group->increment('revision');
            $this->invalidate($room, [...$group->members()->pluck('user_id'), $request->user()->id, ...$this->managerIds($room)], $commandId);

            return [];
        }, groupId: $group);
    }

    public function history(Request $request, Room $room, int $group): JsonResponse
    {
        Gate::authorize('view', $room);
        $data = $request->validate(['before' => ['sometimes', 'integer', 'min:1']]);

        return DB::transaction(function () use ($request, $room, $group, $data) {
            $group = $this->group($room, $group, lock: true);
            $watermark = $this->watermark($group, $request->user()->id);
            $messages = $group->messages()->where('id', '>', $watermark)
                ->when(isset($data['before']), fn ($query) => $query->where('id', '<', $data['before']))
                ->latest('id')->limit(51)->get();
            $page = $messages->take(50);
            $assets = $this->visibleAssets($room, $page->flatMap(fn ($message) => $message->asset_ids ?? [])->unique()->all())->keyBy('id');

            return $this->privateJson([
                'before' => $messages->count() > 50 ? $page->last()->id : null,
                'messages' => $page->reverse()->values()->map(fn (PrivateChatGroupMessage $message) => [
                    'id' => $message->id,
                    'author' => $message->author,
                    'persona_name' => $message->persona_name,
                    'body' => $message->body,
                    'message_type' => $message->message_type,
                    'roll' => $message->roll,
                    'created_at' => $message->created_at->toIso8601String(),
                    'assets' => collect($message->asset_ids ?? [])->map(fn ($id) => $assets->get($id))->filter()->values()
                        ->map(fn (RoomAsset $asset) => [
                            'id' => $asset->id,
                            'name' => $asset->name,
                            'url' => route('rooms.private-groups.asset', [$room, $group, $message, $asset]),
                        ]),
                ]),
            ]);
        });
    }

    public function send(Request $request, Room $room, int $group, DiceExpression $dice, RoomCharacterData $characters): JsonResponse
    {
        Gate::authorize('view', $room);
        $data = $request->validate([
            'body' => ['required_without:asset_ids', 'nullable', 'string', 'max:2000'],
            'message_type' => ['required', Rule::in(['speech', 'narration', 'action', 'thought', 'roll'])],
            'persona_character_id' => ['nullable', 'integer'],
            'asset_ids' => ['sometimes', 'array', 'max:4'],
            'asset_ids.*' => ['integer', 'distinct'],
            'idempotency_key' => self::KEY_RULES,
        ]);
        $data['group_id'] = $group;

        return $this->command($request, $room, 'send', $data, function (string $commandId) use ($request, $room, $group, $data, $dice, $characters) {
            $group = $this->group($room, $group);
            $assets = $this->visibleAssets($room, $data['asset_ids'] ?? []);
            abort_unless($assets->count() === count($data['asset_ids'] ?? []), 403);
            $persona = null;
            if (isset($data['persona_character_id'])) {
                $persona = RoomCharacter::query()->where('room_id', $room->id)->findOrFail($data['persona_character_id']);
                abort_unless($characters->canEdit($room, $request->user(), $persona), 403);
                abort_if($persona->is_npc && ! Gate::allows('manage', $room), 403);
            }
            $body = $data['body'] ?? '';
            $roll = $data['message_type'] === 'roll' ? $dice->roll($body) : null;
            $group->messages()->create([
                'author' => $request->user()->name,
                'persona_name' => $persona?->name,
                'message_type' => $data['message_type'],
                'body' => $roll ? '' : $body,
                'roll' => $roll,
                'asset_ids' => $assets->modelKeys(),
            ]);
            $this->invalidate($room, $group->members()->pluck('user_id')->all(), $commandId);

            return [];
        }, groupId: $group);
    }

    public function asset(Request $request, Room $room, int $group, int $message, int $asset): StreamedResponse
    {
        Gate::authorize('view', $room);

        return DB::transaction(function () use ($request, $room, $group, $message, $asset) {
            $group = $this->group($room, $group, lock: true);
            $watermark = $this->watermark($group, $request->user()->id);
            $message = $group->messages()->where('id', '>', $watermark)->findOrFail($message);
            abort_unless(in_array($asset, $message->asset_ids ?? [], true), 404);
            $attachment = $this->visibleAssets($room, [$asset])->first();
            abort_unless($attachment && Storage::disk('local')->exists($attachment->path), 404);

            return Storage::disk('local')->response($attachment->path, $attachment->name, [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ], 'attachment');
        });
    }

    private function command(Request $request, Room $room, string $operation, array $data, Closure $handler, bool $manage = false, ?int $groupId = null): JsonResponse
    {
        return DB::transaction(function () use ($request, $room, $operation, $data, $handler, $manage, $groupId) {
            Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            $group = $groupId === null ? null : PrivateChatGroup::query()
                ->where('room_id', $room->id)->lockForUpdate()->findOrFail($groupId);
            $membership = $room->memberships()->where('user_id', $request->user()->id)->sharedLock()->first();
            abort_unless($membership, 403);
            if ($manage) {
                Gate::authorize('manage', $room);
            } elseif ($group && $operation !== 'leave') {
                $this->watermark($group, $request->user()->id);
            }

            return $this->privateJson($this->sync->execute($room, $request->user(), 'private-chat-'.$operation, $data['idempotency_key'], $data, $handler));
        }, 3);
    }

    private function groupRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'member_ids' => ['present', 'array', 'max:50'],
            'member_ids.*' => ['integer', 'distinct'],
            'idempotency_key' => self::KEY_RULES,
        ];
    }

    private function group(Room $room, int $id, bool $lock = false): PrivateChatGroup
    {
        return PrivateChatGroup::query()->where('room_id', $room->id)
            ->when($lock, fn ($query) => $query->sharedLock())->findOrFail($id);
    }

    private function watermark(PrivateChatGroup $group, int $userId): int
    {
        $membership = $group->members()->where('user_id', $userId)->sharedLock()->first();
        abort_unless($membership, 404);

        return (int) $membership->pivot->joined_after_id;
    }

    private function selectMembers(Room $room, array $users): Collection
    {
        $members = $room->memberships()->whereIn('user_id', $users)->sharedLock()->get();
        if ($members->count() !== count($users)) {
            throw ValidationException::withMessages(['member_ids' => 'Selecione apenas participantes atuais da mesa.']);
        }

        return $members;
    }

    private function checkRevision(PrivateChatGroup $group, int $revision): void
    {
        abort_unless($group->revision === $revision, 409, 'O grupo mudou. Confira os participantes e tente novamente.');
    }

    private function visibleAssets(Room $room, array $ids): Collection
    {
        $canManage = Gate::allows('manage', $room);

        return RoomAsset::query()->where('room_id', $room->id)->whereIn('id', $ids)->with('folder')->get()
            ->filter(fn (RoomAsset $asset) => $canManage || (! $asset->is_master_only && ! $asset->folder?->is_master_only));
    }

    private function managerIds(Room $room): array
    {
        return $room->memberships()->whereIn('role', [RoomMembership::ROLE_OWNER, RoomMembership::ROLE_MASTER])->pluck('user_id')->all();
    }

    private function invalidate(Room $room, array $users, string $commandId): void
    {
        // Replayed and live events contain no group or message data. Readers fetch a fresh authorized projection.
        foreach (array_unique($users) as $userId) {
            $this->sync->record($room, 'user:'.$userId, 'private-chat.changed', null, null, $commandId, $commandId, []);
        }
    }

    private function privateJson(array $data): JsonResponse
    {
        return response()->json($data, headers: ['Cache-Control' => 'private, no-store']);
    }
}
