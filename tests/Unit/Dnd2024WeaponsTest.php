<?php

namespace Tests\Unit;

use App\Services\DiceExpression;
use App\Support\Dnd2024;
use App\Support\Dnd2024Weapons;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Dnd2024WeaponsTest extends TestCase
{
    public function test_attack_uses_the_saved_proficiency_ability_and_bonuses(): void
    {
        $sheet = $this->sheet([
            $this->weapon(['proficient' => true, 'attack_bonus' => 1]),
            $this->weapon(['attack_type' => 'ranged']),
            $this->weapon(['finesse' => true, 'ability' => 'dexterity', 'proficient' => true, 'thrown' => true]),
        ]);

        $this->assertSame('1d20+2', Dnd2024Weapons::roll($sheet, 0, 'weapon-attack')['expression']);
        $this->assertSame('2d20kl1+3', Dnd2024Weapons::roll($sheet, 1, 'weapon-attack', 'disadvantage')['expression']);
        $this->assertSame('2d20kh1+6-1', Dnd2024Weapons::roll($sheet, 2, 'weapon-attack', 'advantage', -1, 'thrown')['expression']);
        $this->assertSame('1d8+3', Dnd2024Weapons::roll($sheet, 2, 'weapon-damage', weaponUse: 'thrown')['expression']);
    }

    public function test_critical_doubles_dice_and_preserves_flat_modifiers(): void
    {
        $sheet = $this->sheet([$this->weapon([
            'damage_dice' => '1d8+1d6+2', 'versatile_dice' => '1d10+1d6+2', 'additional_dice' => '1d4',
            'damage_bonus' => 3,
        ])]);

        $damage = Dnd2024Weapons::roll($sheet, 0, 'weapon-damage', weaponUse: 'versatile');
        $critical = Dnd2024Weapons::roll($sheet, 0, 'weapon-critical', manual: 1, weaponUse: 'versatile');
        $this->assertSame('1d10+1d6+2+1', $damage['expression']);
        $this->assertSame('2d10+2d6+2+1+1', $critical['expression']);
        $this->assertSame('Dano crítico', $critical['label']);
        $this->assertSame('versatile', $critical['weapon_use']);
        $this->assertSame('slashing', $critical['damage_type']);
        $this->assertSame('1d4+0', Dnd2024Weapons::roll($sheet, 0, 'weapon-extra')['expression']);
        $this->assertSame(2, (new DiceExpression)->roll($critical['expression'])['components'][0]['count']);
    }

    public function test_unarmed_damage_is_fixed_and_saved_overrides_are_explicit(): void
    {
        $sheet = $this->sheet([
            ['name' => 'Ataque desarmado', 'category' => 'unarmed', 'attack_type' => 'melee'],
            $this->weapon(['attack_override' => 0, 'damage_override' => 8, 'damage_bonus' => 100]),
        ]);

        $unarmed = Dnd2024Weapons::roll($sheet, 0, 'weapon-critical');
        $this->assertSame('1-2', $unarmed['expression']);
        $this->assertSame('bludgeoning', $unarmed['damage_type']);
        $this->assertSame('1d20+1', Dnd2024Weapons::roll($sheet, 0, 'weapon-attack')['expression']);
        $this->assertSame('1d20+0', Dnd2024Weapons::roll($sheet, 1, 'weapon-attack')['expression']);
        $this->assertSame('1d8+8', Dnd2024Weapons::roll($sheet, 1, 'weapon-damage')['expression']);
    }

    public function test_roll_rejects_weapons_that_are_not_equipped(): void
    {
        $this->expectException(ValidationException::class);
        Dnd2024Weapons::roll($this->sheet([$this->weapon(['equipped' => false])]), 0, 'weapon-attack');
    }

    public function test_validation_rejects_incompatible_attributes_and_invalid_damage(): void
    {
        $sheet = ['sheet_data' => ['rules_2024' => ['weapons' => [
            $this->weapon(['ability' => 'dexterity']),
            $this->weapon(['damage_dice' => '0d6']),
            $this->weapon(['damage_dice' => '26d6+25d6']),
            $this->weapon(['damage_dice' => '1d6-1']),
            $this->weapon(['attack_type' => 'ranged', 'versatile_dice' => '1d10']),
            ['name' => 'Ataque sem dano', 'category' => 'simple', 'attack_type' => 'melee'],
        ]]]];

        $validator = Validator::make($sheet, Dnd2024Weapons::rules());
        $this->assertTrue($validator->fails());
        foreach (['0', '1.damage_dice', '2.damage_dice', '3.damage_dice', '4', '5.damage_dice', '5.damage_type'] as $field) {
            $this->assertTrue($validator->errors()->has('sheet_data.rules_2024.weapons.'.$field), $field);
        }
    }

    private function weapon(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Sabre de treino',
            'category' => 'simple',
            'attack_type' => 'melee',
            'damage_dice' => '1d8',
            'damage_type' => 'slashing',
        ], $overrides);
    }

    private function sheet(array $weapons): array
    {
        $rules = ['level' => 5, 'weapons' => $weapons];
        Validator::make(['sheet_data' => ['rules_2024' => $rules]], Dnd2024Weapons::rules())->validate();
        $rules['weapons'] = Dnd2024Weapons::normalize($weapons);

        return [
            'template' => Dnd2024::TEMPLATE,
            'rules_2024' => $rules,
            'abilities' => ['strength' => 7, 'dexterity' => 16],
        ];
    }
}
