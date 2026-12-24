<?php

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\CourseAssignment\RevokeCoursePj;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Actions\Task\CreateTask;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Task;
use App\Models\TaskRevision;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

function setupTaskEnv(User $admin, string $className = 'TI-9A'): array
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
        'code' => 'IF901',
        'name' => 'Pemrograman Web',
        'sks' => 3,
        'lecturer_name' => 'Dr. Sari',
        'color' => 'blue',
    ]);

    return [$classroom, $semester, $course];
}

function makeActiveClassMember(User $user, $classroom): ClassMember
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

test('PJ mata kuliah dapat membuat draf, menerbitkan, mengedit, dan mengarsipkan tugas dengan deadline WIB ke UTC', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $pj = User::factory()->create(['name' => 'PJ Web']);
    [$classroom, $semester, $course] = setupTaskEnv($admin);
    $pjMember = makeActiveClassMember($pj, $classroom);
    app(AssignCoursePj::class)->execute($classroom, $course, $pjMember, $admin);

    $this->actingAs($pj)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'Tugas Modul 1',
        'description' => 'Buat halaman HTML',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
        'submission_url' => 'https://forms.gle/contoh',
        'attachments' => [
            ['type' => 'file', 'title' => '', 'file' => UploadedFile::fake()->create('soal/modul<1>.pdf', 500, 'application/pdf')],
            ['type' => 'link', 'title' => 'Referensi', 'url' => 'https://laravel.com'],
        ],
    ])->assertRedirect();

    $task = Task::where('class_id', $classroom->id)->first();
    expect($task)->not->toBeNull();
    expect($task->status)->toBe(TaskStatus::Draft);
    expect($task->lecturer_name)->toBe('Dr. Sari');

    $expectedUtc = CarbonImmutable::create(2026, 9, 10, 20, 0, 0, 'Asia/Jakarta')->utc();
    expect($task->deadline_at->utc()->equalTo($expectedUtc))->toBeTrue();

    $fileAttachment = $task->attachments()->where('type', 'file')->first();
    Storage::disk('local')->assertExists($fileAttachment->path);

    // Terbitkan
    $this->actingAs($pj)->patch("/kelas/{$classroom->id}/tugas/{$task->id}/terbitkan")->assertRedirect();
    expect($task->fresh()->status)->toBe(TaskStatus::Published);

    // Unduh lampiran memakai Content-Disposition attachment dan nama disanitasi
    $download = $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}/lampiran/{$fileAttachment->id}");
    $download->assertStatus(200);
    expect($download->headers->get('content-disposition'))->toContain('attachment');

    // Konfirmasi & arsipkan
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}/arsipkan")->assertStatus(200);
    $this->actingAs($pj)->patch("/kelas/{$classroom->id}/tugas/{$task->id}/arsipkan")->assertRedirect();
    expect($task->fresh()->status)->toBe(TaskStatus::Archived);

    // Archived read-only
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}/edit")->assertStatus(403);
    $this->actingAs($pj)->put("/kelas/{$classroom->id}/tugas/{$task->id}", [
        'title' => 'Tidak Boleh',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-12T20:00',
    ])->assertStatus(403);

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'task.created')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'task.published')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'task.archived')->exists())->toBeTrue();
});

test('anggota tidak bisa melihat draft atau lampirannya (404), dan PJ yang dicabut langsung kehilangan akses', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $pj = User::factory()->create();
    $member = User::factory()->create();

    [$classroom, $semester, $course] = setupTaskEnv($admin);
    $pjMember = makeActiveClassMember($pj, $classroom);
    makeActiveClassMember($member, $classroom);

    $assignment = app(AssignCoursePj::class)->execute($classroom, $course, $pjMember, $admin);

    $task = app(CreateTask::class)->execute($classroom, $course, $pj, [
        'title' => 'Draf Rahasia PJ',
        'assigned_on' => '2026-09-05',
        'deadline_at' => now()->addDays(5),
    ], [
        ['type' => 'file', 'title' => 'Lampiran Draf', 'file' => UploadedFile::fake()->create('draf.pdf', 100, 'application/pdf')],
    ], false);

    $attachment = $task->attachments()->first();

    // Anggota biasa mendapat 404 untuk draft dan lampirannya
    $this->actingAs($member)->get("/kelas/{$classroom->id}/tugas/{$task->id}")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/tugas/{$task->id}/lampiran/{$attachment->id}")->assertStatus(404);

    // PJ dapat melihat draft buatannya sebelum dicabut
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}")->assertStatus(200);

    // Cabut PJ -> langsung kehilangan akses ke draft buatannya
    app(RevokeCoursePj::class)->execute($classroom, $course, $assignment, $admin);

    $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}")->assertStatus(404);
    $this->actingAs($pj)->get("/kelas/{$classroom->id}/tugas/{$task->id}/lampiran/{$attachment->id}")->assertStatus(404);
    $this->actingAs($pj)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'Ditolak',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
    ])->assertStatus(403);
});

