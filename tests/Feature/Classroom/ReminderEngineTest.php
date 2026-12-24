<?php

use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Event\CreateEvent;
use App\Actions\Event\UpdateEvent;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\CreateSemester;
use App\Actions\Task\CreateTask;
use App\Actions\Task\PublishTask;
use App\Actions\Task\UpdateTask;
use App\Contracts\NotificationChannelDriver;
use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\ReminderSubject;
use App\Enums\SemesterStatus;
use App\Jobs\SendNotificationJob;
use App\Models\ClassMember;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\ReminderRule;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

function setupReminderEnv(bool $pjCanManage = true): array
{
    $admin = User::factory()->create([
        'name' => 'Admin Pengingat',
        'email' => 'admin.rahasia@example.com',
    ]);
    $pj = User::factory()->create([
        'name' => 'PJ Pengingat',
        'email' => 'pj.rahasia@example.com',
    ]);
    $member = User::factory()->create([
        'name' => 'Anggota Pengingat',
        'email' => 'anggota.rahasia@example.com',
    ]);

    $classroom = app(CreateClassroom::class)->execute($admin, [
        'name' => 'Kelas Pengingat',
        'institution' => 'Universitas Contoh',
        'faculty' => 'Fakultas Teknik',
        'study_program' => 'Informatika',
        'cohort_year' => 2026,
        'pj_can_manage_reminders' => $pjCanManage,
    ]);

    $pjMembership = new ClassMember;
    $pjMembership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $pj->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $memberMembership = new ClassMember;
    $memberMembership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $semester = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 1,
        'term' => 'ganjil',
        'academic_year' => '2026/2027',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    app(ActivateSemester::class)->execute($classroom, $semester, $admin);
    $semester->refresh();

    $courseA = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF101',
        'name' => 'Algoritma',
        'sks' => 3,
        'color' => 'blue',
    ]);
    $courseB = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF102',
        'name' => 'Basis Data',
        'sks' => 3,
        'color' => 'emerald',
    ]);

    app(AssignCoursePj::class)->execute($classroom, $courseA, $pjMembership, $admin);

    return compact('admin', 'pj', 'member', 'pjMembership', 'memberMembership', 'classroom', 'semester', 'courseA', 'courseB');
}

test('scheduler dijalankan berulang tidak menggandakan notifikasi dan pengingat jatuh tempo terkirim tanpa membocorkan email di log', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));

    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    // Deadline 3 hari + 1 jam dari sekarang (H-3 = 1 jam lagi, bukan basi)
    $deadline = CarbonImmutable::parse('2026-10-13 09:00:00', 'Asia/Jakarta')->utc();
    app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Uji Idempotensi',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => $deadline,
        'submission_url' => null,
    ], [], true);

    // 3 anggota aktif -> 3 task_created + 9 reminder (H-3, H-1, H-3h) = 12 notifikasi
    expect(Notification::query()->count())->toBe(12);
    expect(Notification::query()->where('type', NotificationType::TaskCreated->value)->where('status', NotificationStatus::Sent->value)->count())->toBe(3);

    // Jalankan scheduler berulang kali sebelum H-3 tiba
    Artisan::call('classhub:process-reminders');
    Artisan::call('classhub:process-reminders');
    expect(Notification::query()->count())->toBe(12);

    // Maju ke waktu H-3 (2026-10-10 09:05 WIB)
    Log::spy();
    $this->travelTo(CarbonImmutable::parse('2026-10-10 09:05:00', 'Asia/Jakarta'));
    Artisan::call('classhub:process-reminders');
    Artisan::call('classhub:process-reminders');

    $h3Sent = Notification::query()
        ->where('type', NotificationType::Reminder->value)
        ->where('scheduled_at', $deadline->subMinutes(4320))
        ->get();

    expect($h3Sent)->toHaveCount(3);
    expect($h3Sent->every(fn (Notification $n) => $n->status === NotificationStatus::Sent))->toBeTrue();

    // Pastikan log tidak memuat email
    Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context): bool {
        $serialized = json_encode($context);

        return str_contains($message, 'Classhub notification dispatched')
            && ! str_contains((string) $serialized, '@example.com');
    });
});

