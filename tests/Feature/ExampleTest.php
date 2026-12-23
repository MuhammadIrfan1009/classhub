<?php

test('halaman awal dapat diakses dengan status 200', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('CLASSHUB');
});

test('konfigurasi timezone aplikasi dan classhub sesuai standar', function () {
    expect(config('app.timezone'))->toBe('UTC');
    expect(config('classhub.timezone'))->toBe('Asia/Jakarta');
    expect(config('database.default'))->toBe('pgsql');
    expect(config('database.connections.pgsql.database'))->toEndWith('_test');
});
