<?php

namespace App\Actions\Course;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RestoreCourse
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Course $course, User $user): Course
    {
        return DB::transaction(function () use ($classroom, $course, $user): Course {
            $course->forceFill(['archived_at' => null])->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'course.restored',
                entityType: 'course',
                entityId: $course->getKey(),
                courseId: $course->getKey(),
                changes: ['code' => $course->code],
            );

            return $course;
        });
    }
}
