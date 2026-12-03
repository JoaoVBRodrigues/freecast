<?php

namespace App\Support;

use App\Services\DiceExpression;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Dnd2024Recovery
{
    public static function rules(): array
    {
        $prefix = 'sheet_data.rules_2024';
        $pools = "$prefix.hit_dice_pools";

        return [
            $pools => ['sometimes', 'array', 'list', 'max:20'],
            "$pools.*" => ['required', 'array:class_name,sides,total,spent'],
            "$pools.*.class_name" => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            "$pools.*.sides" => ['required', 'integer', Rule::in([6, 8, 10, 12])],
            "$pools.*.total" => ['required', 'integer', 'between:1,20'],
            "$pools.*.spent" => ['required', 'integer', 'between:0,20'],
            "$prefix.slot_recovery" => ['sometimes', Rule::in(['long', 'short', 'manual'])],
        ];
    }

    public static function normalize(array $input): array
    {
        $pools = [];
        foreach ($input['hit_dice_pools'] ?? [] as $index => $pool) {
            $total = (int) $pool['total'];
            $spent = (int) $pool['spent'];
            if ($spent > $total) {
                self::invalid("sheet_data.rules_2024.hit_dice_pools.$index.spent", 'Os dados gastos excedem o total da classe.');
            }
            $pools[] = [
                'class_name' => $pool['class_name'],
                'sides' => (int) $pool['sides'],
                'total' => $total,
                'spent' => $spent,
            ];
        }
        if (array_sum(array_column($pools, 'total')) > ($input['level'] ?? 1)) {
            self::invalid('sheet_data.rules_2024.hit_dice_pools', 'O total de dados de vida excede o nível do personagem.');
        }

        return ['hit_dice_pools' => $pools, 'slot_recovery' => $input['slot_recovery'] ?? 'long'];
    }

    /** The caller must authorize any override and commit the returned changes together. */
    public static function command(
        array $sheet,
        array $resources,
        int $hpCurrent,
        int $hpMax,
        string $action,
        array $input,
        DiceExpression $dice,
    ): array {
        if (($sheet['template'] ?? null) !== Dnd2024::TEMPLATE) {
            self::invalid('action', 'Este personagem precisa de uma ficha D&D 2024.');
        }

        $override = (bool) ($input['override'] ?? false);
        $summary = match ($action) {
            'short-rest', 'long-rest' => self::rest($sheet, $resources, $hpCurrent, $hpMax, $action, $input['hit_die_indices'] ?? [], $override, $dice),
            'spend-resource' => self::spendResource($resources, $input, $override),
            'cast-spell' => self::castSpell($sheet, $input, $override),
            default => self::invalid('action', 'Ação de ficha inválida.'),
        };

        return [
            'sheet_data' => $sheet,
            'resources' => $resources,
            'hp_current' => $hpCurrent,
            'summary' => ['action' => $action, 'override' => $override, ...$summary],
        ];
    }

    private static function rest(
        array &$sheet,
        array &$resources,
        int &$hpCurrent,
        int $hpMax,
        string $action,
        array $selectedPools,
        bool $override,
        DiceExpression $dice,
    ): array {
        if ($hpMax < 1 || ($hpCurrent < 1 && ! $override)) {
            self::invalid('action', 'O personagem precisa de pelo menos 1 PV para iniciar um descanso.');
        }
        $long = $action === 'long-rest';
        $hpBefore = $hpCurrent;
        $temporaryBefore = (int) ($sheet['identity']['temp_hp'] ?? 0);
        $pools = $sheet['rules_2024']['hit_dice_pools'] ?? [];
        $restoredDice = 0;
        $healing = [];
        if ($long) {
            $hpCurrent = $hpMax;
            $sheet['identity']['temp_hp'] = 0;
            foreach ($pools as &$pool) {
                $restoredDice += $pool['spent'];
                $pool['spent'] = 0;
            }
            unset($pool);
        } else {
            $modifier = Dnd2024::derive($sheet)['abilities']['constitution'];
            foreach ($selectedPools as $index) {
                $index = (int) $index;
                $pool = $pools[$index] ?? null;
                if ($pool === null || $pool['spent'] >= $pool['total']) {
                    self::invalid('hit_die_indices', 'Dados de vida selecionados não estão disponíveis.');
                }
                $roll = $dice->roll('1d'.$pool['sides']);
                $recovered = min(max(0, $roll['total'] + $modifier), $hpMax - $hpCurrent);
                $hpCurrent += $recovered;
                $pools[$index]['spent']++;
                $healing[] = [
                    'pool_index' => $index,
                    'class_name' => $pool['class_name'],
                    'sides' => $pool['sides'],
                    'roll' => $roll,
                    'modifier' => $modifier,
                    'healing_applied' => $recovered,
                ];
            }
        }
        $sheet['rules_2024']['hit_dice_pools'] = $pools;

        $slotRecovery = $sheet['rules_2024']['slot_recovery'] ?? 'long';
        $restoredSlots = 0;
        if ($slotRecovery === 'short' || ($long && $slotRecovery === 'long')) {
            foreach ($sheet['spell_slots'] ?? [] as $index => $slot) {
                $restoredSlots += $slot['spent'];
                $sheet['spell_slots'][$index]['spent'] = 0;
            }
        }

        return [
            'hp_before' => $hpBefore,
            'hp_after' => $hpCurrent,
            'temporary_hp_before' => $temporaryBefore,
            'temporary_hp_after' => $long ? 0 : $temporaryBefore,
            'hit_dice_healing' => $healing,
            'hit_dice_restored' => $restoredDice,
            'spell_slots_restored' => $restoredSlots,
            'resources_restored' => self::restoreResources($resources, $long ? 'long' : 'short'),
        ];
    }

    private static function restoreResources(array &$resources, string $rest): array
    {
        $changes = [];
        foreach ($resources as $index => $resource) {
            if (($resource['rest'] ?? 'none') !== $rest) {
                continue;
            }
            $maximum = (int) $resource['max'];
            $before = (int) $resource['current'];
            $amount = match ($resource['reset'] ?? 'none') {
                'full' => $maximum,
                'half_up' => intdiv($maximum + 1, 2),
                'half_down' => intdiv($maximum, 2),
                'fixed' => (int) ($resource['reset_value'] ?? 0),
                default => 0,
            };
            $after = min($maximum, $before + $amount);
            if ($after > $before) {
                $resources[$index]['current'] = $after;
                $changes[] = ['resource_index' => $index, 'resource_name' => $resource['name'], 'resource_before' => $before, 'resource_after' => $after];
            }
        }

        return $changes;
    }

    private static function spendResource(array &$resources, array $input, bool $override): array
    {
        $index = (int) ($input['resource_index'] ?? -1);
        $resource = $resources[$index] ?? null;
        if ($resource === null) {
            self::invalid('resource_index', 'Recurso indisponível.');
        }
        $cost = (int) ($input['resource_cost'] ?? 1);
        $before = (int) $resource['current'];
        if ($cost < 1 || $cost > 1000000 || ($cost > $before && ! $override)) {
            self::invalid('resource_cost', 'O custo excede o recurso disponível ou está fora dos limites.');
        }
        $after = max(0, $before - $cost);
        $resources[$index]['current'] = $after;

        return [
            'resource_index' => $index,
            'resource_name' => $resource['name'],
            'resource_before' => $before,
            'resource_after' => $after,
            'resource_cost' => $cost,
            'resource_spent' => $before - $after,
        ];
    }

    private static function castSpell(array &$sheet, array $input, bool $override): array
    {
        $index = (int) ($input['spell_index'] ?? -1);
        $spell = $sheet['spells'][$index] ?? null;
        if ($spell === null) {
            self::invalid('spell_index', 'Magia indisponível.');
        }
        $level = (int) $spell['level'];
        $slot = isset($input['slot_level']) ? (int) $input['slot_level'] : null;
        $ritual = (bool) ($input['ritual'] ?? false);
        if ($ritual && ($level < 1 || ! ($spell['ritual'] ?? false) || ! ($spell['prepared'] ?? false) || $slot !== null)) {
            self::invalid('ritual', 'O ritual exige uma magia preparada com a marca Ritual e dispensa espaço.');
        }
        if ($level === 0 && $slot !== null) {
            self::invalid('slot_level', 'Um truque não consome espaço de magia.');
        }
        if ($level > 0) {
            if (! ($spell['prepared'] ?? false) && ! $override) {
                self::invalid('spell_index', 'Prepare a magia antes de conjurar.');
            }
            if ($slot !== null) {
                self::spendSlot($sheet, $level, $slot);
            } elseif (! $override && ! $ritual) {
                self::invalid('slot_level', 'Selecione um espaço de magia.');
            }
        }

        return [
            'spell_index' => $index,
            'spell_name' => $spell['name'],
            'spell_level' => $level,
            'slot_level' => $slot,
            'slot_spent' => $slot !== null,
            ...($ritual ? ['ritual' => true, 'additional_casting_minutes' => 10] : []),
        ];
    }

    private static function spendSlot(array &$sheet, int $spellLevel, int $slotLevel): void
    {
        if ($slotLevel < $spellLevel || $slotLevel > 9) {
            self::invalid('slot_level', 'O círculo do espaço deve ser igual ou superior ao da magia.');
        }
        foreach ($sheet['spell_slots'] ?? [] as $index => $slot) {
            if ((int) $slot['level'] === $slotLevel && (int) $slot['spent'] < (int) $slot['total']) {
                $sheet['spell_slots'][$index]['spent'] = (int) $slot['spent'] + 1;

                return;
            }
        }
        self::invalid('slot_level', 'Não há espaço disponível no círculo selecionado.');
    }

    private static function invalid(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
