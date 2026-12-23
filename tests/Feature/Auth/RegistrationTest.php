<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('halaman registrasi dapat diakses', function () {
    $this->get('/register')->assertStatus(200);
});

test('pengguna baru dapat mendaftar, email disimpan lowercase, dan notifikasi verifikasi dikirim', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Budi Santoso',
        'email' => 'Budi.Santoso@Example.COM',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/kelas');

    $user = User::where('email', 'budi.santoso@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->email)->toBe('budi.santoso@example.com');

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registrasi menolak email duplikat tanpa membedakan huruf besar-kecil', function () {
    User::factory()->create(['email' => 'ani@example.com']);

    $response = $this->post('/register', [
        'name' => 'Ani Lain',
        'email' => 'ANI@EXAMPLE.COM',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('registrasi dibatasi rate limit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/register', [
            'name' => 'User '.$i,
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);
    }

    $response = $this->post('/register', [
        'name' => 'User 6',
        'email' => 'user6@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertStatus(429);
});
