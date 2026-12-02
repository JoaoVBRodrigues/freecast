<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomCharacterConcentration extends Model
{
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
}
