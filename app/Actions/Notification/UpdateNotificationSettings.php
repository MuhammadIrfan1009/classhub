<?php

namespace App\Actions\Notification;

use App\Models\ClassMember;
use App\Models\NotificationSetting;
use App\Services\Notification\NotificationPreferenceService;
use App\Enums\MemberStatus;
use Illuminate\Support\Facades\DB;

class UpdateNotificationSettings
{
    public function __construct(private NotificationPreferenceService $preferences) {}

    /**
     * @param  array{push_enabled: bool, notify_tasks: bool, notify_announcements: bool, notify_events: bool, reminders_enabled: bool}  $settings
     */
    public function execute(ClassMember $membership, array $settings): NotificationSetting
    {
        $settings = array_map(static fn ($value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN), $settings);

        return DB::transaction(function () use ($membership, $settings): NotificationSetting {
            $lockedMembership = ClassMember::query()
                ->whereKey($membership->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($lockedMembership->status !== MemberStatus::Active, 404);

            $existing = $lockedMembership->notificationSetting()->lockForUpdate()->first();
            $previous = [
                'push_enabled' => $existing?->push_enabled ?? true,
                'notify_tasks' => $existing?->notify_tasks ?? true,
                'notify_announcements' => $existing?->notify_announcements ?? true,
                'notify_events' => $existing?->notify_events ?? true,
                'reminders_enabled' => $existing?->reminders_enabled ?? true,
            ];

            $notificationSettings = $existing ?? new NotificationSetting;
            $notificationSettings->forceFill([
                ...$settings,
                'class_id' => $lockedMembership->class_id,
            ]);
            $lockedMembership->notificationSetting()->save($notificationSettings);

            $this->preferences->cancelPendingForDisabledPreferences($lockedMembership, $previous, $settings);

            return $notificationSettings;
        });
    }
}
