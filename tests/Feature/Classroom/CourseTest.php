<?php

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\User;

function courseClassPayload(string $name = 'TI-7A'): array
{
    return [
        'name' => $name,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ];
}

function createClassWithActiveSemester(User $admin, string $className = 'TI-7A'): array
{
    $classroom = app(CreateClassroom::class)->execute($admin, courseClassPayload($className));
    $semester = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 1,
        'academic_year' => '2026/2027',
        'term' => 'ganjil',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    app(ActivateSemester::class)->execute($classroom, $semester, $admin, null);

    return [$classroom, $semester];
}

function validCourseInput(Semester $semester, array $overrides = []): array
{
    return array_merge([
        'semester_id' => $semester->id,
        'code' => 'IF101',
        'name' => 'Algoritma dan Pemrograman',
        'sks' => 3,
        'lecturer_name' => 'Dr. Andi Wijaya',
        'room' => 'R.201',
        'description' => 'Dasar pemrograman terstruktur.',
        'color' => 'blue',
        'schedules' => [
            ['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '09:40', 'room' => 'Lab 1'],
            ['day_of_week' => 3, 'starts_at' => '10:00', 'ends_at' => '11:40', 'room' => 'R.201'],
        ],
    ], $overrides);
}

test('admin dapat menambah dan mengedit mata kuliah beserta beberapa jadwal mingguan', function () {
    $admin = User::factory()->create(['name' => 'Ketua Kelas']);
    [$classroom, $semester] = createClassWithActiveSemester($admin);

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($semester))
        ->assertRedirect();

    $course = Course::where('class_id', $classroom->id)->first();
    expect($course)->not->toBeNull();
    expect($course->schedules()->count())->toBe(2);

    $firstSchedule = $course->schedules()->first();

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/mata-kuliah/{$course->id}", [
            'code' => 'IF101',
            'name' => 'Algoritma Lanjutan',
            'sks' => 4,
            'color' => 'emerald',
            'schedules' => [
                ['id' => $firstSchedule->id, 'day_of_week' => 2, 'starts_at' => '09:00', 'ends_at' => '11:00', 'room' => 'Lab 2'],
            ],
        ])
        ->assertRedirect("/kelas/{$classroom->id}/mata-kuliah/{$course->id}");

    expect($course->fresh()->name)->toBe('Algoritma Lanjutan');
    expect($course->schedules()->count())->toBe(1);
    expect($firstSchedule->fresh()->room)->toBe('Lab 2');

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course.created')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course.updated')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}")
        ->assertSee('Ketua Kelas menambahkan mata kuliah baru.')
        ->assertSee('Ketua Kelas memperbarui mata kuliah dan jadwal.');
});

test('semester_id hanya diisi saat membuat dan tidak bisa diubah lewat edit', function () {
    $admin = User::factory()->create();
    [$classroom, $s1] = createClassWithActiveSemester($admin);
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 2,
        'academic_year' => '2026/2027',
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]);

    $course = app(CreateCourse::class)->execute($classroom, $s1, $admin, [
        'code' => 'IF101',
        'name' => 'Basis Data',
        'sks' => 3,
        'color' => 'blue',
    ]);

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/mata-kuliah/{$course->id}", [
            'semester_id' => $s2->id,
            'code' => 'IF101',
            'name' => 'Basis Data Revisi',
            'sks' => 3,
            'color' => 'indigo',
        ])
        ->assertRedirect("/kelas/{$classroom->id}/mata-kuliah/{$course->id}");

    expect($course->fresh()->semester_id)->toBe($s1->id);
});

test('kode mata kuliah unik per semester tetapi boleh sama di semester berbeda', function () {
    $admin = User::factory()->create();
    [$classroom, $s1] = createClassWithActiveSemester($admin);
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 2,
        'academic_year' => '2026/2027',
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]);

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($s1, ['code' => 'if101']));
    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($s1, ['code' => 'IF101']))
        ->assertSessionHasErrors('code');

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($s2, ['code' => 'IF101']))
        ->assertRedirect();
});

