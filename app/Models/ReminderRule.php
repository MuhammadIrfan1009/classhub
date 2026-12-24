<?php

namespace App\Models;

use App\Enums\ReminderSubject;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subject', 'offset_minutes', 'is_enabled'])]
class ReminderRule extends Model
{
    use BelongsToClass;

    protected function casts(): array
    {
        return [
            'subject' => ReminderSubject::class,
            'offset_minutes' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public static function formatOffset(int $minutes): string
    {
        if ($minutes >= 1440 && $minutes % 1440 === 0) {
            return 'H-'.($minutes / 1440).' hari';
        }

        if ($minutes >= 60 && $minutes % 60 === 0) {
            return 'H-'.($minutes / 60).' jam';
        }

        return 'H-'.$minutes.' menit';
    }
}
