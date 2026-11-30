<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomDocumentGrant extends Model
{
    protected $fillable = ['room_membership_id', 'granted_by', 'granted_at', 'revoked_by', 'revoked_at'];

    public $timestamps = false;
}
