<?php

namespace App\Models;

use App\Enums\ClassStatus;
use App\Enums\MemberStatus;
use App\Enums\SemesterStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'study_program',
    'faculty',
    'institution',
    'cohort_year',
    'description',
    'requires_join_approval',
    'pj_can_manage_reminders',
])]
class Classroom extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'classes';

    protected function casts(): array
    {
        return [
            'cohort_year' => 'integer',
            'status' => ClassStatus::class,
            'requires_join_approval' => 'boolean',
            'pj_can_manage_reminders' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ClassStatus::Active;
    }

    public function isInactive(): bool
    {
        return $this->status === ClassStatus::Inactive;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->where('status', MemberStatus::Active->value);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'class_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'class_id');
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class, 'class_id');
    }

    public function activeSemester(): HasOne
    {
        return $this->hasOne(Semester::class, 'class_id')
            ->where('status', SemesterStatus::Active->value);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'class_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'class_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'class_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'class_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'class_id');
    }

    public function reminderRules(): HasMany
    {
        return $this->hasMany(ReminderRule::class, 'class_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'class_id');
    }
}
