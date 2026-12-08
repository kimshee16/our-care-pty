<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportChat extends Model
{
    protected $fillable = ['owner_key', 'open_owner_key', 'visitor_name', 'agent_id', 'closed_at'];

    protected $casts = ['closed_at' => 'datetime'];

    public function messages(): HasMany
    {
        return $this->hasMany(SupportChatMessage::class);
    }

    public function status(): string
    {
        if ($this->closed_at !== null) {
            return 'closed';
        }

        return $this->agent_id === null ? 'waiting' : 'active';
    }
}
