<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\RoomCharacterCondition;
use App\Models\RoomCharacterConcentration;
use App\Models\RoomCombat;
use App\Models\RoomMapObject;
use App\Models\User;
use App\Support\Dnd2024;
use Illuminate\Support\Facades\Gate;

/** Current authorization is evaluated on every snapshot; events contain no sheet data. */
class RoomCharacterData
{
    public function canEdit(Room $room, User $user, RoomCharacter $character): bool
    {
        return Gate::forUser($user)->allows('manage', $room) || ($character->assigned_user_id === $user->id && app(MapVisibility::class)->character($character));
    }

    public function visible(Room $room, User $user, RoomCharacter $character, ?bool $canManage = null): bool
    {
        $tokens = $canManage !== null && $character->relationLoaded('linkedTokens') ? $character->linkedTokens : null;

        return ($canManage ?? Gate::forUser($user)->allows('manage', $room))
            || (($character->is_public || $character->assigned_user_id === $user->id) && app(MapVisibility::class)->character($character, $tokens));
    }

    public function personaSnapshot(Room $room, User $user): array
    {
        $manager = Gate::forUser($user)->allows('manage', $room);
        $characters = RoomCharacter::query()->where('room_id', $room->id)
            ->when(! $manager, fn ($query) => $query->where('assigned_user_id', $user->id)->where('is_npc', false))
            ->when(! $manager, fn ($query) => $query->with('linkedTokens'))
            ->orderBy('id')->get()
            ->filter(fn (RoomCharacter $character) => $manager || app(MapVisibility::class)->character($character, $character->linkedTokens))
            ->map(fn (RoomCharacter $character) => [
                'id' => $character->id, 'name' => $character->name, 'is_npc' => $character->is_npc, 'can_edit' => true,
            ])->values();

        return ['characters' => $characters, 'active_persona_id' => $this->activePersonaId($room, $user, $characters->pluck('id')->all())];
    }

    private function activePersonaId(Room $room, User $user, array $allowedIds): ?int
    {
        $active = $room->memberships()->where('user_id', $user->id)->value('active_character_id');

        return $active !== null && in_array((int) $active, $allowedIds, true) ? (int) $active : null;
    }

    public function character(Room $room, User $user, RoomCharacter $character, bool $manager): array
    {
        $editable = $manager || $character->assigned_user_id === $user->id;
        $portrait = $character->portrait;
        $publicPortrait = $portrait && ! $portrait->is_master_only && ! $portrait->folder?->is_master_only;
        $data = [
            'id' => $character->id, 'name' => $character->name,
            'hp_current' => $character->hp_current, 'hp_max' => $character->hp_max,
            'revision' => $character->revision, 'can_edit' => $editable,
            'is_npc' => $character->is_npc,
            'portrait_url' => $portrait && ($editable || $publicPortrait)
                ? route('characters.portrait', [$room, $character]) : null,
        ];
        if ($editable) {
            $sheet = $character->sheet_data;
            if (($sheet['template'] ?? null) === Dnd2024::TEMPLATE) {
                $sheet['rules_2024'] = Dnd2024::normalize($sheet['rules_2024'] ?? []);
                $data['sheet_rules'] = Dnd2024::derive($sheet);
            }
            $data += [
                'notes' => $character->notes, 'attributes' => $character->attributes,
                'resources' => $character->resources, 'assigned_user_id' => $character->assigned_user_id,
                'sheet_data' => $sheet ?: (object) [],
                'portrait_asset_id' => $character->portrait_asset_id, 'is_public' => $character->is_public,
            ];
        }
        $conditions = $character->conditions
            ->filter(fn (RoomCharacterCondition $condition) => $condition->room_id === $room->id && ($manager || $condition->visibility === 'public'))
            ->values()
            ->map(fn (RoomCharacterCondition $condition) => [
                'id' => $condition->id, 'key' => $condition->key, 'name' => $condition->name,
                'kind' => $condition->kind, 'intensity' => $condition->intensity,
                'source' => $condition->source, 'started_round' => $condition->started_round,
                'duration_rounds' => $condition->duration_rounds, 'expires_round' => $condition->expires_round,
                'visibility' => $condition->visibility, 'effects' => $condition->effects,
                'revision' => $condition->revision,
            ]);
        $concentration = $character->concentration;
        $checks = $editable && $concentration?->status === 'active' ? $concentration->pendingChecks() : [];
        $showConcentrationSource = $editable || ! isset($concentration?->effects['spell_cast_id']);
        $data['conditions'] = $conditions;
        $data['concentration'] = $concentration && $concentration->room_id === $room->id && ($manager || $concentration->visibility === 'public')
            ? [
                'id' => $concentration->id, 'source_name' => $showConcentrationSource ? $concentration->source_name : 'Concentração',
                'spell_name' => $showConcentrationSource ? $concentration->spell_name : null, 'status' => $concentration->status,
                'started_round' => $concentration->started_round, 'visibility' => $concentration->visibility,
                'effects' => array_diff_key($concentration->effects ?? [], RoomCharacterConcentration::INTERNAL_EFFECT_KEYS),
                'pending_dc' => $checks[0]['dc'] ?? null,
                'pending_count' => count($checks),
                'revision' => $concentration->revision,
            ]
            : null;

        return $data;
    }

