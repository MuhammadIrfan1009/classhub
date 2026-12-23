<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;

class ClassMemberPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom);
    }

    public function approve(User $user, ClassMember $member, Classroom $classroom): bool
    {
        return $member->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && $member->status === MemberStatus::Pending;
    }

    public function reject(User $user, ClassMember $member, Classroom $classroom): bool
    {
        return $member->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && $member->status === MemberStatus::Pending;
    }

    public function remove(User $user, ClassMember $member, Classroom $classroom): bool
    {
        return $member->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $member->role !== MemberRole::Admin
            && $member->status === MemberStatus::Active;
    }

    public function leave(User $user, Classroom $classroom): bool
    {
        $membership = $user->activeMembershipFor($classroom);

        return $membership !== null && $membership->role !== MemberRole::Admin;
    }
}
