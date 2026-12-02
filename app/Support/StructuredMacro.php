<?php

namespace App\Support;

use App\Services\DiceExpression;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StructuredMacro
{
    public static function rules(): array
    {
        return [
            'body' => ['required_without:definition', 'nullable', 'string', 'max:3000'],
            'definition' => ['nullable', 'array:version,steps', 'required_array_keys:version,steps'],
            'definition.version' => ['required_with:definition', 'integer', Rule::in([1])],
            'definition.steps' => ['required_with:definition', 'array', 'list', 'min:1', 'max:20'],
            'definition.steps.*' => ['bail', 'required', 'array', self::validateStep(...)],
        ];
    }

    private static function validateStep(string $attribute, array $step, Closure $fail): void
    {
        $rules = match ($step['type'] ?? null) {
            'message' => ['text' => ['required', 'string', 'max:2000']],
            'roll' => ['expression' => ['required', 'string', 'max:120']],
            'sheet-check' => [
                'kind' => ['bail', 'required', 'string', Rule::in(['ability', 'skill', 'save'])],
                'key' => ['bail', 'required', 'string', Rule::in(array_keys(($step['kind'] ?? null) === 'skill' ? Dnd2024::SKILLS : Dnd2024::ABILITIES))],
            ],
            default => null,
        };
        if ($rules === null || array_diff_key($step, ['type' => true, ...$rules])) {
            $fail('A ação contém campos ou um tipo desconhecido.');

            return;
        }
        $validator = Validator::make($step, $rules);
        if ($validator->fails()) {
            $fail($validator->errors()->first());

            return;
        }
        if ($step['type'] === 'roll') {
            try {
                app(DiceExpression::class)->validate($step['expression']);
            } catch (ValidationException $error) {
                $fail($error->validator->errors()->first());
            }
        }
    }
}
