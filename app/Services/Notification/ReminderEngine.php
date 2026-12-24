<?php

namespace App\Services\Notification;

use App\Enums\AnnouncementStatus;
use App\Enums\ClassStatus;
use App\Enums\MemberStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\ReminderSubject;
use App\Enums\SemesterStatus;
use App\Enums\TaskStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Announcement;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Event;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\ReminderRule;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReminderEngine
{
    public function runScheduler(): void
    {
        $this->markStuckSendingAsUnknown();
        $this->cancelStalePendingNotifications();

        $this->scanPublishedTasks();
        $this->scanActiveEvents();
        $this->scanDueScheduledAnnouncements();

        $this->dispatchDueNotifications();
    }

    public function triggerTaskPublished(Task $task): void
    {
        $task->loadMissing(['classroom', 'course.semester']);
        if (! $this->isTaskEligible($task)) {
            return;
        }

        $now = now()->toImmutable();
        if ($task->published_at !== null && $task->published_at->lt($this->eventNotificationStaleCutoff($now))) {
            return;
        }

        $referenceTs = $task->deadline_at->getTimestamp();
        $this->enqueueForActiveMembers(
            classroom: $task->classroom,
            type: NotificationType::TaskCreated,
            sourceType: 'task',
            sourceId: $task->getKey(),
            referenceTs: $referenceTs,
            offsetMinutes: 0,
            scheduledAt: $now,
            payload: [
                'title' => $task->title,
                'course_id' => $task->course_id,
                'course_name' => $task->course?->name,
                'reference_timestamp' => $referenceTs,
            ],
        );

        $this->scheduleTaskReminders($task, $now);
        $this->dispatchDueNotifications();
    }

    public function triggerTaskDeadlineChanged(Task $task, CarbonImmutable $oldDeadline): void
    {
        $task->loadMissing(['classroom', 'course.semester']);
        $this->cancelPendingRemindersForSource($task->class_id, 'task', $task->getKey());

        if (! $this->isTaskEligible($task)) {
            return;
        }

        $now = now()->toImmutable();
        $referenceTs = $task->deadline_at->getTimestamp();

        $this->enqueueForActiveMembers(
            classroom: $task->classroom,
            type: NotificationType::TaskDeadlineChanged,
            sourceType: 'task',
            sourceId: $task->getKey(),
            referenceTs: $referenceTs,
            offsetMinutes: 0,
            scheduledAt: $now,
            payload: [
                'title' => $task->title,
                'course_id' => $task->course_id,
                'course_name' => $task->course?->name,
                'reference_timestamp' => $referenceTs,
                'old_reference_timestamp' => $oldDeadline->getTimestamp(),
            ],
        );

        $this->scheduleTaskReminders($task, $now);
        $this->dispatchDueNotifications();
    }

    public function triggerEventTimeChanged(Event $event): void
    {
        $event->loadMissing(['classroom', 'semester', 'course']);
        $this->cancelPendingRemindersForSource($event->class_id, 'event', $event->getKey());

        if (! $this->isEventEligible($event)) {
            return;
        }

        $this->scheduleEventReminders($event, now()->toImmutable());
        $this->dispatchDueNotifications();
    }

    public function triggerAnnouncementPublished(Announcement $announcement): void
    {
        $announcement->loadMissing(['classroom', 'semester', 'course']);
        if (! $this->isAnnouncementEligible($announcement)) {
            return;
        }

        $now = now()->toImmutable();
        $effectiveAt = ($announcement->published_at ?? $announcement->publish_at ?? $now)->toImmutable();
        if ($effectiveAt->lt($this->eventNotificationStaleCutoff($now))) {
            return;
        }

        $referenceTs = $effectiveAt->getTimestamp();
        $this->enqueueForActiveMembers(
            classroom: $announcement->classroom,
            type: NotificationType::AnnouncementPublished,
            sourceType: 'announcement',
            sourceId: $announcement->getKey(),
            referenceTs: $referenceTs,
            offsetMinutes: 0,
            scheduledAt: $now,
            payload: [
                'title' => $announcement->title,
                'course_id' => $announcement->course_id,
                'course_name' => $announcement->course?->name,
                'reference_timestamp' => $referenceTs,
            ],
        );

        $this->dispatchDueNotifications();
    }

    public function cancelPendingRemindersForRuleChange(Classroom $classroom, ReminderSubject $subject, ?int $courseId): void
    {
        $sourceType = $subject === ReminderSubject::Task ? 'task' : 'event';

        $query = Notification::query()
            ->where('class_id', $classroom->getKey())
            ->where('type', NotificationType::Reminder->value)
            ->where('source_type', $sourceType)
            ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value]);

        if ($courseId !== null) {
            if ($sourceType === 'task') {
                $courseTaskIds = Task::query()
                    ->where('class_id', $classroom->getKey())
                    ->where('course_id', $courseId)
                    ->pluck('id');
                $query->whereIn('source_id', $courseTaskIds);
            } else {
                $courseEventIds = Event::withTrashed()
                    ->where('class_id', $classroom->getKey())
                    ->where('course_id', $courseId)
                    ->pluck('id');
                $query->whereIn('source_id', $courseEventIds);
            }
        }

        $notifications = $query->get();
        foreach ($notifications as $notification) {
            $this->cancelNotification($notification, 'Aturan pengingat diubah atau dinonaktifkan.');
        }
    }

    /**
     * @return array<int, int>
     */
    public function resolveEnabledOffsets(Classroom $classroom, ReminderSubject $subject, ?int $courseId): array
    {
        if ($courseId !== null) {
            $courseRules = ReminderRule::query()
                ->where('class_id', $classroom->getKey())
                ->where('course_id', $courseId)
                ->where('subject', $subject->value)
                ->get();

            if ($courseRules->isNotEmpty()) {
                return $courseRules
                    ->where('is_enabled', true)
                    ->pluck('offset_minutes')
                    ->map(fn ($v): int => (int) $v)
                    ->values()
                    ->all();
            }
        }

        $classRules = ReminderRule::query()
            ->where('class_id', $classroom->getKey())
            ->whereNull('course_id')
            ->where('subject', $subject->value)
            ->get();

        if ($classRules->isNotEmpty()) {
            return $classRules
                ->where('is_enabled', true)
                ->pluck('offset_minutes')
                ->map(fn ($v): int => (int) $v)
                ->values()
                ->all();
        }

        return array_map('intval', (array) config('classhub.default_reminder_offsets', [4320, 1440, 180]));
    }

    public function isRuleOffsetEnabled(Classroom $classroom, ReminderSubject $subject, ?int $courseId, int $offsetMinutes): bool
    {
        return in_array($offsetMinutes, $this->resolveEnabledOffsets($classroom, $subject, $courseId), true);
    }

    private function scanPublishedTasks(): void
    {
        $now = now()->toImmutable();

        $tasks = Task::query()
            ->where('status', TaskStatus::Published->value)
            ->where('deadline_at', '>', $now)
            ->whereHas('classroom', fn ($q) => $q->where('status', ClassStatus::Active->value))
            ->whereHas('course', fn ($q) => $q->whereNull('archived_at')->whereHas('semester', fn ($sq) => $sq->where('status', SemesterStatus::Active->value)))
            ->with(['classroom', 'course.semester'])
            ->get();

        foreach ($tasks as $task) {
            $this->scheduleTaskReminders($task, $now);
        }
    }

    private function scanActiveEvents(): void
    {
        $now = now()->toImmutable();

        $events = Event::query()
            ->where('starts_at', '>', $now)
            ->whereHas('classroom', fn ($q) => $q->where('status', ClassStatus::Active->value))
            ->whereHas('semester', fn ($q) => $q->where('status', SemesterStatus::Active->value))
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course', fn ($cq) => $cq->whereNull('archived_at')))
            ->with(['classroom', 'semester', 'course'])
            ->get();

        foreach ($events as $event) {
            $this->scheduleEventReminders($event, $now);
        }
    }

    private function scanDueScheduledAnnouncements(): void
    {
        $now = now()->toImmutable();
        $staleCutoff = $this->eventNotificationStaleCutoff($now);

        $announcements = Announcement::query()
            ->where('status', AnnouncementStatus::Scheduled->value)
            ->whereNotNull('publish_at')
            ->where('publish_at', '<=', $now)
            ->where('publish_at', '>=', $staleCutoff)
            ->whereHas('classroom', fn ($q) => $q->where('status', ClassStatus::Active->value))
            ->whereHas('semester', fn ($q) => $q->where('status', SemesterStatus::Active->value))
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course', fn ($cq) => $cq->whereNull('archived_at')))
            ->with(['classroom', 'semester', 'course'])
            ->get();

        foreach ($announcements as $announcement) {
            $referenceTs = $announcement->publish_at->getTimestamp();
            $this->enqueueForActiveMembers(
                classroom: $announcement->classroom,
                type: NotificationType::AnnouncementPublished,
                sourceType: 'announcement',
                sourceId: $announcement->getKey(),
                referenceTs: $referenceTs,
                offsetMinutes: 0,
                scheduledAt: $now,
                payload: [
                    'title' => $announcement->title,
                    'course_id' => $announcement->course_id,
                    'course_name' => $announcement->course?->name,
                    'reference_timestamp' => $referenceTs,
                ],
            );
        }
    }

    private function scheduleTaskReminders(Task $task, CarbonImmutable $now): void
    {
        if (! $this->isTaskEligible($task) || $task->deadline_at->lte($now)) {
            return;
        }

        $offsets = $this->resolveEnabledOffsets($task->classroom, ReminderSubject::Task, $task->course_id);
        $referenceTs = $task->deadline_at->getTimestamp();
        $staleCutoff = $this->reminderStaleCutoff($now);

        foreach ($offsets as $offsetMinutes) {
            $scheduledAt = $task->deadline_at->toImmutable()->subMinutes($offsetMinutes);
            if ($scheduledAt->lt($staleCutoff)) {
                continue;
            }

            $this->enqueueForActiveMembers(
                classroom: $task->classroom,
                type: NotificationType::Reminder,
                sourceType: 'task',
                sourceId: $task->getKey(),
                referenceTs: $referenceTs,
                offsetMinutes: $offsetMinutes,
                scheduledAt: $scheduledAt,
                payload: [
                    'title' => $task->title,
                    'course_id' => $task->course_id,
                    'course_name' => $task->course?->name,
                    'offset_minutes' => $offsetMinutes,
                    'reference_timestamp' => $referenceTs,
                ],
            );
        }
    }

    private function scheduleEventReminders(Event $event, CarbonImmutable $now): void
    {
        if (! $this->isEventEligible($event) || $event->starts_at->lte($now)) {
            return;
        }

        $offsets = $this->resolveEnabledOffsets($event->classroom, ReminderSubject::Event, $event->course_id);
        $referenceTs = $event->starts_at->getTimestamp();
        $staleCutoff = $this->reminderStaleCutoff($now);

        foreach ($offsets as $offsetMinutes) {
            $scheduledAt = $event->starts_at->toImmutable()->subMinutes($offsetMinutes);
            if ($scheduledAt->lt($staleCutoff)) {
                continue;
            }

            $this->enqueueForActiveMembers(
                classroom: $event->classroom,
                type: NotificationType::Reminder,
                sourceType: 'event',
                sourceId: $event->getKey(),
                referenceTs: $referenceTs,
                offsetMinutes: $offsetMinutes,
                scheduledAt: $scheduledAt,
                payload: [
                    'title' => $event->title,
                    'course_id' => $event->course_id,
                    'course_name' => $event->course?->name,
                    'offset_minutes' => $offsetMinutes,
                    'reference_timestamp' => $referenceTs,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function enqueueForActiveMembers(
        Classroom $classroom,
        NotificationType $type,
        string $sourceType,
        int $sourceId,
        int $referenceTs,
        int $offsetMinutes,
        CarbonImmutable $scheduledAt,
        array $payload,
    ): void {
        $memberUserIds = ClassMember::query()
            ->where('class_id', $classroom->getKey())
            ->where('status', MemberStatus::Active->value)
            ->pluck('user_id');

        $channel = NotificationChannel::from((string) config('classhub.notification_channel', 'log'))->value;
        $now = now()->toImmutable();
        $encodedPayload = json_encode($payload, JSON_THROW_ON_ERROR);

        foreach ($memberUserIds as $userId) {
            $idempotencyKey = sprintf(
                '%s:%s:%s:%d:%d:%d:%d',
                $channel,
                $type->value,
                $sourceType,
                $sourceId,
                $referenceTs,
                $offsetMinutes,
                $userId,
            );

            $inserted = DB::table('notifications')->insertOrIgnore([
                'class_id' => $classroom->getKey(),
                'user_id' => $userId,
                'channel' => $channel,
                'type' => $type->value,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'idempotency_key' => $idempotencyKey,
                'payload' => $encodedPayload,
                'scheduled_at' => $scheduledAt->utc(),
                'status' => NotificationStatus::Pending->value,
                'attempts' => 0,
                'created_at' => $now->utc(),
                'updated_at' => $now->utc(),
            ]);

            if ($inserted === 0) {
                Notification::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->where('status', NotificationStatus::Cancelled->value)
                    ->whereNull('provider_message_id')
                    ->update([
                        'status' => NotificationStatus::Pending->value,
                        'attempts' => 0,
                        'scheduled_at' => $scheduledAt->utc(),
                        'payload' => $encodedPayload,
                        'updated_at' => $now->utc(),
                    ]);
            }
        }
    }

    private function dispatchDueNotifications(): void
    {
        $now = now()->toImmutable();
        $reminderCutoff = $this->reminderStaleCutoff($now);
        $eventCutoff = $this->eventNotificationStaleCutoff($now);

        /** @var Collection<int, Notification> $due */
        $due = Notification::query()
            ->where('status', NotificationStatus::Pending->value)
            ->where('scheduled_at', '<=', $now)
            ->where(function ($q) use ($reminderCutoff, $eventCutoff): void {
                $q->where(function ($rq) use ($reminderCutoff): void {
                    $rq->where('type', NotificationType::Reminder->value)
                        ->where('scheduled_at', '>=', $reminderCutoff);
                })->orWhere(function ($eq) use ($eventCutoff): void {
                    $eq->where('type', '!=', NotificationType::Reminder->value)
                        ->where('scheduled_at', '>=', $eventCutoff);
                });
            })
            ->orderBy('scheduled_at')
            ->get();

        foreach ($due as $notification) {
            $claimed = Notification::query()
                ->whereKey($notification->getKey())
                ->where('status', NotificationStatus::Pending->value)
                ->update([
                    'status' => NotificationStatus::Queued->value,
                    'updated_at' => $now,
                ]);

            if ($claimed > 0) {
                SendNotificationJob::dispatch($notification->getKey());
            }
        }
    }

    private function cancelStalePendingNotifications(): void
    {
        $now = now()->toImmutable();
        $reminderCutoff = $this->reminderStaleCutoff($now);
        $eventCutoff = $this->eventNotificationStaleCutoff($now);

        $stale = Notification::query()
            ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value])
            ->where(function ($q) use ($reminderCutoff, $eventCutoff): void {
                $q->where(function ($rq) use ($reminderCutoff): void {
                    $rq->where('type', NotificationType::Reminder->value)
                        ->where('scheduled_at', '<', $reminderCutoff);
                })->orWhere(function ($eq) use ($eventCutoff): void {
                    $eq->where('type', '!=', NotificationType::Reminder->value)
                        ->where('scheduled_at', '<', $eventCutoff);
                });
            })
            ->get();

        foreach ($stale as $notification) {
            $this->cancelNotification($notification, 'Notifikasi melewati batas waktu (basi).');
        }
    }

    private function markStuckSendingAsUnknown(): void
    {
        $timeoutMinutes = (int) config('classhub.notification_sending_timeout_minutes', 15);
        $cutoff = now()->toImmutable()->subMinutes($timeoutMinutes);

        $stuck = Notification::query()
            ->where('status', NotificationStatus::Sending->value)
            ->where('updated_at', '<', $cutoff)
            ->get();

        foreach ($stuck as $notification) {
            $updated = Notification::query()
                ->whereKey($notification->getKey())
                ->where('status', NotificationStatus::Sending->value)
                ->update([
                    'status' => NotificationStatus::Unknown->value,
                    'updated_at' => now(),
                ]);

            if ($updated > 0) {
                NotificationLog::record(
                    classId: $notification->class_id,
                    notificationId: $notification->getKey(),
                    status: NotificationStatus::Unknown,
                    detail: 'Pengiriman macet pada status sending.',
                );
            }
        }
    }

    private function cancelPendingRemindersForSource(int $classId, string $sourceType, int $sourceId): void
    {
        $notifications = Notification::query()
            ->where('class_id', $classId)
            ->where('type', NotificationType::Reminder->value)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value])
            ->get();

        foreach ($notifications as $notification) {
            $this->cancelNotification($notification, 'Waktu acuan sumber berubah.');
        }
    }

    private function cancelNotification(Notification $notification, string $reason): void
    {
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
                detail: $reason,
            );
        }
    }

    private function reminderStaleCutoff(CarbonImmutable $now): CarbonImmutable
    {
        return $now->subMinutes((int) config('classhub.reminder_stale_minutes', 60));
    }

    private function eventNotificationStaleCutoff(CarbonImmutable $now): CarbonImmutable
    {
        return $now->subHours((int) config('classhub.notification_stale_hours', 24));
    }

    private function isTaskEligible(Task $task): bool
    {
        return $task->status === TaskStatus::Published
            && $task->classroom !== null
            && $task->classroom->isActive()
            && $task->course !== null
            && ! $task->course->isArchived()
            && $task->course->semester !== null
            && $task->course->semester->isActive();
    }

    private function isEventEligible(Event $event): bool
    {
        return ! $event->trashed()
            && $event->classroom !== null
            && $event->classroom->isActive()
            && $event->semester !== null
            && $event->semester->isActive()
            && ($event->course === null || ! $event->course->isArchived());
    }

    private function isAnnouncementEligible(Announcement $announcement): bool
    {
        return $announcement->isVisibleToMembers()
            && ! $announcement->isArchived()
            && $announcement->classroom !== null
            && $announcement->classroom->isActive()
            && $announcement->semester !== null
            && $announcement->semester->isActive()
            && ($announcement->course === null || ! $announcement->course->isArchived());
    }
}
