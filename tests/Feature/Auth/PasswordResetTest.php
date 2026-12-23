<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('halaman lupa kata sandi dapat diakses', function () {
    $this->get('/forgot-password')->assertStatus(200);
});

test('lupa kata sandi menampilkan pesan yang sama untuk email terdaftar maupun tidak terdaftar', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'terdaftar@example.com',
    ]);

    $registeredResponse = $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'terdaftar@example.com']);

    $registeredResponse->assertRedirect('/forgot-password');
    $registeredResponse->assertSessionHas('status');
    $registeredStatus = session('status');

    $unregisteredResponse = $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'tidakada@example.com']);

    $unregisteredResponse->assertRedirect('/forgot-password');
    $unregisteredResponse->assertSessionHas('status', $registeredStatus);
    $unregisteredResponse->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('lupa kata sandi dibatasi rate limit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/forgot-password', ['email' => 'uji@example.com']);
    }

    $this->post('/forgot-password', ['email' => 'uji@example.com'])
        ->assertStatus(429);
});

test('kata sandi dapat diatur ulang dengan token yang valid', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'reset@example.com',
    ]);

    $this->post('/forgot-password', ['email' => 'reset@example.com']);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ]);

        $response->assertSessionHasNoErrors();

        return true;
    });

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password))->toBeTrue();
});
