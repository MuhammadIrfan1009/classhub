<?php

namespace App\Actions\ActivityLog;

use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\User;

class RecordActivityLog
{
    /**
     * @param  array<string, mixed>|null  $changes
     */
    public function execute(
        Classroom $classroom,
        ?User $user,
        string $action,
        string $entityType,
        int $entityId,
        ?array $changes = null,
        ?int $courseId = null,
    ): ActivityLog {
        $log = new ActivityLog;
        $log->forceFill([
            'class_id' => $classroom->getKey(),
            'user_id' => $user?->getKey(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'course_id' => $courseId,
            'changes' => $changes,
        ]);
        $log->save();

        return $log;
    }
}
