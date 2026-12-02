<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomLibraryReference;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RoomLibraryReferences
{
    public function __construct(private readonly RoomCharacterData $characters) {}

    public function list(Room $room, User $user, bool $manager, string $search): Collection
    {
        return $this->query($room, $manager)->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn (RoomLibraryReference $reference) => $this->allowsSource($reference, $room, $user, $manager))
            ->map(fn (RoomLibraryReference $reference) => $this->data($reference, $room))
            ->filter(fn (array $item) => $search === '' || mb_stripos($item['title'], $search) !== false)
            ->values();
    }

    public function find(Room $room, User $user, bool $manager, int $id): RoomLibraryReference
    {
        $reference = $this->query($room, $manager)->findOrFail($id);
        abort_unless($this->allowsSource($reference, $room, $user, $manager), 404);

        return $reference;
    }

    private function query(Room $room, bool $manager): Builder
    {
        return RoomLibraryReference::query()->where('room_id', $room->id)
            ->where(fn (Builder $query) => $query->whereNull('folder_id')
                ->orWhereHas('folder', fn (Builder $folder) => $folder->where('room_id', $room->id)
                    ->when(! $manager, fn (Builder $folder) => $folder->where('is_master_only', false))))
            ->when(! $manager, fn (Builder $query) => $query->where('private_scope', false))
            ->with(['folder:id,is_master_only', 'author:id,name', 'map:id,room_id,title', 'character:id,room_id,name,is_npc,is_public,assigned_user_id'])
            ->when(! $manager, fn (Builder $query) => $query->with('character.linkedTokens'));
    }

    private function allowsSource(RoomLibraryReference $reference, Room $room, User $user, bool $manager): bool
    {
        if ($reference->map_id !== null) {
            return $reference->map?->room_id === $room->id;
        }

        $character = $reference->character;

        return $character?->room_id === $room->id && $this->characters->visible($room, $user, $character, $manager);
    }

    public function data(RoomLibraryReference $reference, Room $room): array
    {
        $title = $reference->map?->title ?? $reference->character->name;

        return [
            'id' => $reference->id,
            'kind' => $reference->map_id !== null ? 'map' : ($reference->character->is_npc ? 'npc' : 'character'),
            'folder_id' => $reference->folder_id,
            'title' => $reference->label ?? $title,
            'label' => $reference->label,
            'source_title' => $title,
            'private_scope' => $reference->private_scope,
            'is_master_only' => $reference->private_scope || (bool) $reference->folder?->is_master_only,
            'restricted_source' => $reference->character !== null && ! $reference->character->is_public,
            'sort_order' => $reference->sort_order,
            'revision' => $reference->revision,
            'author_name' => $reference->author?->name,
            'open_url' => route('library.references.open', [$room, $reference->id]),
        ];
    }
}
