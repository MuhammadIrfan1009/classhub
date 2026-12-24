<?php

namespace App\Models;

use App\Enums\CourseColor;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'name',
    'sks',
    'lecturer_name',
    'room',
    'description',
    'color',
])]
class Course extends Model
{
    use BelongsToClass, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'color' => CourseColor::class,
            'archived_at' => 'datetime',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::upper(trim($value)),
        );
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'course_id')
            ->orderBy('day_of_week')
            ->orderBy('starts_at');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CourseAssignment::class, 'course_id');
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()->whereNull('ended_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'course_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'course_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'course_id');
    }

    public function reminderRules(): HasMany
    {
        return $this->hasMany(ReminderRule::class, 'course_id');
    }
}
