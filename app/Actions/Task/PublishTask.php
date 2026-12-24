<?php

namespace App\Actions\Task;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\TaskStatus;
use App\Models\Classroom;
use App\Models\Task;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use Illuminate\Support\Facades\DB;

class PublishTask
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Task $task, User $user): Task
    {
        return DB::transaction(function () use ($classroom, $task, $user): Task {
            $locked = Task::query()
                ->where('class_id', $classroom->getKey())
                ->lockForUpdate()
                ->findOrFail($task->getKey());

            if ($locked->isDraft()) {
                $locked->forceFill([
                    'status' => TaskStatus::Published,
                    'published_at' => now(),
                    'updated_by' => $user->getKey(),
                ])->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'task.published',
                    entityType: 'task',
                    entityId: $locked->getKey(),
                    courseId: $locked->course_id,
                    changes: ['title' => $locked->title],
                );

                DB::afterCommit(function () use ($locked): void {
                    app(ReminderEngine::class)->triggerTaskPublished($locked);
                });
            }

            return $locked;
        });
    }
}
