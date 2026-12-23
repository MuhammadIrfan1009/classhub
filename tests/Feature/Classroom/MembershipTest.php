<?php

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Invitation\CreateInvitation;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\ClassMember;
use App\Models\User;

function memberClassPayload(string $name = 'SI-4B', bool $requiresApproval = false): array
{
    return [
        'name' => $name,
        'study_program' => 'Sistem Informasi',
        'faculty' => 'Fakultas Ilmu Komputer',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
        'requires_join_approval' => $requiresApproval,
    ];
}

test('kode undangan tidak membedakan huruf besar-kecil dan mengabaikan spasi awal/akhir', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload());
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/gabung', ['code' => '  '.strtolower($invitation->code).'  '])
        ->assertRedirect("/kelas/{$classroom->id}");

    expect($user->isActiveMemberOf($classroom))->toBeTrue();
    expect($invitation->fresh()->used_count)->toBe(1);
});

test('kode salah, nonaktif, kedaluwarsa, atau habis kuota ditolak tanpa membocorkan info kelas', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Rahasia XYZ'));

    $inactive = app(CreateInvitation::class)->execute($classroom, $admin);
    $inactive->forceFill(['is_active' => false])->save();

    $expired = app(CreateInvitation::class)->execute($classroom, $admin, now()->subMinute());
    $exhausted = app(CreateInvitation::class)->execute($classroom, $admin, null, 1);

    $firstUser = User::factory()->create();
    $this->actingAs($firstUser)->post('/gabung', ['code' => $exhausted->code])->assertRedirect("/kelas/{$classroom->id}");

    $secondUser = User::factory()->create();

    foreach (['KODESALAH', $inactive->code, $expired->code, $exhausted->code] as $badCode) {
        $response = $this->actingAs($secondUser)
            ->from('/gabung')
            ->post('/gabung', ['code' => $badCode]);

        $response->assertSessionHasErrors('code');
        expect(session('errors')->first('code'))->not->toContain('Kelas Rahasia XYZ');
    }
});

test('anggota aktif atau pending yang memasukkan kode lagi tidak mengurangi kuota used_count', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Kuota', true));
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin, null, 5);

    $user = User::factory()->create();
    $this->actingAs($user)->post('/gabung', ['code' => $invitation->code])->assertRedirect('/kelas');
    expect($invitation->fresh()->used_count)->toBe(1);

    // Pending user submits again
    $this->actingAs($user)->post('/gabung', ['code' => $invitation->code])->assertRedirect('/kelas');
    expect($invitation->fresh()->used_count)->toBe(1);

    $membership = ClassMember::where('class_id', $classroom->id)->where('user_id', $user->id)->first();
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$membership->id}/setujui");

    // Active user submits again
    $this->actingAs($user)->post('/gabung', ['code' => $invitation->code])->assertRedirect("/kelas/{$classroom->id}");
    expect($invitation->fresh()->used_count)->toBe(1);
});

test('rate limit join dihitung per user, bukan per IP', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user1)->post('/gabung', ['code' => 'TIDAKADA']);
    }

    $this->actingAs($user1)->post('/gabung', ['code' => 'TIDAKADA'])->assertStatus(429);

    // User 2 di IP yang sama tidak terkena rate limit milik user 1
    $this->actingAs($user2)
        ->post('/gabung', ['code' => 'TIDAKADA'])
        ->assertSessionHasErrors('code');
});

test('mode persetujuan: anggota pending melihat keterangan di /kelas, dapat disetujui atau ditolak menjadi removed', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Approval', true));
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)->post('/gabung', ['code' => $invitation->code])->assertRedirect('/kelas');
    $this->actingAs($userB)->post('/gabung', ['code' => $invitation->code])->assertRedirect('/kelas');

    $this->actingAs($userA)
        ->get('/kelas')
        ->assertStatus(200)
        ->assertSee('Menunggu Persetujuan Admin')
        ->assertSee('Kelas Approval');

    $this->actingAs($userA)->get("/kelas/{$classroom->id}")->assertStatus(404);

    $memberA = ClassMember::where('class_id', $classroom->id)->where('user_id', $userA->id)->first();
    $memberB = ClassMember::where('class_id', $classroom->id)->where('user_id', $userB->id)->first();

    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$memberA->id}/setujui")->assertRedirect();
    expect($memberA->fresh()->status)->toBe(MemberStatus::Active);
    $this->actingAs($userA)->get("/kelas/{$classroom->id}")->assertStatus(200);

    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$memberB->id}/tolak")->assertRedirect();
    expect($memberB->fresh()->status)->toBe(MemberStatus::Removed);
});

test('gabung ulang oleh anggota removed selalu menjadi pending dan mengaktifkan baris lama sebagai member', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Tanpa Approval', false));
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $user = User::factory()->create();
    $this->actingAs($user)->post('/gabung', ['code' => $invitation->code]);

    $membership = ClassMember::where('class_id', $classroom->id)->where('user_id', $user->id)->first();
    $originalId = $membership->id;

    $this->actingAs($admin)->delete("/kelas/{$classroom->id}/anggota/{$membership->id}");
    expect($membership->fresh()->status)->toBe(MemberStatus::Removed);
    $this->actingAs($user)->get("/kelas/{$classroom->id}")->assertStatus(404);

    // Gabung ulang pada kelas yang TIDAK wajib persetujuan tetap harus jadi pending
    $this->actingAs($user)->post('/gabung', ['code' => $invitation->code])->assertRedirect('/kelas');

    expect(ClassMember::where('class_id', $classroom->id)->where('user_id', $user->id)->count())->toBe(1);
    $rejoined = $membership->fresh();
    expect($rejoined->id)->toBe($originalId);
    expect($rejoined->status)->toBe(MemberStatus::Pending);
    expect($rejoined->role)->toBe(MemberRole::Member);
});

