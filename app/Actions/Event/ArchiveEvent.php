<?php

namespace App\Actions\Event;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ArchiveEvent
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Event $event, User $user): Event
    {
        return DB::transaction(function () use ($classroom, $event, $user): Event {
            if (! $event->trashed()) {
                $event->delete();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'event.archived',
                    entityType: 'event',
                    entityId: $event->getKey(),
                    courseId: $event->course_id,
                    changes: ['title' => $event->title],
                );
            }

            return $event;
        });
    }
}
