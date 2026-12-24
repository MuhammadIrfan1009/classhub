<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'push_enabled',
    'wa_bot_enabled',
    'last_wa_inbound_at',
    'notify_tasks',
    'notify_announcements',
    'notify_events',
    'reminders_enabled',
])]
class NotificationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'push_enabled' => 'boolean',
            'wa_bot_enabled' => 'boolean',
            'last_wa_inbound_at' => 'immutable_datetime',
            'notify_tasks' => 'boolean',
            'notify_announcements' => 'boolean',
            'notify_events' => 'boolean',
            'reminders_enabled' => 'boolean',
        ];
    }

    public function classMember(): BelongsTo
    {
        return $this->belongsTo(ClassMember::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }
}
