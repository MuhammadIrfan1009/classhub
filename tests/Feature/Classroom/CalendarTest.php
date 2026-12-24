<?php

use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\Event\ArchiveEvent;
use App\Actions\Event\CreateEvent;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\CreateSemester;
use App\Actions\Task\CreateTask;
use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\DayOfWeek;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\SemesterStatus;
use App\Enums\TaskStatus;
use App\Models\ClassMember;
use App\Models\User;
use App\Queries\CalendarQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

function setupCalendarEnv(): array
{
    $admin = User::factory()->create(['name' => 'Admin Kalender']);
    $member = User::factory()->create(['name' => 'Anggota Kalender']);

    $classroom = app(CreateClassroom::class)->execute($admin, [
        'name' => 'Kelas Kalender',
        'institution' => 'Universitas Contoh',
        'faculty' => 'Fakultas Teknik',
        'study_program' => 'Informatika',
        'cohort_year' => 2026,
    ]);

    $membership = new ClassMember;
    $membership->forceFill([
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
        'ends_on' => '2027-01-15',
    ]);
    app(ActivateSemester::class)->execute($classroom, $semester, $admin);
    $semester->refresh();

    $courseA = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF101',
        'name' => 'Algoritma',
        'sks' => 3,
        'color' => 'blue',
    ], [
        [
            'day_of_week' => DayOfWeek::Monday->value,
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'room' => 'R101',
        ],
    ]);

    $courseB = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF102',
        'name' => 'Basis Data',
        'sks' => 3,
        'color' => 'emerald',
    ]);

    return compact('admin', 'member', 'classroom', 'semester', 'courseA', 'courseB');
}

test('kalender menggabungkan 4 sumber, mengurutkan item tanpa jam di atas, mendukung filter, dan punya link detail', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA, 'courseB' => $courseB] = setupCalendarEnv();

    // Senin 2026-10-12 ada jadwal Algoritma 08:00-10:00
    // Tambah tugas 2026-10-12 23:59 WIB
    $task = app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Pekanan 1',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-05',
        'deadline_at' => CarbonImmutable::parse('2026-10-12 23:59:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    // Tambah acara 2026-10-12 13:00 WIB
    $event = app(CreateEvent::class)->execute($classroom, $semester, $courseB, $admin, [
        'type' => EventType::Uts->value,
        'title' => 'UTS Basis Data',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-12 13:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-10-12 15:00:00', 'Asia/Jakarta')->utc(),
        'location' => 'Aula',
        'show_countdown' => true,
    ]);

    // Tambah pengumuman bertanggal penting 2026-10-12 (tanpa jam -> harus paling atas)
    $announcement = app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::Academic->value,
        'priority' => AnnouncementPriority::Important->value,
        'title' => 'Batas KRS Susulan',
        'body' => 'Hari terakhir.',
        'important_date' => '2026-10-12',
        'is_pinned' => false,
    ], 'publish');

    $response = $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-12")
        ->assertOk();

    $response->assertSeeInOrder([
        'Batas KRS Susulan',
        '08:00 - 10:00 WIB',
        'UTS Basis Data',
        'Tugas Pekanan 1',
    ]);

    $response->assertSee(route('classes.announcements.show', [$classroom, $announcement]))
        ->assertSee(route('classes.courses.show', [$classroom, $courseA]))
        ->assertSee(route('classes.events.show', [$classroom, $event]))
        ->assertSee(route('classes.tasks.show', [$classroom, $task]));

    // Filter jenis = task
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-12&jenis=task")
        ->assertOk()
        ->assertSee('Tugas Pekanan 1')
        ->assertDontSee('UTS Basis Data')
        ->assertDontSee('Batas KRS Susulan');

    // Filter mata_kuliah = courseB
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-12&mata_kuliah={$courseB->id}")
        ->assertOk()
        ->assertSee('UTS Basis Data')
        ->assertDontSee('Tugas Pekanan 1');
});

test('acara lintas hari muncul di setiap harinya termasuk yang mulai sebelum rentang tampilan', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester] = setupCalendarEnv();

    // Mulai 29 Sep 2026 09:00 WIB, selesai 2 Okt 2026 17:00 WIB
    app(CreateEvent::class)->execute($classroom, $semester, null, $admin, [
        'type' => EventType::ClassActivity->value,
        'title' => 'Pekan Orientasi Lintas Bulan',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-09-29 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-10-02 17:00:00', 'Asia/Jakarta')->utc(),
        'location' => 'Kampus',
        'show_countdown' => false,
    ]);

    // Tampilan hari pada 1 Okt dan 2 Okt (acara dimulai sebelum Oktober)
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-01")
        ->assertOk()
        ->assertSee('Pekan Orientasi Lintas Bulan')
        ->assertSee('Berlangsung');

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-02")
        ->assertOk()
        ->assertSee('Pekan Orientasi Lintas Bulan')
        ->assertSee('Selesai 17:00 WIB');

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-03")
        ->assertOk()
        ->assertDontSee('Pekan Orientasi Lintas Bulan');
});

