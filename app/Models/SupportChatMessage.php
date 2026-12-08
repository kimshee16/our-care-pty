<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportChatMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sender', 'body'];
}
