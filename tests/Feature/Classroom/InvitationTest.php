<?php

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Invitation\CreateInvitation;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\Invitation;
use App\Models\User;
use Carbon\CarbonImmutable;

function inviteClassPayload(string $name = 'TI-4A'): array
{
    return [
        'name' => $name,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ];
}

test('guest dan user belum verifikasi ditolak di route gabung, undangan, dan anggota', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, inviteClassPayload());
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $routes = [
        ['GET', '/gabung'],
        ['POST', '/gabung'],
        ['GET', "/kelas/{$classroom->id}/undangan"],
        ['POST', "/kelas/{$classroom->id}/undangan"],
        ['POST', "/kelas/{$classroom->id}/undangan/regenerate"],
        ['PATCH', "/kelas/{$classroom->id}/undangan/{$invitation->id}/nonaktifkan"],
        ['GET', "/kelas/{$classroom->id}/anggota"],
        ['POST', "/kelas/{$classroom->id}/keluar"],
    ];

    foreach ($routes as [$method, $uri]) {
        $this->call($method, $uri)->assertRedirect('/login');
    }

    $unverified = User::factory()->unverified()->create();

    foreach ($routes as [$method, $uri]) {
        $this->actingAs($unverified)->call($method, $uri)->assertRedirect('/email/verify');
    }
});

test('admin dapat membuat kode acak min 8 karakter tanpa karakter ambigu dan waktu kedaluwarsa disimpan UTC', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, inviteClassPayload());

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/undangan", [
            'expires_at' => '2026-12-31T20:00',
            'max_uses' => 35,
        ])
        ->assertRedirect("/kelas/{$classroom->id}/undangan");

    $invitation = Invitation::where('class_id', $classroom->id)->first();
    expect($invitation)->not->toBeNull();
    expect(strlen($invitation->code))->toBeGreaterThanOrEqual(8);
    expect($invitation->code)->not->toMatch('/[0O1IL]/');
    expect($invitation->max_uses)->toBe(35);

    // 2026-12-31 20:00 Asia/Jakarta (UTC+7) == 2026-12-31 13:00 UTC
    $expectedUtc = CarbonImmutable::create(2026, 12, 31, 20, 0, 0, 'Asia/Jakarta')->utc();
    expect($invitation->expires_at->utc()->equalTo($expectedUtc))->toBeTrue();

    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'invitation.created')->exists())->toBeTrue();
});

test('regenerate mematikan semua kode lama sehingga hanya kode terbaru yang berlaku', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, inviteClassPayload());

    $old1 = app(CreateInvitation::class)->execute($classroom, $admin);
    $old2 = app(CreateInvitation::class)->execute($classroom, $admin);

    $this->actingAs($admin)
        ->post("/kelas/{$classroom->id}/undangan/regenerate", [])
        ->assertRedirect("/kelas/{$classroom->id}/undangan");

    expect($old1->fresh()->is_active)->toBeFalse();
    expect($old2->fresh()->is_active)->toBeFalse();

    $activeCodes = Invitation::where('class_id', $classroom->id)->where('is_active', true)->get();
    expect($activeCodes)->toHaveCount(1);

    $joiner = User::factory()->create();
    $this->actingAs($joiner)
        ->post('/gabung', ['code' => $old1->code])
        ->assertSessionHasErrors('code');

    $this->actingAs($joiner)
        ->post('/gabung', ['code' => $activeCodes->first()->code])
        ->assertRedirect("/kelas/{$classroom->id}");
});

test('admin dapat menonaktifkan kode undangan', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, inviteClassPayload());
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $this->actingAs($admin)
        ->patch("/kelas/{$classroom->id}/undangan/{$invitation->id}/nonaktifkan")
        ->assertRedirect("/kelas/{$classroom->id}/undangan");

    expect($invitation->fresh()->is_active)->toBeFalse();
    expect(ActivityLog::where('class_id', $classroom->id)->where('action', 'invitation.deactivated')->exists())->toBeTrue();
});

test('kelas inactive menolak pembuatan dan regenerate kode undangan', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, inviteClassPayload());
    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    $this->actingAs($admin)->post("/kelas/{$classroom->id}/undangan", [])->assertStatus(403);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/undangan/regenerate", [])->assertStatus(403);
});

test('anggota biasa ditolak mengelola undangan dan admin kelas A mendapat 404 di kelas B', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $memberA = User::factory()->create();

    $classA = app(CreateClassroom::class)->execute($adminA, inviteClassPayload('Kelas A'));
    $classB = app(CreateClassroom::class)->execute($adminB, inviteClassPayload('Kelas B'));
    $invB = app(CreateInvitation::class)->execute($classB, $adminB);

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classA->id,
        'user_id' => $memberA->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $this->actingAs($memberA)->get("/kelas/{$classA->id}/undangan")->assertStatus(403);
    $this->actingAs($memberA)->post("/kelas/{$classA->id}/undangan", [])->assertStatus(403);

    $this->actingAs($adminA)->get("/kelas/{$classB->id}/undangan")->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classB->id}/undangan", [])->assertStatus(404);
    $this->actingAs($adminA)->post("/kelas/{$classB->id}/undangan/regenerate", [])->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classB->id}/undangan/{$invB->id}/nonaktifkan")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/undangan/{$invB->id}/nonaktifkan")->assertStatus(404);
});
