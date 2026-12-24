<?php

use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Announcement\UpdateAnnouncement;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Document\CreateDocument;
use App\Actions\Event\CreateEvent;
use App\Actions\Invitation\CreateInvitation;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\CreateSemester;
use App\Actions\Task\CreateTask;
use App\Actions\Task\UpdateTask;
use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('semua halaman GET bebas dari lazy loading untuk admin, PJ, dan anggota dengan minimal 2 data per daftar', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['name' => 'Admin Kelas']);
    $pj1 = User::factory()->create(['name' => 'PJ Satu']);
    $pj2 = User::factory()->create(['name' => 'PJ Dua']);
    $member = User::factory()->create(['name' => 'Anggota Biasa']);
    $pendingUser = User::factory()->create(['name' => 'Calon Anggota']);

    // Minimal 2 kelas
    $class1 = app(CreateClassroom::class)->execute($admin, [
        'name' => 'TI-1A',
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
        'requires_join_approval' => true,
    ], UploadedFile::fake()->image('c1.jpg', 100, 100));

    $class2 = app(CreateClassroom::class)->execute($admin, [
        'name' => 'TI-1B',
        'study_program' => 'Sistem Informasi',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2025,
    ]);

    // Minimal 2 anggota aktif (+ admin = 4 aktif) & 1 pending
    foreach ([$pj1, $pj2, $member] as $u) {
        $cm = new ClassMember;
        $cm->forceFill([
            'class_id' => $class1->id,
            'user_id' => $u->id,
            'role' => MemberRole::Member,
            'status' => MemberStatus::Active,
            'joined_at' => now(),
        ])->save();

        $cm2 = new ClassMember;
        $cm2->forceFill([
            'class_id' => $class2->id,
            'user_id' => $u->id,
            'role' => MemberRole::Member,
            'status' => MemberStatus::Active,
            'joined_at' => now(),
        ])->save();
    }

    $pendingCm = new ClassMember;
    $pendingCm->forceFill([
        'class_id' => $class1->id,
        'user_id' => $pendingUser->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Pending,
    ])->save();

    $pj1Member = $pj1->activeMembershipFor($class1);
    $pj2Member = $pj2->activeMembershipFor($class1);

    // Minimal 2 undangan
    app(CreateInvitation::class)->execute($class1, $admin);
    app(CreateInvitation::class)->execute($class1, $admin);

    // Minimal 2 semester (1 aktif, 1 upcoming)
    $sem1 = app(CreateSemester::class)->execute($class1, $admin, [
        'number' => 1,
        'academic_year' => '2026/2027',
        'term' => 'ganjil',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    app(ActivateSemester::class)->execute($class1, $sem1, $admin, null);

    $sem2 = app(CreateSemester::class)->execute($class1, $admin, [
        'number' => 2,
        'academic_year' => '2026/2027',
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]);

    // Minimal 2 mata kuliah masing-masing >= 2 jadwal & >= 2 PJ
    $course1 = app(CreateCourse::class)->execute($class1, $sem1, $admin, [
        'code' => 'IF101',
        'name' => 'Algoritma',
        'sks' => 3,
        'lecturer_name' => 'Dr. Andi',
        'color' => 'blue',
    ], [
        ['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '09:40', 'room' => 'R1'],
        ['day_of_week' => 3, 'starts_at' => '10:00', 'ends_at' => '11:40', 'room' => 'R2'],
    ]);

    $course2 = app(CreateCourse::class)->execute($class1, $sem1, $admin, [
        'code' => 'IF102',
        'name' => 'Basis Data',
        'sks' => 3,
        'lecturer_name' => 'Dr. Budi',
        'color' => 'emerald',
    ], [
        ['day_of_week' => 2, 'starts_at' => '08:00', 'ends_at' => '09:40', 'room' => 'R3'],
        ['day_of_week' => 4, 'starts_at' => '13:00', 'ends_at' => '14:40', 'room' => 'R4'],
    ]);

    $assign1 = app(AssignCoursePj::class)->execute($class1, $course1, $pj1Member, $admin);
    app(AssignCoursePj::class)->execute($class1, $course1, $pj2Member, $admin);
    app(AssignCoursePj::class)->execute($class1, $course2, $pj1Member, $admin);
    app(AssignCoursePj::class)->execute($class1, $course2, $pj2Member, $admin);

    // Minimal 2 tugas masing-masing >= 2 lampiran + >= 2 revisi
    $task1 = app(CreateTask::class)->execute($class1, $course1, $pj1, [
        'title' => 'Tugas Pertama',
        'description' => 'Instruksi 1',
        'assigned_on' => '2026-09-02',
        'deadline_at' => now()->addDays(2),
    ], [
        ['type' => 'file', 'title' => 'Lampiran 1', 'file' => UploadedFile::fake()->create('t1a.pdf', 100, 'application/pdf')],
        ['type' => 'link', 'title' => 'Tautan 1', 'url' => 'https://example.com/1'],
    ], true);

    app(UpdateTask::class)->execute($class1, $task1, $pj1, [
        'title' => 'Tugas Pertama Revisi',
        'assigned_on' => '2026-09-02',
        'deadline_at' => now()->addDays(3),
    ]);

    $task2 = app(CreateTask::class)->execute($class1, $course2, $admin, [
        'title' => 'Tugas Kedua',
        'description' => 'Instruksi 2',
        'assigned_on' => '2026-09-03',
        'deadline_at' => now()->addDays(5),
    ], [
        ['type' => 'file', 'title' => 'Lampiran 2', 'file' => UploadedFile::fake()->create('t2a.pdf', 100, 'application/pdf')],
        ['type' => 'link', 'title' => 'Tautan 2', 'url' => 'https://example.com/2'],
    ], true);

    // Minimal 2 pengumuman masing-masing >= 2 lampiran
    $ann1 = app(CreateAnnouncement::class)->execute($class1, $sem1, null, $admin, [
        'category' => AnnouncementCategory::Emergency,
        'priority' => AnnouncementPriority::Emergency,
        'title' => 'Pengumuman Darurat',
        'body' => 'Isi darurat',
    ], 'publish', null, true, [
        ['type' => 'file', 'title' => 'Lampiran A1', 'file' => UploadedFile::fake()->create('a1.pdf', 100, 'application/pdf')],
        ['type' => 'link', 'title' => 'Tautan A1', 'url' => 'https://example.com/a1'],
    ]);

    $ann2 = app(CreateAnnouncement::class)->execute($class1, $sem1, $course1, $pj1, [
        'category' => AnnouncementCategory::Course,
        'priority' => AnnouncementPriority::Important,
        'title' => 'Pengumuman Matkul',
        'body' => 'Isi matkul',
    ], 'publish', null, false, [
        ['type' => 'file', 'title' => 'Lampiran A2', 'file' => UploadedFile::fake()->create('a2.pdf', 100, 'application/pdf')],
        ['type' => 'link', 'title' => 'Tautan A2', 'url' => 'https://example.com/a2'],
    ]);

    app(UpdateAnnouncement::class)->execute($class1, $ann2, $course1, $pj1, [
        'category' => AnnouncementCategory::Course,
        'priority' => AnnouncementPriority::Important,
        'title' => 'Pengumuman Matkul Revisi',
        'body' => 'Isi matkul revisi',
    ], 'publish');

    $taskAttachment = $task1->attachments()->where('type', 'file')->first();
    $annAttachment = $ann1->attachments()->where('type', 'file')->first();

    // Minimal 2 dokumen
    $doc1 = app(CreateDocument::class)->execute($class1, $sem1, $course1, $pj1, [
        'category' => DocumentCategory::LectureMaterial,
        'title' => 'Slide Pertemuan 1',
        'type' => AttachmentType::File,
    ], UploadedFile::fake()->create('slide1.pdf', 150, 'application/pdf'));

    $doc2 = app(CreateDocument::class)->execute($class1, $sem1, null, $admin, [
        'category' => DocumentCategory::Administration,
        'title' => 'Silabus Kelas',
        'type' => AttachmentType::Link,
        'url' => 'https://example.com/silabus',
    ]);

    // Minimal 2 acara
    $event1 = app(CreateEvent::class)->execute($class1, $sem1, $course1, $pj1, [
        'type' => EventType::Uts->value,
        'title' => 'UTS Basis Data',
        'description' => 'Ujian Tengah Semester',
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addHours(2),
        'location' => 'Ruang 301',
        'show_countdown' => true,
    ]);

    $event2 = app(CreateEvent::class)->execute($class1, $sem1, null, $admin, [
        'type' => EventType::ClassActivity->value,
        'title' => 'Rapat Koordinasi Kelas',
        'description' => null,
        'starts_at' => now()->subDays(2),
        'ends_at' => null,
        'location' => null,
        'show_countdown' => false,
    ]);

    // 1. Admin GET routes
    $adminRoutes = [
        '/',
        '/kelas',
        '/kelas/buat',
        '/gabung',
        '/pengaturan-saya',
        "/kelas/{$class1->id}",
        "/kelas/{$class1->id}/pengaturan-kelas",
        "/kelas/{$class1->id}/foto",
        "/kelas/{$class1->id}/undangan",
        "/kelas/{$class1->id}/anggota",
        "/kelas/{$class1->id}/semester",
        "/kelas/{$class1->id}/semester/buat",
        "/kelas/{$class1->id}/semester/{$sem1->id}/edit",
        "/kelas/{$class1->id}/semester/{$sem2->id}/aktifkan",
        "/kelas/{$class1->id}/semester/{$sem1->id}/akhiri",
        "/kelas/{$class1->id}/mata-kuliah",
        "/kelas/{$class1->id}/mata-kuliah/buat",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}/edit",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}/arsipkan",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}/pj/{$assign1->id}/cabut",
        "/kelas/{$class1->id}/tugas",
        "/kelas/{$class1->id}/tugas/buat",
        "/kelas/{$class1->id}/tugas/{$task1->id}",
        "/kelas/{$class1->id}/tugas/{$task1->id}/edit",
        "/kelas/{$class1->id}/tugas/{$task1->id}/arsipkan",
        "/kelas/{$class1->id}/tugas/{$task1->id}/lampiran/{$taskAttachment->id}",
        "/kelas/{$class1->id}/pengumuman",
        "/kelas/{$class1->id}/pengumuman/buat?semester={$sem2->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}/edit",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}/arsipkan",
        "/kelas/{$class1->id}/pengumuman/{$ann1->id}/lampiran/{$annAttachment->id}",
        "/kelas/{$class1->id}/mata-kuliah?arsip=1",
        "/kelas/{$class1->id}/tugas?status=draf",
        "/kelas/{$class1->id}/tugas?status=arsip",
        "/kelas/{$class1->id}/pengumuman?status=draf",
        "/kelas/{$class1->id}/pengumuman?status=arsip",
        "/kelas/{$class1->id}/dokumen",
        "/kelas/{$class1->id}/dokumen?arsip=1",
        "/kelas/{$class1->id}/dokumen/buat?semester={$sem2->id}",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/edit",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/arsipkan",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/unduh",
        "/kelas/{$class1->id}/acara",
        "/kelas/{$class1->id}/acara?arsip=1",
        "/kelas/{$class1->id}/acara/buat?semester={$sem2->id}",
        "/kelas/{$class1->id}/acara/{$event1->id}",
        "/kelas/{$class1->id}/acara/{$event1->id}/edit",
        "/kelas/{$class1->id}/acara/{$event1->id}/arsipkan",
        "/kelas/{$class1->id}/kalender",
        "/kelas/{$class1->id}/kalender?tampilan=minggu",
        "/kelas/{$class1->id}/kalender?tampilan=hari",
        "/kelas/{$class1->id}/kalender?tampilan=daftar",
        "/kelas/{$class1->id}/pengingat",
    ];

    foreach ($adminRoutes as $uri) {
        $this->actingAs($admin)->get($uri)->assertStatus(200);
    }

    // 2. PJ GET routes
    $pjRoutes = [
        '/kelas',
        "/kelas/{$class1->id}",
        "/kelas/{$class1->id}/semester",
        "/kelas/{$class1->id}/mata-kuliah",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}",
        "/kelas/{$class1->id}/tugas",
        "/kelas/{$class1->id}/tugas/buat",
        "/kelas/{$class1->id}/tugas/{$task1->id}",
        "/kelas/{$class1->id}/tugas/{$task1->id}/edit",
        "/kelas/{$class1->id}/tugas/{$task1->id}/arsipkan",
        "/kelas/{$class1->id}/tugas/{$task1->id}/lampiran/{$taskAttachment->id}",
        "/kelas/{$class1->id}/pengumuman",
        "/kelas/{$class1->id}/pengumuman/buat?semester={$sem1->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}/edit",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}/arsipkan",
        "/kelas/{$class1->id}/pengumuman/{$ann1->id}/lampiran/{$annAttachment->id}",
        "/kelas/{$class1->id}/mata-kuliah?arsip=1",
        "/kelas/{$class1->id}/tugas?status=draf",
        "/kelas/{$class1->id}/tugas?status=arsip",
        "/kelas/{$class1->id}/pengumuman?status=draf",
        "/kelas/{$class1->id}/pengumuman?status=arsip",
        "/kelas/{$class1->id}/dokumen",
        "/kelas/{$class1->id}/dokumen/buat?semester={$sem1->id}",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/edit",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/arsipkan",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/unduh",
        "/kelas/{$class1->id}/acara",
        "/kelas/{$class1->id}/acara/buat?semester={$sem1->id}",
        "/kelas/{$class1->id}/acara/{$event1->id}",
        "/kelas/{$class1->id}/acara/{$event1->id}/edit",
        "/kelas/{$class1->id}/acara/{$event1->id}/arsipkan",
        "/kelas/{$class1->id}/kalender",
        "/kelas/{$class1->id}/kalender?tampilan=daftar",
    ];

    foreach ($pjRoutes as $uri) {
        $this->actingAs($pj1)->get($uri)->assertStatus(200);
    }

    // 3. Anggota GET routes
    $memberRoutes = [
        '/kelas',
        '/gabung',
        '/pengaturan-saya',
        "/kelas/{$class1->id}",
        "/kelas/{$class1->id}/foto",
        "/kelas/{$class1->id}/semester",
        "/kelas/{$class1->id}/mata-kuliah",
        "/kelas/{$class1->id}/mata-kuliah/{$course1->id}",
        "/kelas/{$class1->id}/tugas",
        "/kelas/{$class1->id}/tugas/{$task1->id}",
        "/kelas/{$class1->id}/tugas/{$task1->id}/lampiran/{$taskAttachment->id}",
        "/kelas/{$class1->id}/pengumuman",
        "/kelas/{$class1->id}/pengumuman/{$ann1->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann2->id}",
        "/kelas/{$class1->id}/pengumuman/{$ann1->id}/lampiran/{$annAttachment->id}",
        "/kelas/{$class1->id}/dokumen",
        "/kelas/{$class1->id}/dokumen/{$doc1->id}/unduh",
        "/kelas/{$class1->id}/acara",
        "/kelas/{$class1->id}/acara/{$event1->id}",
        "/kelas/{$class1->id}/acara/{$event2->id}",
        "/kelas/{$class1->id}/kalender",
        "/kelas/{$class1->id}/kalender?tampilan=minggu",
        "/kelas/{$class1->id}/kalender?tampilan=hari",
        "/kelas/{$class1->id}/kalender?tampilan=daftar",
    ];

    foreach ($memberRoutes as $uri) {
        $this->actingAs($member)->get($uri)->assertStatus(200);
    }
});
