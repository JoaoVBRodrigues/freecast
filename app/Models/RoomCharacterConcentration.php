<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomCharacterConcentration extends Model
{
    public const INTERNAL_EFFECT_KEYS = ['spell_cast_id' => true, 'spell_cast_closed' => true, 'pending_dc' => true, 'pending_checks' => true];

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'active',
        'started_round' => 1,
        'visibility' => 'public',
        'effects' => '{}',
        'revision' => 1,
    ];

    protected function casts(): array
    {
        return [
            'started_round' => 'integer',
            'effects' => 'array',
            'revision' => 'integer',
        ];
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(RoomCharacter::class, 'room_character_id');
    }

    public function pendingChecks(): array
    {
        $effects = $this->effects ?? [];
        $checks = $effects['pending_checks'] ?? null;
        if (is_array($checks) && array_is_list($checks)) {
            return array_values(array_filter($checks, fn ($check) => is_array($check)
                && array_key_exists('damage_command_id', $check)
                && is_int($check['dc'] ?? null) && $check['dc'] >= 10 && $check['dc'] <= 30));
        }

        $legacyDc = $effects['pending_dc'] ?? null;

        return is_int($legacyDc) && $legacyDc >= 10 && $legacyDc <= 30 ? [['damage_command_id' => null, 'dc' => $legacyDc]] : [];
    }

    public function effectsWithChecks(array $checks): array
    {
        $effects = $this->effects ?? [];
        unset($effects['pending_dc'], $effects['pending_checks']);
        if ($checks !== []) {
            $effects['pending_checks'] = $checks;
        }

        return $effects;
    }
}