test('draft, arsip, pengumuman belum terbit, dan mata kuliah arsip tidak muncul di kalender termasuk untuk admin', function () {
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA, 'courseB' => $courseB] = setupCalendarEnv();

    // Draft tugas
    app(CreateTask::class)->execute($classroom, $courseB, $admin, [
        'title' => 'Tugas Draf Tersembunyi',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-05',
        'deadline_at' => CarbonImmutable::parse('2026-10-14 10:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
        'publish_now' => false,
    ]);

    // Tugas arsip
    $archivedTask = app(CreateTask::class)->execute($classroom, $courseB, $admin, [
        'title' => 'Tugas Arsip Tersembunyi',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-05',
        'deadline_at' => CarbonImmutable::parse('2026-10-14 11:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);
    $archivedTask->forceFill(['status' => TaskStatus::Archived])->save();

    // Pengumuman terjadwal belum waktunya
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
    app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::General->value,
        'priority' => AnnouncementPriority::Normal->value,
        'title' => 'Pengumuman Terjadwal Belum Terbit',
        'body' => 'Belum waktunya.',
        'important_date' => '2026-10-14',
        'publish_at' => CarbonImmutable::parse('2026-10-20 08:00:00', 'Asia/Jakarta')->utc(),
        'is_pinned' => false,
    ], 'schedule');

    // Acara arsip
    $archivedEvent = app(CreateEvent::class)->execute($classroom, $semester, $courseB, $admin, [
        'type' => EventType::Academic->value,
        'title' => 'Acara Arsip Tersembunyi',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-14 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);
    app(ArchiveEvent::class)->execute($classroom, $archivedEvent, $admin);

    // Arsipkan courseA -> jadwal Senin courseA tidak boleh muncul lagi
    app(ArchiveCourse::class)->execute($classroom, $courseA, $admin);

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-14")
        ->assertOk()
        ->assertDontSee('Tugas Draf Tersembunyi')
        ->assertDontSee('Tugas Arsip Tersembunyi')
        ->assertDontSee('Pengumuman Terjadwal Belum Terbit')
        ->assertDontSee('Acara Arsip Tersembunyi');

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-10-12")
        ->assertOk()
        ->assertDontSee('08:00 - 10:00 WIB');
});

test('batas tengah malam WIB, pergantian bulan/tahun, batas semester, dan daftar 30 hari', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupCalendarEnv();

    // Jadwal Senin sebelum starts_on semester (2026-08-31 adalah Senin, starts_on 2026-09-01) -> tidak muncul
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-08-31")
        ->assertOk()
        ->assertDontSee('08:00 - 10:00 WIB');

    // Jadwal Senin setelah ends_on semester (2027-01-18 adalah Senin, ends_on 2027-01-15) -> tidak muncul
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2027-01-18")
        ->assertOk()
        ->assertDontSee('08:00 - 10:00 WIB');

    // Batas tengah malam WIB di pergantian tahun: 2026-12-31 23:59 WIB (16:59 UTC) vs 2027-01-01 00:05 WIB (17:05 UTC 31 Des)
    app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Akhir Tahun WIB',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-12-20',
        'deadline_at' => CarbonImmutable::parse('2026-12-31 23:59:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas Tahun Baru WIB',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-12-20',
        'deadline_at' => CarbonImmutable::parse('2027-01-01 00:05:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2026-12-31")
        ->assertOk()
        ->assertSee('Tugas Akhir Tahun WIB')
        ->assertDontSee('Tugas Tahun Baru WIB');

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=hari&tanggal=2027-01-01")
        ->assertOk()
        ->assertSee('Tugas Tahun Baru WIB')
        ->assertDontSee('Tugas Akhir Tahun WIB');

    // Daftar mendatang 30 hari dari 2026-12-10 -> 2026-12-31 & 2027-01-01 muncul, 2027-01-11 (hari ke-32) tidak muncul
    app(CreateEvent::class)->execute($classroom, $semester, null, $admin, [
        'type' => EventType::Uas->value,
        'title' => 'Acara Hari Ke-32',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2027-01-11 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=daftar&tanggal=2026-12-10")
        ->assertOk()
        ->assertSee('Tugas Akhir Tahun WIB')
        ->assertSee('Tugas Tahun Baru WIB')
        ->assertDontSee('Acara Hari Ke-32');
});

test('tidak ada semester aktif menampilkan empty state, parameter tidak valid diabaikan, dan filter kelas lain 404', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester] = setupCalendarEnv();

    // Nonaktifkan semester aktif agar tidak ada semester aktif
    $semester->forceFill(['status' => SemesterStatus::Archived, 'archived_at' => now()])->save();

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender")
        ->assertOk()
        ->assertSee('Belum ada semester aktif');

    // Parameter tanggal/tampilan/jenis/filter format tidak valid tidak error 500
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/kalender?tampilan=aneh&tanggal=2026-02-30&semester=abc&mata_kuliah=xyz&jenis=ngasal")
        ->assertOk();

    // Kelas lain 404 dan filter semester/matkul kelas lain 404
    $otherAdmin = User::factory()->create();
    $otherClass = app(CreateClassroom::class)->execute($otherAdmin, [
        'name' => 'Kelas Lain',
        'institution' => 'Univ Lain',
        'faculty' => 'FMIPA',
        'study_program' => 'Fisika',
        'cohort_year' => 2026,
    ]);
    $otherSemester = app(CreateSemester::class)->execute($otherClass, $otherAdmin, [
        'number' => 1,
        'term' => 'ganjil',
        'academic_year' => '2026/2027',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    $otherCourse = app(CreateCourse::class)->execute($otherClass, $otherSemester, $otherAdmin, [
        'code' => 'FS101',
        'name' => 'Fisika Dasar',
        'sks' => 3,
        'color' => 'teal',
    ]);

    $this->actingAs($member)->get("/kelas/{$otherClass->id}/kalender")->assertNotFound();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/kalender?semester={$otherSemester->id}")->assertNotFound();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/kalender?mata_kuliah={$otherCourse->id}")->assertNotFound();
});

test('jumlah query kalender tidak bertambah mengikuti jumlah item', function () {
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupCalendarEnv();

    $rangeStart = CarbonImmutable::parse('2026-10-01', 'Asia/Jakarta');
    $rangeEnd = CarbonImmutable::parse('2026-10-31', 'Asia/Jakarta');

    // Baseline dengan 2 item
    app(CreateTask::class)->execute($classroom, $courseA, $admin, [
        'title' => 'Tugas 1',
        'description' => null,
        'notes' => null,
        'lecturer_name' => null,
        'assigned_on' => '2026-10-01',
        'deadline_at' => CarbonImmutable::parse('2026-10-05 10:00:00', 'Asia/Jakarta')->utc(),
        'submission_url' => null,
    ], [], true);
    app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::Academic->value,
        'title' => 'Acara 1',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-06 10:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);
    app(CreateAnnouncement::class)->execute($classroom, $semester, $courseA, $admin, [
        'category' => AnnouncementCategory::Course->value,
        'priority' => AnnouncementPriority::Normal->value,
        'title' => 'Pengumuman 1',
        'body' => 'Isi',
        'important_date' => '2026-10-06',
        'is_pinned' => false,
    ], 'publish');

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(CalendarQuery::class)->forRange($classroom, $semester, $rangeStart, $rangeEnd);
    $smallQueryCount = count(DB::getQueryLog());

    // Tambah banyak item (tugas, acara, pengumuman)
    foreach (range(2, 12) as $i) {
        app(CreateTask::class)->execute($classroom, $courseA, $admin, [
            'title' => "Tugas {$i}",
            'description' => null,
            'notes' => null,
            'lecturer_name' => null,
            'assigned_on' => '2026-10-01',
            'deadline_at' => CarbonImmutable::parse("2026-10-{$i} 10:00:00", 'Asia/Jakarta')->utc(),
            'submission_url' => null,
            'publish_now' => true,
        ]);
        app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
            'type' => EventType::Presentation->value,
            'title' => "Acara {$i}",
            'description' => null,
            'starts_at' => CarbonImmutable::parse("2026-10-{$i} 13:00:00", 'Asia/Jakarta')->utc(),
            'ends_at' => null,
            'location' => null,
            'show_countdown' => false,
        ]);
        app(CreateAnnouncement::class)->execute($classroom, $semester, $courseA, $admin, [
            'category' => AnnouncementCategory::Course->value,
            'priority' => AnnouncementPriority::Normal->value,
            'title' => "Pengumuman {$i}",
            'body' => 'Isi',
            'important_date' => sprintf('2026-10-%02d', $i),
            'is_pinned' => false,
        ], 'publish');
    }

    DB::flushQueryLog();
    app(CalendarQuery::class)->forRange($classroom, $semester, $rangeStart, $rangeEnd);
    $largeQueryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($largeQueryCount)->toBe($smallQueryCount);
});
