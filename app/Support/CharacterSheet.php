<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Independent bounded data contract. No Lua, XML, formulas or NDB execution. */
class CharacterSheet
{
    public const ABILITIES = ['strength', 'dexterity', 'constitution', 'intelligence', 'wisdom', 'charisma'];

    private const IDENTITY_TEXT = ['class_level', 'background', 'player_name', 'race', 'alignment', 'hit_dice'];
    private const IDENTITY_UNSIGNED = ['experience', 'proficiency', 'passive_perception', 'armor_class', 'speed', 'temp_hp'];
    private const IDENTITY_SIGNED = ['initiative', 'ability_bonus', 'save_bonus'];
    private const TRAITS_SHORT = ['age', 'height', 'weight', 'eyes', 'skin', 'hair'];
    private const TRAITS_LONG = ['appearance', 'personality', 'ideals', 'bonds', 'flaws', 'proficiencies', 'class_features', 'racial_traits', 'feats', 'allies', 'history'];
    private const INVENTORY_NUMBERS = ['copper', 'silver', 'electrum', 'gold', 'platinum', 'load', 'capacity'];
    private const LISTS = [
        'skills' => [40, ['name' => 'name', 'modifier' => 'signed', 'proficient' => 'bool']],
        'equipment' => [100, ['name' => 'name', 'weight' => 'number', 'properties' => 'text', 'range' => 'short', 'attack' => 'short', 'damage' => 'short', 'type' => 'short', 'ammunition' => 'number', 'quantity' => 'number']],
        'defenses' => [40, ['name' => 'name', 'weight' => 'number', 'type' => 'short', 'active' => 'bool', 'armor_class' => 'number', 'disadvantage' => 'bool', 'properties' => 'text']],
        'spell_slots' => [9, ['level' => 'level', 'total' => 'requiredNumber', 'spent' => 'requiredNumber']],
        'spells' => [200, ['name' => 'name', 'level' => 'spellLevel', 'prepared' => 'bool', 'ritual' => 'bool', 'casting_time' => 'short', 'range' => 'short', 'components' => 'short', 'duration' => 'short', 'attack' => 'short', 'save' => 'short', 'damage' => 'short', 'description' => 'description', 'effect' => 'effect']],
    ];

    private static function identityKeys(): array
    {
        return [...self::IDENTITY_TEXT, ...self::IDENTITY_UNSIGNED, ...self::IDENTITY_SIGNED, 'inspiration', 'death_successes', 'death_failures'];
    }

    public static function defaults(): array
    {
        $identity = array_fill_keys(self::IDENTITY_TEXT, '');
        $identity += array_fill_keys([...self::IDENTITY_UNSIGNED, ...self::IDENTITY_SIGNED, 'death_successes', 'death_failures'], 0);
        $identity['inspiration'] = false;

        return [
            'template' => 'dnd5',
            'identity' => $identity,
            'abilities' => array_fill_keys(self::ABILITIES, 10),
            'saving_throws' => array_fill_keys(self::ABILITIES, ['modifier' => 0, 'proficient' => false]),
            'skills' => [],
            'traits' => array_fill_keys([...self::TRAITS_SHORT, ...self::TRAITS_LONG], ''),
            'equipment' => [], 'defenses' => [],
            'attack_options' => ['critical_range' => 20, 'critical_extra_dice' => 0, 'reroll_ones' => false, 'reroll_twos' => false],
            'inventory' => ['text' => '', ...array_fill_keys(self::INVENTORY_NUMBERS, 0)],
            'spellcasting' => ['class' => '', 'ability' => '', 'dc' => 0, 'dc_bonus' => 0, 'attack_bonus' => 0, 'sp_ki' => 0, 'extra_attack' => 0],
            'spell_slots' => [], 'spells' => [],
        ];
    }