test('PJ mata kuliah lain dan anggota biasa ditolak (403); kelas lain ditolak (404)', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $pjOtherCourse = User::factory()->create();
    $member = User::factory()->create();

    [$classA, $semA, $courseA1] = setupTaskEnv($adminA, 'Kelas A');
    $courseA2 = app(CreateCourse::class)->execute($classA, $semA, $adminA, [
        'code' => 'IF902', 'name' => 'Matkul Lain', 'sks' => 3, 'color' => 'emerald',
    ]);
    $pjOtherMember = makeActiveClassMember($pjOtherCourse, $classA);
    makeActiveClassMember($member, $classA);
    app(AssignCoursePj::class)->execute($classA, $courseA2, $pjOtherMember, $adminA);

    $taskA1 = app(CreateTask::class)->execute($classA, $courseA1, $adminA, [
        'title' => 'Tugas A1',
        'assigned_on' => '2026-09-05',
        'deadline_at' => now()->addDays(4),
    ], [], true);

    [$classB, $semB, $courseB] = setupTaskEnv($adminB, 'Kelas B');
    $taskB = app(CreateTask::class)->execute($classB, $courseB, $adminB, [
        'title' => 'Tugas B',
        'assigned_on' => '2026-09-05',
        'deadline_at' => now()->addDays(4),
    ], [], true);

    foreach ([$pjOtherCourse, $member] as $actor) {
        $this->actingAs($actor)->post("/kelas/{$classA->id}/tugas", [
            'course_id' => $courseA1->id,
            'title' => 'Ilegal',
            'assigned_on' => '2026-09-05',
            'deadline_at' => '2026-09-10T20:00',
        ])->assertStatus(403);

        $this->actingAs($actor)->put("/kelas/{$classA->id}/tugas/{$taskA1->id}", [
            'title' => 'Ubah Ilegal',
            'assigned_on' => '2026-09-05',
            'deadline_at' => '2026-09-10T20:00',
        ])->assertStatus(403);

        $this->actingAs($actor)->patch("/kelas/{$classA->id}/tugas/{$taskA1->id}/arsipkan")->assertStatus(403);
    }

    // Isolasi lintas kelas -> 404
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/tugas")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classA->id}/tugas/{$taskB->id}")->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/tugas", [
        'course_id' => $courseB->id,
        'title' => 'Lintas Kelas',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
    ])->assertStatus(404);
});

test('perubahan setelah terbit dicatat di task_revisions dan deadline yang sudah lewat tetap boleh diperpanjang', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupTaskEnv($admin);
    makeActiveClassMember($member, $classroom);

    $pastDeadline = now()->subDay();
    $task = app(CreateTask::class)->execute($classroom, $course, $admin, [
        'title' => 'Tugas Terlewat',
        'assigned_on' => now()->subDays(5)->format('Y-m-d'),
        'deadline_at' => $pastDeadline,
    ], [], true);

    $extended = now()->addDays(3)->timezone('Asia/Jakarta')->format('Y-m-d\TH:i');
    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/tugas/{$task->id}", [
            'title' => 'Tugas Diperpanjang',
            'assigned_on' => now()->subDays(5)->format('Y-m-d'),
            'deadline_at' => $extended,
        ])
        ->assertRedirect();

    $revision = TaskRevision::where('task_id', $task->id)->first();
    expect($revision)->not->toBeNull();
    expect($revision->changes)->toHaveKeys(['title', 'deadline_at']);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/tugas/{$task->id}")
        ->assertStatus(200)
        ->assertSee('Riwayat Perubahan')
        ->assertSee('Tugas Diperpanjang');
});

