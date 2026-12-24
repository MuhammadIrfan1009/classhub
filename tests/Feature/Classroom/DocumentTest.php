<?php

use App\Actions\ActivityLog\RecordActivityLog;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\Document\ArchiveDocument;
use App\Actions\Document\CreateDocument;
use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function setupDocumentEnv(User $admin, string $className = 'TI-11A'): array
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
        'code' => 'IF1101',
        'name' => 'Pemrograman Lanjut',
        'sks' => 3,
        'color' => 'blue',
    ]);

    return [$classroom, $semester, $course];
}

function addDocumentMember(User $user, $classroom): ClassMember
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

test('admin dan PJ dapat mengunggah dokumen, tampil di detail mata kuliah, dan diunduh sebagai attachment', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $pj = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupDocumentEnv($admin);

    $pjMember = addDocumentMember($pj, $classroom);
    addDocumentMember($member, $classroom);
    app(AssignCoursePj::class)->execute($classroom, $course, $pjMember, $admin);

    $this->actingAs($pj)->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'category' => 'lecture_material',
        'title' => 'Modul Pertemuan 1',
        'type' => 'file',
        'file' => UploadedFile::fake()->create('modul<1>.pdf', 300, 'application/pdf'),
    ])->assertRedirect();

    $document = Document::where('class_id', $classroom->id)->first();
    expect($document)->not->toBeNull();
    Storage::disk('local')->assertExists($document->path);

    $this->actingAs($member)
        ->get("/kelas/{$classroom->id}/mata-kuliah/{$course->id}")
        ->assertStatus(200)
        ->assertSee('Modul Pertemuan 1');

    $download = $this->actingAs($member)->get("/kelas/{$classroom->id}/dokumen/{$document->id}/unduh");
    $download->assertStatus(200);
    expect($download->headers->get('content-disposition'))->toContain('attachment');

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'document.created')->exists())->toBeTrue();
});

test('aturan hak akses dokumen: dokumen tanpa mata kuliah hanya admin, PJ matkul lain dan anggota 403, ubah matkul cek hak lama dan baru', function () {
    $admin = User::factory()->create();
    $pj1 = User::factory()->create();
    $pj2 = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course1] = setupDocumentEnv($admin);
    $course2 = app(CreateCourse::class)->execute($classroom, $semester, $admin, [
        'code' => 'IF1102', 'name' => 'Matkul Dua', 'sks' => 3, 'color' => 'teal',
    ]);

    $pj1Member = addDocumentMember($pj1, $classroom);
    $pj2Member = addDocumentMember($pj2, $classroom);
    addDocumentMember($member, $classroom);
    app(AssignCoursePj::class)->execute($classroom, $course1, $pj1Member, $admin);
    app(AssignCoursePj::class)->execute($classroom, $course2, $pj2Member, $admin);

    // PJ tidak boleh buat dokumen tanpa mata kuliah atau pada matkul lain
    $this->actingAs($pj1)->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => '',
        'category' => 'administration',
        'title' => 'Umum PJ',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(403);

    $this->actingAs($pj1)->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => $course2->id,
        'category' => 'reference',
        'title' => 'Matkul Lain',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(403);

    // Anggota biasa 403
    $this->actingAs($member)->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => $course1->id,
        'category' => 'reference',
        'title' => 'Dari Anggota',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(403);

    // PJ1 buat dokumen di course1, lalu mencoba memindahkannya ke course2 -> 403
    $doc1 = app(CreateDocument::class)->execute($classroom, $semester, $course1, $pj1, [
        'category' => DocumentCategory::Reference,
        'title' => 'Dokumen Course 1',
        'type' => AttachmentType::Link,
        'url' => 'https://example.com/1',
    ]);

    $this->actingAs($pj1)->put("/kelas/{$classroom->id}/dokumen/{$doc1->id}", [
        'course_id' => $course2->id,
        'category' => 'reference',
        'title' => 'Pindah ke Course 2',
        'type' => 'link',
        'url' => 'https://example.com/1',
    ])->assertStatus(403);

    // Admin buat dokumen tanpa mata kuliah, PJ tidak boleh edit/arsip
    $docAdmin = app(CreateDocument::class)->execute($classroom, $semester, null, $admin, [
        'category' => DocumentCategory::Administration,
        'title' => 'Dokumen Umum Admin',
        'type' => AttachmentType::Link,
        'url' => 'https://example.com/umum',
    ]);

    $this->actingAs($pj1)->get("/kelas/{$classroom->id}/dokumen/{$docAdmin->id}/edit")->assertStatus(403);
    $this->actingAs($pj1)->patch("/kelas/{$classroom->id}/dokumen/{$docAdmin->id}/arsipkan")->assertStatus(403);
});

