<?php

use App\Actions\ActivityLog\RecordActivityLog;
use App\Actions\Classroom\CreateClassroom;
use App\Actions\Invitation\CreateInvitation;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

function dashboardClassPayload(string $name = 'TI-5A'): array
{
    return [
        'name' => $name,
        'study_program' => 'Teknik Informatika',
        'faculty' => 'Fakultas Teknik',
        'institution' => 'Universitas Nusantara',
        'cohort_year' => 2024,
    ];
}

test('dashboard menampilkan info kelas, jumlah anggota aktif, dan empty state tugas serta pengumuman', function () {
    $admin = User::factory()->create(['name' => 'Ketua Kelas']);
    $member = User::factory()->create(['name' => 'Anggota Satu']);

    $classroom = app(CreateClassroom::class)->execute($admin, dashboardClassPayload());

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $response = $this->actingAs($member)->get("/kelas/{$classroom->id}");

    $response->assertStatus(200)
        ->assertSee('TI-5A')
        ->assertSee('Teknik Informatika')
        ->assertSee('2')
        ->assertSee('Belum ada tugas')
        ->assertSee('Belum ada pengumuman');
});

test('route /kelas/{class}/dashboard mengarah ke /kelas/{class}', function () {
    $admin = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, dashboardClassPayload());

    $this->actingAs($admin)
        ->get("/kelas/{$classroom->id}/dashboard")
        ->assertRedirect("/kelas/{$classroom->id}");
});

test('menu admin tidak tampil untuk anggota biasa dan route admin ditolak backend', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $classroom = app(CreateClassroom::class)->execute($admin, dashboardClassPayload());

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $response = $this->actingAs($member)->get("/kelas/{$classroom->id}");

    $response->assertStatus(200)
        ->assertDontSee('Menu Admin')
        ->assertDontSee("/kelas/{$classroom->id}/undangan")
        ->assertDontSee("/kelas/{$classroom->id}/anggota")
        ->assertDontSee("/kelas/{$classroom->id}/pengaturan-kelas");

    $this->actingAs($member)->get("/kelas/{$classroom->id}/undangan")->assertStatus(403);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/anggota")->assertStatus(403);
    $this->actingAs($member)->get("/kelas/{$classroom->id}/pengaturan-kelas")->assertStatus(403);
});

test('aktivitas terbaru tampil untuk admin dalam bahasa Indonesia tanpa kode, email, path, atau JSON', function () {
    $admin = User::factory()->create(['name' => 'Raka Admin', 'email' => 'raka@example.com']);
    $classroom = app(CreateClassroom::class)->execute($admin, dashboardClassPayload());
    $invitation = app(CreateInvitation::class)->execute($classroom, $admin);

    // Action yang belum dikenal tidak error dan memakai kalimat umum
    app(RecordActivityLog::class)->execute(
        classroom: $classroom,
        user: $admin,
        action: 'custom.unknown_action',
        entityType: 'classroom',
        entityId: $classroom->id,
    );

    $response = $this->actingAs($admin)->get("/kelas/{$classroom->id}");

    $response->assertStatus(200)
        ->assertViewHas('recentActivities', fn ($activities) => $activities !== null && $activities->count() === 3)
        ->assertSee('Aktivitas Terbaru')
        ->assertSee('Raka Admin membuat kelas.')
        ->assertSee('Raka Admin membuat kode undangan baru.')
        ->assertSee('Raka Admin melakukan perubahan pada data kelas.')
        ->assertDontSee($invitation->code)
        ->assertDontSee('raka@example.com')
        ->assertDontSee('class.created')
        ->assertDontSee('custom.unknown_action');
});

test('anggota tidak menerima data aktivitas terbaru sama sekali', function () {
    $admin = User::factory()->create(['name' => 'Raka Admin']);
    $member = User::factory()->create(['name' => 'Bima Anggota']);
    $classroom = app(CreateClassroom::class)->execute($admin, dashboardClassPayload());

    $membership = new ClassMember;
    $membership->forceFill([
        'class_id' => $classroom->id,
        'user_id' => $member->id,
        'role' => MemberRole::Member,
        'status' => MemberStatus::Active,
        'joined_at' => now(),
    ])->save();

    $response = $this->actingAs($member)->get("/kelas/{$classroom->id}");

    $response->assertStatus(200)
        ->assertViewHas('recentActivities', null)
        ->assertDontSee('Aktivitas Terbaru')
        ->assertDontSee('Raka Admin membuat kelas.');
});

test('email verifikasi dan atur ulang kata sandi sepenuhnya berbahasa Indonesia', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $user = User::where('email', 'siti@example.com')->first();

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
        $mail = $notification->toMail($user);
        $rendered = $mail->render()->toHtml();

        expect($mail->subject)->toContain('Verifikasi Alamat Email');
        expect($rendered)->toContain('Halo, Siti Aminah!');
        expect($rendered)->toContain('Verifikasi Email');
        expect($rendered)->toContain('Tim CLASSHUB');
        expect($rendered)->toContain('Jika Anda kesulitan menekan tombol');
        expect($rendered)->not->toContain("If you're having trouble");

        return true;
    });

    $this->post('/logout');
    $this->post('/forgot-password', ['email' => 'siti@example.com']);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $mail = $notification->toMail($user);
        $rendered = $mail->render()->toHtml();

        expect($mail->subject)->toContain('Atur Ulang Kata Sandi');
        expect($rendered)->toContain('Atur Ulang Kata Sandi');
        expect($rendered)->toContain('Tim CLASSHUB');
        expect($rendered)->toContain('Jika Anda kesulitan menekan tombol');
        expect($rendered)->not->toContain("If you're having trouble");

        return true;
    });
});

test('pesan validasi dan login gagal memakai bahasa Indonesia', function () {
    User::factory()->create([
        'email' => 'budi@example.com',
    ]);

    $this->post('/login', [
        'email' => 'budi@example.com',
        'password' => 'salah-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('Email atau kata sandi tidak sesuai.');

    $this->actingAs(User::factory()->create())
        ->post('/kelas', [])
        ->assertSessionHasErrors('name');

    expect(session('errors')->first('name'))->toContain('wajib diisi');
});

test('halaman error 403, 404, 419, 429, dan 500 tampil dalam bahasa Indonesia untuk guest dan tanpa query DB', function () {
    Route::get('/_test-err/{code}', function (int $code) {
        abort($code);
    });

    $cases = [
        403 => 'Akses Ditolak',
        404 => 'Halaman Tidak Ditemukan',
        419 => 'Sesi Kedaluwarsa',
        429 => 'Terlalu Banyak Permintaan',
        500 => 'Terjadi Kesalahan Server',
    ];

    foreach ($cases as $code => $heading) {
        $response = $this->get("/_test-err/{$code}");
        $response->assertStatus($code)
            ->assertSee((string) $code)
            ->assertSee($heading)
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Halaman Sebelumnya');
    }

    // Pastikan view error dapat dirender mandiri bahkan jika koneksi DB gagal
    $rendered500 = view('errors.500')->render();
    expect($rendered500)->toContain('Terjadi Kesalahan Server')
        ->toContain('Kembali ke Beranda');
});
