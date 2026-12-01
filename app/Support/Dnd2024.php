<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Dnd2024
{
    public const TEMPLATE = 'dnd5e-2024';

    public const DAMAGE_TYPES = [
        'acid' => 'Ácido', 'bludgeoning' => 'Contundente', 'cold' => 'Frio', 'fire' => 'Fogo',
        'force' => 'Força', 'lightning' => 'Elétrico', 'necrotic' => 'Necrótico', 'piercing' => 'Perfurante',
        'poison' => 'Veneno', 'psychic' => 'Psíquico', 'radiant' => 'Radiante', 'slashing' => 'Cortante', 'thunder' => 'Trovejante',
    ];

    public const ABILITIES = [
        'strength' => 'Força', 'dexterity' => 'Destreza', 'constitution' => 'Constituição',
        'intelligence' => 'Inteligência', 'wisdom' => 'Sabedoria', 'charisma' => 'Carisma',
    ];

    public const SKILLS = [
        'acrobatics' => ['dexterity', 'Acrobacia'],
        'animal-handling' => ['wisdom', 'Lidar com Animais'],
        'arcana' => ['intelligence', 'Arcanismo'],
        'athletics' => ['strength', 'Atletismo'],
        'deception' => ['charisma', 'Enganação'],
        'history' => ['intelligence', 'História'],
        'insight' => ['wisdom', 'Intuição'],
        'intimidation' => ['charisma', 'Intimidação'],
        'investigation' => ['intelligence', 'Investigação'],
        'medicine' => ['wisdom', 'Medicina'],
        'nature' => ['intelligence', 'Natureza'],
        'perception' => ['wisdom', 'Percepção'],
        'performance' => ['charisma', 'Atuação'],
        'persuasion' => ['charisma', 'Persuasão'],
        'religion' => ['intelligence', 'Religião'],
        'sleight-of-hand' => ['dexterity', 'Prestidigitação'],
        'stealth' => ['dexterity', 'Furtividade'],
        'survival' => ['wisdom', 'Sobrevivência'],
    ];

    public static function rules(): array
    {
        $prefix = 'sheet_data.rules_2024';

        return [
            $prefix => ['sometimes', 'prohibited_unless:sheet_data.template,'.self::TEMPLATE, 'array:level,skills,armor,base_ac,shield,ac_override,initiative_override,damage_traits,weapons,hit_dice_pools,slot_recovery'],
            "$prefix.level" => ['sometimes', 'integer', 'between:1,20'],
            "$prefix.skills" => ['sometimes', 'array:'.implode(',', array_keys(self::SKILLS))],
            "$prefix.skills.*" => [Rule::in(['none', 'proficient', 'expertise'])],
            "$prefix.armor" => ['sometimes', Rule::in(['none', 'light', 'medium', 'heavy'])],
            "$prefix.base_ac" => ['sometimes', 'integer', 'between:1,100'],
            "$prefix.shield" => ['sometimes', 'boolean'],
            "$prefix.ac_override" => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            "$prefix.initiative_override" => ['sometimes', 'nullable', 'integer', 'between:-100,100'],
            "$prefix.damage_traits" => ['sometimes', 'array:'.implode(',', array_keys(self::DAMAGE_TYPES))],
            "$prefix.damage_traits.*" => [Rule::in(['normal', 'resistance', 'immunity', 'vulnerability'])],
            ...Dnd2024Weapons::rules(),
            ...Dnd2024Recovery::rules(),
        ];
    }

    public static function normalize(array $input): array
    {
        return [
            'level' => (int) ($input['level'] ?? 1),
            'skills' => (object) ($input['skills'] ?? []),
            'armor' => $input['armor'] ?? 'none',
            'base_ac' => (int) ($input['base_ac'] ?? 10),
            'shield' => (bool) ($input['shield'] ?? false),
            'ac_override' => isset($input['ac_override']) ? (int) $input['ac_override'] : null,
            'initiative_override' => isset($input['initiative_override']) ? (int) $input['initiative_override'] : null,
            'damage_traits' => (object) ($input['damage_traits'] ?? []),
            'weapons' => Dnd2024Weapons::normalize($input['weapons'] ?? []),
            ...Dnd2024Recovery::normalize($input),
        ];
    }

    public static function derive(array $sheet): array
    {
        $config = $sheet['rules_2024'] ?? [];
        $proficiency = 2 + intdiv(($config['level'] ?? 1) - 1, 4);
        $modifiers = [];
        $saves = [];
        foreach (self::ABILITIES as $key => $label) {
            $modifiers[$key] = (int) floor((($sheet['abilities'][$key] ?? 10) - 10) / 2);
            $saves[$key] = $modifiers[$key] + (($sheet['saving_throws'][$key]['proficient'] ?? false) ? $proficiency : 0);
        }
        $skills = [];
        $training = (array) ($config['skills'] ?? []);
        foreach (self::SKILLS as $key => [$ability, $label]) {
            $multiplier = match ($training[$key] ?? 'none') {
                'proficient' => 1,
                'expertise' => 2,
                default => 0,
            };
            $skills[$key] = $modifiers[$ability] + $multiplier * $proficiency;
        }
        $dexterity = $modifiers['dexterity'];
        $armor = $config['armor'] ?? 'none';
        $armorModifier = match ($armor) {
            'medium' => min($dexterity, 2),
            'heavy' => 0,
            default => $dexterity,
        };
        $baseArmor = $armor === 'none' ? 10 : ($config['base_ac'] ?? 10);
        $spellModifier = $modifiers[$sheet['spellcasting']['ability'] ?? ''] ?? null;

        return [
            'proficiency' => $proficiency,
            'abilities' => $modifiers,
            'skills' => $skills,
            'saves' => $saves,
            'passive_perception' => 10 + $skills['perception'],
            'initiative' => $config['initiative_override'] ?? $dexterity,
            'armor_class' => $config['ac_override'] ?? ($baseArmor + $armorModifier + (($config['shield'] ?? false) ? 2 : 0)),
            'spell_dc' => $spellModifier === null ? null : 8 + $proficiency + $spellModifier,
            'spell_attack' => $spellModifier === null ? null : $proficiency + $spellModifier,
        ];
    }

    public static function check(array $sheet, string $kind, ?string $key): array
    {
        if (($sheet['template'] ?? null) !== self::TEMPLATE) {
            throw ValidationException::withMessages(['action' => 'Este personagem precisa de uma ficha D&D 2024.']);
        }
        $values = self::derive($sheet);
        $check = match ($kind) {
            'ability' => isset($values['abilities'][$key]) ? [self::ABILITIES[$key], $values['abilities'][$key]] : null,
            'save' => isset($values['saves'][$key]) ? ['Resistência de '.self::ABILITIES[$key], $values['saves'][$key]] : null,
            'skill' => isset($values['skills'][$key]) ? [self::SKILLS[$key][1], $values['skills'][$key]] : null,
            'initiative' => ['Iniciativa', $values['initiative']],
            'spell-attack' => $values['spell_attack'] === null ? null : ['Ataque mágico', $values['spell_attack']],
            default => null,
        };

        return $check ?? throw ValidationException::withMessages(['check_key' => 'Selecione uma rolagem disponível na ficha.']);
    }

    public static function health(array $sheet, int $current, int $maximum, string $action, int $amount, ?string $damageType): array
    {
        $temporary = $sheet['identity']['temp_hp'] ?? 0;
        $adjusted = $amount;
        if ($action === 'damage') {
            return self::damage($sheet, $current, [['amount' => $amount, 'type' => $damageType]]);
        } elseif ($action === 'heal') {
            $current = min($maximum, $current + $amount);
        } else {
            $temporary = max($temporary, $amount);
        }

        return ['hp' => $current, 'temporary' => $temporary, 'adjusted' => $adjusted];
    }

    public static function damage(array $sheet, int $current, array $components): array
    {
        $totals = [];
        foreach ($components as $component) {
            $type = $component['type'] ?? '';
            $totals[$type] = ($totals[$type] ?? 0) + (int) $component['amount'];
        }
        $traits = (array) ($sheet['rules_2024']['damage_traits'] ?? []);
        $adjusted = 0;
        foreach ($totals as $type => $amount) {
            $adjusted += match ($traits[$type] ?? 'normal') {
                'resistance' => intdiv($amount, 2),
                'immunity' => 0,
                'vulnerability' => $amount * 2,
                default => $amount,
            };
        }
        $temporary = $sheet['identity']['temp_hp'] ?? 0;

        return [
            'hp' => max(0, $current - max(0, $adjusted - $temporary)),
            'temporary' => max(0, $temporary - $adjusted),
            'adjusted' => $adjusted,
        ];
    }
}