    public static function rules(): array
    {
        $object = fn (array $keys) => ['sometimes', 'array:'.implode(',', $keys)];
        $text = fn (int $max) => ['sometimes', 'nullable', 'string', 'max:'.$max];
        $number = fn (int $min = 0, int $max = 1000000) => ['sometimes', 'integer', "between:$min,$max"];
        $rules = [
            'sheet_data' => [...$object([...array_keys(self::defaults()), 'rules_2024']), function ($attribute, $value, $fail) {
                if (strlen(json_encode($value, JSON_THROW_ON_ERROR)) > 131072) $fail('A ficha excede 128 KiB.');
                if ($value !== [] && ! isset($value['template'])) $fail('Selecione o modelo da ficha.');
            }],
            'sheet_data.template' => ['sometimes', 'required', Rule::in(['dnd5', Dnd2024::TEMPLATE])],
            ...Dnd2024::rules(),
            'sheet_data.identity' => $object(self::identityKeys()),
            'sheet_data.abilities' => $object(self::ABILITIES),
            'sheet_data.saving_throws' => $object(self::ABILITIES),
            'sheet_data.traits' => $object([...self::TRAITS_SHORT, ...self::TRAITS_LONG]),
            'sheet_data.inventory' => $object(['text', ...self::INVENTORY_NUMBERS]),
            'sheet_data.inventory.text' => $text(12000),
            'sheet_data.attack_options' => $object(['critical_range', 'critical_extra_dice', 'reroll_ones', 'reroll_twos']),
            'sheet_data.attack_options.critical_range' => $number(2, 20),
            'sheet_data.attack_options.critical_extra_dice' => $number(0, 100),
            'sheet_data.attack_options.reroll_ones' => ['sometimes', 'boolean'],
            'sheet_data.attack_options.reroll_twos' => ['sometimes', 'boolean'],
            'sheet_data.spellcasting' => $object(['class', 'ability', 'dc', 'dc_bonus', 'attack_bonus', 'sp_ki', 'extra_attack']),
            'sheet_data.spellcasting.class' => $text(200),
            'sheet_data.spellcasting.ability' => ['sometimes', 'nullable', Rule::in(self::ABILITIES)],
        ];
        foreach (self::IDENTITY_TEXT as $key) $rules['sheet_data.identity.'.$key] = $text(200);
        foreach (self::IDENTITY_UNSIGNED as $key) $rules['sheet_data.identity.'.$key] = $number();
        foreach (self::IDENTITY_SIGNED as $key) $rules['sheet_data.identity.'.$key] = $number(-1000000);
        foreach (['death_successes', 'death_failures'] as $key) $rules['sheet_data.identity.'.$key] = $number(0, 3);
        $rules['sheet_data.identity.inspiration'] = ['sometimes', 'boolean'];
        foreach (self::ABILITIES as $key) {
            $rules['sheet_data.abilities.'.$key] = $number(1, 30);
            $rules['sheet_data.saving_throws.'.$key] = $object(['modifier', 'proficient']);
            $rules['sheet_data.saving_throws.'.$key.'.modifier'] = $number(-1000000);
            $rules['sheet_data.saving_throws.'.$key.'.proficient'] = ['sometimes', 'boolean'];
        }
        foreach (self::TRAITS_SHORT as $key) $rules['sheet_data.traits.'.$key] = $text(200);
        foreach (self::TRAITS_LONG as $key) $rules['sheet_data.traits.'.$key] = $text(12000);
        foreach (self::INVENTORY_NUMBERS as $key) $rules['sheet_data.inventory.'.$key] = $number();
        foreach (['dc', 'sp_ki', 'extra_attack'] as $key) $rules['sheet_data.spellcasting.'.$key] = $number();
        foreach (['dc_bonus', 'attack_bonus'] as $key) $rules['sheet_data.spellcasting.'.$key] = $number(-1000000);

        foreach (self::LISTS as $list => [$max, $fields]) {
            $rules['sheet_data.'.$list] = ['sometimes', 'array', 'list', 'max:'.$max];
            $rules['sheet_data.'.$list.'.*'] = ['array:'.implode(',', array_keys($fields))];
            foreach ($fields as $field => $kind) {
                $rules['sheet_data.'.$list.'.*.'.$field] = match ($kind) {
                    'name' => ['required', 'string', 'max:200'],
                    'level' => ['required', 'integer', 'between:1,9', 'distinct'],
                    'spellLevel' => ['required', 'integer', 'between:0,9'],
                    'requiredNumber' => ['required', 'integer', 'between:0,1000000'],
                    'signed' => $number(-1000000),
                    'number' => $number(),
                    'bool' => ['sometimes', 'boolean'],
                    'text' => $text(2000),
                    'description' => $text(8000),
                    'effect' => $object(['version', 'type', 'dice', 'damage_type', 'concentration', 'save_ability']),
                    default => $text(200),
                };
            }
        }

        $prefix = 'sheet_data.spells.*.effect';
        $rules["$prefix.version"] = ['required_with:'.$prefix, Rule::in([1])];
        $rules["$prefix.type"] = ['required_with:'.$prefix, Rule::in(['damage', 'heal'])];
        $rules["$prefix.dice"] = ['required_with:'.$prefix, 'string', 'regex:/\A(?:[1-9][0-9]?)d(?:4|6|8|10|12|20|100)(?:[+-][0-9]{1,3})?\z/i'];
        $rules["$prefix.damage_type"] = ['sometimes', Rule::in(array_keys(Dnd2024::DAMAGE_TYPES))];
        $rules["$prefix.concentration"] = ['sometimes', 'boolean'];
        $rules["$prefix.save_ability"] = ['sometimes', Rule::in(self::ABILITIES)];

        return $rules;
    }

