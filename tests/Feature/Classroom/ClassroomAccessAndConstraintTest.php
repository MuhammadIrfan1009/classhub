<?php

use App\Actions\Classroom\CreateClassroom;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function sampleClassPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'TI-3A',
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
        'description' => 'Kelas angkatan 2024',
    ], $overrides);
}

test('guest dan user belum verifikasi ditolak di semua route kelas', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute(
        $owner,
        sampleClassPayload(),
        UploadedFile::fake()->image('kelas.jpg', 200, 200)
    );

    $routes = [
        ['GET', '/kelas'],
        ['GET', '/kelas/buat'],
        ['POST', '/kelas'],
        ['GET', "/kelas/{$classroom->id}"],
        ['GET', "/kelas/{$classroom->id}/pengaturan-kelas"],
        ['PUT', "/kelas/{$classroom->id}/pengaturan-kelas"],
        ['PATCH', "/kelas/{$classroom->id}/status"],
        ['GET', "/kelas/{$classroom->id}/foto"],
    ];

    foreach ($routes as [$method, $uri]) {
        $this->call($method, $uri)->assertRedirect('/login');
    }

    $unverified = User::factory()->unverified()->create();

    foreach ($routes as [$method, $uri]) {
        $this->actingAs($unverified)
            ->call($method, $uri)
            ->assertRedirect('/email/verify');
    }
});

test('route /kelas/buat tidak tertangkap sebagai parameter {class}', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/kelas/buat')
        ->assertStatus(200)
        ->assertSee('Buat Kelas Baru');
});

test('database menolak admin aktif kedua pada satu kelas', function () {
    $admin = User::factory()->create();
    $otherUser = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, sampleClassPayload());

    $secondAdmin = new ClassMember;
    $secondAdmin->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $otherUser->id,
        'role' => MemberRole::Admin,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ]);

    expect(fn () => $secondAdmin->save())->toThrow(UniqueConstraintViolationException::class);
});

test('database menolak duplikat (class_id, user_id) pada class_members', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, sampleClassPayload());

    $duplicate = new ClassMember;
    $duplicate->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $admin->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ]);

    expect(fn () => $duplicate->save())->toThrow(UniqueConstraintViolationException::class);
});

test('class.member hanya meloloskan status active; pending, removed, dan left mendapat 404', function (MemberStatus $status) {
    Storage::fake('local');

    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute(
        $admin,
        sampleClassPayload(),
        UploadedFile::fake()->image('foto.png', 100, 100)
    );

    $user = User::factory()->create();
    $member = new ClassMember;
    $member->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $user->id,
        'role' => MemberRole::Member,
        'status' => $status,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($user)->get("/kelas/{$classroom->id}")->assertStatus(404);
    $this->actingAs($user)->get("/kelas/{$classroom->id}/foto")->assertStatus(404);
})->with([
    'pending' => MemberStatus::Pending,
    'removed' => MemberStatus::Removed,
    'left' => MemberStatus::Left,
]);

test('anggota kelas A mendapat 404 untuk semua route kelas B termasuk foto', function () {
    Storage::fake('local');

    $adminA = User::factory()->create();
    $adminB = User::factory()->create();

    app(CreateClassroom::class)->execute($adminA, sampleClassPayload(['name' => 'Kelas A']));
    $classB = app(CreateClassroom::class)->execute(
        $adminB,
        sampleClassPayload(['name' => 'Kelas B']),
        UploadedFile::fake()->image('kelas-b.webp', 100, 100)
    );

    $this->actingAs($adminA)->get("/kelas/{$classB->id}")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/pengaturan-kelas")->assertStatus(404);
    $this->actingAs($adminA)->put("/kelas/{$classB->id}/pengaturan-kelas", sampleClassPayload())->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classB->id}/status")->assertStatus(404);
    $this->actingAs($adminA)->get("/kelas/{$classB->id}/foto")->assertStatus(404);
});
