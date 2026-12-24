<?php

namespace App\Models;

use App\Enums\DayOfWeek;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['day_of_week', 'starts_at', 'ends_at', 'room'])]
class Schedule extends Model
{
    use BelongsToClass, HasFactory;

    protected function casts(): array
    {
        return [
            'day_of_week' => DayOfWeek::class,
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function startsAtFormatted(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    public function endsAtFormatted(): string
    {
        return substr((string) $this->ends_at, 0, 5);
    }
}
