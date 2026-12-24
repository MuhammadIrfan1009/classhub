<?php

namespace App\Actions\Announcement;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ArchiveAnnouncement
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Announcement $announcement, User $user): Announcement
    {
        return DB::transaction(function () use ($classroom, $announcement, $user): Announcement {
            $locked = Announcement::query()
                ->where('class_id', $classroom->getKey())
                ->lockForUpdate()
                ->findOrFail($announcement->getKey());

            if (! $locked->isArchived()) {
                $locked->forceFill([
                    'status' => AnnouncementStatus::Archived,
                ])->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'announcement.archived',
                    entityType: 'announcement',
                    entityId: $locked->getKey(),
                    courseId: $locked->course_id,
                    changes: ['title' => $locked->title],
                );
            }

            return $locked;
        });
    }
}
