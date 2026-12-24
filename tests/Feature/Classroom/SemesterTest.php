<?php

use App\Actions\ActivityLog\RecordActivityLog;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\SemesterStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

function semesterClassPayload(string $name = 'TI-6A'): array
{
    return [
        'name' => $name,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ];
}

function validSemesterInput(array $overrides = []): array
{
    return array_merge([
        'number' => 1,
        'academic_year' => '2026/2027',
        'term' => 'ganjil',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ], $overrides);
}

test('admin dapat membuat dan mengedit semester dan semester baru selalu upcoming', function () {
    $admin = User::factory()->create(['name' => 'Admin Semester']);
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/semester", validSemesterInput())
        ->assertRedirect("/kelas/{$classroom->id}/semester");

    $semester = Semester::where('class_id', $classroom->id)->first();
    expect($semester)->not->toBeNull();
    expect($semester->status)->toBe(SemesterStatus::Upcoming);

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/semester/{$semester->id}", validSemesterInput([
            'number' => 2,
            'term' => 'genap',
        ]))
        ->assertRedirect("/kelas/{$classroom->id}/semester");

    expect($semester->fresh()->number)->toBe(2);
    expect($semester->fresh()->term->value)->toBe('genap');

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'semester.created')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'semester.updated')->exists())->toBeTrue();
});

test('status, class_id, dan archived_at tidak dapat disisipkan dari request', function () {
    $admin = User::factory()->create();
    $classA = app(CreateClassroom::class)->execute($admin, semesterClassPayload('Kelas A'));
    $classB = app(CreateClassroom::class)->execute($admin, semesterClassPayload('Kelas B'));

    $this->actingAs($admin)->post("/kelas/{$classA->id}/semester", validSemesterInput([
        'status' => 'active',
        'class_id' => $classB->id,
        'archived_at' => '2026-01-01 00:00:00',
    ]))->assertRedirect("/kelas/{$classA->id}/semester");

    $semester = Semester::where('class_id', $classA->id)->first();
    expect($semester)->not->toBeNull();
    expect($semester->class_id)->toBe($classA->id);
    expect($semester->status)->toBe(SemesterStatus::Upcoming);
    expect($semester->archived_at)->toBeNull();

    $this->actingAs($admin)->put("/kelas/{$classA->id}/semester/{$semester->id}", validSemesterInput([
        'number' => 3,
        'status' => 'archived',
        'class_id' => $classB->id,
        'archived_at' => '2026-01-01 00:00:00',
    ]))->assertRedirect("/kelas/{$classA->id}/semester");

    $fresh = $semester->fresh();
    expect($fresh->class_id)->toBe($classA->id);
    expect($fresh->status)->toBe(SemesterStatus::Upcoming);
    expect($fresh->archived_at)->toBeNull();
});

test('validasi menolak term selain ganjil/genap, format tahun akademik salah, dan ends_on <= starts_on', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/semester", validSemesterInput(['term' => 'pendek']))
        ->assertSessionHasErrors('term');

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/semester", validSemesterInput(['academic_year' => '2026/2028']))
        ->assertSessionHasErrors('academic_year');

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/semester", validSemesterInput(['academic_year' => '2026-2027']))
        ->assertSessionHasErrors('academic_year');

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/semester", validSemesterInput([
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-09-01',
        ]))
        ->assertSessionHasErrors('ends_on');
});

test('database menolak dua semester aktif, duplikat (class_id, number), dan ends_on <= starts_on', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 2]));

    $s1->forceFill(['status' => SemesterStatus::Active])->save();

    expect(fn () => $s2->forceFill(['status' => SemesterStatus::Active])->save())
        ->toThrow(UniqueConstraintViolationException::class);

    expect(fn () => app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1])))
        ->toThrow(PDOException::class);

    expect(fn () => app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput([
        'number' => 9,
        'starts_on' => '2026-09-10',
        'ends_on' => '2026-09-01',
    ])))->toThrow(PDOException::class);
});

test('aktivasi semester memakai halaman konfirmasi, mengarsipkan semester lama, dan tampil di dashboard', function () {
    $admin = User::factory()->create(['name' => 'Ketua Kelas']);
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput([
        'number' => 2,
        'term' => 'genap',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-06-30',
    ]));

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/semester/{$s1->id}/aktifkan")
        ->assertStatus(200)
        ->assertSee('Konfirmasi Aktivasi Semester');

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/semester/{$s1->id}/aktifkan", ['expected_active_semester_id' => ''])
        ->assertRedirect("/kelas/{$classroom->id}/semester");

    expect($s1->fresh()->status)->toBe(SemesterStatus::Active);

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/semester/{$s2->id}/aktifkan")
        ->assertStatus(200)
        ->assertSee('Semester 1');

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/semester/{$s2->id}/aktifkan", ['expected_active_semester_id' => $s1->id])
        ->assertRedirect("/kelas/{$classroom->id}/semester");

    expect($s1->fresh()->status)->toBe(SemesterStatus::Archived);
    expect($s1->fresh()->archived_at)->not->toBeNull();
    expect($s2->fresh()->status)->toBe(SemesterStatus::Active);

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}")
        ->assertStatus(200)
        ->assertSee('Semester')
        ->assertSee('Genap 2026/2027')
        ->assertSee('Ketua Kelas mengaktifkan semester baru.');
});

