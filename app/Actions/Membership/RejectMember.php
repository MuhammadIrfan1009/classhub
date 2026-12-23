<?php

namespace App\Actions\Membership;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RejectMember
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, ClassMember $member, User $admin): ClassMember
    {
        return DB::transaction(function () use ($classroom, $member, $admin): ClassMember {
            $member->forceFill([
                'status' => MemberStatus::Removed,
                'ended_at' => now(),
            ])->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $admin,
                action: 'member.rejected',
                entityType: 'class_member',
                entityId: $member->getKey(),
                changes: ['member_user_id' => $member->user_id],
            );

            return $member;
        });
    }
}
