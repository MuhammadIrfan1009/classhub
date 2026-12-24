<?php

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Event\CreateEvent;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\ClassStatus;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\SemesterStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;

function setupEventFixture(): array
{
    $admin = User::factory()->create(['name' => 'Admin Acara']);
    $pjA = User::factory()->create(['name' => 'PJ Matkul A']);
    $pjB = User::factory()->create(['name' => 'PJ Matkul B']);
    $member = User::factory()->create(['name' => 'Anggota Acara']);

    $classroom = app(CreateClassroom::class)->execute($admin, [
        'name' => 'Kelas Acara',
        'institution' => 'Universitas Contoh',
        'faculty' => 'Fakultas Teknik',
        'study_program' => 'Informatika',
        'cohort_year' => 2026,
    ]);

    $memberships = [];
    foreach ([$pjA, $pjB, $member] as $u) {
        $membership = new ClassMember;
        $membership->forceFill([
            'class_id' => $classroom->id,
            'user_id' => $u->id,
            'role' => MemberRole::Member,
            'status' => MemberStatus::Active,
            'joined_at' => now(),
        ])->save();
        $memberships[$u->id] = $membership;
    }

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

    app(AssignCoursePj::class)->execute($classroom, $courseA, $memberships[$pjA->id], $admin);
    app(AssignCoursePj::class)->execute($classroom, $courseB, $memberships[$pjB->id], $admin);

    return compact('admin', 'pjA', 'pjB', 'member', 'classroom', 'semester', 'courseA', 'courseB');
}

test('admin dapat membuat, mengubah, mengarsipkan, dan memulihkan acara serta konversi WIB ke UTC', function () {
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupEventFixture();

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/acara", [
            'semester_id' => $semester->id,
            'course_id' => '',
            'type' => EventType::Academic->value,
            'title' => 'Seminar Nasional',
            'description' => 'Wajib diikuti seluruh kelas.',
            'starts_at' => '2026-10-15T10:00',
            'ends_at' => '2026-10-15T12:00',
            'location' => 'Aula Utama',
            'show_countdown' => '1',
        ])
        ->assertRedirect();

    $event = Event::query()->where('title', 'Seminar Nasional')->firstOrFail();
    expect($event->course_id)->toBeNull();
    expect($event->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-10-15 03:00');
    expect($event->ends_at?->utc()->format('Y-m-d H:i'))->toBe('2026-10-15 05:00');
    expect($event->show_countdown)->toBeTrue();

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/acara/{$event->id}", [
            'course_id' => $courseA->id,
            'type' => EventType::Uts->value,
            'title' => 'UTS Algoritma',
            'description' => 'Bawa KTM.',
            'starts_at' => '2026-10-20T08:00',
            'ends_at' => '',
            'location' => 'Ruang 202',
            'show_countdown' => '0',
        ])
        ->assertRedirect();

    $event->refresh();
    expect($event->title)->toBe('UTS Algoritma');
    expect($event->course_id)->toBe($courseA->id);
    expect($event->ends_at)->toBeNull();

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/acara/{$event->id}/arsipkan")
        ->assertRedirect();

    expect($event->fresh()->trashed())->toBeTrue();

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/acara/{$event->id}/pulihkan")
        ->assertRedirect();

    expect($event->fresh()->trashed())->toBeFalse();

    $actions = ActivityLog::query()->where('class_id', $classroom->id)->pluck('action')->all();
    expect($actions)->toContain('event.created', 'event.updated', 'event.archived', 'event.restored');

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}")
        ->assertSee('menambahkan acara baru')
        ->assertSee('memperbarui acara')
        ->assertSee('mengarsipkan acara')
        ->assertSee('memulihkan acara dari arsip');
});

test('validasi menolak waktu selesai sebelum atau sama dengan waktu mulai', function () {
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester] = setupEventFixture();

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/acara", [
            'semester_id' => $semester->id,
            'type' => EventType::ClassActivity->value,
            'title' => 'Rapat Kelas',
            'starts_at' => '2026-10-15T10:00',
            'ends_at' => '2026-10-15T09:00',
        ])
        ->assertSessionHasErrors('ends_at');
});