test('konfirmasi usang atau submit dua kali ditolak tanpa mengubah data', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 2]));
    $s3 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 3]));

    app(ActivateSemester::class)->execute($classroom, $s1, $admin, null);
    app(ActivateSemester::class)->execute($classroom, $s2, $admin, $s1->id);

    // Halaman konfirmasi lama masih mengira s1 aktif
    $this->actingAs($admin)
        ->from("/kelas/{$classroom->id}/semester/{$s3->id}/aktifkan")
        ->patch("/kelas/{$classroom->id}/semester/{$s3->id}/aktifkan", ['expected_active_semester_id' => $s1->id])
        ->assertSessionHasErrors('semester');

    expect($s2->fresh()->status)->toBe(SemesterStatus::Active);
    expect($s3->fresh()->status)->toBe(SemesterStatus::Upcoming);
});

test('transisi gagal tidak mengubah status semester lama maupun baru', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());

    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 2]));

    app(ActivateSemester::class)->execute($classroom, $s1, $admin, null);

    $failingLogger = Mockery::mock(RecordActivityLog::class);
    $failingLogger->shouldReceive('execute')->once()->andThrow(new RuntimeException('Simulasi gagal DB'));

    $activator = new ActivateSemester($failingLogger);

    expect(fn () => $activator->execute($classroom, $s2, $admin, $s1->id))
        ->toThrow(RuntimeException::class);

    expect($s1->fresh()->status)->toBe(SemesterStatus::Active);
    expect($s2->fresh()->status)->toBe(SemesterStatus::Upcoming);
});

test('admin dapat mengakhiri semester aktif tanpa pengganti lewat halaman konfirmasi dan semester archived read-only', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());
    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));

    app(ActivateSemester::class)->execute($classroom, $s1, $admin, null);

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/semester/{$s1->id}/akhiri")
        ->assertStatus(200)
        ->assertSee('Akhiri Semester Aktif');

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/semester/{$s1->id}/akhiri")
        ->assertRedirect("/kelas/{$classroom->id}/semester");

    $archived = $s1->fresh();
    expect($archived->status)->toBe(SemesterStatus::Archived);
    expect($archived->archived_at)->not->toBeNull();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'semester.archived')->exists())->toBeTrue();

    // Archived read-only & tidak bisa diaktifkan lagi
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/semester/{$s1->id}/edit")->assertStatus(403);
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/semester/{$s1->id}", validSemesterInput())->assertStatus(403);
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/semester/{$s1->id}/aktifkan")->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/semester/{$s1->id}/aktifkan")->assertStatus(403);

    expect(fn () => app(ActivateSemester::class)->execute($classroom, $archived, $admin, null))
        ->toThrow(ValidationException::class);
});

test('anggota aktif dapat melihat daftar semester tetapi ditolak mengubah (403); kelas lain 404', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $memberA = User::factory()->create();

    $classA = app(CreateClassroom::class)->execute($adminA, semesterClassPayload('Kelas A'));
    $classB = app(CreateClassroom::class)->execute($adminB, semesterClassPayload('Kelas B'));

    $semA = app(CreateSemester::class)->execute($classA, $adminA, validSemesterInput(['number' => 1]));
    $semB = app(CreateSemester::class)->execute($classB, $adminB, validSemesterInput(['number' => 1]));

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classA->id,
        'user_id' => $memberA->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($memberA)->get("/kelas/{$classA->id}/semester")->assertStatus(200);
    $this->actingAs($memberA)->get("/kelas/{$classA->id}/semester/buat")->assertStatus(403);
    $this->actingAs($memberA)->post("/kelas/{$classA->id}/semester", validSemesterInput(['number' => 2]))->assertStatus(403);
    $this->actingAs($memberA)->get("/kelas/{$classA->id}/semester/{$semA->id}/edit")->assertStatus(403);
    $this->actingAs($memberA)->put("/kelas/{$classA->id}/semester/{$semA->id}", validSemesterInput())->assertStatus(403);
    $this->actingAs($memberA)->patch("/kelas/{$classA->id}/semester/{$semA->id}/aktifkan")->assertStatus(403);

    $this->actingAs($adminA)->get("/kelas/{$classB->id}/semester")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classA->id}/semester/{$semB->id}/edit")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/semester/{$semB->id}/aktifkan")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/semester/{$semB->id}/akhiri")->assertStatus(404);
});

test('kelas inactive menolak semua perubahan semester', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, semesterClassPayload());
    $s1 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 1]));
    app(ActivateSemester::class)->execute($classroom, $s1, $admin, null);
    $s2 = app(CreateSemester::class)->execute($classroom, $admin, validSemesterInput(['number' => 2]));

    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/semester")->assertStatus(200);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/semester", validSemesterInput(['number' => 3]))->assertStatus(403);
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/semester/{$s2->id}", validSemesterInput(['number' => 2]))->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/semester/{$s2->id}/aktifkan")->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/semester/{$s1->id}/akhiri")->assertStatus(403);
});
