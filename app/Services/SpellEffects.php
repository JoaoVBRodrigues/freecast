<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\RoomCharacterConcentration;
use App\Models\User;
use App\Support\Dnd2024;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SpellEffects
{
    public function __construct(private DiceExpression $dice, private RoomSyncService $sync, private CharacterConditionActions $conditions) {}

    public function cast(Room $room, User $actor, RoomCharacter $caster, array $spell, array $summary, string $command, string $key): void
    {
        $effect = $spell['effect'] ?? null;
        if (! $effect) {
            return;
        }

        $dc = isset($effect['save_ability']) ? Dnd2024::derive($caster->sheet_data)['spell_dc'] : null;
        abort_if(isset($effect['save_ability']) && $dc === null, 422, 'Configure a habilidade de conjuração antes de usar esta magia.');
        if ($effect['concentration']) {
            $this->conditions->execute($room, $actor, $caster, [
                'action' => 'start-concentration',
                'source_name' => Str::limit($spell['name'], 100, ''),
                'spell_name' => Str::limit($spell['name'], 100, ''),
                'visibility' => 'public',
            ], $command, $key, $command);
        }

        $payload = [
            'spell_cast_id' => $command,
            'caster_id' => $caster->id,
            'character_name' => $caster->name,
            'author' => $actor->name,
            'spell_name' => $spell['name'],
            'slot_level' => $summary['slot_level'],
            'spell_level' => $summary['spell_level'],
            'duration' => $spell['duration'] ?? '',
            ...(($summary['ritual'] ?? false) ? ['ritual' => true] : []),
            'effect' => $effect,
            'save_dc' => $dc,
            'created_at' => now()->toIso8601String(),
        ];
        $this->sync->record($room, 'masters', 'spell.cast', $command, 1, $command, $key, $payload);
        if (! Gate::forUser($actor)->allows('manage', $room)) {
            $this->sync->record($room, 'user:'.$actor->id, 'spell.cast', $command, 1, $command, $key, $payload);
        }
    }

    public function resolve(Room $room, User $actor, RoomCharacter $target, string $castId): array
    {
        Gate::forUser($actor)->authorize('manage', $room);
        $entry = $room->events()->where('audience', 'masters')->where('event_type', 'spell.cast')->where('entity_id', $castId)->firstOrFail();
        $cast = $entry->payload['payload'];
        if ($cast['effect']['concentration']) {
            $active = RoomCharacterConcentration::query()->where('room_id', $room->id)
                ->where('room_character_id', $cast['caster_id'])->where('status', 'active')->first();
            abort_unless(($active?->effects['spell_cast_id'] ?? null) === $castId && ! ($active->effects['spell_cast_closed'] ?? false), 409, 'A concentração desta conjuração foi encerrada.');
        }

        $applied = $room->events()->where('audience', 'masters')->where('event_type', 'characters.health.changed')
            ->where('entity_id', (string) $target->id)
            ->whereRaw("payload->'payload'->>'spell_cast_id' = ?", [$castId])->exists();
        abort_if($applied, 409, 'O efeito já foi aplicado a este alvo.');

        $effect = $cast['effect'];
        $roll = $this->dice->roll($effect['dice']);
        $amount = max(0, $roll['total']);
        $save = null;
        if (isset($effect['save_ability'])) {
            [, $bonus] = Dnd2024::check($target->sheet_data, 'save', $effect['save_ability']);
            $save = $this->dice->roll('1d20'.sprintf('%+d', $bonus));
            $save['passed'] = $save['total'] >= $cast['save_dc'];
            $save['dc'] = $cast['save_dc'];
            if ($save['passed']) {
                $amount = intdiv($amount, 2);
            }
        }

        return [
            'spell_name' => $cast['spell_name'], 'action' => $effect['type'], 'amount' => $amount,
            'damage_type' => $effect['damage_type'] ?? null, 'roll' => $roll, 'save' => $save,
        ];
    }

    public function afterDamage(Room $room, RoomCharacter $target, int $damage, string $commandId): ?array
    {
        if ($damage < 1) {
            return null;
        }
        $concentration = RoomCharacterConcentration::query()->where('room_id', $room->id)
            ->where('room_character_id', $target->id)->where('status', 'active')->first();
        if (! $concentration) {
            return null;
        }

        $check = ['damage_command_id' => $commandId, 'dc' => min(30, max(10, intdiv($damage, 2)))];
        $effects = $concentration->effectsWithChecks([...$concentration->pendingChecks(), $check]);
        $concentration->update(['effects' => $effects, 'revision' => $concentration->revision + 1]);

        return ['id' => $concentration->id, 'revision' => $concentration->revision, ...$check];
    }

    public function undoDamage(Room $room, RoomCharacter $target, array $concentrationChange): void
    {
        $concentration = RoomCharacterConcentration::query()->where('room_id', $room->id)
            ->where('room_character_id', $target->id)->where('status', 'active')
            ->where('revision', $concentrationChange['revision'])->find($concentrationChange['id']);
        abort_unless($concentration, 409, 'A concentração foi alterada desde a aplicação desse dano.');
        $damageCommand = $concentrationChange['damage_command_id'] ?? null;
        $checks = $damageCommand === null
            ? (isset($concentrationChange['prior_dc']) ? [['damage_command_id' => null, 'dc' => (int) $concentrationChange['prior_dc']]] : [])
            : array_values(array_filter($concentration->pendingChecks(), fn (array $check) => $check['damage_command_id'] !== $damageCommand));
        $effects = $concentration->effectsWithChecks($checks);
        $concentration->update(['effects' => $effects, 'revision' => $concentration->revision + 1]);
    }
}