test('otorisasi PJ, anggota biasa, pindah mata kuliah, arsip 404, dan isolasi lintas kelas 404', function () {
    ['admin' => $admin, 'pjA' => $pjA, 'pjB' => $pjB, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA, 'courseB' => $courseB] = setupEventFixture();

    // PJ tidak boleh buat acara tanpa mata kuliah
    $this->actingAs($pjA)
        ->post("/kelas/{$classroom->id}/acara", [
            'semester_id' => $semester->id,
            'course_id' => '',
            'type' => EventType::ClassActivity->value,
            'title' => 'Acara Umum',
            'starts_at' => '2026-10-15T10:00',
        ])
        ->assertForbidden();

    // PJ A tidak boleh buat acara untuk matkul B
    $this->actingAs($pjA)
        ->post("/kelas/{$classroom->id}/acara", [
            'semester_id' => $semester->id,
            'course_id' => $courseB->id,
            'type' => EventType::Presentation->value,
            'title' => 'Presentasi B',
            'starts_at' => '2026-10-15T10:00',
        ])
        ->assertForbidden();

    // PJ A boleh buat acara untuk matkul A
    $this->actingAs($pjA)
        ->post("/kelas/{$classroom->id}/acara", [
            'semester_id' => $semester->id,
            'course_id' => $courseA->id,
            'type' => EventType::Practicum->value,
            'title' => 'Praktikum A',
            'starts_at' => '2026-10-15T10:00',
        ])
        ->assertRedirect();

    $eventA = Event::query()->where('title', 'Praktikum A')->firstOrFail();

    // PJ B dan anggota biasa ditolak 403 untuk edit/update/arsip
    $this->actingAs($pjB)->get("/kelas/{$classroom->id}/acara/{$eventA->id}/edit")->assertForbidden();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/acara/{$eventA->id}/edit")->assertForbidden();
    $this->actingAs($member)->post("/kelas/{$classroom->id}/acara", [
        'semester_id' => $semester->id,
        'course_id' => $courseA->id,
        'type' => EventType::Uas->value,
        'title' => 'UAS',
        'starts_at' => '2026-12-01T08:00',
    ])->assertForbidden();

    // Saat mengubah mata kuliah, PJ A ditolak jika pindah ke mata kuliah B (cek hak lama dan baru)
    $this->actingAs($pjA)
        ->put("/kelas/{$classroom->id}/acara/{$eventA->id}", [
            'course_id' => $courseB->id,
            'type' => EventType::Practicum->value,
            'title' => 'Praktikum Pindah',
            'starts_at' => '2026-10-15T10:00',
        ])
        ->assertForbidden();

    // Arsipkan acara: anggota biasa dan PJ mendapat 404 pada detail & pulihkan ditolak untuk non-admin
    $this->actingAs($pjA)->patch("/kelas/{$classroom->id}/acara/{$eventA->id}/arsipkan")->assertRedirect();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/acara/{$eventA->id}")->assertNotFound();
    $this->actingAs($pjA)->get("/kelas/{$classroom->id}/acara/{$eventA->id}")->assertNotFound();
    $this->actingAs($pjA)->patch("/kelas/{$classroom->id}/acara/{$eventA->id}/pulihkan")->assertForbidden();
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/acara/{$eventA->id}")->assertOk();

    // Isolasi lintas kelas -> 404
    $otherAdmin = User::factory()->create();
    $otherClass = app(CreateClassroom::class)->execute($otherAdmin, [
        'name' => 'Kelas Sebelah',
        'institution' => 'Universitas Lain',
        'faculty' => 'FMIPA',
        'study_program' => 'Matematika',
        'cohort_year' => 2026,
    ]);

    $this->actingAs($otherAdmin)->get("/kelas/{$otherClass->id}/acara/{$eventA->id}")->assertNotFound();
    $this->actingAs($otherAdmin)->patch("/kelas/{$otherClass->id}/acara/{$eventA->id}/pulihkan")->assertNotFound();
    $this->actingAs($admin)->get("/kelas/{$otherClass->id}/acara")->assertNotFound();
});

