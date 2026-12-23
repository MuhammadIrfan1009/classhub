<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('pengguna yang belum verifikasi email ditolak masuk area kelas dan pengaturan', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/kelas')
        ->assertRedirect('/email/verify');

    $this->actingAs($user)
        ->get('/pengaturan-saya')
        ->assertRedirect('/email/verify');
});

test('halaman pemberitahuan verifikasi email dapat diakses', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/email/verify')
        ->assertStatus(200);
});

test('email dapat diverifikasi melalui tautan bertanda tangan yang valid', function () {
    Event::fake();

    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect('/kelas?verified=1');
});

test('kirim ulang verifikasi email berhasil dan dibatasi rate limit', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post('/email/verification-notification')
        ->assertRedirect();

    Notification::assertSentTo($user, VerifyEmail::class);

    for ($i = 0; $i < 4; $i++) {
        $this->actingAs($user)->post('/email/verification-notification');
    }

    $this->actingAs($user)
        ->post('/email/verification-notification')
        ->assertStatus(429);
});