test('draft tidak memicu notifikasi dan pengumuman terjadwal memicu saat waktunya tiba', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupReminderEnv();

    $draftTask = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Draf',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 10:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], false);

    $scheduledAnnouncement = app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::General->value,
        'priority' => AnnouncementPriority::Normal->value,
        'title' => 'Pengumuman Terjadwal',
        'body' => 'Isi pengumuman',
        'is_pinned' => false,
    ], 'schedule', CarbonImmutable::parse('2026-10-10 10:00:00', 'Asia/Jakarta')->utc());

    Artisan::call('classhub:process-reminders');
    expect(Notification::query()->count())->toBe(0);

    // Terbitkan draft tugas & majukan waktu pengumuman terjadwal
    app(PublishTask::class)->execute($classroom, $draftTask, $admin);
    $this->travelTo(CarbonImmutable::parse('2026-10-10 10:05:00', 'Asia/Jakarta'));
    Artisan::call('classhub:process-reminders');

    expect(Notification::query()->where('type', NotificationType::TaskCreated->value)->where('status', NotificationStatus::Sent->value)->count())->toBe(3);
    expect(Notification::query()->where('type', NotificationType::AnnouncementPublished->value)->where('status', NotificationStatus::Sent->value)->count())->toBe(3);
});

test('perubahan deadline tugas dan waktu acara membatalkan pengingat lama dan mengaktifkan ulang jika dikembalikan ke nilai semula', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupReminderEnv();

    $deadlineA = CarbonImmutable::parse('2026-10-20 10:00:00', 'Asia/Jakarta')->utc();
    $deadlineB = CarbonImmutable::parse('2026-10-25 10:00:00', 'Asia/Jakarta')->utc();

    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Ubah Waktu',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => $deadlineA,
        'submission_url' => null,
    ], [], true);

    $oldKeys = Notification::query()
        ->where('source_type', 'task')
        ->where('source_id', $task->id)
        ->where('type', NotificationType::Reminder->value)
        ->pluck('idempotency_key')
        ->all();

    // Ubah deadline ke deadlineB -> pengingat deadlineA harus cancelled
    app(UpdateTask::class)->execute($classroom, $task, $admin, ['deadline_at' => $deadlineB]);

    expect(Notification::query()->whereIn('idempotency_key', $oldKeys)->where('status', NotificationStatus::Cancelled->value)->count())->toBe(9);
    expect(Notification::query()->where('type', NotificationType::TaskDeadlineChanged->value)->where('status', NotificationStatus::Sent->value)->count())->toBe(3);

    // Kembalikan deadline ke deadlineA -> key lama yang cancelled harus aktif lagi menjadi pending
    app(UpdateTask::class)->execute($classroom, $task->fresh(), $admin, ['deadline_at' => $deadlineA]);
    expect(Notification::query()->whereIn('idempotency_key', $oldKeys)->where('status', NotificationStatus::Pending->value)->count())->toBe(9);

    // Acara: ubah starts_at membatalkan pengingat lama
    $eventStartA = CarbonImmutable::parse('2026-10-20 09:00:00', 'Asia/Jakarta')->utc();
    $eventStartB = CarbonImmutable::parse('2026-10-22 09:00:00', 'Asia/Jakarta')->utc();

    $event = app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::Uts->value,
        'title' => 'UTS',
        'description' => null,
        'starts_at' => $eventStartA,
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);
    Artisan::call('classhub:process-reminders');

    $eventOldKeys = Notification::query()
        ->where('source_type', 'event')
        ->where('source_id', $event->id)
        ->where('type', NotificationType::Reminder->value)
        ->pluck('idempotency_key')
        ->all();
    expect($eventOldKeys)->toHaveCount(9);

    app(UpdateEvent::class)->execute($classroom, $event, $courseA, $admin, [
        'type' => EventType::Uts->value,
        'title' => 'UTS',
        'description' => null,
        'starts_at' => $eventStartB,
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);

    expect(Notification::query()->whereIn('idempotency_key', $eventOldKeys)->where('status', NotificationStatus::Cancelled->value)->count())->toBe(9);
});