test('status acara belum mulai, berlangsung, dan selesai diuji dengan travelTo', function () {
    ['admin' => $admin, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupEventFixture();

    $eventWithEnd = app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::Uts->value,
        'title' => 'UTS Dengan Selesai',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-10 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-10-10 11:00:00', 'Asia/Jakarta')->utc(),
        'location' => null,
        'show_countdown' => true,
    ]);

    $eventWithoutEnd = app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::ClassActivity->value,
        'title' => 'Acara Seharian',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-10 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => true,
    ]);

    // 1. Sebelum mulai (08:59 WIB)
    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:59:00', 'Asia/Jakarta'));
    expect($eventWithEnd->status())->toBe('upcoming');
    expect($eventWithEnd->statusLabel())->toBe('Belum Mulai');
    expect($eventWithoutEnd->status())->toBe('upcoming');
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/acara/{$eventWithEnd->id}")
        ->assertOk()
        ->assertSee('Belum Mulai')
        ->assertSee("expiredText: 'Berlangsung'", false);

    // 2. Sedang berlangsung (10:00 WIB)
    $this->travelTo(CarbonImmutable::parse('2026-10-10 10:00:00', 'Asia/Jakarta'));
    expect($eventWithEnd->status())->toBe('ongoing');
    expect($eventWithEnd->statusLabel())->toBe('Berlangsung');
    expect($eventWithoutEnd->status())->toBe('ongoing');

    // 3. Setelah ends_at (11:00 WIB) -> eventWithEnd selesai, eventWithoutEnd masih berlangsung
    $this->travelTo(CarbonImmutable::parse('2026-10-10 11:00:00', 'Asia/Jakarta'));
    expect($eventWithEnd->status())->toBe('finished');
    expect($eventWithEnd->statusLabel())->toBe('Selesai');
    expect($eventWithoutEnd->status())->toBe('ongoing');

    // 4. Akhir hari Asia/Jakarta (23:59:00 WIB) -> eventWithoutEnd masih berlangsung
    $this->travelTo(CarbonImmutable::parse('2026-10-10 23:59:00', 'Asia/Jakarta'));
    expect($eventWithoutEnd->status())->toBe('ongoing');

    // 5. Hari berikutnya (00:00:01 WIB) -> eventWithoutEnd selesai
    $this->travelTo(CarbonImmutable::parse('2026-10-11 00:00:01', 'Asia/Jakarta'));
    expect($eventWithoutEnd->status())->toBe('finished');
    expect($eventWithoutEnd->statusLabel())->toBe('Selesai');
});

test('dashboard semester aktif menampilkan maksimal 5 acara show_countdown yang belum selesai terurut terdekat', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupEventFixture();

    $this->travelTo(CarbonImmutable::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));

    // Acara selesai -> tidak tampil
    app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::ClassActivity->value,
        'title' => 'Acara Sudah Lewat',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-09 08:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-10-09 10:00:00', 'Asia/Jakarta')->utc(),
        'location' => null,
        'show_countdown' => true,
    ]);

    // Acara show_countdown false -> tidak tampil
    app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::ClassActivity->value,
        'title' => 'Acara Tanpa Countdown',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-10 09:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);

    // 6 acara valid (1 sedang berlangsung + 5 mendatang)
    app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::Practicum->value,
        'title' => 'Acara 1 Berlangsung',
        'description' => null,
        'starts_at' => CarbonImmutable::parse('2026-10-10 07:00:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-10-10 10:00:00', 'Asia/Jakarta')->utc(),
        'location' => null,
        'show_countdown' => true,
    ]);

    foreach (range(2, 6) as $i) {
        app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
            'type' => EventType::Uts->value,
            'title' => "Acara {$i} Mendatang",
            'description' => null,
            'starts_at' => CarbonImmutable::parse("2026-10-1{$i} 09:00:00", 'Asia/Jakarta')->utc(),
            'ends_at' => null,
            'location' => null,
            'show_countdown' => true,
        ]);
    }

    $response = $this->actingAs($member)->get("/kelas/{$classroom->id}")->assertOk();

    $response->assertSee('Acara 1 Berlangsung')
        ->assertSee('Acara 2 Mendatang')
        ->assertSee('Acara 5 Mendatang')
        ->assertDontSee('Acara 6 Mendatang')
        ->assertDontSee('Acara Sudah Lewat')
        ->assertDontSee('Acara Tanpa Countdown');
});

test('semester archived, mata kuliah arsip, dan kelas inactive bersifat read-only untuk acara', function () {
    ['admin' => $admin, 'member' => $member, 'classroom' => $classroom, 'semester' => $semester, 'courseA' => $courseA] = setupEventFixture();

    $event = app(CreateEvent::class)->execute($classroom, $semester, $courseA, $admin, [
        'type' => EventType::Uas->value,
        'title' => 'UAS Algoritma',
        'description' => null,
        'starts_at' => now()->addDays(3),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => true,
    ]);

    // 1. Mata kuliah arsip -> read-only
    app(ArchiveCourse::class)->execute($classroom, $courseA, $admin);
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/acara/{$event->id}/edit")->assertForbidden();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/acara/{$event->id}")->assertOk();

    // 2. Kelas inactive -> read-only
    $classroom->forceFill(['status' => ClassStatus::Inactive])->save();
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/acara", [
        'semester_id' => $semester->id,
        'type' => EventType::Academic->value,
        'title' => 'Blocked',
        'starts_at' => '2026-10-15T10:00',
    ])->assertForbidden();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/acara")->assertOk();

    // 3. Semester archived -> read-only
    $classroom->forceFill(['status' => ClassStatus::Active])->save();
    $semester->forceFill(['status' => SemesterStatus::Archived, 'archived_at' => now()])->save();
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/acara", [
        'semester_id' => $semester->id,
        'type' => EventType::Academic->value,
        'title' => 'Blocked Semester',
        'starts_at' => '2026-10-15T10:00',
    ])->assertForbidden();
});
