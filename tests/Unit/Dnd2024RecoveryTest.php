<?php

namespace Tests\Unit;

use App\Services\DiceExpression;
use App\Support\CharacterSheet;
use App\Support\Dnd2024;
use App\Support\Dnd2024Recovery;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Dnd2024RecoveryTest extends TestCase
{
    public function test_short_rest_consumes_selected_class_dice_and_caps_each_healing_roll(): void
    {
        $sheet = $this->sheet();
        $sheet['abilities']['constitution'] = 6;
        $resources = [
            ['name' => 'Surto', 'current' => 1, 'max' => 5, 'rest' => 'short', 'reset' => 'half_up'],
            ['name' => 'Reserva', 'current' => 0, 'max' => 4, 'rest' => 'long', 'reset' => 'full'],
        ];
        $dice = $this->createMock(DiceExpression::class);
        $dice->expects($this->exactly(3))->method('roll')->willReturnMap([
            ['1d6', ['expression' => '1d6', 'components' => [], 'total' => 1]],
            ['1d8', ['expression' => '1d8', 'components' => [], 'total' => 7]],
        ]);

        $result = Dnd2024Recovery::command($sheet, $resources, 5, 11, 'short-rest', ['hit_die_indices' => [0, 1, 1]], $dice);

        $this->assertSame(11, $result['hp_current']);
        $this->assertSame([0, 5, 1], array_column($result['summary']['hit_dice_healing'], 'healing_applied'));
        $this->assertSame([-2, -2, -2], array_column($result['summary']['hit_dice_healing'], 'modifier'));
        $this->assertSame([2, 2], array_column($result['sheet_data']['rules_2024']['hit_dice_pools'], 'spent'));
        $this->assertSame(3, $result['sheet_data']['identity']['temp_hp']);
        $this->assertSame(1, $result['sheet_data']['spell_slots'][0]['spent']);
        $this->assertSame([4, 0], array_column($result['resources'], 'current'));
    }

    public function test_long_rest_restores_all_expended_hit_dice_and_only_eligible_resources(): void
    {
        $resources = [
            ['name' => 'Ímpeto', 'current' => '1', 'max' => '5', 'rest' => 'long', 'reset' => 'half_down'],
            ['name' => 'Cargas', 'current' => '4', 'max' => '5', 'rest' => 'long', 'reset' => 'fixed', 'reset_value' => '3'],
            ['name' => 'Foco', 'current' => 0, 'max' => 4, 'rest' => 'long', 'reset' => 'none'],
            ['name' => 'Surto', 'current' => 0, 'max' => 3, 'rest' => 'short', 'reset' => 'full'],
            ['name' => 'Reserva antiga', 'current' => 0, 'max' => 2],
        ];
        $result = Dnd2024Recovery::command($this->sheet(), $resources, 2, 11, 'long-rest', [], new DiceExpression);

        $this->assertSame(11, $result['hp_current']);
        $this->assertSame(0, $result['sheet_data']['identity']['temp_hp']);
        $this->assertSame([0, 0], array_column($result['sheet_data']['rules_2024']['hit_dice_pools'], 'spent'));
        $this->assertSame(1, $result['summary']['hit_dice_restored']);
        $this->assertSame([0, 0], array_column($result['sheet_data']['spell_slots'], 'spent'));
        $this->assertSame(3, $result['summary']['spell_slots_restored']);
        $this->assertSame([3, 5, 0, 0, 0], array_column($result['resources'], 'current'));
        $this->assertSame([0, 1], array_column($result['summary']['resources_restored'], 'resource_index'));
    }

    #[DataProvider('slotRestorationPolicies')]
    public function test_spell_slot_restoration_depends_on_the_configured_policy(string $policy, string $action, int $spent): void
    {
        $sheet = $this->sheet();
        $sheet['rules_2024']['slot_recovery'] = $policy;
        $result = Dnd2024Recovery::command($sheet, [], 5, 11, $action, [], new DiceExpression);

        $this->assertSame($spent, $result['sheet_data']['spell_slots'][0]['spent']);
    }

    public static function slotRestorationPolicies(): array
    {
        return [
            'pact short' => ['short', 'short-rest', 0],
            'pact long' => ['short', 'long-rest', 0],
            'manual short' => ['manual', 'short-rest', 1],
            'manual long' => ['manual', 'long-rest', 1],
        ];
    }

    public function test_casting_expends_the_selected_higher_slot_and_cantrips_leave_slots_unchanged(): void
    {
        $sheet = $this->sheet();
        $dice = new DiceExpression;
        $cast = Dnd2024Recovery::command($sheet, [], 5, 11, 'cast-spell', ['spell_index' => 0, 'slot_level' => 3], $dice);
        $this->assertSame([1, 3], array_column($cast['sheet_data']['spell_slots'], 'spent'));
        $this->assertSame(3, $cast['summary']['slot_level']);

        $cantrip = Dnd2024Recovery::command($cast['sheet_data'], [], 5, 11, 'cast-spell', ['spell_index' => 1], $dice);
        $this->assertFalse($cantrip['summary']['slot_spent']);
        $this->assertSame($cast['sheet_data']['spell_slots'], $cantrip['sheet_data']['spell_slots']);
    }

    #[DataProvider('invalidCommands')]
    public function test_invalid_commands_fail_with_a_field_error(string $action, array $input, int $hp, string $field): void
    {
        $this->expectException(ValidationException::class);
        $resources = [['name' => 'Cargas', 'current' => 2, 'max' => 2]];

        try {
            Dnd2024Recovery::command($this->sheet(), $resources, $hp, 11, $action, $input, new DiceExpression);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
            throw $exception;
        }
    }

    public static function invalidCommands(): array
    {
        return [
            'short rest at zero' => ['short-rest', [], 0, 'action'],
            'long rest at zero' => ['long-rest', [], 0, 'action'],
            'overspent class pool' => ['short-rest', ['hit_die_indices' => [0, 0]], 1, 'hit_die_indices'],
            'unknown class pool' => ['short-rest', ['hit_die_indices' => [2]], 1, 'hit_die_indices'],
            'insufficient resource' => ['spend-resource', ['resource_index' => 0, 'resource_cost' => 3], 5, 'resource_cost'],
            'unprepared' => ['cast-spell', ['spell_index' => 2, 'slot_level' => 3], 5, 'spell_index'],
            'slot too low' => ['cast-spell', ['spell_index' => 0, 'slot_level' => 1], 5, 'slot_level'],
            'no slots left' => ['cast-spell', ['spell_index' => 3, 'slot_level' => 1], 5, 'slot_level'],
            'missing slot' => ['cast-spell', ['spell_index' => 0], 5, 'slot_level'],
            'slot selected for cantrip' => ['cast-spell', ['spell_index' => 1, 'slot_level' => 3], 5, 'slot_level'],
        ];
    }

    public function test_authorized_override_represents_manual_exceptions_without_negative_balances(): void
    {
        $sheet = $this->sheet();
        $resources = [['name' => 'Cargas', 'current' => 2, 'max' => 2]];
        $dice = new DiceExpression;

        $spend = Dnd2024Recovery::command($sheet, $resources, 5, 11, 'spend-resource', ['resource_index' => 0], $dice);
        $this->assertSame(1, $spend['resources'][0]['current']);
        $spend = Dnd2024Recovery::command($sheet, $resources, 5, 11, 'spend-resource', ['resource_index' => 0, 'resource_cost' => 4, 'override' => true], $dice);
        $this->assertSame(0, $spend['resources'][0]['current']);
        $this->assertSame(4, $spend['summary']['resource_cost']);
        $this->assertSame(2, $spend['summary']['resource_spent']);

        $cast = Dnd2024Recovery::command($sheet, $resources, 5, 11, 'cast-spell', ['spell_index' => 2, 'override' => true], $dice);
        $this->assertTrue($cast['summary']['override']);
        $this->assertFalse($cast['summary']['slot_spent']);
        $this->assertSame($sheet['spell_slots'], $cast['sheet_data']['spell_slots']);

        $rest = Dnd2024Recovery::command($sheet, $resources, 0, 11, 'long-rest', ['override' => true], $dice);
        $this->assertSame(11, $rest['hp_current']);
    }

    public function test_legacy_2024_sheet_has_conservative_recovery_defaults(): void
    {
        $this->assertSame(['hit_dice_pools' => [], 'slot_recovery' => 'long'], Dnd2024Recovery::normalize([]));

        $sheet = $this->sheet();
        unset($sheet['rules_2024']);
        $result = Dnd2024Recovery::command($sheet, [], 5, 11, 'short-rest', [], new DiceExpression);
        $this->assertSame(1, $result['sheet_data']['spell_slots'][0]['spent']);
    }

    public function test_normalization_checks_the_combined_multiclass_budget(): void
    {
        $rules = $this->sheet()['rules_2024'];
        $rules['level'] = 3;
        $this->expectException(ValidationException::class);

        Dnd2024Recovery::normalize($rules);
    }

    public function test_sheet_validation_and_normalization_preserve_class_dice_and_reject_duplicates(): void
    {
        $sheet = $this->sheet();
        $validated = Validator::make(['sheet_data' => $sheet], CharacterSheet::rules())->validate();
        $normalized = CharacterSheet::normalize($validated['sheet_data']);
        $this->assertSame($sheet['rules_2024']['hit_dice_pools'], $normalized['rules_2024']['hit_dice_pools']);

        $sheet['rules_2024']['hit_dice_pools'][1]['class_name'] = 'MAGO';
        $validator = Validator::make(['sheet_data' => $sheet], CharacterSheet::rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('sheet_data.rules_2024.hit_dice_pools.1.class_name', $validator->errors()->toArray());
    }

    private function sheet(): array
    {
        return [
            'template' => Dnd2024::TEMPLATE,
            'identity' => ['temp_hp' => 3],
            'rules_2024' => [
                'level' => 4,
                'hit_dice_pools' => [
                    ['class_name' => 'Mago', 'sides' => 6, 'total' => 2, 'spent' => 1],
                    ['class_name' => 'Bruxo', 'sides' => 8, 'total' => 2, 'spent' => 0],
                ],
                'slot_recovery' => 'long',
            ],
            'spell_slots' => [
                ['level' => 1, 'total' => 1, 'spent' => 1],
                ['level' => 3, 'total' => 3, 'spent' => 2],
            ],
            'spells' => [
                ['name' => 'Nuvem', 'level' => 2, 'prepared' => true],
                ['name' => 'Faísca', 'level' => 0, 'prepared' => false],
                ['name' => 'Proteção', 'level' => 2, 'prepared' => false],
                ['name' => 'Sono', 'level' => 1, 'prepared' => true],
            ],
        ];
    }
}
