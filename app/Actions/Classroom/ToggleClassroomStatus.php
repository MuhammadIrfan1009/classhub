<?php

namespace App\Actions\Classroom;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\ClassStatus;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ToggleClassroomStatus
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, User $user): Classroom
    {
        return DB::transaction(function () use ($classroom, $user): Classroom {
            $oldStatus = $classroom->status;
            $newStatus = $oldStatus === ClassStatus::Active
                ? ClassStatus::Inactive
                : ClassStatus::Active;

            $classroom->forceFill(['status' => $newStatus])->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: $newStatus === ClassStatus::Active ? 'class.activated' : 'class.deactivated',
                entityType: 'classroom',
                entityId: $classroom->getKey(),
                changes: [
                    'status' => [
                        'before' => $oldStatus->value,
                        'after' => $newStatus->value,
                    ],
                ],
            );

            return $classroom;
        });
    }
}