test('cek ulang sebelum kirim membatalkan notifikasi jika sumber arsip, semester nonaktif, matkul arsip, atau anggota nonaktif', function () {
    Queue::fake();
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));

    ['admin' => $admin, 'member' => $member, 'memberMembership' => $memberMembership, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupReminderEnv();

    $deadline = CarbonImmutable::parse('2026-10-13 08:00:00', 'Asia/Jakarta')->utc();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Cek Ulang',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => $deadline,
        'submission_url' => null,
    ], [], true);

    $memberReminder = Notification::query()
        ->where('source_type', 'task')
        ->where('source_id', $task->id)
        ->where('type', NotificationType::Reminder->value)
        ->where('user_id', $member->id)
        ->where('scheduled_at', $deadline->subMinutes(4320))
        ->firstOrFail();

    // Keluarkan member sebelum job dieksekusi
    $memberMembership->forceFill(['status' => MemberStatus::Removed])->save();

    app()->call([new SendNotificationJob($memberReminder->id), 'handle']);
    expect($memberReminder->fresh()->status)->toBe(NotificationStatus::Cancelled);

    // Arsipkan mata kuliah -> pengingat admin dibatalkan saat job jalan
    $adminReminder = Notification::query()
        ->where('source_type', 'task')
        ->where('source_id', $task->id)
        ->where('type', NotificationType::Reminder->value)
        ->where('user_id', $admin->id)
        ->where('scheduled_at', $deadline->subMinutes(4320))
        ->firstOrFail();

    app(ArchiveCourse::class)->execute($classroom, $courseA, $admin);
    app()->call([new SendNotificationJob($adminReminder->id), 'handle']);
    expect($adminReminder->fresh()->status)->toBe(NotificationStatus::Cancelled);

    // Semester nonaktif -> sisa pengingat dibatalkan saat job jalan
    $courseA->forceFill(['archived_at' => null])->save();
    $semester->forceFill(['status' => SemesterStatus::Archived, 'archived_at' => now()])->save();
    $pjReminder = Notification::query()
        ->where('source_type', 'task')
        ->where('source_id', $task->id)
        ->where('type', NotificationType::Reminder->value)
        ->where('scheduled_at', $deadline->subMinutes(4320))
        ->where('status', NotificationStatus::Queued->value)
        ->firstOrFail();

    app()->call([new SendNotificationJob($pjReminder->id), 'handle']);
    expect($pjReminder->fresh()->status)->toBe(NotificationStatus::Cancelled);
});

test('klaim atomik mencegah dua worker mengirim ganda dan status sending macet ditandai unknown', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Atomik',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $notif = Notification::query()->where('source_id', $task->id)->firstOrFail();

    // Panggil job 2 kali -> hanya 1 yang berhasil klaim & kirim
    app()->call([new SendNotificationJob($notif->id), 'handle']);
    app()->call([new SendNotificationJob($notif->id), 'handle']);

    $notif->refresh();
    expect($notif->attempts)->toBe(1);
    expect($notif->status)->toBe(NotificationStatus::Sent);

    // Simulasikan status sending macet > 15 menit -> scheduler menandai unknown dan tidak kirim ulang
    $stuck = Notification::query()
        ->where('source_id', $task->id)
        ->where('id', '!=', $notif->id)
        ->firstOrFail();
    $stuck->forceFill(['status' => NotificationStatus::Sending, 'updated_at' => now()->subMinutes(20)])->save();

    Artisan::call('classhub:process-reminders');
    expect($stuck->fresh()->status)->toBe(NotificationStatus::Unknown);
});

test('notifikasi Web Push tanpa perangkat aktif berakhir cancelled', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    config(['classhub.notification_channel' => NotificationChannel::WebPush->value]);

    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas tanpa perangkat',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $notification = Notification::query()
        ->where('source_id', $task->getKey())
        ->where('user_id', $admin->getKey())
        ->where('type', NotificationType::TaskCreated->value)
        ->firstOrFail();

    app()->call([new SendNotificationJob($notification->getKey()), 'handle']);

    expect($notification->fresh()->status)->toBe(NotificationStatus::Cancelled);
});

test('notifikasi dengan kanal log tetap memakai kanal tersimpan setelah konfigurasi berubah', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    config(['classhub.notification_channel' => NotificationChannel::Log->value]);

    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas kanal tersimpan',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $notification = Notification::query()
        ->where('source_id', $task->getKey())
        ->where('user_id', $admin->getKey())
        ->where('type', NotificationType::TaskCreated->value)
        ->firstOrFail();

    config(['classhub.notification_channel' => NotificationChannel::WebPush->value]);
    app()->call([new SendNotificationJob($notification->getKey()), 'handle']);

    expect($notification->fresh()->status)->toBe(NotificationStatus::Sent);
});