test('jam selesai harus setelah jam mulai dan menolak dua jadwal bertumpuk di hari yang sama', function () {
    $admin = User::factory()->create();
    [$classroom, $semester] = createClassWithActiveSemester($admin);

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($semester, [
            'schedules' => [
                ['day_of_week' => 1, 'starts_at' => '10:00', 'ends_at' => '09:00'],
            ],
        ]))
        ->assertSessionHasErrors('schedules.0.ends_at');

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($semester, [
            'schedules' => [
                ['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '10:00'],
                ['day_of_week' => 1, 'starts_at' => '09:30', 'ends_at' => '11:00'],
            ],
        ]))
        ->assertSessionHasErrors('schedules.1.starts_at');

    // Database check constraint
    $course = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF202',
        'name' => 'Jaringan',
        'sks' => 3,
        'color' => 'teal',
    ]);

    $badSchedule = new Schedule;
    $badSchedule->forceFill([
        'class_id' => $classroom->id,
        'course_id' => $course->id,
        'day_of_week' => 1,
        'starts_at' => '10:00',
        'ends_at' => '09:00',
    ]);

    expect(fn () => $badSchedule->save())->toThrow(PDOException::class);
});

test('saat edit jadwal, ID jadwal milik mata kuliah lain ditolak dengan 404', function () {
    $admin = User::factory()->create();
    [$classroom, $semester] = createClassWithActiveSemester($admin);

    $c1 = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF101', 'name' => 'MK 1', 'sks' => 3, 'color' => 'blue',
    ], [['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00']]);

    $c2 = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF102', 'name' => 'MK 2', 'sks' => 3, 'color' => 'rose',
    ], [['day_of_week' => 2, 'starts_at' => '08:00', 'ends_at' => '09:00']]);

    $otherScheduleId = $c2->schedules()->first()->id;

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/mata-kuliah/{$c1->id}", [
            'code' => 'IF101',
            'name' => 'MK 1',
            'sks' => 3,
            'color' => 'blue',
            'schedules' => [
                ['id' => $otherScheduleId, 'day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00'],
            ],
        ])
        ->assertStatus(404);
});

test('arsip mata kuliah memakai konfirmasi, disembunyikan dari daftar utama, bisa difilter, dan dapat dipulihkan', function () {
    $admin = User::factory()->create();
    [$classroom, $semester] = createClassWithActiveSemester($admin);

    $course = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF301',
        'name' => 'Sistem Operasi',
        'sks' => 3,
        'color' => 'amber',
    ]);

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/arsipkan")
        ->assertStatus(200)
        ->assertSee('Arsipkan Mata Kuliah');

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/arsipkan")
        ->assertRedirect("/kelas/{$classroom->id}/mata-kuliah?semester={$semester->id}");

    expect($course->fresh()->isArchived())->toBeTrue();

    // Disembunyikan dari daftar utama
    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/mata-kuliah")
        ->assertDontSee('Sistem Operasi');

    // Terlihat lewat filter arsip
    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/mata-kuliah?arsip=1")
        ->assertSee('Sistem Operasi');

    // Dipulihkan
    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pulihkan")
        ->assertRedirect("/kelas/{$classroom->id}/mata-kuliah?semester={$semester->id}");

    expect($course->fresh()->isArchived())->toBeFalse();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course.archived')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course.restored')->exists())->toBeTrue();
});

