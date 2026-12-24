<?php

use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\ClassMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function setupAnnouncementEnv(User $admin, string $className = 'TI-10A'): array
{
    $classroom = app(CreateClassroom::class)->execute($admin, [
        'name' => $className,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ]);

    $semester = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 1,
        'academic_year' => '2026/2027',
        'term' => 'ganjil',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    app(ActivateSemester::class)->execute($classroom, $semester, $admin, null);

    $course = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF1001',
        'name' => 'Keamanan Informasi',
        'sks' => 3,
        'color' => 'blue',
    ]);

    return [$classroom, $semester, $course];
}

function addAnnouncementMember(User $user, $classroom): ClassMember
{
    $member = new ClassMember;
    $member->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $user->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    return $member;
}

test('admin dapat membuat pengumuman umum, darurat, disematkan, beserta lampiran dan tampil di atas dashboard', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['name' => 'Ketua Kelas']);
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupAnnouncementEnv($admin);
    addAnnouncementMember($member, $classroom);

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => '',
        'category' => 'emergency',
        'priority' => 'emergency',
        'title' => 'Kuliah Dibatalkan Mendadak',
        'body' => "Baris pertama\nBaris kedua",
        'publish_mode' => 'publish',
        'important_date' => '2026-09-15',
        'is_pinned' => '1',
        'attachments' => [
            ['type' => 'file', 'title' => 'Surat Edaran', 'file' => UploadedFile::fake()->create('edaran.pdf', 200, 'application/pdf')],
        ],
    ])->assertRedirect();

    $announcement = Announcement::where('class_id', $classroom->id)->first();
    expect($announcement)->not->toBeNull();
    expect($announcement->is_pinned)->toBeTrue();
    expect($announcement->status)->toBe(AnnouncementStatus::Published);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}")
        ->assertStatus(200)
        ->assertSee('Disematkan')
        ->assertSee('Kuliah Dibatalkan Mendadak');

    $attachment = $announcement->attachments()->first();
    $download = $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$announcement->id}/lampiran/{$attachment->id}");
    $download->assertStatus(200);
    expect($download->headers->get('content-disposition'))->toContain('attachment');

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'announcement.published')->exists())->toBeTrue();
});

test('aturan kategori, mata kuliah, semester sama, dan kewenangan PJ (D10)', function () {
    $admin = User::factory()->create();
    $pj = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course1] = setupAnnouncementEnv($admin);
    $course2 = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF1002', 'name' => 'Matkul Lain', 'sks' => 3, 'color' => 'teal',
    ]);
    $semester2 = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 2,
        'academic_year' => '2026/2027',
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]);
    $courseSem2 = app(CreateCourse::class)->execute($classroom, $semester2, $admin, [
        'code' => 'IF2001', 'name' => 'Matkul Sem 2', 'sks' => 3, 'color' => 'emerald',
    ]);

    $pjMember = addAnnouncementMember($pj, $classroom);
    addAnnouncementMember($member, $classroom);
    app(AssignCoursePj::class)->execute($classroom, $course1, $pjMember, $admin);

    // Kategori umum tidak boleh punya course_id; kategori course wajib punya course_id; course harus satu semester
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => $course1->id,
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'Umum Salah',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertSessionHasErrors('course_id');

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => '',
        'category' => 'course',
        'priority' => 'normal',
        'title' => 'Matkul Salah',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertSessionHasErrors('course_id');

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => $courseSem2->id,
        'category' => 'course',
        'priority' => 'normal',
        'title' => 'Beda Semester',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertSessionHasErrors('course_id');

    // PJ ditolak (403) untuk: kategori general, kategori emergency, prioritas emergency, is_pinned, tanpa mata kuliah, atau mata kuliah lain
    $pjForbiddenPayloads = [
        ['category' => 'general', 'course_id' => $course1->id, 'priority' => 'normal', 'is_pinned' => '0'],
        ['category' => 'emergency', 'course_id' => $course1->id, 'priority' => 'normal', 'is_pinned' => '0'],
        ['category' => 'course', 'course_id' => $course1->id, 'priority' => 'emergency', 'is_pinned' => '0'],
        ['category' => 'course', 'course_id' => $course1->id, 'priority' => 'important', 'is_pinned' => '1'],
        ['category' => 'academic', 'course_id' => '', 'priority' => 'normal', 'is_pinned' => '0'],
        ['category' => 'course', 'course_id' => $course2->id, 'priority' => 'normal', 'is_pinned' => '0'],
    ];

    foreach ($pjForbiddenPayloads as $payload) {
        $this->actingAs($pj)->post("/kelas/{$classroom->id}/pengumuman", array_merge([
            'semester_id' => $semester->id,
            'title' => 'Ditolak PJ',
            'body' => 'Isi',
            'publish_mode' => 'publish',
        ], $payload))->assertStatus(403);
    }

    // PJ boleh untuk mata kuliahnya dengan kategori course & prioritas important
    $this->actingAs($pj)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => $course1->id,
        'category' => 'course',
        'priority' => 'important',
        'title' => 'Pengumuman Matkul PJ',
        'body' => 'Isi pengumuman PJ',
        'publish_mode' => 'publish',
    ])->assertRedirect();

    // PJ tidak boleh edit atau arsipkan pengumuman disematkan / darurat meski terkait mata kuliahnya
    $pinnedByAdmin = app(CreateAnnouncement::class)->execute($classroom, $semester, $course1, $admin, [
        'category' => AnnouncementCategory::Course,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Disematkan Admin',
        'body' => 'Isi',
    ], 'publish', null, true);

    $emergencyByAdmin = app(CreateAnnouncement::class)->execute($classroom, $semester, $course1, $admin, [
        'category' => AnnouncementCategory::Course,
        'priority' => AnnouncementPriority::Emergency,
        'title' => 'Darurat Admin',
        'body' => 'Isi',
    ], 'publish', null, false);

    $this->actingAs($pj)->get("/kelas/{$classroom->id}/pengumuman/{$pinnedByAdmin->id}/edit")->assertStatus(403);
    $this->actingAs($pj)->patch("/kelas/{$classroom->id}/pengumuman/{$pinnedByAdmin->id}/arsipkan")->assertStatus(403);
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/pengumuman/{$emergencyByAdmin->id}/edit")->assertStatus(403);
    $this->actingAs($pj)->patch("/kelas/{$classroom->id}/pengumuman/{$emergencyByAdmin->id}/arsipkan")->assertStatus(403);

    // Anggota biasa ditolak membuat
    $this->actingAs($member)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'course_id' => $course1->id,
        'category' => 'course',
        'priority' => 'normal',
        'title' => 'Ditolak Anggota',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertStatus(403);
});

