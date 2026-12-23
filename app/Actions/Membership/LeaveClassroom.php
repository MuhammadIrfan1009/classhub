<?php

namespace App\Actions\Membership;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveClassroom
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, User $user): ClassMember
    {
        return DB::transaction(function () use ($classroom, $user): ClassMember {
            $membership = $user->activeMembershipFor($classroom);

            $membership->forceFill([
                'status' => MemberStatus::Left,
                'ended_at' => now(),
            ])->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'member.left',
                entityType: 'class_member',
                entityId: $membership->getKey(),
            );

            return $membership;
        });
    }
}
