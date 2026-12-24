<?php

namespace App\Models;

use App\Enums\SemesterStatus;
use App\Enums\SemesterTerm;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'academic_year', 'term', 'starts_on', 'ends_on'])]
class Semester extends Model
{
    use BelongsToClass, HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'term' => SemesterTerm::class,
            'status' => SemesterStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function isUpcoming(): bool
    {
        return $this->status === SemesterStatus::Upcoming;
    }

    public function isActive(): bool
    {
        return $this->status === SemesterStatus::Active;
    }

    public function isArchived(): bool
    {
        return $this->status === SemesterStatus::Archived;
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'semester_id');
    }
}
