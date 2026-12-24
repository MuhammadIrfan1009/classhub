<?php

namespace App\Actions\Course;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCourse
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $schedules
     */
    public function execute(
        Classroom $classroom,
        Course $course,
        User $user,
        array $data,
        array $schedules = [],
    ): Course {
        return DB::transaction(function () use ($classroom, $course, $user, $data, $schedules): Course {
            $original = $course->getAttributes();
            $course->fill($data);

            $changes = [];
            foreach ($course->getDirty() as $field => $newValue) {
                $changes[$field] = [
                    'before' => $original[$field] ?? null,
                    'after' => $newValue,
                ];
            }

            if ($course->isDirty()) {
                $course->save();
            }

            $keptIds = [];
            foreach ($schedules as $item) {
                $scheduleId = isset($item['id']) && $item['id'] !== '' ? (int) $item['id'] : null;

                if ($scheduleId !== null) {
                    $schedule = Schedule::query()
                        ->where('course_id', $course->getKey())
                        ->where('class_id', $classroom->getKey())
                        ->findOrFail($scheduleId);
                } else {
                    $schedule = new Schedule;
                    $schedule->forceFill([
                        'class_id' => $classroom->getKey(),
                        'course_id' => $course->getKey(),
                    ]);
                }

                $schedule->fill([
                    'day_of_week' => $item['day_of_week'],
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'],
                    'room' => $item['room'] ?? null,
                ]);
                $schedule->save();

                $keptIds[] = $schedule->getKey();
            }

            Schedule::query()
                ->where('course_id', $course->getKey())
                ->where('class_id', $classroom->getKey())
                ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
                ->delete();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'course.updated',
                entityType: 'course',
                entityId: $course->getKey(),
                courseId: $course->getKey(),
                changes: $changes === [] ? ['schedules_updated' => true] : $changes,
            );

            return $course;
        });
    }
}
