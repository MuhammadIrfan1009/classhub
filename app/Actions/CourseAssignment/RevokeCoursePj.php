<?php

namespace App\Actions\CourseAssignment;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RevokeCoursePj
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(
        Classroom $classroom,
        Course $course,
        CourseAssignment $assignment,
        User $admin,
    ): CourseAssignment {
        return DB::transaction(function () use ($classroom, $course, $assignment, $admin): CourseAssignment {
            $locked = CourseAssignment::query()
                ->where('class_id', $classroom->getKey())
                ->where('course_id', $course->getKey())
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            if ($locked->isActive()) {
                $locked->forceFill(['ended_at' => now()])->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $admin,
                    action: 'course_assignment.revoked',
                    entityType: 'course_assignment',
                    entityId: $locked->getKey(),
                    courseId: $course->getKey(),
                    changes: ['member_id' => $locked->class_member_id],
                );
            }

            return $locked;
        });
    }
}
