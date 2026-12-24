<?php

namespace App\Models;

use App\Enums\AnnouncementPriority;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower(trim($value)),
        );
    }

    public function classMemberships(): HasMany
    {
        return $this->hasMany(ClassMember::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'class_members', 'user_id', 'class_id')
            ->withPivot(['role', 'status', 'joined_at', 'ended_at'])
            ->withTimestamps();
    }

    public function activeMembershipFor(Classroom $classroom): ?ClassMember
    {
        return $this->classMemberships()
            ->where('class_id', $classroom->getKey())
            ->where('status', MemberStatus::Active->value)
            ->first();
    }

    public function isActiveMemberOf(Classroom $classroom): bool
    {
        return $this->activeMembershipFor($classroom) !== null;
    }

    public function isAdminOf(Classroom $classroom): bool
    {
        $membership = $this->activeMembershipFor($classroom);

        return $membership !== null && $membership->role === MemberRole::Admin;
    }

    public function isPjOf(Course $course): bool
    {
        $membership = $this->classMemberships()
            ->where('class_id', $course->class_id)
            ->where('status', MemberStatus::Active->value)
            ->first();

        if ($membership === null) {
            return false;
        }

        return CourseAssignment::query()
            ->where('class_id', $course->class_id)
            ->where('course_id', $course->getKey())
            ->where('class_member_id', $membership->getKey())
            ->whereNull('ended_at')
            ->exists();
    }

    public function canManageCourse(Course $course): bool
    {
        $classroom = $course->classroom;
        $semester = $course->semester;

        if ($classroom === null || ! $classroom->isActive() || $semester === null || $semester->isArchived() || $course->isArchived()) {
            return false;
        }

        return $this->isAdminOf($classroom) || $this->isPjOf($course);
    }

    public function canManageAnnouncement(Announcement $announcement): bool
    {
        $classroom = $announcement->classroom;
        $semester = $announcement->semester;

        if ($classroom === null || ! $classroom->isActive() || $semester === null || $semester->isArchived()) {
            return false;
        }

        if ($this->isAdminOf($classroom)) {
            return true;
        }

        if ($announcement->course_id === null || $announcement->course === null || $announcement->course->isArchived()) {
            return false;
        }

        if (! $announcement->category->allowedForPj()
            || $announcement->is_pinned
            || $announcement->priority === AnnouncementPriority::Emergency) {
            return false;
        }

        return $this->isPjOf($announcement->course);
    }

    public function canManageDocument(Document $document): bool
    {
        $classroom = $document->classroom;
        $semester = $document->semester;

        if ($classroom === null || ! $classroom->isActive() || $semester === null || $semester->isArchived()) {
            return false;
        }

        if ($document->course !== null && $document->course->isArchived()) {
            return false;
        }

        if ($this->isAdminOf($classroom)) {
            return true;
        }

        if ($document->course_id === null || $document->course === null) {
            return false;
        }

        return $this->isPjOf($document->course);
    }

    public function canManageEvent(Event $event): bool
    {
        $classroom = $event->classroom;
        $semester = $event->semester;

        if ($classroom === null || ! $classroom->isActive() || $semester === null || $semester->isArchived()) {
            return false;
        }

        if ($event->course !== null && $event->course->isArchived()) {
            return false;
        }

        if ($this->isAdminOf($classroom)) {
            return true;
        }

        if ($event->course_id === null || $event->course === null) {
            return false;
        }

        return $this->isPjOf($event->course);
    }
}
