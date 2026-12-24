<?php

namespace App\Jobs;

use App\Enums\NotificationChannel;
use App\Enums\MemberStatus;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\ReminderSubject;
use App\Enums\TaskStatus;
use App\Exceptions\NoPushSubscriptions;
use App\Models\Announcement;
use App\Models\ClassMember;
use App\Models\Event;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\PushSubscription;
use App\Models\Task;
use App\Services\Notification\NotificationChannelManager;
use App\Services\Notification\NotificationPreferenceService;
use App\Services\Notification\ReminderEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $notificationId) {}

    public function handle(
        NotificationChannelManager $channels,
        NotificationPreferenceService $preferences,
        ReminderEngine $engine,
    ): void
    {
        $claimed = Notification::query()
            ->whereKey($this->notificationId)
            ->whereIn('status', [NotificationStatus::Pending->value, NotificationStatus::Queued->value])
            ->update([
                'status' => NotificationStatus::Sending->value,
                'attempts' => DB::raw('attempts + 1'),
                'updated_at' => now(),
            ]);

        if ($claimed === 0) {
            return;
        }

        $notification = Notification::query()->with('classroom')->find($this->notificationId);
        if ($notification === null) {
            return;
        }

        $cancelReason = $this->validateBeforeSend($notification, $engine);
        if ($cancelReason === null && ! $preferences->isEnabled($notification)) {
            $cancelReason = 'Preferensi notifikasi penerima tidak mengizinkan pengiriman.';
        }

        if ($cancelReason === null
            && $notification->channel === NotificationChannel::WebPush
            && ! PushSubscription::query()->where('user_id', $notification->user_id)->exists()) {
            $cancelReason = 'Penerima tidak memiliki perangkat push aktif.';
        }

        if ($cancelReason !== null) {
            $notification->forceFill(['status' => NotificationStatus::Cancelled])->save();

            NotificationLog::record(
                classId: $notification->class_id,
                notificationId: $notification->getKey(),
                status: NotificationStatus::Cancelled,
                detail: $cancelReason,
            );

            return;
        }

        try {
            $driver = $channels->for($notification->channel);
            $messageId = $driver->send($notification);

            $notification->forceFill([
                'status' => NotificationStatus::Sent,
                'provider_message_id' => $messageId,
            ])->save();

            NotificationLog::record(
                classId: $notification->class_id,
                notificationId: $notification->getKey(),
                status: NotificationStatus::Sent,
                detail: 'Notifikasi terkirim.',
                providerCode: 'ok',
            );
        } catch (NoPushSubscriptions) {
            $notification->forceFill(['status' => NotificationStatus::Cancelled])->save();

            NotificationLog::record(
                classId: $notification->class_id,
                notificationId: $notification->getKey(),
                status: NotificationStatus::Cancelled,
                detail: 'Penerima tidak memiliki perangkat push aktif.',
            );

            return;
        } catch (Throwable) {
            $isFinalAttempt = $notification->attempts >= $this->tries;

            $notification->forceFill([
                'status' => $isFinalAttempt ? NotificationStatus::Failed : NotificationStatus::Queued,
            ])->save();

            NotificationLog::record(
                classId: $notification->class_id,
                notificationId: $notification->getKey(),
                status: $isFinalAttempt ? NotificationStatus::Failed : NotificationStatus::Unknown,
                detail: 'Pengiriman notifikasi gagal.',
                providerCode: 'error',
            );

            throw new RuntimeException('Pengiriman notifikasi gagal.');
        }
    }

    public function failed(Throwable $e): void
    {
        $notification = Notification::query()->find($this->notificationId);
        if ($notification === null || $notification->status === NotificationStatus::Failed) {
            return;
        }

        $notification->forceFill(['status' => NotificationStatus::Failed])->save();

        NotificationLog::record(
            classId: $notification->class_id,
            notificationId: $notification->getKey(),
            status: NotificationStatus::Failed,
            detail: 'Pengiriman notifikasi gagal setelah percobaan ulang.',
            providerCode: 'failed',
        );
    }

    private function validateBeforeSend(Notification $notification, ReminderEngine $engine): ?string
    {
        $now = now()->toImmutable();

        if ($notification->type === NotificationType::Reminder) {
            $cutoff = $now->subMinutes((int) config('classhub.reminder_stale_minutes', 60));
            if ($notification->scheduled_at->lt($cutoff)) {
                return 'Pengingat sudah melewati batas waktu (basi).';
            }
        } else {
            $cutoff = $now->subHours((int) config('classhub.notification_stale_hours', 24));
            if ($notification->scheduled_at->lt($cutoff)) {
                return 'Notifikasi sudah melewati batas waktu (basi).';
            }
        }

        $classroom = $notification->classroom;
        if ($classroom === null || ! $classroom->isActive()) {
            return 'Kelas tidak aktif.';
        }

        $isActiveMember = ClassMember::query()
            ->where('class_id', $notification->class_id)
            ->where('user_id', $notification->user_id)
            ->where('status', MemberStatus::Active->value)
            ->exists();

        if (! $isActiveMember) {
            return 'Penerima bukan anggota aktif kelas.';
        }

        $expectedRef = $notification->payload['reference_timestamp'] ?? null;

        if ($notification->source_type === 'task') {
            $task = Task::query()
                ->where('class_id', $notification->class_id)
                ->with(['course.semester'])
                ->find($notification->source_id);

            if ($task === null || $task->status !== TaskStatus::Published) {
                return 'Tugas tidak lagi berstatus terbit.';
            }

            if ($task->course === null || $task->course->isArchived()) {
                return 'Mata kuliah sudah diarsipkan.';
            }

            if ($task->course->semester === null || ! $task->course->semester->isActive()) {
                return 'Semester tidak lagi aktif.';
            }

            if ($expectedRef !== null && $task->deadline_at->getTimestamp() !== (int) $expectedRef) {
                return 'Tenggat waktu tugas sudah berubah.';
            }

            if ($notification->type === NotificationType::Reminder) {
                if ($task->deadline_at->lte($now)) {
                    return 'Tenggat waktu tugas sudah lewat.';
                }

                $offset = (int) ($notification->payload['offset_minutes'] ?? 0);
                if (! $engine->isRuleOffsetEnabled($classroom, ReminderSubject::Task, $task->course_id, $offset)) {
                    return 'Aturan pengingat untuk offset ini tidak aktif.';
                }
            }

            return null;
        }

        if ($notification->source_type === 'event') {
            $event = Event::withTrashed()
                ->where('class_id', $notification->class_id)
                ->with(['semester', 'course'])
                ->find($notification->source_id);

            if ($event === null || $event->trashed()) {
                return 'Acara sudah diarsipkan.';
            }

            if ($event->semester === null || ! $event->semester->isActive()) {
                return 'Semester tidak lagi aktif.';
            }

            if ($event->course !== null && $event->course->isArchived()) {
                return 'Mata kuliah sudah diarsipkan.';
            }

            if ($expectedRef !== null && $event->starts_at->getTimestamp() !== (int) $expectedRef) {
                return 'Waktu acara sudah berubah.';
            }

            if ($notification->type === NotificationType::Reminder) {
                if ($event->starts_at->lte($now)) {
                    return 'Waktu acara sudah lewat.';
                }

                $offset = (int) ($notification->payload['offset_minutes'] ?? 0);
                if (! $engine->isRuleOffsetEnabled($classroom, ReminderSubject::Event, $event->course_id, $offset)) {
                    return 'Aturan pengingat untuk offset ini tidak aktif.';
                }
            }

            return null;
        }

        if ($notification->source_type === 'announcement') {
            $announcement = Announcement::query()
                ->where('class_id', $notification->class_id)
                ->with(['semester', 'course'])
                ->find($notification->source_id);

            if ($announcement === null || $announcement->isArchived() || ! $announcement->isVisibleToMembers()) {
                return 'Pengumuman tidak lagi terbit.';
            }

            if ($announcement->semester === null || ! $announcement->semester->isActive()) {
                return 'Semester tidak lagi aktif.';
            }

            if ($announcement->course !== null && $announcement->course->isArchived()) {
                return 'Mata kuliah sudah diarsipkan.';
            }

            return null;
        }

        return 'Sumber notifikasi tidak dikenal.';
    }
}