    public function snapshot(Room $room, User $user): array
    {
        $manager = Gate::forUser($user)->allows('manage', $room);
        $characters = RoomCharacter::query()->with(['portrait.folder', 'conditions', 'concentration'])
            ->when(! $manager, fn ($query) => $query->with('linkedTokens'))
            ->where('room_id', $room->id)->orderBy('id')->get()
            ->filter(fn ($character) => $this->visible($room, $user, $character, $manager));
        $personas = $characters->filter(fn (RoomCharacter $character) => $manager || (! $character->is_npc && $character->assigned_user_id === $user->id));
        $combat = RoomCombat::query()->where('room_id', $room->id)->first();
        $linkedTokens = RoomMapObject::query()->whereIn('id', array_filter(array_column($combat?->participants ?? [], 'token_id')))
            ->whereHas('map', fn ($query) => $query->where('room_id', $room->id))->with(['map', 'layer', 'asset.folder'])->get()->keyBy('id');
        $participants = collect($combat?->participants ?? [])->filter(fn ($p) => $characters->contains('id', $p['character_id']) && (Gate::forUser($user)->allows('manage', $room) || ! $p['token_id'] || ($linkedTokens->has($p['token_id']) && app(MapVisibility::class)->object($linkedTokens->get($p['token_id'])))))
            ->map(fn ($p) => [...$p, 'token_id' => Gate::forUser($user)->allows('manage', $room) && ($linkedTokens->get($p['token_id'])?->character_id === $p['character_id']) ? $p['token_id'] : null, 'name' => $characters->firstWhere('id', $p['character_id'])->name])->values();

        return [
            'characters' => $characters->map(fn ($character) => $this->character($room, $user, $character, $manager))->values(),
            'active_persona_id' => $this->activePersonaId($room, $user, $personas->pluck('id')->all()),
            'combat' => [
                'active' => $combat?->active ?? false, 'round' => $combat?->round ?? 0,
                'revision' => $combat?->revision ?? 1, 'participants' => $participants,
                'active_id' => $participants->contains('id', $combat?->active_id) ? $combat?->active_id : null,
            ],
        ];
    }

    public function token(Room $room, User $user, RoomMapObject $object, ?bool $manager = null): array
    {
        $character = $object->character;
        if (! $character || $character->room_id !== $room->id || ! $this->visible($room, $user, $character, $manager)) {
            return ['character_id' => null, 'character' => null];
        }
        $manager ??= Gate::forUser($user)->allows('manage', $room);

        $conditions = $character->conditions
            ->filter(fn (RoomCharacterCondition $condition) => $condition->room_id === $room->id && ($manager || $condition->visibility === 'public'))
            ->values()
            ->map(fn ($condition) => ['name' => $condition->name, 'intensity' => $condition->intensity]);
        $concentration = $character->concentration;
        $active = $concentration && $concentration->room_id === $room->id && $concentration->status === 'active'
            && ($manager || $concentration->visibility === 'public');
        $showConcentrationSource = $manager || $character->assigned_user_id === $user->id || ! isset($concentration?->effects['spell_cast_id']);

        return ['character_id' => $character->id, 'character' => [
            'name' => $character->name, 'hp_current' => $character->hp_current, 'hp_max' => $character->hp_max,
            'conditions' => $conditions, 'concentration' => $active ? ($showConcentrationSource ? $concentration->source_name : 'Concentração') : null,
        ], 'name' => $character->name];
    }
}
