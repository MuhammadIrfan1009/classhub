<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['endpoint', 'public_key', 'auth_token', 'user_agent', 'last_used_at'])]
#[Hidden(['endpoint', 'public_key', 'auth_token', 'user_agent'])]
class PushSubscription extends Model
{
    protected function casts(): array
    {
        return [
            'last_used_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