test('arsip dokumen pakai konfirmasi, 404 untuk anggota biasa termasuk unduhan, dan dapat dipulihkan admin', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $member = User::factory()->create();
    [$classroom, $semester, $course] = setupDocumentEnv($admin);
    addDocumentMember($member, $classroom);

    $doc = app(CreateDocument::class)->execute($classroom, $semester, $course, $admin, [
        'category' => DocumentCategory::PracticumModule,
        'title' => 'Modul Arsip',
        'type' => AttachmentType::File,
    ], UploadedFile::fake()->create('arsip.pdf', 100, 'application/pdf'));

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/dokumen/{$doc->id}/arsipkan")->assertStatus(200);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/dokumen/{$doc->id}/arsipkan")->assertRedirect();

    expect($doc->fresh()->trashed())->toBeTrue();

    // Anggota biasa -> 404 pada unduhan dan tidak melihat di daftar
    $this->actingAs($member)->get("/kelas/{$classroom->id}/dokumen/{$doc->id}/unduh")->assertStatus(404);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/dokumen")->assertDontSee('Modul Arsip');

    // Anggota biasa tidak bisa pulihkan
    $this->actingAs($member)->patch("/kelas/{$classroom->id}/dokumen/{$doc->id}/pulihkan")->assertStatus(403);

    // Admin bisa lihat lewat filter arsip dan memulihkan
    $this->actingAs($admin)->get("/kelas/{$classroom->id}/dokumen?arsip=1")->assertSee('Modul Arsip');
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/dokumen/{$doc->id}/pulihkan")->assertRedirect();

    expect($doc->fresh()->trashed())->toBeFalse();
    $this->actingAs($member)->get("/kelas/{$classroom->id}/dokumen/{$doc->id}/unduh")->assertStatus(200);

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'document.archived')->exists())->toBeTrue();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'document.restored')->exists())->toBeTrue();
});

test('batas total penyimpanan kelas berlaku di jalur dokumen, tugas, dan pengumuman, termasuk dokumen diarsipkan, dan menghitung selisih saat ganti file', function () {
    Storage::fake('local');
    config()->set('classhub.max_storage_mb', 1); // 1 MB = 1024 KB

    $admin = User::factory()->create();
    [$classroom, $semester, $course] = setupDocumentEnv($admin);

    // Upload dokumen 600 KB (lulus)
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'category' => 'lecture_material',
        'title' => 'Dokumen 600KB',
        'type' => 'file',
        'file' => UploadedFile::fake()->create('600kb.pdf', 600, 'application/pdf'),
    ])->assertRedirect();

    $doc = Document::where('class_id', $classroom->id)->first();
    $oldPath = $doc->path;

    // Arsipkan dokumen -> tetap dihitung ke kuota
    app(ArchiveDocument::class)->execute($classroom, $doc, $admin);

    // Upload baru lewat jalur Dokumen 500 KB -> 600 + 500 = 1100 KB > 1 MB -> ditolak!
    $this->actingAs($admin)->from("/kelas/{$classroom->id}/dokumen/buat")->post("/kelas/{$classroom->id}/dokumen", [
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'category' => 'lecture_material',
        'title' => 'Dokumen 500KB',
        'type' => 'file',
        'file' => UploadedFile::fake()->create('500kb.pdf', 500, 'application/pdf'),
    ])->assertSessionHasErrors('file');

    // Upload lewat jalur Tugas 500 KB -> melebihi 1 MB -> ditolak!
    $this->actingAs($admin)->from("/kelas/{$classroom->id}/tugas/buat")->post("/kelas/{$classroom->id}/tugas", [
        'course_id' => $course->id,
        'title' => 'Tugas Lampiran Besar',
        'assigned_on' => '2026-09-01',
        'deadline_at' => '2026-09-10T20:00',
        'attachments' => [
            ['type' => 'file', 'file' => UploadedFile::fake()->create('tugas500.pdf', 500, 'application/pdf')],
        ],
    ])->assertSessionHasErrors('attachments');

    // Upload lewat jalur Pengumuman 500 KB -> melebihi 1 MB -> ditolak!
    $this->actingAs($admin)->from("/kelas/{$classroom->id}/pengumuman/buat")->post("/kelas/{$classroom->id}/pengumuman", [
        'semester_id' => $semester->id,
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'Pengumuman Lampiran Besar',
        'body' => 'Isi',
        'publish_mode' => 'publish',
        'attachments' => [
            ['type' => 'file', 'file' => UploadedFile::fake()->create('info500.pdf', 500, 'application/pdf')],
        ],
    ])->assertSessionHasErrors('attachments');

    // Pulihkan dokumen 600KB lalu ganti dengan file 900KB (selisih +300KB, total 900KB <= 1MB -> boleh, dan file lama terhapus setelah commit)
    $doc->restore();
    $this->actingAs($admin)->put("/kelas/{$classroom->id}/dokumen/{$doc->id}", [
        'course_id' => $course->id,
        'category' => 'lecture_material',
        'title' => 'Dokumen 900KB',
        'type' => 'file',
        'file' => UploadedFile::fake()->create('900kb.pdf', 900, 'application/pdf'),
    ])->assertRedirect();

    $newPath = $doc->fresh()->path;
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($newPath);
});