test('job memeriksa ulang preferensi anggota setelah notifikasi masuk antrean', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas preferensi berubah',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $notification = Notification::query()
        ->where('source_id', $task->getKey())
        ->where('user_id', $admin->getKey())
        ->where('type', NotificationType::TaskCreated->value)
        ->firstOrFail();
    $membership = ClassMember::query()
        ->where('class_id', $classroom->getKey())
        ->where('user_id', $admin->getKey())
        ->firstOrFail();
    $settings = new NotificationSetting;
    $settings->forceFill([
        'class_id' => $classroom->getKey(),
        'class_member_id' => $membership->getKey(),
        'push_enabled' => true,
        'notify_tasks' => false,
        'notify_announcements' => true,
        'notify_events' => true,
        'reminders_enabled' => true,
    ])->save();
    $notification->forceFill(['status' => NotificationStatus::Queued])->save();

    app()->call([new SendNotificationJob($notification->getKey()), 'handle']);

    expect($notification->fresh()->status)->toBe(NotificationStatus::Cancelled);
});

test('gagal kirim dicoba maksimal 3 kali lalu ditandai failed', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Gagal Kirim',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $notif = Notification::query()->where('source_id', $task->id)->firstOrFail();

    app()->bind(NotificationChannelDriver::class, fn () => new class implements NotificationChannelDriver
    {
        public function send(Notification $notification): string
        {
            throw new RuntimeException('Driver gagal sementara');
        }
    });

    foreach (range(1, 3) as $attempt) {
        try {
            app()->call([new SendNotificationJob($notif->id), 'handle']);
        } catch (RuntimeException) {
        }
    }

    $notif->refresh();
    expect($notif->attempts)->toBe(3);
    expect($notif->status)->toBe(NotificationStatus::Failed);
    expect(NotificationLog::query()->where('notification_id', $notif->id)->where('status', NotificationStatus::Failed->value)->exists())->toBeTrue();
});

test('pengingat basi dan tugas atau pengumuman lama setelah scheduler lama mati tidak dikirim massal', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();

    // Buat pengumuman terjadwal jam 09:00 WIB, dan tugas dengan H-3 jam pada 09:00 WIB (deadline 12:00)
    app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::General->value,
        'priority' => AnnouncementPriority::Normal->value,
        'title' => 'Pengumuman Lama',
        'body' => 'Isi',
        'is_pinned' => false,
    ], 'schedule', CarbonImmutable::parse('2026-10-10 09:00:00', 'Asia/Jakarta')->utc());

    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Basi',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-10 12:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    // Scheduler mati selama 30 jam -> bangun 2026-10-11 15:00 WIB
    $this->travelTo(CarbonImmutable::parse('2026-10-11 15:00:00', 'Asia/Jakarta'));
    Artisan::call('classhub:process-reminders');

    // Pengumuman > 24 jam tidak memicu notifikasi massal
    expect(Notification::query()->where('type', NotificationType::AnnouncementPublished->value)->count())->toBe(0);

    expect(Notification::query()->where('source_id', $task->id)->where('type', NotificationType::TaskCreated->value)->where('status', NotificationStatus::Cancelled->value)->count())->toBe(3);

    // Pengingat yang sudah basi dibatalkan, tidak dikirim
    expect(Notification::query()->where('source_id', $task->id)->where('type', NotificationType::Reminder->value)->where('status', NotificationStatus::Sent->value)->count())->toBe(0);
    expect(Notification::query()->where('source_id', $task->id)->where('type', NotificationType::Reminder->value)->where('status', NotificationStatus::Cancelled->value)->count())->toBe(3);
});

