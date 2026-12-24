<?php

namespace App\Actions\Event;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class UpdateEvent
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array{type: string, title: string, description: ?string, starts_at: CarbonImmutable, ends_at: ?CarbonImmutable, location: ?string, show_countdown: bool}  $data
     */
    public function execute(
        Classroom $classroom,
        Event $event,
        ?Course $course,
        User $user,
        array $data,
    ): Event {
        return DB::transaction(function () use ($classroom, $event, $course, $user, $data): Event {
            $oldStartsAt = $event->starts_at?->toImmutable();

            $event->course_id = $course?->getKey();
            $event->type = $data['type'];
            $event->title = $data['title'];
            $event->description = $data['description'];
            $event->starts_at = $data['starts_at'];
            $event->ends_at = $data['ends_at'];
            $event->location = $data['location'];
            $event->show_countdown = $data['show_countdown'];

            $dirty = array_keys($event->getDirty());
            $event->save();

            if ($dirty !== []) {
                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'event.updated',
                    entityType: 'event',
                    entityId: $event->getKey(),
                    courseId: $event->course_id,
                    changes: ['fields' => $dirty],
                );
            }

            if ($oldStartsAt !== null && ! $oldStartsAt->equalTo($event->starts_at)) {
                DB::afterCommit(function () use ($event): void {
                    app(ReminderEngine::class)->triggerEventTimeChanged($event);
                });
            }

            return $event;
        });
    }
}
