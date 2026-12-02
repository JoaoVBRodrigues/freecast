<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoomCharacter extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['notes' => '', 'attributes' => '[]', 'resources' => '[]', 'sheet_data' => '{}', 'hp_current' => 0, 'hp_max' => 0, 'is_public' => false, 'is_npc' => false, 'revision' => 1];

    protected $hidden = ['sheet_data'];

    protected function casts(): array
    {
        return ['attributes' => 'array', 'resources' => 'array', 'sheet_data' => 'array', 'is_public' => 'boolean', 'is_npc' => 'boolean', 'revision' => 'integer', 'hp_current' => 'integer', 'hp_max' => 'integer'];
    }

    public function portrait(): BelongsTo
    {
        return $this->belongsTo(RoomAsset::class, 'portrait_asset_id');
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(RoomCharacterCondition::class)->orderBy('id');
    }

    public function concentration(): HasOne
    {
        return $this->hasOne(RoomCharacterConcentration::class);
    }

    public function linkedTokens(): HasMany
    {
        return $this->hasMany(RoomMapObject::class, 'character_id')->with('map');
    }
}
