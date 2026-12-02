<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomAssetFolder extends Model
{
    protected $fillable = [
        'room_id',
        'parent_id',
        'name',
        'is_master_only',
        'private_scope',
        'revision',
    ];

    protected function casts(): array
    {
        return ['is_master_only' => 'boolean', 'private_scope' => 'boolean', 'revision' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(RoomAsset::class, 'folder_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RoomDocument::class, 'folder_id');
    }

    public function libraryReferences(): HasMany
    {
        return $this->hasMany(RoomLibraryReference::class, 'folder_id');
    }
}
