<?php

namespace Tests\Unit;

use App\Services\DiceExpression;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiceExpressionTest extends TestCase
{
    public function test_keep_highest_and_lowest_account_for_sign_and_constant(): void
    {
        $roll = (new DiceExpression)->roll('3D20KH2 - 2d20kl1 + 4');
        [$highest, $lowest, $constant] = $roll['components'];
        $sorted = $highest['results'];
        rsort($sorted, SORT_NUMERIC);

        $this->assertSame('3d20kh2-2d20kl1+4', $roll['expression']);
        $this->assertSame(array_slice($sorted, 0, 2), $highest['kept_results']);
        $this->assertSame([min($lowest['results'])], $lowest['kept_results']);
        $this->assertSame(-min($lowest['results']), $lowest['subtotal']);
        $this->assertSame(4, $constant['subtotal']);
        $this->assertSame(array_sum($highest['kept_results']) - min($lowest['results']) + 4, $roll['total']);
    }

    public function test_ordinary_roll_keeps_its_existing_result_shape(): void
    {
        $roll = (new DiceExpression)->roll('2d20');

        $this->assertArrayNotHasKey('kept_results', $roll['components'][0]);
        $this->assertSame(array_sum($roll['components'][0]['results']), $roll['total']);
    }

    #[DataProvider('invalidExpressions')]
    public function test_rejects_invalid_keep_expressions(string $expression): void
    {
        $this->expectException(ValidationException::class);

        (new DiceExpression)->roll($expression);
    }

    public static function invalidExpressions(): array
    {
        return [['2d20kh0'], ['2d20kl3'], ['2d20kh'], ['2d20kk1'], ['2d20kl1000'], ['60d20kh1+41d20kl1']];
    }
}