test('aturan pengingat per mata kuliah menggantikan aturan kelas, membatalkan pending, dan hak PJ sesuai pengaturan kelas', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'pj' => $pj, 'member' => $member, 'classroom' => $classroom, 'courseA' => $courseA, 'courseB' => $courseB] = setupReminderEnv(true);

    // Anggota biasa 403, PJ matkul lain 403
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengingat")->assertForbidden();
    $this->actingAs($pj)->put("/kelas/{$classroom->id}/pengingat", [
        'course_id' => $courseB->id,
        'subject' => ReminderSubject::Task->value,
        'enabled_offsets' => [180],
    ])->assertForbidden();

    // PJ matkul A boleh mengubah saat pj_can_manage_reminders = true
    $this->actingAs($pj)->put("/kelas/{$classroom->id}/pengingat", [
        'course_id' => $courseA->id,
        'subject' => ReminderSubject::Task->value,
        'enabled_offsets' => [180],
    ])->assertRedirect();

    $offsetsCourseA = app(ReminderEngine::class)->resolveEnabledOffsets($classroom, ReminderSubject::Task, $courseA->id);
    $offsetsCourseB = app(ReminderEngine::class)->resolveEnabledOffsets($classroom, ReminderSubject::Task, $courseB->id);
    expect($offsetsCourseA)->toBe([180]);
    expect($offsetsCourseB)->toBe([4320, 1440, 180]);

    // Buat tugas pada courseA -> hanya offset 180 yang dijadwalkan
    Queue::fake();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Aturan Matkul',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 10:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    expect(Notification::query()->where('source_id', $task->id)->where('type', NotificationType::Reminder->value)->count())->toBe(3);

    // Matikan semua offset pada courseA -> pending reminder langsung cancelled
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/pengingat", [
        'course_id' => $courseA->id,
        'subject' => ReminderSubject::Task->value,
        'enabled_offsets' => [],
    ])->assertRedirect();

    expect(Notification::query()->where('source_id', $task->id)->where('type', NotificationType::Reminder->value)->where('status', NotificationStatus::Cancelled->value)->count())->toBe(3);

    // Jika pj_can_manage_reminders = false -> PJ ditolak 403
    $classroom->forceFill(['pj_can_manage_reminders' => false])->save();
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/pengingat")->assertForbidden();
});

test('trigger notifikasi berjalan afterCommit sehingga simpan yang gagal tidak menghasilkan notifikasi', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();
    Queue::fake();

    try {
        DB::transaction(function () use ($classroom, $courseA, $admin): void {
            app(CreateTask::class)->execute($classroom, $courseA, $admin, [
                'title' => 'Tugas Gagal Transaksi',
                'description' => null,
                'notes' => null,
                'lecturer_name' => null,
                'assigned_on' => '2026-10-10',
                'deadline_at' => CarbonImmutable::parse('2026-10-20 10:00:00', 'Asia/Jakarta')->utc(),
                'submission_url' => null,
            ], [], true);

            throw new RuntimeException('Simulasi gagal di tengah transaksi');
        });
    } catch (RuntimeException) {
    }

    expect(Notification::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('aturan yang diubah divalidasi lagi sebelum notifikasi pending dikirim dan log tidak memuat email atau nomor telepon', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    ['admin' => $admin, 'classroom' => $classroom, 'courseA' => $courseA] = setupReminderEnv();

    Queue::fake();
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas privasi',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-10',
        'deadline_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $taskCreated = Notification::query()
        ->where('source_id', $task->id)
        ->where('type', NotificationType::TaskCreated->value)
        ->firstOrFail();
    $taskCreated->forceFill([
        'payload' => ['title' => 'email@example.com +1-202-555-0100'],
    ])->save();

    Log::spy();
    app()->call([new SendNotificationJob($taskCreated->id), 'handle']);

    Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context): bool {
        $serialized = json_encode($context);

        return $message === 'Classhub notification dispatched'
            && ! str_contains((string) $serialized, 'email@example.com')
            && ! str_contains((string) $serialized, '+1-202-555-0100');
    });

    $reminder = Notification::query()
        ->where('source_id', $task->id)
        ->where('type', NotificationType::Reminder->value)
        ->firstOrFail();
    $reminder->forceFill(['status' => NotificationStatus::Queued])->save();

    $disabledRule = new ReminderRule;
    $disabledRule->forceFill([
        'class_id' => $classroom->id,
        'course_id' => $courseA->id,
        'subject' => ReminderSubject::Task,
        'offset_minutes' => $reminder->payload['offset_minutes'],
        'is_enabled' => false,
    ])->save();

    app()->call([new SendNotificationJob($reminder->id), 'handle']);
    expect($reminder->fresh()->status)->toBe(NotificationStatus::Cancelled);

    $failedNotification = Notification::query()
        ->where('source_id', $task->id)
        ->where('type', NotificationType::TaskCreated->value)
        ->where('id', '!=', $taskCreated->id)
        ->firstOrFail();
    app()->bind(NotificationChannelDriver::class, fn () => new class implements NotificationChannelDriver
    {
        public function send(Notification $notification): string
        {
            throw new RuntimeException('email@example.com +1-202-555-0100');
        }
    });

    try {
        app()->call([new SendNotificationJob($failedNotification->id), 'handle']);
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Pengiriman notifikasi gagal.');
    }

    expect(NotificationLog::query()
        ->where('notification_id', $failedNotification->id)
        ->where('status', NotificationStatus::Unknown->value)
        ->value('detail'))->toBe('Pengiriman notifikasi gagal.');
});
