<?php

namespace App\Actions\Course;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateCourse
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $schedules
     */
    public function execute(
        Classroom $classroom,
        Semester $semester,
        User $user,
        array $data,
        array $schedules = [],
    ): Course {
        return DB::transaction(function () use ($classroom, $semester, $user, $data, $schedules): Course {
            $course = new Course;
            $course->fill($data);
            $course->forceFill([
                'class_id' => $classroom->getKey(),
                'semester_id' => $semester->getKey(),
            ]);
            $course->save();

            foreach ($schedules as $item) {
                $schedule = new Schedule;
                $schedule->fill([
                    'day_of_week' => $item['day_of_week'],
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'],
                    'room' => $item['room'] ?? null,
                ]);
                $schedule->forceFill([
                    'class_id' => $classroom->getKey(),
                    'course_id' => $course->getKey(),
                ]);
                $schedule->save();
            }

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'course.created',
                entityType: 'course',
                entityId: $course->getKey(),
                courseId: $course->getKey(),
                changes: ['code' => $course->code, 'name' => $course->name],
            );

            return $course;
        });
    }
}