test('draft dan terjadwal belum waktunya mengembalikan 404 untuk anggota biasa, dan otomatis terlihat saat waktunya tiba dengan travelTo', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupAnnouncementEnv($admin);
    addAnnouncementMember($member, $classroom);

    $this->travelTo(CarbonImmutable::create(2026, 9, 10, 8, 0, 0, 'Asia/Jakarta'));

    // publish_at di masa lalu ditolak validasi
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'Jadwal Masa Lalu',
        'body' => 'Isi',
        'publish_mode' => 'schedule',
        'publish_at' => '2026-09-10T07:00',
    ])->assertSessionHasErrors('publish_at');

    // Buat draft dan scheduled
    $draft = app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::General,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Draf Pengumuman',
        'body' => 'Isi draf',
    ], 'draft', null, false, [
        ['type' => 'file', 'title' => 'Lampiran Draf', 'file' => UploadedFile::fake()->create('draf.pdf', 100, 'application/pdf')],
    ]);

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/pengumuman/buat?semester={$semester->id}")
        ->assertStatus(200)
        ->assertSee('Buat Pengumuman');

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'category' => 'general',
        'priority' => 'important',
        'title' => 'Pengumuman Terjadwal',
        'body' => 'Isi terjadwal',
        'publish_mode' => 'schedule',
        'publish_at' => '2026-09-11T09:00',
        'attachments' => [
            ['type' => 'file', 'title' => 'Lampiran Jadwal', 'file' => UploadedFile::fake()->create('jadwal.pdf', 100, 'application/pdf')],
        ],
    ])->assertRedirect();

    $scheduled = Announcement::where('title', 'Pengumuman Terjadwal')->first();
    $draftAtt = $draft->attachments()->first();
    $schedAtt = $scheduled->attachments()->first();

    // Sebelum waktunya: draft & scheduled + lampirannya -> 404 untuk anggota
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$draft->id}")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$draft->id}/lampiran/{$draftAtt->id}")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$scheduled->id}")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$scheduled->id}/lampiran/{$schedAtt->id}")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman")->assertDontSee('Pengumuman Terjadwal');
    $this->actingAs($member)->get("/kelas/{$classroom->id}")->assertDontSee('Pengumuman Terjadwal');

    // Saat waktu tiba (tanpa cron!) -> otomatis terlihat di daftar, detail, lampiran, dan dashboard
    $this->travelTo(CarbonImmutable::create(2026, 9, 11, 9, 0, 0, 'Asia/Jakarta'));

    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$scheduled->id}")->assertStatus(200)->assertSee('Pengumuman Terjadwal');
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman/{$scheduled->id}/lampiran/{$schedAtt->id}")->assertStatus(200);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengumuman")->assertSee('Pengumuman Terjadwal');
    $this->actingAs($member)->get("/kelas/{$classroom->id}")->assertSee('Pengumuman Terjadwal');

    // Yang sudah terlihat tidak bisa kembali ke draft atau scheduled
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/pengumuman/{$scheduled->id}", [
        'category' => 'general',
        'priority' => 'important',
        'title' => 'Pengumuman Terjadwal',
        'body' => 'Isi terjadwal',
        'publish_mode' => 'draft',
    ])->assertSessionHasErrors('publish_mode');
});

