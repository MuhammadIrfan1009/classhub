<?php

namespace App\Actions\Semester;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AnnouncementStatus;
use App\Enums\SemesterStatus;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArchiveActiveSemester
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @throws ValidationException
     */
    public function execute(Classroom $classroom, Semester $target, User $user): Semester
    {
        return DB::transaction(function () use ($classroom, $target, $user): Semester {
            $lockedClass = Classroom::query()->lockForUpdate()->findOrFail($classroom->getKey());

            if (! $lockedClass->isActive()) {
                throw ValidationException::withMessages([
                    'semester' => 'Kelas berstatus nonaktif tidak dapat mengakhiri semester.',
                ]);
            }

            $lockedTarget = Semester::query()
                ->where('class_id', $lockedClass->getKey())
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            if (! $lockedTarget->isActive()) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester ini sudah tidak aktif. Muat ulang halaman untuk melihat status terbaru.',
                ]);
            }

            $lockedTarget->forceFill([
                'status' => SemesterStatus::Archived,
                'archived_at' => now(),
            ])->save();

            $courseIds = Course::withTrashed()
                ->where('class_id', $lockedClass->getKey())
                ->where('semester_id', $lockedTarget->getKey())
                ->pluck('id');

            if ($courseIds->isNotEmpty()) {
                CourseAssignment::query()
                    ->where('class_id', $lockedClass->getKey())
                    ->whereIn('course_id', $courseIds)
                    ->whereNull('ended_at')
                    ->update(['ended_at' => now(), 'updated_at' => now()]);
            }

            Announcement::query()
                ->where('class_id', $lockedClass->getKey())
                ->where('semester_id', $lockedTarget->getKey())
                ->where('status', AnnouncementStatus::Scheduled->value)
                ->where(function ($q): void {
                    $q->whereNull('publish_at')->orWhere('publish_at', '>', now());
                })
                ->update(['status' => AnnouncementStatus::Archived->value, 'updated_at' => now()]);

            $this->recordActivityLog->execute(
                classroom: $lockedClass,
                user: $user,
                action: 'semester.archived',
                entityType: 'semester',
                entityId: $lockedTarget->getKey(),
                changes: ['archived_number' => $lockedTarget->number],
            );

            return $lockedTarget;
        });
    }
}
