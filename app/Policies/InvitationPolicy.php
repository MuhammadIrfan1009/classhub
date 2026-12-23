<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom);
    }

    public function create(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom) && $classroom->isActive();
    }

    public function deactivate(User $user, Invitation $invitation, Classroom $classroom): bool
    {
        return $invitation->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom);
    }
}
