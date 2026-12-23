<?php

use App\Actions\Classroom\CreateClassroom;
use App\Enums\ClassStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;

function validClassInput(array $overrides = []): array
{
    return array_merge([
        'name' => 'SI-2B',
        'study_program' => 'Sistem Informasi',
        'faculty' => 'Fakultas Ilmu Komputer',
        'institution' => 'Universitas Merdeka',
        'cohort_year' => 2025,
        'description' => 'Deskripsi kelas',
    ], $overrides);
}

test('pembuat kelas otomatis menjadi admin dan tercatat di activity_logs', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post('/kelas', validClassInput());

    $classroom = Classroom::where('name', 'SI-2B')->first();
    expect($classroom)->not->toBeNull();
    $response->assertRedirect("/kelas/{$classroom->id}");

    expect($user->isAdminOf($classroom))->toBeTrue();

    $log = ActivityLog::where('class_id', $classroom->id)
        ->where('action', 'class.created')
        ->first();
    expect($log)->not->toBeNull();
    expect($log->user_id)->toBe($user->id);
});

test('role, class_id, dan created_by tidak dapat disisipkan dari request', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)->post('/kelas', validClassInput([
        'role' => 'member',
        'class_id' => 99999,
        'created_by' => $otherUser->id,
        'status' => 'inactive',
    ]));

    $classroom = Classroom::where('name', 'SI-2B')->first();
    expect($classroom)->not->toBeNull();
    expect($classroom->created_by)->toBe($user->id);
    expect($classroom->status)->toBe(ClassStatus::Active);
    expect($user->isAdminOf($classroom))->toBeTrue();

    $memberUser = User::factory()->create();
    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $memberUser->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($user)->put("/kelas/{$classroom->id}/pengaturan-kelas", validClassInput([
        'name' => 'SI-2B Revisi',
        'role' => 'admin',
        'class_id' => 88888,
        'created_by' => $otherUser->id,
    ]))->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    $classroom->refresh();
    expect($classroom->name)->toBe('SI-2B Revisi');
    expect($classroom->created_by)->toBe($user->id);
    expect($memberUser->isAdminOf($classroom))->toBeFalse();
});

test('satu user bisa memiliki role berbeda di dua kelas', function () {
    $user = User::factory()->create();
    $otherAdmin = User::factory()->create();

    $classA = app(CreateClassroom::class)->execute($user, validClassInput(['name' => 'Kelas A']));
    $classB = app(CreateClassroom::class)->execute($otherAdmin, validClassInput(['name' => 'Kelas B']));

    $membershipB = new ClassMember;
    $membershipB->forceFill([
        'class_id' => $classB->id,
        'user_id' => $user->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    expect($user->isAdminOf($classA))->toBeTrue();
    expect($user->isActiveMemberOf($classB))->toBeTrue();
    expect($user->isAdminOf($classB))->toBeFalse();
});

test('anggota biasa tidak dapat membuka atau mengubah pengaturan kelas', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, validClassInput());

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengaturan-kelas")->assertStatus(403);
    $this->actingAs($member)->put("/kelas/{$classroom->id}/pengaturan-kelas", validClassInput(['name' => 'Diubah']))->assertStatus(403);
    $this->actingAs($member)->patch("/kelas/{$classroom->id}/status")->assertStatus(403);
});

test('flag allow_class_creation=false menutup pembuatan kelas', function () {
    config()->set('classhub.allow_class_creation', false);

    $user = User::factory()->create();

    $this->actingAs($user)->get('/kelas/buat')->assertStatus(403);
    $this->actingAs($user)->post('/kelas', validClassInput())->assertStatus(403);
});

test('kelas berstatus inactive bersifat read-only kecuali admin mengaktifkannya kembali', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, validClassInput());

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/status")
        ->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    expect($classroom->fresh()->status)->toBe(ClassStatus::Inactive);

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/pengaturan-kelas", validClassInput(['name' => 'Tidak Boleh Berubah']))
        ->assertStatus(403);

    expect($classroom->fresh()->name)->toBe('SI-2B');

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/status")
        ->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    expect($classroom->fresh()->status)->toBe(ClassStatus::Active);

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/pengaturan-kelas", validClassInput(['name' => 'Boleh Berubah']))
        ->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    expect($classroom->fresh()->name)->toBe('Boleh Berubah');
});

test('activity_logs hanya mencatat field yang berubah saat update kelas', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, validClassInput());

    $this->actingAs($admin)
        ->put("/kelas/{$classroom->id}/pengaturan-kelas", validClassInput([
            'name' => 'SI-2B Baru',
        ]))
        ->assertRedirect("/kelas/{$classroom->id}/pengaturan-kelas");

    $log = ActivityLog::where('class_id', $classroom->id)
        ->where('action', 'class.updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    expect(array_keys($log->changes))->toBe(['name']);
    expect($log->changes['name'])->toEqual([
        'before' => 'SI-2B',
        'after' => 'SI-2B Baru',
    ]);
});