test('semester archived bersifat read-only dan mata kuliah arsip tidak bisa dipulihkan bila semesternya archived', function () {
    $admin = User::factory()->create();
    [$classroom, $semester] = createClassWithActiveSemester($admin);

    $activeCourse = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF401', 'name' => 'RPL', 'sks' => 3, 'color' => 'blue',
    ]);
    $archivedCourse = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF402', 'name' => 'PBO', 'sks' => 3, 'color' => 'teal',
    ]);
    app(ArchiveCourse::class)->execute($classroom, $archivedCourse, $admin);

    app(ArchiveActiveSemester::class)->execute($classroom, $semester, $admin);

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($semester, ['code' => 'IF403']))->assertStatus(403);
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/mata-kuliah/{$activeCourse->id}/edit")->assertStatus(403);
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/mata-kuliah/{$activeCourse->id}", ['code' => 'IF401', 'name' => 'X', 'sks' => 3, 'color' => 'blue'])->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/mata-kuliah/{$activeCourse->id}/arsipkan")->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/mata-kuliah/{$archivedCourse->id}/pulihkan")->assertStatus(403);
});

test('anggota melihat daftar default semester aktif dan dapat memilih semester lama, tetapi ditolak mengubah (403); kelas lain 404', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $memberA = User::factory()->create();

    [$classA, $semA1] = createClassWithActiveSemester($adminA, 'Kelas A');
    $semA2 = app(CreateSemester::class)->execute($classA, $adminA, [
        'number' => 2,
        'academic_year' => '2026/2027',
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]);

    app(CreateCourse::class)->execute($classA, $semA1, $adminA, [
        'code' => 'OLD1', 'name' => 'Matkul Lama', 'sks' => 2, 'color' => 'blue',
    ]);
    app(ActivateSemester::class)->execute($classA, $semA2, $adminA, $semA1->id);

    $courseNew = app(CreateCourse::class)->execute($classA, $semA2, $adminA, [
        'code' => 'NEW1', 'name' => 'Matkul Aktif', 'sks' => 3, 'color' => 'emerald',
    ]);

    [$classB, $semB] = createClassWithActiveSemester($adminB, 'Kelas B');
    $courseB = app(CreateCourse::class)->execute($classB, $semB, $adminB, [
        'code' => 'B101', 'name' => 'Matkul B', 'sks' => 3, 'color' => 'rose',
    ]);

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classA->id,
        'user_id' => $memberA->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($memberA)
        ->get("/kelas/{$classA->id}/mata-kuliah")
        ->assertStatus(200)
        ->assertSee('Matkul Aktif')
        ->assertDontSee('Matkul Lama');

    $this->actingAs($memberA)
        ->get("/kelas/{$classA->id}/mata-kuliah?semester={$semA1->id}")
        ->assertStatus(200)
        ->assertSee('Matkul Lama');

    $this->actingAs($memberA)->get("/kelas/{$classA->id}/mata-kuliah/{$courseNew->id}")->assertStatus(200);
    $this->actingAs($memberA)->post("/kelas/{$classA->id}/mata-kuliah", validCourseInput($semA2, ['code' => 'X']))->assertStatus(403);
    $this->actingAs($memberA)->put("/kelas/{$classA->id}/mata-kuliah/{$courseNew->id}", ['code' => 'NEW1', 'name' => 'X', 'sks' => 3, 'color' => 'blue'])->assertStatus(403);

    // Kelas lain, semester_id kelas lain, dan course kelas lain -> 404
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/mata-kuliah")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classA->id}/mata-kuliah/{$courseB->id}")->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/mata-kuliah", validCourseInput($semB))->assertStatus(404);
});

test('kelas inactive menolak semua perubahan mata kuliah', function () {
    $admin = User::factory()->create();
    [$classroom, $semester] = createClassWithActiveSemester($admin);
    $course = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF501', 'name' => 'AI Dasar', 'sks' => 3, 'color' => 'indigo',
    ]);

    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/mata-kuliah")->assertStatus(200);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah", validCourseInput($semester, ['code' => 'IF502']))->assertStatus(403);
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/mata-kuliah/{$course->id}", ['code' => 'IF501', 'name' => 'X', 'sks' => 3, 'color' => 'blue'])->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/arsipkan")->assertStatus(403);
});
