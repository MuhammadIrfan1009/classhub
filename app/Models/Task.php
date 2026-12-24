<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title',
    'description',
    'notes',
    'lecturer_name',
    'assigned_on',
    'deadline_at',
    'submission_url',
])]
class Task extends Model
{
    use BelongsToClass, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'assigned_on' => 'date',
            'deadline_at' => 'datetime',
            'published_at' => 'datetime',
            'status' => TaskStatus::class,
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === TaskStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === TaskStatus::Published;
    }

    public function isArchived(): bool
    {
        return $this->status === TaskStatus::Archived;
    }

    public function isNew(): bool
    {
        return $this->isPublished()
            && $this->published_at !== null
            && $this->published_at->gt(now()->subHours(48));
    }

    public function isCompleted(): bool
    {
        return $this->isPublished() && $this->deadline_at->lte(now());
    }

    public function isUpcoming(): bool
    {
        return $this->isPublished()
            && $this->deadline_at->gt(now())
            && $this->deadline_at->lt(now()->addHours(72));
    }

    public function timeLabel(): ?string
    {
        if (! $this->isPublished()) {
            return null;
        }

        if ($this->isCompleted()) {
            return 'Selesai/Lewat deadline';
        }

        if ($this->isUpcoming()) {
            return 'Segera';
        }

        if ($this->isNew()) {
            return 'Baru';
        }

        return 'Aktif';
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class, 'task_id')->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(TaskRevision::class, 'task_id')->latest('id');
    }
}
