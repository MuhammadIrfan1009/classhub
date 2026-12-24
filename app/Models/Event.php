<?php

namespace App\Models;

use App\Enums\EventType;
use App\Models\Concerns\BelongsToClass;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['type', 'title', 'description', 'starts_at', 'ends_at', 'location', 'show_countdown'])]
class Event extends Model
{
    use BelongsToClass, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'show_countdown' => 'boolean',
        ];
    }

    public function isArchived(): bool
    {
        return $this->trashed();
    }

    public function effectiveEndsAt(): CarbonImmutable
    {
        if ($this->ends_at !== null) {
            return $this->ends_at->toImmutable();
        }

        $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');

        return $this->starts_at
            ->toImmutable()
            ->timezone($timezone)
            ->endOfDay()
            ->utc();
    }

    public function status(?CarbonInterface $at = null): string
    {
        $now = ($at ?? now())->toImmutable();

        if ($now->lt($this->starts_at)) {
            return 'upcoming';
        }

        if ($this->ends_at !== null ? $now->gte($this->ends_at) : $now->gt($this->effectiveEndsAt())) {
            return 'finished';
        }

        return 'ongoing';
    }

    public function statusLabel(?CarbonInterface $at = null): string
    {
        return match ($this->status($at)) {
            'upcoming' => 'Belum Mulai',
            'ongoing' => 'Berlangsung',
            default => 'Selesai',
        };
    }

    public function isUpcoming(?CarbonInterface $at = null): bool
    {
        return $this->status($at) === 'upcoming';
    }

    public function isOngoing(?CarbonInterface $at = null): bool
    {
        return $this->status($at) === 'ongoing';
    }

    public function isFinished(?CarbonInterface $at = null): bool
    {
        return $this->status($at) === 'finished';
    }

    public function scopeNotFinished(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = ($at ?? now())->toImmutable()->utc();
        $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');
        $startOfTodayWibUtc = $now->timezone($timezone)->startOfDay()->utc();

        return $query->where(function (Builder $q) use ($now, $startOfTodayWibUtc): void {
            $q->where(function (Builder $withEnd) use ($now): void {
                $withEnd->whereNotNull('ends_at')
                    ->where('ends_at', '>', $now);
            })->orWhere(function (Builder $withoutEnd) use ($startOfTodayWibUtc): void {
                $withoutEnd->whereNull('ends_at')
                    ->where('starts_at', '>=', $startOfTodayWibUtc);
            });
        });
    }

    public function scopeFinished(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = ($at ?? now())->toImmutable()->utc();
        $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');
        $startOfTodayWibUtc = $now->timezone($timezone)->startOfDay()->utc();

        return $query->where(function (Builder $q) use ($now, $startOfTodayWibUtc): void {
            $q->where(function (Builder $withEnd) use ($now): void {
                $withEnd->whereNotNull('ends_at')
                    ->where('ends_at', '<=', $now);
            })->orWhere(function (Builder $withoutEnd) use ($startOfTodayWibUtc): void {
                $withoutEnd->whereNull('ends_at')
                    ->where('starts_at', '<', $startOfTodayWibUtc);
            });
        });
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
