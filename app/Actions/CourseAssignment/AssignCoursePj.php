<?php

namespace App\Actions\CourseAssignment;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignCoursePj
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @throws ValidationException
     */
    public function execute(
        Classroom $classroom,
        Course $course,
        ClassMember $targetMember,
        User $admin,
    ): CourseAssignment {
        return DB::transaction(function () use ($classroom, $course, $targetMember, $admin): CourseAssignment {
            $lockedClass = Classroom::query()->lockForUpdate()->findOrFail($classroom->getKey());
            if (! $lockedClass->isActive()) {
                throw ValidationException::withMessages([
                    'class_member_id' => 'Kelas berstatus nonaktif tidak dapat menunjuk PJ.',
                ]);
            }

            $lockedCourse = Course::query()
                ->where('class_id', $lockedClass->getKey())
                ->lockForUpdate()
                ->findOrFail($course->getKey());

            $lockedSemester = Semester::query()
                ->where('class_id', $lockedClass->getKey())
                ->lockForUpdate()
                ->findOrFail($lockedCourse->semester_id);

            if ($lockedCourse->isArchived() || $lockedSemester->isArchived()) {
                throw ValidationException::withMessages([
                    'class_member_id' => 'Mata kuliah atau semester yang diarsipkan tidak dapat menunjuk PJ.',
                ]);
            }

            $lockedMember = ClassMember::query()
                ->where('class_id', $lockedClass->getKey())
                ->lockForUpdate()
                ->findOrFail($targetMember->getKey());

            if ($lockedMember->status !== MemberStatus::Active) {
                throw ValidationException::withMessages([
                    'class_member_id' => 'Hanya anggota aktif yang dapat ditunjuk menjadi PJ.',
                ]);
            }

            $alreadyAssigned = CourseAssignment::query()
                ->where('class_id', $lockedClass->getKey())
                ->where('course_id', $lockedCourse->getKey())
                ->where('class_member_id', $lockedMember->getKey())
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'class_member_id' => 'Anggota ini sudah menjadi PJ aktif pada mata kuliah tersebut.',
                ]);
            }

            $assignment = new CourseAssignment;
            $assignment->forceFill([
                'class_id' => $lockedClass->getKey(),
                'course_id' => $lockedCourse->getKey(),
                'class_member_id' => $lockedMember->getKey(),
                'assigned_by' => $admin->getKey(),
                'assigned_at' => now(),
            ]);
            $assignment->save();

            $this->recordActivityLog->execute(
                classroom: $lockedClass,
                user: $admin,
                action: 'course_assignment.assigned',
                entityType: 'course_assignment',
                entityId: $assignment->getKey(),
                courseId: $lockedCourse->getKey(),
                changes: ['member_id' => $lockedMember->getKey()],
            );

            return $assignment;
        });
    }
}
