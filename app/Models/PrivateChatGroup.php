<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrivateChatGroup extends Model
{
    protected $fillable = ['name', 'revision'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(RoomMembership::class, 'private_chat_group_members', 'group_id')
            ->withPivot('joined_after_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(PrivateChatGroupMessage::class, 'group_id');
    }
}