test('pengumuman terjadwal yang belum waktunya saat semester diarsipkan tidak muncul kemudian', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupAnnouncementEnv($admin);
    addAnnouncementMember($member, $classroom);

    $this->travelTo(CarbonImmutable::create(2026, 9, 10, 8, 0, 0, 'Asia/Jakarta'));

    $scheduled = app(CreateAnnouncement::class)->execute($classroom, $semester, null, $admin, [
        'category' => AnnouncementCategory::General,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Terjadwal Batal Arsip',
        'body' => 'Tidak boleh muncul setelah semester arsip',
    ], 'schedule', CarbonImmutable::create(2026, 9, 15, 8, 0, 0, 'Asia/Jakarta')->utc());

    app(ArchiveActiveSemester::class)->execute($classroom, $semester, $admin);

    $this->travelTo(CarbonImmutable::create(2026, 9, 20, 8, 0, 0, 'Asia/Jakarta'));

    expect($scheduled->fresh()->status)->toBe(AnnouncementStatus::Archived);
    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/pengumuman?semester={$semester->id}")
        ->assertDontSee('Terjadwal Batal Arsip');
});

test('isi pengumuman aman dari XSS, baris baru tetap tampil, dan isolasi lintas kelas serta mode read-only', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $memberA = User::factory()->create();

    [$classA, $semA, $courseA] = setupAnnouncementEnv($adminA, 'Kelas A');
    [$classB, $semB, $courseB] = setupAnnouncementEnv($adminB, 'Kelas B');
    addAnnouncementMember($memberA, $classA);

    $xss = app(CreateAnnouncement::class)->execute($classA, $semA, null, $adminA, [
        'category' => AnnouncementCategory::General,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Uji Keamanan',
        'body' => "<script>alert('xss')</script>\nBaris kedua",
    ], 'publish');

    $annB = app(CreateAnnouncement::class)->execute($classB, $semB, null, $adminB, [
        'category' => AnnouncementCategory::General,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Info Kelas B',
        'body' => 'Rahasia B',
    ], 'publish');

    $response = $this->actingAs($memberA)->get("/kelas/{$classA->id}/pengumuman/{$xss->id}");
    $response->assertStatus(200)
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
        ->assertSee('whitespace-pre-line');

    // Lintas kelas -> 404
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/pengumuman")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classA->id}/pengumuman/{$annB->id}")->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/pengumuman", [
        'semester_id' => $semB->id,
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'Lintas',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertStatus(404);

    // Kelas inactive read-only
    app(ToggleClassroomStatus::class)->execute($classA, $adminA);
    $this->actingAs($adminA)->put("/kelas/{$classA->id}/pengumuman/{$xss->id}", [
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'Ubah',
        'body' => 'Ubah',
        'publish_mode' => 'publish',
    ])->assertStatus(403);
    app(ToggleClassroomStatus::class)->execute($classA, $adminA);

    // Mata kuliah arsip read-only
    $courseAnn = app(CreateAnnouncement::class)->execute($classA, $semA, $courseA, $adminA, [
        'category' => AnnouncementCategory::Course,
        'priority' => AnnouncementPriority::Normal,
        'title' => 'Info MK',
        'body' => 'Isi',
    ], 'publish');
    app(ArchiveCourse::class)->execute($classA, $courseA, $adminA);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/pengumuman", [
        'semester_id' => $semA->id,
        'course_id' => $courseA->id,
        'category' => 'course',
        'priority' => 'normal',
        'title' => 'MK Arsip',
        'body' => 'Isi',
        'publish_mode' => 'publish',
    ])->assertStatus(403);

    // Semester archived read-only
    app(ArchiveActiveSemester::class)->execute($classA, $semA, $adminA);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/pengumuman/{$courseAnn->id}/arsipkan")->assertStatus(403);
});
