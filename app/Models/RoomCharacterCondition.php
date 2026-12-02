<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomCharacterCondition extends Model
{
    protected $guarded = ['id'];

    protected $attributes = [
        'kind' => 'custom',
        'intensity' => 1,
        'visibility' => 'public',
        'started_round' => 1,
        'effects' => '{}',
        'revision' => 1,
    ];

    protected function casts(): array
    {
        return [
            'intensity' => 'integer',
            'started_round' => 'integer',
            'duration_rounds' => 'integer',
            'expires_round' => 'integer',
            'effects' => 'array',
            'revision' => 'integer',
        ];
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(RoomCharacter::class, 'room_character_id');
    }
}
