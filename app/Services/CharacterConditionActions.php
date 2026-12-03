<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\RoomCharacterConcentration;
use App\Models\RoomCharacterCondition;
use App\Models\RoomCombat;
use App\Models\User;
use App\Support\Dnd2024;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CharacterConditionActions
{
    public const CONDITION_ACTIONS = [
        'apply-condition',
        'update-condition',
        'remove-condition',
        'expire-condition',
        'start-concentration',
        'end-concentration',
        'concentration-save',
        'concentration-intervene',
    ];

    public const CONDITION_KEYS = [
        'grappled' => 'Agarrado',
        'frightened' => 'Amedrontado',
        'stunned' => 'Atordoado',
        'prone' => 'Caído',
        'blinded' => 'Cego',
        'charmed' => 'Enfeitiçado',
        'poisoned' => 'Envenenado',
        'exhaustion' => 'Exaustão',
        'incapacitated' => 'Incapacitado',
        'unconscious' => 'Inconsciente',
        'invisible' => 'Invisível',
        'paralyzed' => 'Paralisado',
        'petrified' => 'Petrificado',
        'restrained' => 'Restringido',
        'deafened' => 'Surdo',
    ];

    public function __construct(private RoomSyncService $sync, private DiceExpression $dice) {}

    public function execute(Room $room, User $actor, RoomCharacter $character, array $input, string $commandId, string $key, ?string $spellCastId = null): array
    {
        $action = $input['action'];
        abort_unless($character->room_id === $room->id, 404);
        $manager = Gate::forUser($actor)->allows('manage', $room);
        $owner = $character->assigned_user_id === $actor->id;
        abort_unless($manager || $owner, 403);

        if (in_array($action, ['expire-condition', 'concentration-intervene'], true)) {
            Gate::forUser($actor)->authorize('manage', $room);
        }

        if (in_array($action, ['start-concentration', 'end-concentration', 'concentration-save', 'concentration-intervene'], true)) {
            return $this->concentration($room, $actor, $character, $input, $commandId, $key, $spellCastId);
        }

        return $this->condition($room, $actor, $character, $input, $commandId, $key);
    }

    private function condition(Room $room, User $actor, RoomCharacter $character, array $input, string $commandId, string $key): array
    {
        $action = $input['action'];
        $manager = Gate::forUser($actor)->allows('manage', $room);
        $conditions = RoomCharacterCondition::query()->where('room_id', $room->id)
            ->where('room_character_id', $character->id);
        if ($action === 'expire-condition') {
            $count = $this->expireForRound($room, (int) ($input['round'] ?? 1));
            $this->sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);

            return ['expired' => $count];
        }

        if ($action === 'remove-condition') {
            $condition = $conditions->when(! $manager, fn ($query) => $query->where('visibility', 'public'))
                ->findOrFail($input['condition_id']);
            $condition->delete();
            $character->increment('revision');
            $this->recordCondition($room, $actor, $character, 'characters.condition.removed', $commandId, $key, [
                'condition_id' => $condition->id,
                'condition_key' => $condition->key,
                'name' => $condition->name,
                'visibility' => $condition->visibility,
            ]);

            return ['characterId' => $character->id, 'revision' => $character->revision];
        }

        $conditionKey = (string) ($input['condition_key'] ?? '');
        if ($conditionKey === 'custom') {
            $conditionKey = 'custom-'.$character->id.'-'.Str::slug((string) ($input['custom_name'] ?? ''));
            if ($conditionKey === 'custom-'.$character->id.'-') {
                throw ValidationException::withMessages(['custom_name' => 'Informe o nome da condição personalizada.']);
            }
        } elseif (! array_key_exists($conditionKey, self::CONDITION_KEYS)) {
            throw ValidationException::withMessages(['condition_key' => 'Condição não reconhecida.']);
        }

        $nativeName = self::CONDITION_KEYS[$conditionKey] ?? null;
        $name = $nativeName ?? trim((string) ($input['custom_name'] ?? ''));
        abort_if($name === '', 422, 'Informe o nome da condição.');
        $visibility = $manager
            ? ($input['visibility'] ?? 'public')
            : 'public';
        abort_unless(in_array($visibility, ['public', 'masters'], true), 422);
        $combat = RoomCombat::query()->where('room_id', $room->id)->first();
        $round = max(1, (int) ($combat?->round ?? 1));
        $duration = isset($input['duration_rounds']) ? (int) $input['duration_rounds'] : null;
        abort_if($duration !== null && $duration < 1, 422, 'A duração precisa ser positiva.');
        $effects = is_array($input['effects'] ?? null) ? $input['effects'] : [];

        if ($action === 'update-condition') {
            $condition = $conditions->when(! $manager, fn ($query) => $query->where('visibility', 'public'))
                ->findOrFail($input['condition_id']);
            $condition->update([
                'name' => $name,
                'intensity' => (int) ($input['intensity'] ?? $condition->intensity),
                'duration_rounds' => $duration,
                'expires_round' => $duration === null ? null : $round + $duration,
                'visibility' => $visibility,
                'effects' => $effects,
                'revision' => $condition->revision + 1,
            ]);
        } else {
            $condition = $conditions->firstOrNew(['room_character_id' => $character->id, 'key' => $conditionKey]);
            abort_if($condition->exists && $condition->visibility === 'masters' && ! $manager, 403, 'A ação exige autorização do mestre.');
            if (isset($input['origin_character_id'])) {
                $origin = RoomCharacter::query()->where('room_id', $room->id)->findOrFail($input['origin_character_id']);
                abort_unless(app(RoomCharacterData::class)->visible($room, $actor, $origin), 404);
            }
            $condition->fill([
                'room_id' => $room->id,
                'name' => $name,
                'kind' => $nativeName ? 'native' : 'custom',
                'intensity' => (int) ($input['intensity'] ?? 1),
                'source' => $input['source'] ?? null,
                'origin_character_id' => $input['origin_character_id'] ?? null,
                'author_id' => $actor->id,
                'started_round' => $round,
                'duration_rounds' => $duration,
                'expires_round' => $duration === null ? null : $round + $duration,
                'visibility' => $visibility,
                'effects' => $effects,
                'revision' => $condition->exists ? $condition->revision + 1 : 1,
            ])->save();
        }

        $character->increment('revision');
        $this->recordCondition($room, $actor, $character, 'characters.condition.applied', $commandId, $key, [
            'condition_id' => $condition->id,
            'condition_key' => $condition->key,
            'name' => $condition->name,
            'intensity' => $condition->intensity,
            'duration_rounds' => $condition->duration_rounds,
            'expires_round' => $condition->expires_round,
            'visibility' => $condition->visibility,
        ]);

        return ['characterId' => $character->id, 'revision' => $character->revision, 'conditionId' => $condition->id];
    }

    private function concentration(Room $room, User $actor, RoomCharacter $character, array $input, string $commandId, string $key, ?string $spellCastId): array
    {
        $action = $input['action'];
        $concentration = RoomCharacterConcentration::query()->where('room_id', $room->id)
            ->where('room_character_id', $character->id)->first();
        if ($concentration?->visibility === 'masters' && ($concentration->status === 'active' || $action !== 'start-concentration')) {
            Gate::forUser($actor)->authorize('manage', $room);
        }
        if ($action === 'end-concentration') {
            $cancelled = $concentration?->pendingChecks() ?? [];
            if ($concentration) {
                $concentration->update(['status' => 'ended', 'effects' => $concentration->effectsWithChecks([]), 'revision' => $concentration->revision + 1]);
            }
            $character->increment('revision');
            $this->recordConcentration($room, $actor, $character, 'characters.concentration.ended', $commandId, $key, ['cancelled_checks' => $cancelled]);

            return ['characterId' => $character->id, 'revision' => $character->revision];
        }

        if ($action === 'concentration-intervene') {
            abort_unless($concentration, 404);
            $status = $input['intervention'] === 'maintain' ? 'active' : 'ended';
            $cancelled = $concentration->pendingChecks();
            $effects = $concentration->effectsWithChecks([]);
            if ($status === 'active' && $concentration->status !== 'active') {
                if (isset($effects['spell_cast_id'])) {
                    $effects['spell_cast_closed'] = true;
                }
            }
            $concentration->update(['status' => $status, 'effects' => $effects, 'revision' => $concentration->revision + 1]);
            $character->increment('revision');
            $this->recordConcentration($room, $actor, $character, 'characters.concentration.intervened', $commandId, $key, ['status' => $status, 'cancelled_checks' => $cancelled]);

            return ['characterId' => $character->id, 'revision' => $character->revision, 'status' => $status];
        }

        if ($action === 'concentration-save') {
            abort_unless($concentration?->status === 'active', 404);
            $sheet = $character->sheet_data ?: [];
            abort_unless(($sheet['template'] ?? null) === Dnd2024::TEMPLATE, 422, 'Escolha uma ficha D&D 2024.');
            $checks = $concentration->pendingChecks();
            $check = array_shift($checks);
            $pendingDc = $check['dc'] ?? null;
            $dc = (int) ($pendingDc ?? $input['concentration_dc'] ?? 10);
            abort_if($dc < 1 || $dc > 100, 422);
            $derived = Dnd2024::derive($sheet);
            $bonus = (int) ($derived['saves']['constitution'] ?? 0);
            $manual = $pendingDc === null ? (int) ($input['manual_adjustment'] ?? 0) : 0;
            $expression = '1d20'.sprintf('%+d', $bonus).($manual !== 0 ? sprintf('%+d', $manual) : '');
            $result = $this->dice->roll($expression);
            $maintained = $result['total'] >= $dc;
            $concentration->update([
                'status' => $maintained ? 'active' : 'ended',
                'effects' => $concentration->effectsWithChecks($maintained ? $checks : []),
                'revision' => $concentration->revision + 1,
            ]);
            $character->increment('revision');
            $this->recordConcentration($room, $actor, $character, 'characters.concentration.saved', $commandId, $key, [
                'dc' => $dc, 'expression' => $expression, 'result' => $result, 'maintained' => $maintained,
                'check' => $check, 'cancelled_checks' => $maintained ? [] : $checks,
            ]);

            return ['characterId' => $character->id, 'revision' => $character->revision, 'maintained' => $maintained, 'result' => $result];
        }

        $sourceName = trim((string) ($input['source_name'] ?? ''));
        abort_if($sourceName === '', 422, 'Informe a fonte da concentração.');
        $combat = RoomCombat::query()->where('room_id', $room->id)->first();
        $round = max(1, (int) ($combat?->round ?? 1));
        $visibility = Gate::forUser($actor)->allows('manage', $room)
            ? ($input['visibility'] ?? 'public')
            : 'public';
        abort_unless(in_array($visibility, ['public', 'masters'], true), 422);
        $cancelled = $concentration?->pendingChecks() ?? [];
        $concentration = RoomCharacterConcentration::query()->updateOrCreate(
            ['room_character_id' => $character->id],
            [
                'room_id' => $room->id,
                'source_name' => $sourceName,
                'spell_name' => $input['spell_name'] ?? null,
                'status' => 'active',
                'started_round' => $round,
                'visibility' => $visibility,
                'effects' => $spellCastId === null
                    ? array_diff_key($input['effects'] ?? [], RoomCharacterConcentration::INTERNAL_EFFECT_KEYS)
                    : ['spell_cast_id' => $spellCastId],
                'revision' => $concentration ? $concentration->revision + 1 : 1,
            ],
        );
        abort_if($concentration->source_name === '', 422, 'Informe a fonte da concentração.');
        $character->increment('revision');
        $this->recordConcentration($room, $actor, $character, 'characters.concentration.started', $commandId, $key, [
            'source_name' => $concentration->source_name,
            'spell_name' => $concentration->spell_name,
            'visibility' => $concentration->visibility,
            'cancelled_checks' => $cancelled,
        ]);

        return ['characterId' => $character->id, 'revision' => $character->revision, 'concentrationId' => $concentration->id];
    }

    public function expireForRound(Room $room, int $round): int
    {
        $conditions = RoomCharacterCondition::query()
            ->where('room_id', $room->id)
            ->whereNotNull('expires_round')
            ->where('expires_round', '<=', $round)
            ->get();
        foreach ($conditions as $condition) {
            RoomCharacter::query()->whereKey($condition->room_character_id)->increment('revision');
            $condition->delete();
        }

        return $conditions->count();
    }

    private function recordCondition(Room $room, User $actor, RoomCharacter $character, string $type, string $commandId, string $key, array $payload): void
    {
        $this->sync->record($room, 'masters', $type, (string) $character->id, $character->revision, $commandId, $key, [
            'actor_id' => $actor->id, ...$payload,
        ]);
        $this->sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);
    }

    private function recordConcentration(Room $room, User $actor, RoomCharacter $character, string $type, string $commandId, string $key, array $payload): void
    {
        $this->sync->record($room, 'masters', $type, (string) $character->id, $character->revision, $commandId, $key, [
            'actor_id' => $actor->id, ...$payload,
        ]);
        $this->sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);
    }
}
