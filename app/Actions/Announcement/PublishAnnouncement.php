<?php

namespace App\Actions\Announcement;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use Illuminate\Support\Facades\DB;

class PublishAnnouncement
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Announcement $announcement, User $user): Announcement
    {
        return DB::transaction(function () use ($classroom, $announcement, $user): Announcement {
            $locked = Announcement::query()
                ->where('class_id', $classroom->getKey())
                ->lockForUpdate()
                ->findOrFail($announcement->getKey());

            if (! $locked->isVisibleToMembers() && ! $locked->isArchived()) {
                $locked->forceFill([
                    'status' => AnnouncementStatus::Published,
                    'publish_at' => null,
                    'published_at' => now(),
                ])->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'announcement.published',
                    entityType: 'announcement',
                    entityId: $locked->getKey(),
                    courseId: $locked->course_id,
                    changes: ['title' => $locked->title],
                );

                DB::afterCommit(function () use ($locked): void {
                    app(ReminderEngine::class)->triggerAnnouncementPublished($locked);
                });
            }

            return $locked;
        });
    }
}