test('file tidak tertinggal di disk jika simpan dokumen gagal', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    [$classroom, $semester, $course] = setupDocumentEnv($admin);

    $failingLogger = Mockery::mock(RecordActivityLog::class);
    $failingLogger->shouldReceive('execute')->once()->andThrow(new RuntimeException('Simulasi gagal'));

    $creator = new CreateDocument($failingLogger);

    expect(fn () => $creator->execute($classroom, $semester, $course, $admin, [
        'category' => DocumentCategory::LectureMaterial,
        'title' => 'Gagal Simpan',
        'type' => AttachmentType::File,
    ], UploadedFile::fake()->create('gagal.pdf', 100, 'application/pdf')))->toThrow(RuntimeException::class);

    expect(Storage::disk('local')->allFiles('documents/files'))->toBe([]);
});

test('pencarian judul meng-escape % dan _ serta isolasi lintas kelas dan mode read-only tetap bisa diunduh anggota', function () {
    Storage::fake('local');

    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $memberA = User::factory()->create();

    [$classA, $semA, $courseA] = setupDocumentEnv($adminA, 'Kelas A');
    [$classB, $semB, $courseB] = setupDocumentEnv($adminB, 'Kelas B');
    addDocumentMember($memberA, $classA);

    $docPercent = app(CreateDocument::class)->execute($classA, $semA, $courseA, $adminA, [
        'category' => DocumentCategory::Reference,
        'title' => 'Target 100% Lulus',
        'type' => AttachmentType::File,
    ], UploadedFile::fake()->create('persen.pdf', 50, 'application/pdf'));

    app(CreateDocument::class)->execute($classA, $semA, $courseA, $adminA, [
        'category' => DocumentCategory::Reference,
        'title' => 'Target 1000 Lulus',
        'type' => AttachmentType::Link,
        'url' => 'https://example.com',
    ]);

    $docB = app(CreateDocument::class)->execute($classB, $semB, $courseB, $adminB, [
        'category' => DocumentCategory::Reference,
        'title' => 'Dokumen Kelas B',
        'type' => AttachmentType::File,
    ], UploadedFile::fake()->create('b.pdf', 50, 'application/pdf'));

    // Cari "%" hanya memunculkan "100%", bukan "1000"
    $this->actingAs($memberA)
        ->get("/kelas/{$classA->id}/dokumen?q=100%25")
        ->assertStatus(200)
        ->assertSee('Target 100% Lulus')
        ->assertDontSee('Target 1000 Lulus');

    // Lintas kelas -> 404 termasuk unduhan
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/dokumen")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classA->id}/dokumen/{$docB->id}/unduh")->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/dokumen", [
        'semester_id' => $semB->id,
        'category' => 'reference',
        'title' => 'Lintas',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(404);

    // Kelas inactive, matkul arsip, semester archived -> read-only tetapi tetap bisa diunduh anggota
    app(ToggleClassroomStatus::class)->execute($classA, $adminA);
    $this->actingAs($adminA)->put("/kelas/{$classA->id}/dokumen/{$docPercent->id}", [
        'course_id' => $courseA->id,
        'category' => 'reference',
        'title' => 'Ubah',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(403);
    $this->actingAs($memberA)->get("/kelas/{$classA->id}/dokumen/{$docPercent->id}/unduh")->assertStatus(200);
    app(ToggleClassroomStatus::class)->execute($classA, $adminA);

    app(ArchiveCourse::class)->execute($classA, $courseA, $adminA);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/dokumen/{$docPercent->id}/arsipkan")->assertStatus(403);
    $this->actingAs($memberA)->get("/kelas/{$classA->id}/dokumen/{$docPercent->id}/unduh")->assertStatus(200);

    app(ArchiveActiveSemester::class)->execute($classA, $semA, $adminA);
    $this->actingAs($adminA)->post("/kelas/{$classA->id}/dokumen", [
        'semester_id' => $semA->id,
        'category' => 'administration',
        'title' => 'Baru di Arsip',
        'type' => 'link',
        'url' => 'https://example.com',
    ])->assertStatus(403);
    $this->actingAs($memberA)->get("/kelas/{$classA->id}/dokumen/{$docPercent->id}/unduh")->assertStatus(200);
});
