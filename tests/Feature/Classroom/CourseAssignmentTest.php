<?php

use App\Actions\ActivityLog\RecordActivityLog;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\Course\RestoreCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Invitation\CreateInvitation;
use App\Actions\Membership\LeaveClassroom;
use App\Actions\Membership\RemoveMember;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\CourseAssignment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function pjClassPayload(string $name = 'TI-8A'): array
{
    return [
        'name' => $name,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ];
}

function setupCourseEnvironment(User $admin): array
{
    $classroom = app(CreateClassroom::class)->execute($admin, pjClassPayload());
    $semester = app(CreateSemester::class)->execute($classroom, $admin, [
        'number' => 1,
        'academic_year' => '2026/2027',
        'term' => 'ganjil',
        'starts_on' => '2026-09-01',
        'ends_on' => '2027-01-31',
    ]);
    app(ActivateSemester::class)->execute($classroom, $semester, $admin, null);

    $course = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF801',
        'name' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'color' => 'blue',
    ]);

    return [$classroom, $semester, $course];
}

function addActiveMember(User $user, $classroom): ClassMember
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

test('admin dapat menunjuk beberapa PJ termasuk admin sendiri dan mencabut PJ lewat konfirmasi', function () {
    $admin = User::factory()->create(['name' => 'Admin Utama']);
    $member1 = User::factory()->create(['name' => 'PJ Pertama', 'email' => 'pj1@example.com', 'phone_e164' => '+6281234567890']);
    $member2 = User::factory()->create(['name' => 'PJ Kedua']);

    [$classroom, $semester, $course] = setupCourseEnvironment($admin);
    $adminMember = $admin->activeMembershipFor($classroom);
    $cm1 = addActiveMember($member1, $classroom);
    $cm2 = addActiveMember($member2, $classroom);

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $adminMember->id])->assertRedirect();
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm1->id])->assertRedirect();
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm2->id])->assertRedirect();

    expect($course->activeAssignments()->count())->toBe(3);

    // Semua anggota melihat nama PJ, tanpa email atau nomor telepon
    $this->actingAs($member2)
        ->get("/kelas/{$classroom->id}/mata-kuliah/{$course->id}")
        ->assertStatus(200)
        ->assertSee('PJ Pertama')
        ->assertDontSee('pj1@example.com')
        ->assertDontSee('+6281234567890');

    // Cabut PJ lewat halaman konfirmasi, baris lama tidak dihapus, tunjuk ulang buat baris baru
    $assignment = CourseAssignment::where('course_id', $course->id)->where('class_member_id', $cm1->id)->first();
    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj/{$assignment->id}/cabut")
        ->assertStatus(200)
        ->assertSee('Cabut Penugasan PJ');

    $this->actingAs($admin)
        ->delete("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj/{$assignment->id}")
        ->assertRedirect();

    expect($assignment->fresh()->ended_at)->not->toBeNull();
    expect(CourseAssignment::where('id', $assignment->id)->exists())->toBeTrue();

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm1->id])->assertRedirect();
    expect(CourseAssignment::where('course_id', $course->id)->where('class_member_id', $cm1->id)->count())->toBe(2);

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course_assignment.assigned')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'course_assignment.revoked')->exists())->toBeTrue();
});

test('database menolak penugasan aktif ganda dan composite FK menolak anggota atau mata kuliah dari kelas lain', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $user = User::factory()->create();

    [$classA, $semA, $courseA] = setupCourseEnvironment($adminA);
    [$classB, $semB, $courseB] = setupCourseEnvironment($adminB);

    $cmA = addActiveMember($user, $classA);
    $cmB = addActiveMember($user, $classB);

    app(AssignCoursePj::class)->execute($classA, $courseA, $cmA, $adminA);

    // Action menolak penugasan aktif ganda
    expect(fn () => app(AssignCoursePj::class)->execute($classA, $courseA, $cmA, $adminA))
        ->toThrow(ValidationException::class);

    // Database menolak penugasan aktif ganda
    $dup = new CourseAssignment;
    $dup->forceFill([
        'class_id' => $classA->id,
        'course_id' => $courseA->id,
        'class_member_id' => $cmA->id,
        'assigned_by' => $adminA->id,
        'assigned_at' => now(),
    ]);
    expect(fn () => $dup->save())->toThrow(PDOException::class);

    // Composite FK menolak member kelas B di kelas A
    $crossMember = new CourseAssignment;
    $crossMember->forceFill([
        'class_id' => $classA->id,
        'course_id' => $courseA->id,
        'class_member_id' => $cmB->id,
        'assigned_by' => $adminA->id,
        'assigned_at' => now(),
    ]);
    expect(fn () => $crossMember->save())->toThrow(PDOException::class);

    // Composite FK menolak course kelas B di kelas A
    $crossCourse = new CourseAssignment;
    $crossCourse->forceFill([
        'class_id' => $classA->id,
        'course_id' => $courseB->id,
        'class_member_id' => $cmA->id,
        'assigned_by' => $adminA->id,
        'assigned_at' => now(),
    ]);
    expect(fn () => $crossCourse->save())->toThrow(PDOException::class);
});

test('tidak bisa menunjuk PJ pada mata kuliah arsip, semester archived, atau kelas inactive', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create();
    [$classroom, $semester, $course] = setupCourseEnvironment($admin);
    $cm = addActiveMember($user, $classroom);

    // Mata kuliah arsip
    app(ArchiveCourse::class)->execute($classroom, $course, $admin);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm->id])->assertStatus(403);
    app(RestoreCourse::class)->execute($classroom, $course, $admin);

    // Kelas inactive
    app(ToggleClassroomStatus::class)->execute($classroom, $admin);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm->id])->assertStatus(403);
    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    // Semester archived
    app(ArchiveActiveSemester::class)->execute($classroom, $semester, $admin);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $cm->id])->assertStatus(403);
});

