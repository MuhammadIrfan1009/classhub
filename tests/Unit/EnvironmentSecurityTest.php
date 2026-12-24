<?php

test('DB_PASSWORD pada .env.example harus kosong agar tidak ada secret di repository', function () {
    $contents = file_get_contents(dirname(__DIR__, 2).'/.env.example');
    expect($contents)->not->toBeFalse();

    preg_match('/^DB_PASSWORD=(.*)$/m', (string) $contents, $matches);

    expect($matches)->toHaveKey(1);
    expect(trim($matches[1]))->toBe('');
});
