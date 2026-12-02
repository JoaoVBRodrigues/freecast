<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomAssetFolder;
use App\Models\RoomMap;
use App\Models\RoomMapObject;
use App\Services\RoomSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class MapLibraryController extends Controller
{
    public function storeFolder(Request $request, Room $room): RedirectResponse
    {
        $this->authorizeRoom($request, $room, 'manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:room_asset_folders,id'],
            'is_master_only' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($room, $data) {
            $this->lockLibrary($room);
            $parent = isset($data['parent_id']) ? $room->assetFolders()->findOrFail($data['parent_id']) : null;
            $private = (bool) ($data['is_master_only'] ?? false);
            $room->assetFolders()->create([
                'parent_id' => $parent?->id,
                'name' => $data['name'],
                'private_scope' => $private,
                'is_master_only' => $private || $parent?->is_master_only,
            ]);
            $this->notifyLibrary($room);
        });

        return back();
    }

    public function updateFolder(Request $request, Room $room, RoomAssetFolder $folder): RedirectResponse
    {
        $this->authorizeRoom($request, $room, 'manage');
        $this->assertFolderBelongsToRoom($room, $folder);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_master_only' => ['sometimes', 'boolean'],
            'revision' => [Rule::requiredIf($request->hasAny(['parent_id', 'is_master_only'])), 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($room, $folder, $data) {
            $this->lockLibrary($room);
            $folders = $room->assetFolders()->orderBy('id')->get()->keyBy('id');
            $current = $folders->get($folder->id);
            abort_unless($current, 404);
            if (isset($data['revision']) && $current->revision !== (int) $data['revision']) {
                throw new ConflictHttpException('A pasta foi alterada. Atualize a biblioteca.');
            }
            $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $current->parent_id;
            abort_if($parentId !== null && ! $folders->has($parentId), 404);
            $visited = [$current->id => true];
            for ($ancestor = $folders->get($parentId); $ancestor; $ancestor = $folders->get($ancestor->parent_id)) {
                if (isset($visited[$ancestor->id])) {
                    throw ValidationException::withMessages(['parent_id' => 'Escolha uma pasta fora desta árvore.']);
                }
                $visited[$ancestor->id] = true;
            }
            $private = (bool) ($data['is_master_only'] ?? $current->private_scope ?? $current->is_master_only);
            $effective = $private || (bool) $folders->get($parentId)?->is_master_only;
            $updates = [$current->id => $effective];
            $children = $folders->groupBy('parent_id');
            $stack = [$current->id];
            while ($stack !== []) {
                $id = array_pop($stack);
                foreach ($children->get($id, []) as $child) {
                    abort_if(array_key_exists($child->id, $updates), 409, 'A hierarquia contém um ciclo.');
                    $updates[$child->id] = $updates[$id] || (bool) ($child->private_scope ?? $child->is_master_only);
                    $stack[] = $child->id;
                }
            }
            $changed = array_filter($updates, fn (bool $visibility, int $id) => $folders[$id]->is_master_only !== $visibility, ARRAY_FILTER_USE_BOTH);
            if ($room->assets()->whereIn('folder_id', array_keys($changed))->exists()) {
                throw ValidationException::withMessages(['parent_id' => 'A mudança alteraria a privacidade de imagens já vinculadas à biblioteca.']);
            }
            $current->update([
                'parent_id' => $parentId, 'name' => $data['name'], 'private_scope' => $private,
                'is_master_only' => $effective, 'revision' => $current->revision + 1,
            ]);
            foreach ($changed as $id => $visibility) {
                if ($id !== $current->id) {
                    $folders[$id]->update(['is_master_only' => $visibility, 'revision' => $folders[$id]->revision + 1]);
                }
            }
            $this->notifyLibrary($room);
        });

        return back();
    }

    public function destroyFolder(Request $request, Room $room, RoomAssetFolder $folder): RedirectResponse
    {
        $this->authorizeRoom($request, $room, 'manage');
        $this->assertFolderBelongsToRoom($room, $folder);

        DB::transaction(function () use ($room, $folder) {
            $this->lockLibrary($room);
            $current = $room->assetFolders()->findOrFail($folder->id);
            if ($current->children()->exists() || $current->assets()->exists() || $current->documents()->exists() || $current->libraryReferences()->exists()) {
                throw ValidationException::withMessages([
                    'folder' => 'Mova ou remova os itens desta pasta antes de excluí-la.',
                ]);
            }
            $current->delete();
            $this->notifyLibrary($room);
        });

        return back();
    }

    public function storeAsset(Request $request, Room $room): RedirectResponse
    {
        $this->authorizeRoom($request, $room, 'manage');
        $data = $request->validate([
            'file' => [
                'required',
                File::image()->max(20 * 1024)->dimensions(
                    Rule::dimensions()->minWidth(1)->minHeight(1)->maxWidth(8192)->maxHeight(8192),
                ),
                'mimes:jpg,jpeg,png,webp,gif',
            ],
            'name' => ['nullable', 'string', 'max:120'],
            'kind' => ['required', Rule::in([RoomAsset::KIND_BACKGROUND, RoomAsset::KIND_TOKEN])],
            'folder_id' => ['nullable', 'integer', 'exists:room_asset_folders,id'],
            'is_master_only' => ['sometimes', 'boolean'],
        ]);

        $file = $data['file'];
        $imageInfo = getimagesize($file->getRealPath());

        if ($imageInfo === false || ! isset($imageInfo[0], $imageInfo[1], $imageInfo['mime'])) {
            throw ValidationException::withMessages(['file' => 'Não foi possível ler as dimensões desta imagem.']);
        }

        $path = $file->store("rooms/{$room->id}/library", 'local');
        abort_if(! is_string($path) || $path === '', 500, 'Não foi possível salvar a imagem no disco privado.');

        try {
            $asset = DB::transaction(function () use ($room, $request, $data, $file, $imageInfo, $path) {
                $this->lockLibrary($room);
                $folder = isset($data['folder_id']) ? $room->assetFolders()->findOrFail($data['folder_id']) : null;
                return $room->assets()->create([
                'folder_id' => $folder?->id,
                'uploaded_by' => $request->user()->id,
                'kind' => $data['kind'],
                'name' => trim($data['name'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)),
                'path' => $path,
                'mime_type' => $imageInfo['mime'],
                'size' => $file->getSize(),
                'width' => $imageInfo[0],
                'height' => $imageInfo[1],
                'is_master_only' => (bool) ($folder?->is_master_only || $request->boolean('is_master_only')),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('uploaded_asset_id', $asset->id);
    }

    public function destroyAsset(Request $request, Room $room, RoomAsset $asset): RedirectResponse
    {
        $this->authorizeRoom($request, $room, 'manage');
        $this->assertAssetBelongsToRoom($room, $asset);

        if (
            RoomMap::query()->where('background_asset_id', $asset->id)->exists()
            || \App\Models\RoomCharacter::query()->where('portrait_asset_id', $asset->id)->exists()
            || RoomMapObject::query()->where('room_asset_id', $asset->id)->exists()
        ) {
            throw ValidationException::withMessages([
                'asset' => 'Esta imagem está sendo usada por um mapa ou personagem. Remova suas referências primeiro.',
            ]);
        }

        if (! Storage::disk('local')->delete($asset->path)) {
            abort(500, 'Não foi possível remover a imagem do disco privado.');
        }

        $asset->delete();

        return back();
    }

    public function showAsset(Request $request, Room $room, RoomAsset $asset): StreamedResponse
    {
        $this->authorizeRoom($request, $room, 'view');
        $this->assertAssetBelongsToRoom($room, $asset);
        $asset->loadMissing('folder');

        if ($asset->is_master_only || $asset->folder?->is_master_only) {
            Gate::authorize('manage', $room);
        }

        abort_unless(Storage::disk('local')->exists($asset->path), 404);

        return Storage::disk('local')->response($asset->path, $asset->name, [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function authorizeRoom(Request $request, Room $room, string $ability): void
    {
        Gate::authorize($ability, $room);
    }

    private function assertFolderBelongsToRoom(Room $room, RoomAssetFolder $folder): void
    {
        abort_unless($folder->room_id === $room->id, 404);
    }

    private function assertAssetBelongsToRoom(Room $room, RoomAsset $asset): void
    {
        abort_unless($asset->room_id === $room->id, 404);
    }

    private function lockLibrary(Room $room): void
    {
        Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
        Gate::authorize('manage', $room);
    }

    private function notifyLibrary(Room $room): void
    {
        $id = (string) Str::uuid();
        app(RoomSyncService::class)->record($room, 'room', 'library.changed', null, null, $id, $id, []);
    }
}
