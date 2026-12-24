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

class ActivateSemester
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @throws ValidationException
     */
    public function execute(
        Classroom $classroom,
        Semester $target,
        User $user,
        ?int $expectedActiveSemesterId = null,
    ): Semester {
        return DB::transaction(function () use ($classroom, $target, $user, $expectedActiveSemesterId): Semester {
            $lockedClass = Classroom::query()->lockForUpdate()->findOrFail($classroom->getKey());

            if (! $lockedClass->isActive()) {
                throw ValidationException::withMessages([
                    'semester' => 'Kelas berstatus nonaktif tidak dapat melakukan transisi semester.',
                ]);
            }

            $lockedTarget = Semester::query()
                ->where('class_id', $lockedClass->getKey())
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            if (! $lockedTarget->isUpcoming()) {
                throw ValidationException::withMessages([
                    'semester' => 'Hanya semester berstatus akan datang yang dapat diaktifkan.',
                ]);
            }

            $currentActive = Semester::query()
                ->where('class_id', $lockedClass->getKey())
                ->where('status', SemesterStatus::Active->value)
                ->lockForUpdate()
                ->first();

            if (($currentActive?->getKey() ?? null) !== $expectedActiveSemesterId) {
                throw ValidationException::withMessages([
                    'semester' => 'Status semester aktif telah berubah. Muat ulang halaman konfirmasi sebelum melanjutkan.',
                ]);
            }

            if ($currentActive !== null) {
                $currentActive->forceFill([
                    'status' => SemesterStatus::Archived,
                    'archived_at' => now(),
                ])->save();

                $courseIds = Course::withTrashed()
                    ->where('class_id', $lockedClass->getKey())
                    ->where('semester_id', $currentActive->getKey())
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
                    ->where('semester_id', $currentActive->getKey())
                    ->where('status', AnnouncementStatus::Scheduled->value)
                    ->where(function ($q): void {
                        $q->whereNull('publish_at')->orWhere('publish_at', '>', now());
                    })
                    ->update(['status' => AnnouncementStatus::Archived->value, 'updated_at' => now()]);
            }

            $lockedTarget->forceFill([
                'status' => SemesterStatus::Active,
            ])->save();

            $this->recordActivityLog->execute(
                classroom: $lockedClass,
                user: $user,
                action: 'semester.activated',
                entityType: 'semester',
                entityId: $lockedTarget->getKey(),
                changes: [
                    'activated_number' => $lockedTarget->number,
                    'archived_number' => $currentActive?->number,
                ],
            );

            return $lockedTarget;
        });
    }
}
