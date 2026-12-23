<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('guest tidak dapat membuka /kelas dan /pengaturan-saya', function () {
    $this->get('/kelas')->assertRedirect('/login');
    $this->get('/pengaturan-saya')->assertRedirect('/login');
});

test('pengguna terverifikasi dapat membuka halaman pengaturan profil', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pengaturan-saya')
        ->assertStatus(200)
        ->assertSee('Pengaturan Akun');
});

test('pengguna dapat memperbarui nama profil', function () {
    $user = User::factory()->create([
        'name' => 'Nama Lama',
        'email' => 'lama@example.com',
    ]);

    $response = $this->actingAs($user)
        ->from('/pengaturan-saya')
        ->put('/user/profile-information', [
            'name' => 'Nama Baru',
            'email' => 'lama@example.com',
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect('/pengaturan-saya');

    expect($user->fresh()->name)->toBe('Nama Baru');
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('ganti email menyimpan lowercase, mereset verifikasi, dan mengirim verifikasi ulang', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'awal@example.com',
    ]);

    $response = $this->actingAs($user)
        ->from('/pengaturan-saya')
        ->put('/user/profile-information', [
            'name' => $user->name,
            'email' => 'Baru.Email@Example.COM',
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect('/pengaturan-saya');

    $fresh = $user->fresh();
    expect($fresh->email)->toBe('baru.email@example.com');
    expect($fresh->email_verified_at)->toBeNull();

    Notification::assertSentTo($fresh, VerifyEmail::class);
});

test('ganti kata sandi wajib memasukkan kata sandi saat ini', function () {
    $user = User::factory()->create();

    $failedResponse = $this->actingAs($user)
        ->from('/pengaturan-saya')
        ->put('/user/password', [
            'current_password' => 'salah-password',
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ]);

    $failedResponse->assertSessionHasErrorsIn('updatePassword', 'current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $successResponse = $this->actingAs($user)
        ->from('/pengaturan-saya')
        ->put('/user/password', [
            'current_password' => 'password',
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ]);

    $successResponse->assertSessionHasNoErrors()
        ->assertRedirect('/pengaturan-saya');
    expect(Hash::check('PasswordBaru123!', $user->fresh()->password))->toBeTrue();
});
