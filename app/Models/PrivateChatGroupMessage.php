<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivateChatGroupMessage extends Model
{
    protected $fillable = ['author', 'persona_name', 'message_type', 'body', 'roll', 'asset_ids'];

    protected $casts = ['roll' => 'array', 'asset_ids' => 'array'];
}
