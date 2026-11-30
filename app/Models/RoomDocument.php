<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomDocument extends Model
{
    protected $fillable = ['room_id', 'folder_id', 'author_id', 'title', 'body', 'private_scope', 'revision'];

    protected $attributes = ['revision' => 1, 'private_scope' => false];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'private_scope' => 'boolean', 'effective_private' => 'boolean', 'folder_private' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function grants(): HasMany
    {
        return $this->hasMany(RoomDocumentGrant::class);
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(RoomMembership::class, 'room_document_grants')
            ->wherePivotNull('revoked_at');
    }
}
