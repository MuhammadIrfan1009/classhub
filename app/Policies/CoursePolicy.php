<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->isActiveMemberOf($classroom);
    }

    public function create(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom) && $classroom->isActive();
    }

    public function update(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && ! $course->isArchived()
            && ! $course->semester->isArchived();
    }

    public function archive(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && ! $course->isArchived()
            && ! $course->semester->isArchived();
    }

    public function restore(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && $course->isArchived()
            && ! $course->semester->isArchived();
    }

    public function manageContent(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->canManageCourse($course);
    }
}
