<?php

use App\Actions\ActivityLog\RecordActivityLog;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\UpdateClassroom;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function photoClassInput(array $overrides = []): array
{
    return array_merge([
        'name' => 'MI-1A',
        'study_program' => 'Manajemen Informatika',
        'faculty' => 'Fakultas Vokasi',
        'institution' => 'Politeknik Negeri',
        'cohort_year' => 2025,
    ], $overrides);
}

test('foto kelas jpg/png/webp <= 2MB tersimpan di disk privat dan hanya bisa diakses anggota aktif', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($admin)->post('/kelas', photoClassInput([
        'photo' => UploadedFile::fake()->image('kelas.webp', 300, 300)->size(512),
    ]));

    $classroom = $admin->classes()->first();
    expect($classroom->photo_path)->not->toBeNull();
    Storage::disk('local')->assertExists($classroom->photo_path);

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($admin)->get("/kelas/{$classroom->id}/foto")->assertStatus(200);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/foto")->assertStatus(200);
    $this->actingAs($outsider)->get("/kelas/{$classroom->id}/foto")->assertStatus(404);
});

test('upload foto menolak tipe selain jpg/png/webp dan ukuran lebih dari 2 MB', function () {
    Storage::fake('local');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/kelas', photoClassInput([
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('photo');

    $this->actingAs($user)
        ->post('/kelas', photoClassInput([
            'photo' => UploadedFile::fake()->image('terlalu-besar.jpg', 500, 500)->size(2049),
        ]))
        ->assertSessionHasErrors('photo');
});

test('foto lama dihapus setelah update berhasil dan tidak menampilkan path utuh di log', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute(
        $admin,
        photoClassInput(),
        UploadedFile::fake()->image('lama.jpg', 200, 200)
    );
    $oldPath = $classroom->photo_path;

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/pengaturan-kelas", photoClassInput([
            'photo' => UploadedFile::fake()->image('baru.png', 200, 200),
        ]))
        ->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    $newPath = $classroom->fresh()->photo_path;
    expect($newPath)->not->toBe($oldPath);
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($newPath);

    $log = ActivityLog::where('class_id', $classroom->id)
        ->where('action', 'class.updated')
        ->latest('id')
        ->first();

    expect($log->changes)->toBe(['photo' => ['updated' => true]]);
    expect(json_encode($log->changes))->not->toContain('classes/photos');
});

test('jika transaksi gagal saat update, foto baru tidak tertinggal di disk dan foto lama tetap ada', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute(
        $admin,
        photoClassInput(),
        UploadedFile::fake()->image('awal.jpg', 200, 200)
    );
    $oldPath = $classroom->photo_path;

    $failingLogger = Mockery::mock(RecordActivityLog::class);
    $failingLogger->shouldReceive('execute')->once()->andThrow(new RuntimeException('Simulasi gagal DB'));

    $updater = new UpdateClassroom($failingLogger);

    expect(fn () => $updater->execute(
        classroom: $classroom,
        user: $admin,
        data: photoClassInput(['name' => 'Gagal Simpan']),
        photo: UploadedFile::fake()->image('gagal.png', 200, 200),
    ))->toThrow(RuntimeException::class);

    Storage::disk('local')->assertExists($oldPath);
    expect(Storage::disk('local')->allFiles('classes/photos'))->toBe([$oldPath]);
});
