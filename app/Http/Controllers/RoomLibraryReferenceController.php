<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\RoomLibraryReference;
use App\Services\RoomCharacterData;
use App\Services\RoomLibraryReferences;
use App\Services\RoomSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RoomLibraryReferenceController extends Controller
{
    public function sources(Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        return response()->json([
            'maps' => $room->maps()->orderBy('title')->orderBy('id')->get(['id', 'title']),
            'characters' => RoomCharacter::query()->where('room_id', $room->id)->orderBy('name')->orderBy('id')->get(['id', 'name', 'is_npc']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, Room $room, int $reference, RoomLibraryReferences $library, RoomCharacterData $characters): JsonResponse
    {
        Gate::authorize('view', $room);
        $manager = Gate::allows('manage', $room);
        $entry = $library->find($room, $request->user(), $manager, $reference);
        $result = ['reference' => $library->data($entry, $room)];
        if ($entry->character_id !== null) {
            $sheet = RoomCharacter::query()->where('room_id', $room->id)
                ->with(['portrait.folder', 'conditions', 'concentration', 'linkedTokens'])->findOrFail($entry->character_id);
            abort_unless($characters->visible($room, $request->user(), $sheet, $manager), 404);
            $result['character'] = $characters->character($room, $request->user(), $sheet, $manager);
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, Room $room, int $reference, RoomLibraryReferences $library): RedirectResponse
    {
        Gate::authorize('view', $room);
        $entry = $library->find($room, $request->user(), Gate::allows('manage', $room), $reference);

        return $entry->map_id !== null
            ? to_route('maps.show', [$room, $entry->map_id])
            : to_route('maps.index', [$room, 'referencia' => $entry->id]);
    }

    public function command(Request $request, Room $room, RoomSyncService $sync, ?int $reference = null): JsonResponse
    {
        Gate::authorize('manage', $room);
        $operation = match ($request->method()) {
            'POST' => 'create',
            'PATCH' => 'update',
            'DELETE' => 'delete',
        };
        $creating = $operation === 'create';
        $data = $request->validate([
            'kind' => [$creating ? 'required' : 'prohibited', Rule::in(['map', 'character'])],
            'target_id' => [$creating ? 'required' : 'prohibited', 'integer', 'min:1'],
            'folder_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'private_scope' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,999999'],
            'revision' => [Rule::requiredIf(! $creating), 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);

        return response()->json($sync->execute($room, $request->user(), 'library-reference-'.$operation, $data['idempotency_key'], [
            ...$data, 'reference_id' => $reference,
        ], function (string $commandId) use ($request, $room, $sync, $reference, $data, $creating, $operation) {
            Gate::authorize('manage', $room);
            $entry = $creating
                ? $this->newReference($request, $room, $data)
                : RoomLibraryReference::query()->where('room_id', $room->id)->findOrFail($reference);
            if (! $creating && $entry->revision !== (int) $data['revision']) {
                throw new ConflictHttpException('A referência foi alterada. Abra a versão atual da biblioteca.');
            }
            if ($operation === 'delete') {
                $entry->delete();
            } else {
                if (isset($data['folder_id'])) {
                    $room->assetFolders()->findOrFail($data['folder_id']);
                }
                $entry->fill(array_intersect_key($data, array_flip(['folder_id', 'label', 'private_scope', 'sort_order'])));
                if (! $creating) {
                    $entry->revision++;
                }
                $entry->save();
            }
            $sync->record($room, 'room', 'library.changed', null, null, $commandId, $data['idempotency_key'], []);

            return ['reference_id' => $entry->id, 'revision' => $entry->revision];
        }));
    }

    private function newReference(Request $request, Room $room, array $data): RoomLibraryReference
    {
        $isMap = $data['kind'] === 'map';
        $target = $isMap
            ? $room->maps()->findOrFail($data['target_id'])
            : RoomCharacter::query()->where('room_id', $room->id)->findOrFail($data['target_id']);
        $column = $isMap ? 'map_id' : 'character_id';
        if (RoomLibraryReference::query()->where('room_id', $room->id)->where($column, $target->id)->exists()) {
            throw ValidationException::withMessages(['target_id' => 'Este item já está organizado na biblioteca.']);
        }

        return new RoomLibraryReference(['room_id' => $room->id, $column => $target->id, 'author_id' => $request->user()->id]);
    }
}