test('penugasan berakhir saat anggota dikeluarkan atau keluar dan gabung ulang tidak mengembalikan penugasan lama', function () {
    $admin = User::factory()->create();
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();

    [$classroom, $semester, $course] = setupCourseEnvironment($admin);
    $inv = app(CreateInvitation::class)->execute($classroom, $admin);

    $cm1 = addActiveMember($u1, $classroom);
    $cm2 = addActiveMember($u2, $classroom);

    $a1 = app(AssignCoursePj::class)->execute($classroom, $course, $cm1, $admin);
    $a2 = app(AssignCoursePj::class)->execute($classroom, $course, $cm2, $admin);

    app(RemoveMember::class)->execute($classroom, $cm1, $admin);
    expect($a1->fresh()->ended_at)->not->toBeNull();
    expect($u1->fresh()->isPjOf($course))->toBeFalse();

    app(LeaveClassroom::class)->execute($classroom, $u2);
    expect($a2->fresh()->ended_at)->not->toBeNull();

    // Gabung ulang tidak mengembalikan penugasan lama
    $this->actingAs($u2)->post('/gabung', ['code' => $inv->code])->assertRedirect();
    expect($u2->fresh()->isPjOf($course))->toBeFalse();
    expect($a2->fresh()->ended_at)->not->toBeNull();
});

test('penugasan berakhir saat semester diarsipkan termasuk pada mata kuliah yang sedang diarsipkan, dan rollback jika transaksi gagal', function () {
    $admin = User::factory()->create();
    $u1 = User::factory()->create();

    [$classroom, $semester, $course] = setupCourseEnvironment($admin);
    $archivedCourse = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF802',
        'name' => 'Matkul Arsip',
        'sks' => 2,
        'color' => 'teal',
    ]);

    $cm1 = addActiveMember($u1, $classroom);
    $a1 = app(AssignCoursePj::class)->execute($classroom, $course, $cm1, $admin);
    $a2 = app(AssignCoursePj::class)->execute($classroom, $archivedCourse, $cm1, $admin);
    app(ArchiveCourse::class)->execute($classroom, $archivedCourse, $admin);

    // Simulasi transaksi gagal: penugasan tidak ikut berakhir
    $failingLogger = Mockery::mock(RecordActivityLog::class);
    $failingLogger->shouldReceive('execute')->once()->andThrow(new RuntimeException('Simulasi gagal'));
    $failingArchiver = new ArchiveActiveSemester($failingLogger);

    expect(fn () => $failingArchiver->execute($classroom, $semester, $admin))->toThrow(RuntimeException::class);
    expect($a1->fresh()->ended_at)->toBeNull();
    expect($a2->fresh()->ended_at)->toBeNull();

    // Berhasil mengarsipkan semester: semua penugasan aktif pada semester itu berakhir
    app(ArchiveActiveSemester::class)->execute($classroom, $semester, $admin);
    expect($a1->fresh()->ended_at)->not->toBeNull();
    expect($a2->fresh()->ended_at)->not->toBeNull();
});

test('arsip mata kuliah tidak menghapus penugasan tetapi hak kelola tidak berlaku selama diarsipkan; PJ tidak boleh edit data mata kuliah', function () {
    $admin = User::factory()->create();
    $pjUser = User::factory()->create();
    $otherMember = User::factory()->create();

    [$classroom, $semester, $course] = setupCourseEnvironment($admin);
    $pjMember = addActiveMember($pjUser, $classroom);
    addActiveMember($otherMember, $classroom);

    $assignment = app(AssignCoursePj::class)->execute($classroom, $course, $pjMember, $admin);

    expect($pjUser->canManageCourse($course))->toBeTrue();
    expect($pjUser->can('manageContent', [$course, $classroom]))->toBeTrue();
    expect($otherMember->canManageCourse($course))->toBeFalse();

    // PJ tidak boleh mengedit data mata kuliah atau menunjuk PJ
    $this->actingAs($pjUser)->get("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/edit")->assertStatus(403);
    $this->actingAs($pjUser)->post("/kelas/{$classroom->id}/mata-kuliah/{$course->id}/pj", ['class_member_id' => $pjMember->id])->assertStatus(403);

    // Arsip mata kuliah: penugasan tidak dihapus, tetapi hak tidak berlaku selama diarsipkan
    app(ArchiveCourse::class)->execute($classroom, $course, $admin);
    expect($assignment->fresh()->ended_at)->toBeNull();
    expect($pjUser->canManageCourse($course->fresh()))->toBeFalse();

    // Setelah dipulihkan, hak kembali berlaku
    app(RestoreCourse::class)->execute($classroom, $course, $admin);
    expect($pjUser->canManageCourse($course->fresh()))->toBeTrue();
});

test('isolasi lintas kelas untuk penunjukan dan pencabutan PJ', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $userB = User::factory()->create();

    [$classA, $semA, $courseA] = setupCourseEnvironment($adminA);
    [$classB, $semB, $courseB] = setupCourseEnvironment($adminB);
    $cmB = addActiveMember($userB, $classB);
    $assignB = app(AssignCoursePj::class)->execute($classB, $courseB, $cmB, $adminB);

    $this->actingAs($adminA)->post("/kelas/{$classB->id}/mata-kuliah/{$courseB->id}/pj", ['class_member_id' => $cmB->id])->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/mata-kuliah/{$courseA->id}/pj", ['class_member_id' => $cmB->id])->assertStatus(404);
    $this->actingAs($adminA)->delete("/kelas/{$classA->id}/mata-kuliah/{$courseA->id}/pj/{$assignB->id}")->assertStatus(404);
});