test('gabung ulang oleh anggota left mengikuti pengaturan kelas dan memakai baris lama', function () {
    $admin = User::factory()->create();
    $classNoApproval = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Bebas', false));
    $inv1 = app(CreateInvitation::class)->execute($classNoApproval, $admin);

    $classWithApproval = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Ketat', true));
    $inv2 = app(CreateInvitation::class)->execute($classWithApproval, $admin);

    $user = User::factory()->create();

    $this->actingAs($user)->post('/gabung', ['code' => $inv1->code]);
    $m1 = ClassMember::where('class_id', $classNoApproval->id)->where('user_id', $user->id)->first();
    $this->actingAs($user)->post("/kelas/{$classNoApproval->id}/keluar")->assertRedirect('/kelas');
    expect($m1->fresh()->status)->toBe(MemberStatus::Left);
    $this->actingAs($user)->get("/kelas/{$classNoApproval->id}")->assertStatus(404);

    $this->actingAs($user)->post('/gabung', ['code' => $inv1->code])->assertRedirect("/kelas/{$classNoApproval->id}");
    expect($m1->fresh()->status)->toBe(MemberStatus::Active);
    expect($m1->fresh()->role)->toBe(MemberRole::Member);

    // Untuk kelas yang mewajibkan persetujuan
    $this->actingAs($user)->post('/gabung', ['code' => $inv2->code]);
    $m2 = ClassMember::where('class_id', $classWithApproval->id)->where('user_id', $user->id)->first();
    $this->actingAs($admin)->patch("/kelas/{$classWithApproval->id}/anggota/{$m2->id}/setujui");
    $this->actingAs($user)->post("/kelas/{$classWithApproval->id}/keluar");

    $this->actingAs($user)->post('/gabung', ['code' => $inv2->code])->assertRedirect('/kelas');
    expect($m2->fresh()->status)->toBe(MemberStatus::Pending);
});

test('admin tidak bisa dikeluarkan atau keluar kelas', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload());
    $adminMembership = $admin->activeMembershipFor($classroom);

    $this->actingAs($admin)->delete("/kelas/{$classroom->id}/anggota/{$adminMembership->id}")->assertStatus(403);
    $this->actingAs($admin)->post("/kelas/{$classroom->id}/keluar")->assertStatus(403);
});

test('kelas inactive menolak join dan persetujuan anggota, tetapi keluar kelas tetap boleh', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, memberClassPayload('Kelas Nonaktif', true));
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    $activeUser = User::factory()->create();
    $pendingUser = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($activeUser)->post('/gabung', ['code' => $invitation->code]);
    $activeMember = ClassMember::where('class_id', $classroom->id)->where('user_id', $activeUser->id)->first();
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$activeMember->id}/setujui");

    $this->actingAs($pendingUser)->post('/gabung', ['code' => $invitation->code]);
    $pendingMember = ClassMember::where('class_id', $classroom->id)->where('user_id', $pendingUser->id)->first();

    app(ToggleClassroomStatus::class)->execute($classroom, $admin);

    $this->actingAs($outsider)->post('/gabung', ['code' => $invitation->code])->assertSessionHasErrors('code');
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$pendingMember->id}/setujui")->assertStatus(403);
    $this->actingAs($admin)->patch("/kelas/{$classroom->id}/anggota/{$pendingMember->id}/tolak")->assertStatus(403);

    $this->actingAs($activeUser)->post("/kelas/{$classroom->id}/keluar")->assertRedirect('/kelas');
    expect($activeMember->fresh()->status)->toBe(MemberStatus::Left);
});

test('isolasi lintas kelas untuk semua route anggota', function () {
    $adminA = User::factory()->create();
    $adminB = User::factory()->create();
    $pendingBUser = User::factory()->create();

    $classA = app(CreateClassroom::class)->execute($adminA, memberClassPayload('Kelas A', true));
    $classB = app(CreateClassroom::class)->execute($adminB, memberClassPayload('Kelas B', true));
    $invB = app(CreateInvitation::class)->execute($classB, $adminB);

    $this->actingAs($pendingBUser)->post('/gabung', ['code' => $invB->code]);
    $memberB = ClassMember::where('class_id', $classB->id)->where('user_id', $pendingBUser->id)->first();

    $this->actingAs($adminA)->get("/kelas/{$classB->id}/anggota")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classB->id}/anggota/{$memberB->id}/setujui")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classB->id}/anggota/{$memberB->id}/tolak")->assertStatus(404);
    $this->actingAs($adminA)->delete("/kelas/{$classB->id}/anggota/{$memberB->id}")->assertStatus(404);

    // Target anggota kelas B lewat URL kelas A juga 404
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/anggota/{$memberB->id}/setujui")->assertStatus(404);
    $this->actingAs($adminA)->patch("/kelas/{$classA->id}/anggota/{$memberB->id}/tolak")->assertStatus(404);
    $this->actingAs($adminA)->delete("/kelas/{$classA->id}/anggota/{$memberB->id}")->assertStatus(404);

    expect(ActivityLog::where('class_id', $classB->id)->where('action', 'member.join_requested')->exists())->toBeTrue();
});
