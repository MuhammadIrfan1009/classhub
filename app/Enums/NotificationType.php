<?php

namespace App\Enums;

enum NotificationType: string
{
    case Reminder = 'reminder';
    case TaskCreated = 'task_created';
    case TaskDeadlineChanged = 'task_deadline_changed';
    case AnnouncementPublished = 'announcement_published';

    public function label(): string
    {
        return match ($this) {
            self::Reminder => 'Pengingat',
            self::TaskCreated => 'Tugas Baru',
            self::TaskDeadlineChanged => 'Deadline Berubah',
            self::AnnouncementPublished => 'Pengumuman Terbit',
        };
    }
}