    /** Called only with Laravel-validated input; whole-document replacement. */
    public static function normalize(array $input): array
    {
        if ($input === []) return [];
        foreach ($input['spell_slots'] ?? [] as $index => $slot) {
            if ($slot['spent'] > $slot['total']) {
                throw ValidationException::withMessages(["sheet_data.spell_slots.$index.spent" => 'Espaços gastos excedem o total.']);
            }
        }
        $result = self::defaults();
        foreach ($input as $key => $value) {
            $result[$key] = in_array($key, ['identity', 'abilities', 'traits', 'inventory', 'spellcasting', 'attack_options'])
                ? array_replace($result[$key], $value) : $value;
        }
        $result['saving_throws'] = self::defaults()['saving_throws'];
        foreach ($input['saving_throws'] ?? [] as $ability => $save) {
            $result['saving_throws'][$ability] = array_replace($result['saving_throws'][$ability], $save);
        }
        foreach (self::LISTS as $list => [$max, $fields]) {
            $result[$list] = array_map(function (array $entry) use ($fields, $input) {
                $item = [];
                foreach ($fields as $key => $kind) {
                    $value = $entry[$key] ?? null;
                    if ($key === 'ritual' && (! $value || $input['template'] !== Dnd2024::TEMPLATE)) {
                        continue;
                    }
                    if ($kind === 'effect') {
                        if ($value !== null) {
                            if ($input['template'] !== Dnd2024::TEMPLATE || ! isset($value['dice'], $value['type'], $value['version'])
                                || ($value['type'] === 'damage' && ! isset($value['damage_type']))
                                || ($value['type'] === 'heal' && (isset($value['damage_type']) || isset($value['save_ability'])))) {
                                throw ValidationException::withMessages(['sheet_data.spells' => 'Configure um efeito de magia válido para D&D 2024.']);
                            }
                            $item[$key] = [...$value, 'version' => 1, 'concentration' => (bool) ($value['concentration'] ?? false)];
                        }
                        continue;
                    }
                    $item[$key] = match ($kind) {
                        'bool' => (bool) $value,
                        'number', 'signed', 'level', 'spellLevel', 'requiredNumber' => (int) $value,
                        default => $value ?? '',
                    };
                }
                return $item;
            }, $result[$list]);
        }
        $castDefaults = function (array &$values, array $defaults) use (&$castDefaults) {
            foreach ($defaults as $key => $default) {
                if (is_array($default) && $default !== []) $castDefaults($values[$key], $default);
                elseif (is_int($default)) $values[$key] = (int) $values[$key];
                elseif (is_bool($default)) $values[$key] = (bool) $values[$key];
            }
        };
        $castDefaults($result, self::defaults());
        // Convert nullable textual blanks to stable empty strings; never execute them.
        array_walk_recursive($result, function (&$value) { if ($value === null) $value = ''; });
        unset($result['rules_2024']);
        if ($result['template'] === Dnd2024::TEMPLATE) {
            $result['rules_2024'] = Dnd2024::normalize($input['rules_2024'] ?? []);
        }
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 131072) {
            throw ValidationException::withMessages(['sheet_data' => 'A ficha normalizada excede 128 KiB.']);
        }

        return $result;
    }
}
