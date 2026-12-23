<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function create(User $user): bool
    {
        return (bool) config('classhub.allow_class_creation', true);
    }

    public function view(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom) && $classroom->isActive();
    }

    public function toggleStatus(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom);
    }
}
