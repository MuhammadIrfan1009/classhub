<?php

test('login layout exposes PWA metadata without changing its CSRF form', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('<meta name="csrf-token"', false)
        ->assertSee('manifest.webmanifest')
        ->assertSee('apple-touch-icon.png')
        ->assertSee('pwa-install-help')
        ->assertSee('name="_token"', false);
});

test('manifest start URL keeps the existing guest login redirect', function () {
    $this->get('/kelas')->assertRedirect('/login');
});
