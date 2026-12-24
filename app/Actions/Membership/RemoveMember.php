<?php

namespace App\Actions\Membership;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\CourseAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, ClassMember $member, User $admin): ClassMember
    {
        return DB::transaction(function () use ($classroom, $member, $admin): ClassMember {
            $member->forceFill([
                'status' => MemberStatus::Removed,
                'ended_at' => now(),
            ])->save();

            CourseAssignment::query()
                ->where('class_id', $classroom->getKey())
                ->where('class_member_id', $member->getKey())
                ->whereNull('ended_at')
                ->update(['ended_at' => now(), 'updated_at' => now()]);

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $admin,
                action: 'member.removed',
                entityType: 'class_member',
                entityId: $member->getKey(),
                changes: ['member_user_id' => $member->user_id],
            );

            return $member;
        });
    }
}
