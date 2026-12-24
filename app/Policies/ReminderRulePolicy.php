<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\User;

class ReminderRulePolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        if (! $user->isActiveMemberOf($classroom)) {
            return false;
        }

        if ($user->isAdminOf($classroom)) {
            return true;
        }

        if (! $classroom->pj_can_manage_reminders) {
            return false;
        }

        return $classroom->courses()
            ->whereNull('archived_at')
            ->with(['semester', 'classroom'])
            ->get()
            ->contains(fn (Course $course): bool => $user->canManageCourse($course));
    }

    public function update(User $user, Classroom $classroom, ?Course $course = null): bool
    {
        if (! $classroom->isActive()) {
            return false;
        }

        if ($course !== null && ($course->class_id !== $classroom->getKey() || $course->isArchived())) {
            return false;
        }

        if ($user->isAdminOf($classroom)) {
            return true;
        }

        return $classroom->pj_can_manage_reminders
            && $course !== null
            && $user->canManageCourse($course);
    }
}
