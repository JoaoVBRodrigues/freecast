<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomLibraryReference extends Model
{
    protected $attributes = ['private_scope' => false, 'sort_order' => 0, 'revision' => 1];

    protected $fillable = [
        'room_id', 'folder_id', 'map_id', 'character_id', 'author_id',
        'label', 'private_scope', 'sort_order', 'revision',
    ];

    protected function casts(): array
    {
        return ['private_scope' => 'boolean', 'sort_order' => 'integer', 'revision' => 'integer'];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(RoomAssetFolder::class);
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(RoomMap::class);
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(RoomCharacter::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
