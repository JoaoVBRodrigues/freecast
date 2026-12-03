<?php

namespace App\Http\Controllers;

use App\Models\{DiceRoll, Room, RoomAsset, RoomCharacter, RoomCombat, RoomMapObject, RoomMembership, User};
use App\Services\{CharacterConditionActions, DiceExpression, Dnd2024Actions, RoomCharacterData, RoomSyncService};
use App\Support\CharacterSheet;
use App\Support\Dnd2024;
use App\Support\Dnd2024Weapons;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\{Gate, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CharacterController extends Controller
{
    public function index(Request $request, Room $room, RoomCharacterData $data): JsonResponse
    {
        Gate::authorize('view', $room);

        return response()->json($data->snapshot($room, $request->user()))->header('Cache-Control', 'private, no-store');
    }

    public function portrait(Request $request, Room $room, RoomCharacter $character, RoomCharacterData $data)
    {
        Gate::authorize('view', $room);
        abort_unless($character->room_id === $room->id && $data->visible($room, $request->user(), $character), 404);
        $asset = $character->portrait;
        abort_unless($asset && $asset->room_id === $room->id, 404);
        abort_unless($data->canEdit($room, $request->user(), $character) || (! $asset->is_master_only && ! $asset->folder?->is_master_only), 403);

        return Storage::disk('local')->response($asset->path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function command(Request $request, Room $room, RoomSyncService $sync, RoomCharacterData $projection, Dnd2024Actions $actions, CharacterConditionActions $conditionActions): JsonResponse
    {
        Gate::authorize('view', $room);
        $input = $request->validate([
            'action' => ['required', Rule::in(['create', 'update', 'delete', 'link', 'roll', 'set-active-persona', ...Dnd2024Actions::HEALTH, ...Dnd2024Actions::RECOVERY, ...CharacterConditionActions::CONDITION_ACTIONS])],
            'character_id' => ['required_unless:action,create', 'integer'],
            'expected_revision' => ['required_unless:action,create', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
            'name' => ['required_if:action,create', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'attributes' => ['sometimes', 'array', 'max:40'],
            'attributes.*' => ['array:name,value'],
            'attributes.*.name' => ['required', 'string', 'max:60'],
            'attributes.*.value' => ['required', 'string', 'max:200'],
            'resources' => ['sometimes', 'array', 'list', 'max:20'],
            'resources.*' => ['array:name,current,max,color,description,roll,rest,reset,reset_value'],
            'resources.*.name' => ['required', 'string', 'max:60'],
            'resources.*.current' => ['required', 'integer', 'between:0,1000000'],
            'resources.*.max' => ['required', 'integer', 'between:0,1000000'],
            'resources.*.color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'resources.*.description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'resources.*.roll' => ['sometimes', 'nullable', 'string', 'max:120'],
            'resources.*.rest' => ['sometimes', Rule::in(['none', 'short', 'long'])],
            'resources.*.reset' => ['sometimes', Rule::in(['none', 'full', 'half_up', 'half_down', 'fixed'])],
            'resources.*.reset_value' => ['required_if:resources.*.reset,fixed', 'integer', 'between:0,1000000'],
            'hp_current' => ['sometimes', 'integer', 'between:0,1000000'],
            'hp_max' => ['sometimes', 'integer', 'between:0,1000000'],
            'assigned_user_id' => ['sometimes', 'nullable', 'integer'],
            'portrait_asset_id' => ['sometimes', 'nullable', 'integer'],
            'is_public' => ['sometimes', 'boolean'],
            'is_npc' => ['sometimes', 'boolean'],
            'token_id' => ['required_if:action,link', 'integer'],
            'token_revision' => ['required_if:action,link', 'integer', 'min:1'],
            'unlink' => ['sometimes', 'boolean'],
            'check_kind' => ['required_if:action,roll', Rule::in(['ability', 'skill', 'save', 'initiative', 'spell-attack', 'weapon-attack', 'weapon-damage', 'weapon-critical', 'weapon-extra'])],
            'check_key' => ['sometimes', 'nullable', 'string', 'max:40'],
            'item_index' => [Rule::requiredIf(fn () => $request->input('action') === 'roll' && is_string($request->input('check_kind')) && str_starts_with($request->input('check_kind'), 'weapon-')), 'integer', 'between:0,39'],
            'weapon_use' => ['sometimes', Rule::in(['normal', 'versatile', 'thrown'])],
            'roll_mode' => ['sometimes', Rule::in(['normal', 'advantage', 'disadvantage'])],
            'manual_adjustment' => ['sometimes', 'integer', 'between:-100,100'],
            'amount' => [Rule::requiredIf(fn () => in_array($request->input('action'), ['heal', 'temporary-hp'], true) || ($request->input('action') === 'damage' && ! $request->has('damage_parts'))), 'integer', 'between:1,1000000'],
            'damage_type' => ['sometimes', 'nullable', Rule::in(array_keys(Dnd2024::DAMAGE_TYPES))],
            'damage_roll_id' => ['required_if:action,apply-roll-damage', 'integer', 'min:1'],
            'spell_cast_id' => ['required_if:action,apply-spell-effect', 'uuid'],
            'damage_parts' => ['sometimes', 'prohibited_unless:action,damage', 'array', 'list', 'min:1', 'max:10'],
            'damage_parts.*' => ['array:amount,type'],
            'damage_parts.*.amount' => ['required', 'integer', 'between:1,1000000'],
            'damage_parts.*.type' => ['nullable', Rule::in(array_keys(Dnd2024::DAMAGE_TYPES))],
            'hit_die_indices' => ['sometimes', 'array', 'list', 'max:20'],
            'hit_die_indices.*' => ['integer', 'between:0,19'],
            'resource_index' => ['required_if:action,spend-resource', 'integer', 'between:0,19'],
            'resource_cost' => ['sometimes', 'integer', 'between:1,1000000'],
            'spell_index' => ['required_if:action,cast-spell', 'integer', 'between:0,199'],
            'slot_level' => ['sometimes', 'nullable', 'integer', 'between:1,9'],
            'ritual' => ['sometimes', 'prohibited_unless:action,cast-spell', 'boolean'],
            'override' => ['sometimes', 'boolean'],
            'condition_id' => ['required_if:action,update-condition,remove-condition', 'integer', 'min:1'],
            'condition_key' => ['required_if:action,apply-condition,update-condition', 'string', 'max:40'],
            'custom_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'intensity' => ['sometimes', 'integer', 'between:1,10'],
            'duration_rounds' => ['sometimes', 'nullable', 'integer', 'between:1,1000'],
            'round' => ['sometimes', 'integer', 'between:1,1000000'],
            'source' => ['sometimes', 'nullable', 'string', 'max:100'],
            'origin_character_id' => ['sometimes', 'nullable', 'integer'],
            'visibility' => ['sometimes', Rule::in(['public', 'masters'])],
            'effects' => ['sometimes', 'array', 'max:20'],
            'source_name' => ['required_if:action,start-concentration', 'string', 'max:100'],
            'spell_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'concentration_dc' => ['required_if:action,concentration-save', 'integer', 'between:1,100'],
            'intervention' => ['required_if:action,concentration-intervene', Rule::in(['maintain', 'end'])],
            ...CharacterSheet::rules(),
        ]);
        $key = $input['idempotency_key'];

        return response()->json($sync->execute($room, $request->user(), 'character-command', $key, $input,
            function (string $commandId) use ($request, $room, $sync, $projection, $actions, $conditionActions, $input, $key) {
                $manager = Gate::allows('manage', $room);
                $action = $input['action'];
                if ($action === 'create') {
                    Gate::authorize('manage', $room);
                    $character = new RoomCharacter(['room_id' => $room->id]);
                } else {
                    $character = RoomCharacter::query()->where('room_id', $room->id)->whereKey($input['character_id'])->lockForUpdate()->firstOrFail();
                    abort_unless($projection->canEdit($room, $request->user(), $character), 403);
                    if ($character->revision !== $input['expected_revision']) {
                        throw new ConflictHttpException('A ficha foi alterada. Reabra antes de salvar.');
                    }
                }
                if (in_array($action, ['delete', 'link'])) {
                    Gate::authorize('manage', $room);
                }
                if ($action === 'set-active-persona') {
                    $membership = RoomMembership::query()->where('room_id', $room->id)->where('user_id', $request->user()->id)->firstOrFail();
                    abort_unless($manager || $character->assigned_user_id === $request->user()->id, 403);
                    abort_if($character->is_npc && ! $manager, 403);
                    $membership->update(['active_character_id' => $character->id]);
                    $sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);
                    return ['characterId' => $character->id, 'revision' => $character->revision];
                }
                if ($action === 'roll') {
                    return $this->sheetRoll($room, $request->user(), $character, $sync, $commandId, $key, $input);
                }
                if (in_array($action, CharacterConditionActions::CONDITION_ACTIONS, true)) {
                    return $conditionActions->execute($room, $request->user(), $character, $input, $commandId, $key);
                }
                if (in_array($action, Dnd2024Actions::HEALTH, true)) {
                    return $actions->changeHealth($room, $request->user(), $character, $input, $commandId, $key);
                }
                if (in_array($action, Dnd2024Actions::RECOVERY, true)) {
                    return $actions->recover($room, $request->user(), $character, $input, $commandId, $key);
                }
                $fields = array_intersect_key($input, array_flip(['name', 'notes', 'attributes', 'resources', 'sheet_data', 'hp_current', 'hp_max', 'assigned_user_id', 'portrait_asset_id', 'is_public', 'is_npc']));
                if (array_key_exists('sheet_data', $fields)) {
                    $fields['sheet_data'] = CharacterSheet::normalize($fields['sheet_data']);
                    if ($fields['sheet_data'] === []) $fields['sheet_data'] = (object) [];
                }
                if (array_key_exists('notes', $fields)) $fields['notes'] ??= '';
                if (! $manager) {
                    abort_if(array_intersect(['assigned_user_id', 'portrait_asset_id', 'is_public', 'is_npc'], array_keys($fields)), 403);
                }
                if (isset($fields['assigned_user_id'])) {
                    abort_unless(RoomMembership::query()->where('room_id', $room->id)->where('user_id', $fields['assigned_user_id'])->where('role', 'player')->exists(), 422);
                }
                if (isset($fields['portrait_asset_id'])) {
                    abort_unless(RoomAsset::query()->where('room_id', $room->id)->whereKey($fields['portrait_asset_id'])->exists(), 422);
                }
                abort_if(($fields['hp_current'] ?? $character->hp_current) > ($fields['hp_max'] ?? $character->hp_max), 422, 'PV atual deve estar entre zero e máximo.');
                foreach ($fields['resources'] ?? [] as $resource) {
                    abort_if($resource['current'] > $resource['max'], 422, 'Recurso atual excede máximo.');
                    abort_if(array_key_exists('reset_value', $resource) && ($resource['reset'] ?? 'none') !== 'fixed', 422, 'Valor fixo exige política fixed.');
                }
                if ($action === 'link') {
                    $token = RoomMapObject::query()->whereKey($input['token_id'])->whereHas('map', fn ($q) => $q->where('room_id', $room->id))->lockForUpdate()->firstOrFail();
                    abort_unless($token->layer->type === 'tokens' || $token->layer->type === 'gm', 422);
                    if ($token->revision !== $input['token_revision']) {
                        throw new ConflictHttpException('O token foi alterado. Atualize o mapa.');
                    }
                    $token->update(['character_id' => ($input['unlink'] ?? false) ? null : $character->id, 'revision' => $token->revision + 1]);
                    $character->increment('revision');
                } elseif ($action === 'delete') {
                    // Remove stale combat references and select the successor before deleting.
                    $combat = RoomCombat::query()->where('room_id', $room->id)->lockForUpdate()->first();
                    if ($combat) {
                        $this->removeParticipants($combat, fn ($p) => $p['character_id'] === $character->id);
                        $combat->revision++;
                        $combat->save();
                    }
                    RoomMapObject::query()->where('character_id', $character->id)->increment('revision');
                    $character->delete();
                } else {
                    $character->fill($fields);
                    if ($action !== 'create') $character->revision++;
                    $character->save();
                    if ($action === 'update' && $character->wasChanged(['assigned_user_id', 'is_npc'])) {
                        $room->memberships()->where('role', RoomMembership::ROLE_PLAYER)
                            ->where('active_character_id', $character->id)
                            ->when(! $character->is_npc && $character->assigned_user_id !== null,
                                fn ($query) => $query->where('user_id', '!=', $character->assigned_user_id))
                            ->update(['active_character_id' => null]);
                    }
                }
                $sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);

                return ['characterId' => $character->id, 'revision' => $character->revision];
            }));
    }

    public function combat(Request $request, Room $room, RoomSyncService $sync, CharacterConditionActions $conditionActions): JsonResponse
    {
        Gate::authorize('manage', $room);
        $input = $request->validate([
            'action' => ['required', Rule::in(['start', 'end', 'add', 'remove', 'initiative', 'roll-initiative', 'roll-initiative-group', 'tie-break', 'next', 'previous'])],
            'expected_revision' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
            'character_id' => ['required_if:action,add', 'integer'],
            'token_id' => ['sometimes', 'nullable', 'integer'],
            'participant_id' => ['required_if:action,remove,initiative,roll-initiative,tie-break', 'string', 'max:100'],
            'participant_ids' => ['sometimes', 'prohibited_unless:action,roll-initiative-group', 'array', 'list', 'min:1', 'max:50'],
            'participant_ids.*' => ['required', 'distinct:strict', 'string', 'max:100'],
            'direction' => ['required_if:action,tie-break', Rule::in(['earlier', 'later'])],
            'initiative' => ['required_if:action,add,initiative', 'integer', 'between:-1000000,1000000'],
        ]);

        return response()->json($sync->execute($room, $request->user(), 'combat-command', $input['idempotency_key'], $input,
            function (string $commandId) use ($request, $room, $sync, $conditionActions, $input) {
                Gate::authorize('manage', $room);
                $combat = RoomCombat::query()->firstOrCreate(['room_id' => $room->id]);
                if ($combat->revision !== $input['expected_revision']) {
                    throw new ConflictHttpException('O combate foi alterado. Atualize antes de continuar.');
                }
                $participants = $combat->participants;
                $previousTurn = ['round' => $combat->round, 'participant_id' => $combat->active_id];
                switch ($input['action']) {
                    case 'add':
                        abort_unless(RoomCharacter::query()->where('room_id', $room->id)->whereKey($input['character_id'])->exists(), 422);
                        abort_if(collect($participants)->contains('character_id', $input['character_id']), 422, 'Personagem já está no combate.');
                        if (isset($input['token_id'])) {
                            abort_unless(RoomMapObject::query()->whereKey($input['token_id'])->where('character_id', $input['character_id'])->whereHas('map', fn ($q) => $q->where('room_id', $room->id))->exists(), 422);
                        }
                        $participants[] = ['id' => (string) Str::uuid(), 'character_id' => $input['character_id'], 'token_id' => $input['token_id'] ?? null, 'initiative' => $input['initiative'], 'order' => count($participants) ? max(array_column($participants, 'order')) + 1 : 0];
                        break;
                    case 'initiative':
                    case 'roll-initiative':
                        abort_unless(collect($participants)->contains('id', $input['participant_id']), 404);
                        foreach ($participants as &$participant) {
                            if ($participant['id'] !== $input['participant_id']) {
                                continue;
                            }
                            if ($input['action'] === 'roll-initiative') {
                                $character = RoomCharacter::query()->where('room_id', $room->id)->findOrFail($participant['character_id']);
                                $rolled = $this->sheetRoll($room, $request->user(), $character, $sync, $commandId, $input['idempotency_key'], ['check_kind' => 'initiative']);
                                $participant['initiative'] = $rolled['result']['total'];
                            } else {
                                $participant['initiative'] = (int) $input['initiative'];
                            }
                        }
                        unset($participant);
                        break;
                    case 'roll-initiative-group':
                        $participants = $this->rollGroupInitiative($room, $request->user(), $sync, $commandId, $input, $participants);
                        break;
                    case 'tie-break':
                        $index = array_search($input['participant_id'], array_column($participants, 'id'), true);
                        abort_if($index === false, 404);
                        $neighbor = $index + ($input['direction'] === 'earlier' ? -1 : 1);
                        abort_unless(isset($participants[$neighbor]) && (int) $participants[$index]['initiative'] === (int) $participants[$neighbor]['initiative'], 422, 'Escolha dois participantes com a mesma iniciativa.');
                        [$participants[$index]['order'], $participants[$neighbor]['order']] = [$participants[$neighbor]['order'], $participants[$index]['order']];
                        break;
                    case 'remove':
                        abort_unless(collect($participants)->contains('id', $input['participant_id']), 404);
                        $this->removeParticipants($combat, fn ($p) => $p['id'] === $input['participant_id']);
                        $participants = $combat->participants;
                        if ($combat->round > $previousTurn['round']) {
                            $conditionActions->expireForRound($room, $combat->round);
                        }
                        break;
                    case 'start':
                        abort_if($combat->active, 422, 'Combate já iniciado.');
                        $combat->active = true;
                        $combat->round = count($participants) ? 1 : 0;
                        $combat->active_id = null;
                        break;
                    case 'end':
                        $combat->active = false;
                        $combat->active_id = null;
                        $combat->round = 0;
                        break;
                    case 'next':
                        abort_unless($combat->active && count($participants), 422, 'Inicie um combate com participantes.');
                        $index = array_search($combat->active_id, array_column($participants, 'id'), true);
                        $next = $index === false ? 0 : ($index + 1) % count($participants);
                        if ($index !== false && $next === 0) $combat->round++;
                        $combat->active_id = $participants[$next]['id'];
                        $conditionActions->expireForRound($room, $combat->round);
                        break;
                    case 'previous':
                        abort_unless($combat->active && count($participants), 422, 'Inicie um combate com participantes.');
                        $index = array_search($combat->active_id, array_column($participants, 'id'), true);
                        abort_if($index === false || ($index === 0 && $combat->round <= 1), 422, 'O combate já está no primeiro turno.');
                        if ($index === 0) {
                            $combat->round--;
                            $index = count($participants);
                        }
                        $combat->active_id = $participants[$index - 1]['id'];
                        break;
                }
                usort($participants, fn ($a, $b) => [$b['initiative'], $a['order']] <=> [$a['initiative'], $b['order']]);
                $combat->participants = $participants;
                if ($combat->active && ! $combat->active_id && count($participants)) {
                    $combat->active_id = $participants[0]['id'];
                    $combat->round = max(1, $combat->round);
                }
                $combat->revision++;
                $combat->save();
                $currentTurn = ['round' => $combat->round, 'participant_id' => $combat->active_id];
                if ($currentTurn !== $previousTurn) {
                    $sync->record($room, 'masters', 'combat.turn.changed', (string) $combat->id, $combat->revision, $commandId, $input['idempotency_key'], [
                        'action' => $input['action'],
                        'before' => $previousTurn,
                        'after' => $currentTurn,
                    ]);
                }
                $sync->record($room, 'room', 'characters.changed', null, null, $commandId, $input['idempotency_key'], []);

                return ['revision' => $combat->revision];
            }));
    }

    private function rollGroupInitiative(Room $room, User $actor, RoomSyncService $sync, string $commandId, array $input, array $participants): array
    {
        $selected = $input['participant_ids'] ?? null;
        $candidates = collect($participants)->when($selected !== null, fn ($items) => $items->whereInStrict('id', $selected));
        abort_if($selected !== null && $candidates->count() !== count($selected), 404);
        $sheets = RoomCharacter::query()->where('room_id', $room->id)
            ->whereKey($candidates->pluck('character_id')->all())
            ->get()->keyBy('id');
        $eligible = $candidates
            ->filter(fn ($participant) => ($sheets->get($participant['character_id'])?->sheet_data['template'] ?? null) === Dnd2024::TEMPLATE)
            ->keyBy('id');
        abort_if($selected !== null && $eligible->count() !== count($selected), 422, 'Selecione apenas participantes com ficha D&D 2024.');
        abort_if($eligible->isEmpty(), 422, 'Nenhum participante elegível para rolar iniciativa.');
        abort_if($eligible->count() > 50, 422, 'Selecione até 50 participantes por rolagem coletiva.');

        $rollIndex = 0;
        foreach ($participants as &$participant) {
            if (! $eligible->has($participant['id'])) {
                continue;
            }
            $character = $sheets->get($participant['character_id']);
            $rolled = $this->sheetRoll($room, $actor, $character, $sync, $commandId, $input['idempotency_key'], ['check_kind' => 'initiative'], $rollIndex++);
            $participant['initiative'] = $rolled['result']['total'];
        }
        unset($participant);

        return $participants;
    }

    private function sheetRoll(Room $room, User $actor, RoomCharacter $character, RoomSyncService $sync, string $commandId, string $key, array $input, int $rollIndex = 0): array
    {
        $sheet = $character->sheet_data ?: [];
        $kind = $input['check_kind'];
        $manual = (int) ($input['manual_adjustment'] ?? 0);
        $mode = $input['roll_mode'] ?? 'normal';
        $metadata = [];
        if (str_starts_with($kind, 'weapon-')) {
            $weapon = Dnd2024Weapons::roll($sheet, (int) $input['item_index'], $kind, $mode, $manual, $input['weapon_use'] ?? 'normal');
            $expression = $weapon['expression'];
            $label = $weapon['label'];
            $bonus = $weapon['modifier'];
            $metadata = [
                'weapon_name' => $weapon['weapon_name'], 'weapon_use' => $weapon['weapon_use'],
                'damage_type' => $weapon['damage_type'], 'roll_kind' => $kind === 'weapon-attack' ? 'attack' : 'damage',
                'critical' => $kind === 'weapon-critical',
            ];
        } else {
            [$label, $bonus] = Dnd2024::check($sheet, $kind, $input['check_key'] ?? null);
            $base = match ($mode) {
                'advantage' => '2d20kh1',
                'disadvantage' => '2d20kl1',
                default => '1d20',
            };
            $expression = $base.sprintf('%+d', $bonus).($manual !== 0 ? sprintf('%+d', $manual) : '');
        }
        $result = app(DiceExpression::class)->roll($expression);
        if (($metadata['roll_kind'] ?? '') === 'damage') {
            $result['total'] = max(0, $result['total']);
        }
        $roll = DiceRoll::query()->create([
            'room_id' => $room->id, 'user_id' => $actor->id, 'command_id' => $commandId, 'roll_index' => $rollIndex, ...$result,
        ]);
        $payload = [
            'id' => $roll->id, 'author' => $actor->name, ...$result,
            'character_name' => $character->name, 'purpose' => $label,
            'sheet_modifier' => $bonus, 'manual_adjustment' => $manual,
            'created_at' => $roll->created_at->toIso8601String(),
            ...$metadata,
        ];
        $sync->record($room, 'masters', 'dice.rolled', (string) $roll->id, 1, $commandId, $key, $payload);
        if (! Gate::forUser($actor)->allows('manage', $room)) {
            $sync->record($room, 'user:'.$actor->id, 'dice.rolled', (string) $roll->id, 1, $commandId, $key, $payload);
        }

        return ['rollId' => $roll->id, 'result' => $result];
    }

    private function removeParticipants(RoomCombat $combat, callable $remove): void
    {
        $old = $combat->participants;
        $remaining = array_values(array_filter($old, fn ($p) => ! $remove($p)));
        if (! collect($remaining)->contains('id', $combat->active_id)) {
            $index = array_search($combat->active_id, array_column($old, 'id'), true);
            $successor = null;
            if ($index !== false) {
                for ($offset = 1; $offset <= count($old); $offset++) {
                    $candidate = $old[($index + $offset) % count($old)];
                    if (! $remove($candidate)) {
                        $successor = $candidate['id'];
                        if ($index + $offset >= count($old)) $combat->round++;
                        break;
                    }
                }
            }
            $combat->active_id = $successor;
        }
        if (! count($remaining)) {
            $combat->active_id = null;
            $combat->round = 0;
        }
        $combat->participants = $remaining;
    }
}
