<?php

use App\Models\User;

test('halaman login dapat diakses', function () {
    $this->get('/login')->assertStatus(200);
});

test('pengguna dapat login dengan email yang sudah terdaftar dan logout', function () {
    $user = User::factory()->create([
        'email' => 'mahasiswa@example.com',
    ]);

    $response = $this->post('/login', [
        'email' => 'Mahasiswa@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/kelas');

    $logoutResponse = $this->post('/logout');
    $this->assertGuest();
    $logoutResponse->assertRedirect('/');
});

test('login gagal jika kata sandi salah', function () {
    User::factory()->create([
        'email' => 'mahasiswa@example.com',
    ]);

    $this->post('/login', [
        'email' => 'mahasiswa@example.com',
        'password' => 'salah-password',
    ]);

    $this->assertGuest();
});

test('login dibatasi rate limit setelah 5 percobaan gagal', function () {
    User::factory()->create([
        'email' => 'mahasiswa@example.com',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'mahasiswa@example.com',
            'password' => 'salah-password',
        ]);
    }

    $response = $this->post('/login', [
        'email' => 'mahasiswa@example.com',
        'password' => 'salah-password',
    ]);

    $response->assertStatus(429);
});
