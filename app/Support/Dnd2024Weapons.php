<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Dnd2024Weapons
{
    private const FIELDS = [
        'name', 'category', 'attack_type', 'quantity', 'equipped', 'proficient', 'finesse', 'thrown',
        'ability', 'damage_dice', 'versatile_dice', 'additional_dice', 'damage_type', 'attack_bonus',
        'damage_bonus', 'attack_override', 'damage_override', 'range', 'properties', 'mastery', 'notes',
    ];

    public static function rules(): array
    {
        $weapons = 'sheet_data.rules_2024.weapons';
        $item = "$weapons.*";
        $optionalString = fn (int $max) => ['sometimes', 'nullable', 'string', "max:$max"];
        $bonus = ['sometimes', 'integer', 'between:-100,100'];
        $override = ['sometimes', 'nullable', 'integer', 'between:-100,100'];
        $dice = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && self::damageTerms($value) === null) {
                $fail('Use somas de dados ou valores fixos, com até oito parcelas e cinquenta dados.');
            }
        };

        return [
            $weapons => ['sometimes', 'array', 'list', 'max:40'],
            $item => ['required', 'array:'.implode(',', self::FIELDS), self::validateWeapon(...)],
            "$item.name" => ['required', 'string', 'max:80'],
            "$item.category" => ['required', Rule::in(['simple', 'martial', 'custom', 'unarmed'])],
            "$item.attack_type" => ['required', Rule::in(['melee', 'ranged'])],
            "$item.quantity" => ['sometimes', 'integer', 'between:0,999'],
            "$item.equipped" => ['sometimes', 'boolean'],
            "$item.proficient" => ['sometimes', 'boolean'],
            "$item.finesse" => ['sometimes', 'boolean'],
            "$item.thrown" => ['sometimes', 'boolean'],
            "$item.ability" => ['sometimes', 'nullable', Rule::in(['strength', 'dexterity'])],
            "$item.damage_dice" => ["required_unless:$item.category,unarmed", 'nullable', 'string', 'max:64', $dice],
            "$item.versatile_dice" => [...$optionalString(64), $dice],
            "$item.additional_dice" => [...$optionalString(64), $dice],
            "$item.damage_type" => ["required_unless:$item.category,unarmed", 'nullable', Rule::in(array_keys(Dnd2024::DAMAGE_TYPES))],
            "$item.attack_bonus" => $bonus,
            "$item.damage_bonus" => $bonus,
            "$item.attack_override" => $override,
            "$item.damage_override" => $override,
            "$item.range" => $optionalString(80),
            "$item.properties" => $optionalString(250),
            "$item.mastery" => $optionalString(80),
            "$item.notes" => $optionalString(500),
        ];
    }

    /** Normalize rows after validation while preserving their order within the saved revision. */
    public static function normalize(array $weapons): array
    {
        return array_map(static function (array $weapon): array {
            $unarmed = $weapon['category'] === 'unarmed';

            return [
                'name' => trim($weapon['name']),
                'category' => $weapon['category'],
                'attack_type' => $unarmed ? 'melee' : $weapon['attack_type'],
                'quantity' => (int) ($weapon['quantity'] ?? 1),
                'equipped' => (bool) ($weapon['equipped'] ?? true),
                'proficient' => $unarmed || (bool) ($weapon['proficient'] ?? false),
                'finesse' => ! $unarmed && (bool) ($weapon['finesse'] ?? false),
                'thrown' => ! $unarmed && (bool) ($weapon['thrown'] ?? false),
                'ability' => $unarmed ? 'strength' : ($weapon['ability'] ?? null),
                'damage_dice' => $unarmed ? '1' : self::cleanDice($weapon['damage_dice']),
                'versatile_dice' => ! $unarmed && isset($weapon['versatile_dice']) ? self::cleanDice($weapon['versatile_dice']) : null,
                'additional_dice' => isset($weapon['additional_dice']) ? self::cleanDice($weapon['additional_dice']) : null,
                'damage_type' => $unarmed ? 'bludgeoning' : $weapon['damage_type'],
                'attack_bonus' => (int) ($weapon['attack_bonus'] ?? 0),
                'damage_bonus' => (int) ($weapon['damage_bonus'] ?? 0),
                'attack_override' => isset($weapon['attack_override']) ? (int) $weapon['attack_override'] : null,
                'damage_override' => isset($weapon['damage_override']) ? (int) $weapon['damage_override'] : null,
                'range' => $weapon['range'] ?? null,
                'properties' => $weapon['properties'] ?? null,
                'mastery' => $weapon['mastery'] ?? null,
                'notes' => $weapon['notes'] ?? null,
            ];
        }, $weapons);
    }

    /**
     * Build the expression from the weapon and ability scores stored in the same sheet revision.
     *
     * @return array{label: string, modifier: int, expression: string, weapon_name: string, damage_type: string, weapon_use: string}
     */
    public static function roll(array $sheet, int $index, string $kind, string $mode = 'normal', int $manual = 0, string $weaponUse = 'normal'): array
    {
        if (($sheet['template'] ?? null) !== Dnd2024::TEMPLATE) {
            self::reject('action', 'Este personagem precisa de uma ficha D&D 2024.');
        }
        $weapon = $sheet['rules_2024']['weapons'][$index] ?? null;
        if (! is_array($weapon) || ! ($weapon['equipped'] ?? false) || ($weapon['quantity'] ?? 0) < 1) {
            self::reject('weapon_index', 'Escolha uma arma equipada e com quantidade disponível.');
        }
        if ($manual < -100 || $manual > 100) {
            self::reject('manual_adjustment', 'O ajuste manual deve estar entre -100 e 100.');
        }

        $versatile = $weapon['versatile_dice'] ?? null;
        if (! in_array($weaponUse, ['normal', 'thrown', 'versatile'], true)
            || ($weaponUse === 'thrown' && ! ($weapon['thrown'] ?? false))
            || ($weaponUse === 'versatile' && $versatile === null)) {
            self::reject('weapon_use', 'O modo de uso não está disponível para esta arma.');
        }

        $values = Dnd2024::derive($sheet);
        $abilityModifier = $values['abilities'][self::ability($weapon)];
        [$label, $base, $modifier] = match ($kind) {
            'weapon-attack' => [
                'Ataque com arma',
                match ($mode) {
                    'normal' => '1d20',
                    'advantage' => '2d20kh1',
                    'disadvantage' => '2d20kl1',
                    default => self::reject('roll_mode', 'Escolha um modo válido para a rolagem.'),
                },
                $weapon['attack_override'] ?? ($abilityModifier + $weapon['attack_bonus'] + ($weapon['proficient'] ? $values['proficiency'] : 0)),
            ],
            'weapon-damage', 'weapon-critical' => [
                $kind === 'weapon-critical' ? 'Dano crítico' : 'Dano de arma',
                self::damageBase($weaponUse === 'versatile' ? $versatile : $weapon['damage_dice'], $kind === 'weapon-critical'),
                $weapon['damage_override'] ?? ($abilityModifier + $weapon['damage_bonus']),
            ],
            'weapon-extra' => ['Dano adicional', self::damageBase($weapon['additional_dice'] ?? null, false), 0],
            default => self::reject('check_kind', 'Escolha uma rolagem válida para a arma.'),
        };

        return [
            'label' => $label,
            'modifier' => $modifier,
            'expression' => $base.sprintf('%+d', $modifier).($manual === 0 ? '' : sprintf('%+d', $manual)),
            'weapon_name' => $weapon['name'],
            'damage_type' => $weapon['damage_type'],
            'weapon_use' => $weaponUse,
        ];
    }

    private static function validateWeapon(string $attribute, mixed $weapon, Closure $fail): void
    {
        if (! is_array($weapon)) {
            return;
        }
        $unarmed = ($weapon['category'] ?? null) === 'unarmed';
        if ($unarmed && (($weapon['attack_type'] ?? null) !== 'melee'
            || ($weapon['finesse'] ?? false) || ($weapon['thrown'] ?? false) || isset($weapon['versatile_dice']))) {
            $fail('O ataque desarmado usa o modo corpo a corpo.');
        }
        if (isset($weapon['ability']) && $weapon['ability'] !== self::ability($weapon)) {
            $fail('Escolha o atributo padrão do ataque ou use uma arma com Acuidade.');
        }
        if (isset($weapon['versatile_dice']) && ($weapon['attack_type'] ?? null) !== 'melee') {
            $fail('A opção Versátil é usada em ataques corpo a corpo.');
        }
    }

    private static function ability(array $weapon): string
    {
        if (($weapon['category'] ?? null) === 'unarmed') {
            return 'strength';
        }
        if (($weapon['finesse'] ?? false) && in_array($weapon['ability'] ?? null, ['strength', 'dexterity'], true)) {
            return $weapon['ability'];
        }

        return ($weapon['attack_type'] ?? null) === 'ranged' ? 'dexterity' : 'strength';
    }

    private static function damageBase(?string $expression, bool $critical): string
    {
        $terms = $expression === null ? null : self::damageTerms($expression);
        if ($terms === null) {
            self::reject('weapon_index', 'Esta arma não possui uma fórmula válida para o dano solicitado.');
        }

        return implode('+', array_map(static fn (array $term) => $term['sides'] === null
            ? (string) $term['value']
            : ($term['value'] * ($critical ? 2 : 1)).'d'.$term['sides'], $terms));
    }

    /** @return list<array{value: int, sides: int|null}>|null */
    private static function damageTerms(string $expression): ?array
    {
        $terms = explode('+', self::cleanDice($expression));
        if (strlen($expression) > 64 || count($terms) > 8) {
            return null;
        }
        $parsed = [];
        $dice = 0;
        foreach ($terms as $term) {
            if (preg_match('/^([1-9]\d?)d(4|6|8|10|12|20|100)$/D', $term, $parts)) {
                $dice += (int) $parts[1];
                $parsed[] = ['value' => (int) $parts[1], 'sides' => (int) $parts[2]];
            } elseif (preg_match('/^\d{1,3}$/D', $term)) {
                $parsed[] = ['value' => (int) $term, 'sides' => null];
            } else {
                return null;
            }
        }

        // Leave room for critical doubles and the shared dice engine's 100-die limit.
        return $dice <= 50 ? $parsed : null;
    }

    private static function cleanDice(string $value): string
    {
        return strtolower(preg_replace('/\s+/', '', $value) ?? '');
    }

    private static function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
