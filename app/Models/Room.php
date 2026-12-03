<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $attributes = [
        'revision' => 1,
    ];

    protected $fillable = [
        'owner_id',
        'title',
        'system',
        'description',
        'is_public',
        'password_hash',
        'active_map_id',
        'revision',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'revision' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function bannedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'room_bans')->withPivot('created_at');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(RoomMembership::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(RoomMembership::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(RoomFavorite::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(RoomVisit::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(RoomMessage::class);
    }

    public function preferences(): HasMany
    {
        return $this->hasMany(RoomPreference::class);
    }

    public function maps(): HasMany
    {
        return $this->hasMany(RoomMap::class);
    }

    public function macros(): HasMany
    {
        return $this->hasMany(RoomMacro::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(RoomEvent::class);
    }

    public function assetFolders(): HasMany
    {
        return $this->hasMany(RoomAssetFolder::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(RoomAsset::class);
    }
}
