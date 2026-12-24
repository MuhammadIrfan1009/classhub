<?php

namespace App\Services\Notification;

use App\Enums\MemberStatus;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\ClassMember;
use App\Models\Notification;
use App\Models\NotificationLog;

class NotificationPreferenceService
{
    public function isEnabled(Notification $notification): bool
    {
        $membership = ClassMember::query()
            ->where('class_id', $notification->class_id)
            ->where('user_id', $notification->user_id)
            ->where('status', MemberStatus::Active->value)
            ->with('notificationSetting')
            ->first();

        if ($membership === null) {
            return false;
        }

        $settings = $membership->notificationSetting;
        if ($settings === null) {
            return true;
        }

        if (! $settings->push_enabled) {
            return false;
        }

        if ($notification->type === NotificationType::Reminder && ! $settings->reminders_enabled) {
            return false;
        }

        return match ($notification->source_type) {
            'task' => $settings->notify_tasks,
            'announcement' => $settings->notify_announcements,
            'event' => $settings->notify_events,
            default => false,
        };
    }

    /**
     * @param  array<string, bool>  $previous
     * @param  array<string, bool>  $current
     */
    public function cancelPendingForDisabledPreferences(ClassMember $membership, array $previous, array $current): void
    {
        $disabled = [];

        foreach (['push_enabled', 'notify_tasks', 'notify_announcements', 'notify_events', 'reminders_enabled'] as $setting) {
            if ($previous[$setting] && ! $current[$setting]) {
                $disabled[] = $setting;
            }
        }

        if ($disabled === []) {
            return;
        }

        $query = Notification::query()
            ->where('class_id', $membership->class_id)
            ->where('user_id', $membership->user_id)
            ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value]);

        if (! in_array('push_enabled', $disabled, true)) {
            $query->where(function ($query) use ($disabled): void {
                if (in_array('notify_tasks', $disabled, true)) {
                    $query->orWhere('source_type', 'task');
                }

                if (in_array('notify_announcements', $disabled, true)) {
                    $query->orWhere('source_type', 'announcement');
                }

                if (in_array('notify_events', $disabled, true)) {
                    $query->orWhere('source_type', 'event');
                }

                if (in_array('reminders_enabled', $disabled, true)) {
                    $query->orWhere('type', NotificationType::Reminder->value);
                }
            });
        }

        $notifications = $query->get();

        foreach ($notifications as $notification) {
            $updated = Notification::query()
                ->whereKey($notification->getKey())
                ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value])
                ->update([
                    'status' => NotificationStatus::Cancelled->value,
                    'updated_at' => now(),
                ]);

            if ($updated > 0) {
                NotificationLog::record(
                    classId: $notification->class_id,
                    notificationId: $notification->getKey(),
                    status: NotificationStatus::Cancelled,
                    detail: 'Preferensi notifikasi dinonaktifkan.',
                );
            }
        }
    }
}
