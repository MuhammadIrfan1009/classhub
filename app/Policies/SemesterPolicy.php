<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Semester;
use App\Models\User;

class SemesterPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Semester $semester, Classroom $classroom): bool
    {
        return $semester->class_id === $classroom->getKey()
            && $user->isActiveMemberOf($classroom);
    }

    public function create(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom) && $classroom->isActive();
    }

    public function update(User $user, Semester $semester, Classroom $classroom): bool
    {
        return $semester->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && ! $semester->isArchived();
    }

    public function activate(User $user, Semester $semester, Classroom $classroom): bool
    {
        return $semester->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && $semester->isUpcoming();
    }

    public function archive(User $user, Semester $semester, Classroom $classroom): bool
    {
        return $semester->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && $semester->isActive();
    }
}
