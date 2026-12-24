<?php

namespace App\Actions\Event;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CreateEvent
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array{type: string, title: string, description: ?string, starts_at: CarbonImmutable, ends_at: ?CarbonImmutable, location: ?string, show_countdown: bool}  $data
     */
    public function execute(
        Classroom $classroom,
        Semester $semester,
        ?Course $course,
        User $user,
        array $data,
    ): Event {
        return DB::transaction(function () use ($classroom, $semester, $course, $user, $data): Event {
            $event = new Event;
            $event->class_id = $classroom->getKey();
            $event->semester_id = $semester->getKey();
            $event->course_id = $course?->getKey();
            $event->type = $data['type'];
            $event->title = $data['title'];
            $event->description = $data['description'];
            $event->starts_at = $data['starts_at'];
            $event->ends_at = $data['ends_at'];
            $event->location = $data['location'];
            $event->show_countdown = $data['show_countdown'];
            $event->created_by = $user->getKey();
            $event->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'event.created',
                entityType: 'event',
                entityId: $event->getKey(),
                courseId: $event->course_id,
                changes: ['title' => $event->title],
            );

            return $event;
        });
    }
}
