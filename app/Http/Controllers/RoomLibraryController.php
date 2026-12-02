<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomDocument;
use App\Models\RoomMembership;
use App\Services\RoomLibraryReferences;
use App\Services\RoomSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RoomLibraryController extends Controller
{
    public function index(Request $request, Room $room, RoomLibraryReferences $references): JsonResponse
    {
        Gate::authorize('view', $room);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $manager = Gate::allows('manage', $room);
        $search = trim($data['q'] ?? '');
        $documents = $this->visibleDocuments($request, $room, $manager)
            ->when($search !== '', fn (Builder $query) => $query->whereRaw('strpos(lower(room_documents.title), lower(?)) > 0', [$search]))
            ->orderBy('title')->orderBy('id')->get();

        return response()->json([
            'folders' => $room->assetFolders()->when(! $manager, fn (Builder $q) => $q->where('is_master_only', false))
                ->orderBy('name')->get(['id', 'parent_id', 'name', 'is_master_only', 'private_scope', 'revision']),
            'documents' => $documents->map(fn (RoomDocument $document) => $this->documentData($document, $manager)),
            'references' => $references->list($room, $request->user(), $manager, $search),
            'can_manage' => $manager,
            'members' => $manager ? $room->memberships()->where('role', RoomMembership::ROLE_PLAYER)->with('user:id,name')->get()
                ->map(fn (RoomMembership $membership) => $membership->user->only(['id', 'name'])) : [],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, Room $room, int $document): JsonResponse
    {
        Gate::authorize('view', $room);
        $manager = Gate::allows('manage', $room);
        $entry = $this->visibleDocuments($request, $room, $manager)->addSelect('room_documents.body')->whereKey($document)->firstOrFail();

        return response()->json([...$this->documentData($entry, $manager), 'body' => $entry->body])
            ->header('Cache-Control', 'private, no-store');
    }

    public function command(Request $request, Room $room, RoomSyncService $sync, ?int $document = null): JsonResponse
    {
        Gate::authorize('manage', $room);
        $operation = match ($request->method()) {
            'POST' => 'create',
            'PATCH' => 'update',
            'PUT' => 'share',
            'DELETE' => 'delete',
        };
        $data = $request->validate([
            'title' => [$operation === 'create' ? 'required' : 'sometimes', 'string', 'max:120'],
            'body' => ['sometimes', 'nullable', 'string', 'max:30000'],
            'folder_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'private_scope' => ['sometimes', 'boolean'],
            'revision' => [Rule::requiredIf($document !== null), 'integer', 'min:1'],
            'user_ids' => [$operation === 'share' ? 'present' : 'sometimes', 'array', 'list', 'max:100'],
            'user_ids.*' => ['integer', 'min:1', 'distinct'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);

        return response()->json($sync->execute($room, $request->user(), 'library-document-'.$operation, $data['idempotency_key'], [
            ...$data, 'document_id' => $document,
        ], function (string $commandId) use ($request, $room, $sync, $document, $operation, $data) {
            Gate::authorize('manage', $room);
            $entry = $document === null
                ? new RoomDocument(['room_id' => $room->id, 'author_id' => $request->user()->id, 'body' => ''])
                : RoomDocument::query()->where('room_id', $room->id)->whereKey($document)->firstOrFail();
            if ($document !== null && $entry->revision !== (int) $data['revision']) {
                throw new ConflictHttpException('O documento foi alterado. Reabra a versão atual antes de salvar.');
            }
            if ($operation === 'delete') {
                $entry->delete();
            } else {
                if ($operation === 'share') {
                    $this->changeGrants($request, $room, $entry, $data['user_ids']);
                } else {
                    if (isset($data['folder_id'])) {
                        abort_unless($room->assetFolders()->whereKey($data['folder_id'])->exists(), 404);
                    }
                    $fields = array_intersect_key($data, array_flip(['title', 'body', 'folder_id', 'private_scope']));
                    if (array_key_exists('body', $fields)) {
                        $fields['body'] ??= '';
                    }
                    $entry->fill($fields);
                }
                if ($document !== null) {
                    $entry->revision++;
                }
                $entry->save();
            }
            $sync->record($room, 'room', 'library.changed', null, null, $commandId, $data['idempotency_key'], []);

            return ['document_id' => $entry->id, 'revision' => $entry->revision];
        }));
    }

    private function visibleDocuments(Request $request, Room $room, bool $manager): Builder
    {
        $query = RoomDocument::query()->leftJoin('room_asset_folders as folder', 'folder.id', '=', 'room_documents.folder_id')
            ->where('room_documents.room_id', $room->id)
            ->select([
                'room_documents.id', 'room_documents.folder_id', 'room_documents.title',
                'room_documents.private_scope', 'room_documents.author_id', 'room_documents.revision', 'room_documents.updated_at',
            ])
            ->selectRaw('room_documents.private_scope OR coalesce(folder.is_master_only, false) AS effective_private')
            ->selectRaw('coalesce(folder.is_master_only, false) AS folder_private')
            ->with('author:id,name');

        if ($manager) {
            return $query->with('recipients:id,user_id');
        }

        return $query->where(fn (Builder $documents) => $documents
            ->where(fn (Builder $public) => $public->where('room_documents.private_scope', false)
                ->where(fn (Builder $folders) => $folders->whereNull('folder.id')->orWhere('folder.is_master_only', false)))
            ->orWhereHas('recipients', fn (Builder $members) => $members
                ->where('room_memberships.room_id', $room->id)->where('room_memberships.user_id', $request->user()->id)));
    }

    private function documentData(RoomDocument $document, bool $manager): array
    {
        $data = [
            'id' => $document->id,
            'folder_id' => $manager || ! $document->folder_private ? $document->folder_id : null,
            'title' => $document->title,
            'author_id' => $document->author_id,
            'author_name' => $document->author?->name,
            'updated_at' => $document->updated_at->toIso8601String(),
            'revision' => $document->revision,
            'is_master_only' => $document->effective_private,
            'private_scope' => $document->private_scope,
            'shared' => ! $manager && $document->effective_private,
        ];
        if ($manager) {
            $data['shared_with'] = $document->recipients->pluck('user_id')->all();
        }

        return $data;
    }

    private function changeGrants(Request $request, Room $room, RoomDocument $document, array $userIds): void
    {
        $members = $room->memberships()->where('role', RoomMembership::ROLE_PLAYER)->whereIn('user_id', $userIds)->pluck('id');
        abort_if($members->count() !== count($userIds), 422, 'Selecione somente jogadores desta mesa.');
        $active = $document->grants()->whereNull('revoked_at')->whereNotNull('room_membership_id');
        $previous = (clone $active)->pluck('room_membership_id');
        $active->whereNotIn('room_membership_id', $members)->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id]);
        foreach ($members->diff($previous) as $memberId) {
            $document->grants()->create([
                'room_membership_id' => $memberId, 'granted_at' => now(), 'granted_by' => $request->user()->id,
            ]);
        }
    }
}
