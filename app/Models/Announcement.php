<?php

namespace App\Models;

use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Models\Concerns\BelongsToClass;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category',
    'priority',
    'title',
    'body',
    'important_date',
])]
class Announcement extends Model
{
    use BelongsToClass, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => AnnouncementCategory::class,
            'priority' => AnnouncementPriority::class,
            'status' => AnnouncementStatus::class,
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'important_date' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function scopeVisibleToMembers(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('status', AnnouncementStatus::Published->value)
                ->orWhere(function (Builder $scheduled): void {
                    $scheduled->where('status', AnnouncementStatus::Scheduled->value)
                        ->whereNotNull('publish_at')
                        ->where('publish_at', '<=', now());
                });
        });
    }

    public function scopeOrderByEffectivePublish(Builder $query): Builder
    {
        return $query->orderByRaw('COALESCE(published_at, publish_at, created_at) DESC')
            ->orderByDesc('id');
    }

    public function isVisibleToMembers(): bool
    {
        if ($this->status === AnnouncementStatus::Published) {
            return true;
        }

        return $this->status === AnnouncementStatus::Scheduled
            && $this->publish_at !== null
            && $this->publish_at->lte(now());
    }

    public function effectivePublishedAt(): ?CarbonInterface
    {
        return $this->published_at ?? $this->publish_at ?? $this->created_at;
    }

    public function isDraft(): bool
    {
        return $this->status === AnnouncementStatus::Draft;
    }

    public function isScheduled(): bool
    {
        return $this->status === AnnouncementStatus::Scheduled;
    }

    public function isArchived(): bool
    {
        return $this->status === AnnouncementStatus::Archived;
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

    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class, 'announcement_id')->orderBy('id');
    }
}