test('validasi menolak URL non-http/https, file tidak valid / > 10MB, lebih dari 5 lampiran, dan menangani PostTooLargeException', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    [$classroom, $semester, $course] = setupTaskEnv($admin);

    // submission_url javascript: ditolak
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'XSS URL',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
        'submission_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('submission_url');

    // File exe atau > 10 MB ditolak
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'File Besar',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
        'attachments' => [
            ['type' => 'file', 'file' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf')],
        ],
    ])->assertSessionHasErrors('attachments.0.file');

    // Lebih dari 5 lampiran ditolak
    $sixLinks = array_fill(0, 6, ['type' => 'link', 'title' => 'Link', 'url' => 'https://example.com']);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'Enam Lampiran',
        'assigned_on' => '2026-09-05',
        'deadline_at' => '2026-09-10T20:00',
        'attachments' => $sixLinks,
    ])->assertSessionHasErrors('attachments');

    // PostTooLargeException mengembalikan pesan bahasa Indonesia
    Route::post('/_test-post-too-large', function () {
        throw new PostTooLargeException;
    });

    $this->from('/kelas')
        ->post('/_test-post-too-large')
        ->assertSessionHasErrors('attachments');
    expect(session('errors')->first('attachments'))->toContain('melebihi batas server');
});

test('batas waktu label Baru (<48 jam), Segera (<72 jam), dan Selesai/Lewat deadline sesuai D07 menggunakan travelTo', function () {
    $admin = User::factory()->create();
    [$classroom, $semester, $course] = setupTaskEnv($admin);

    $this->travelTo(CarbonImmutable::create(2026, 9, 1, 10, 0, 0, 'Asia/Jakarta'));

    $task = app(CreateTask::class)->execute($classroom, $course, $admin, [
        'title' => 'Tugas Uji Waktu',
        'assigned_on' => '2026-09-01',
        'deadline_at' => CarbonImmutable::create(2026, 9, 10, 10, 0, 0, 'Asia/Jakarta')->utc(),
    ], [], true);

    // Baru terbit (< 48 jam) & deadline > 72 jam
    expect($task->fresh()->timeLabel())->toBe('Baru');

    // Lewat 48 jam sejak terbit, deadline masih > 72 jam -> Aktif
    $this->travelTo(CarbonImmutable::create(2026, 9, 4, 10, 0, 0, 'Asia/Jakarta'));
    expect($task->fresh()->timeLabel())->toBe('Aktif');

    // Deadline < 72 jam -> Segera
    $this->travelTo(CarbonImmutable::create(2026, 9, 8, 10, 0, 0, 'Asia/Jakarta'));
    expect($task->fresh()->timeLabel())->toBe('Segera');

    // Lewat deadline -> Selesai/Lewat deadline
    $this->travelTo(CarbonImmutable::create(2026, 9, 10, 10, 1, 0, 'Asia/Jakarta'));
    expect($task->fresh()->timeLabel())->toBe('Selesai/Lewat deadline');
});

test('dashboard menampilkan tugas terdekat di semester aktif dan daftar tugas terurut deadline terdekat', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupTaskEnv($admin);
    makeActiveClassMember($member, $classroom);

    $later = app(CreateTask::class)->execute($classroom, $course, $admin, [
        'title' => 'Tugas Jauh',
        'assigned_on' => '2026-09-01',
        'deadline_at' => now()->addDays(10),
    ], [], true);

    $sooner = app(CreateTask::class)->execute($classroom, $course, $admin, [
        'title' => 'Tugas Dekat',
        'assigned_on' => '2026-09-01',
        'deadline_at' => now()->addDays(2),
    ], [], true);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}")
        ->assertStatus(200)
        ->assertSee('Tugas Dekat')
        ->assertSee('Tugas Jauh');

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/tugas")
        ->assertStatus(200)
        ->assertSeeInOrder(['Tugas Dekat', 'Tugas Jauh']);
});

test('semester archived, mata kuliah arsip, dan kelas inactive bersifat read-only untuk tugas', function () {
    $admin = User::factory()->create();
    [$classroom, $semester, $course] = setupTaskEnv($admin);

    $task = app(CreateTask::class)->execute($classroom, $course, $admin, [
        'title' => 'Tugas Terkunci',
        'assigned_on' => '2026-09-01',
        'deadline_at' => now()->addDays(5),
    ], [], true);

    // Kelas inactive
    app(ToggleClassroomStatus::class)->execute($classroom, $admin);
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/tugas/{$task->id}", [
        'title' => 'Ubah',
        'assigned_on' => '2026-09-01',
        'deadline_at' => '2026-09-10T20:00',
    ])->assertStatus(403);
    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    // Mata kuliah arsip
    app(ArchiveCourse::class)->execute($classroom, $course, $admin);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'Baru',
        'assigned_on' => '2026-09-01',
        'deadline_at' => '2026-09-10T20:00',
    ])->assertStatus(403);

    // Semester archived
    app(ArchiveActiveSemester::class)->execute($classroom, $semester, $admin);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/tugas/{$task->id}/arsipkan")->assertStatus(403);
});
