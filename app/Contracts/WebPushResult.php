<?php

namespace App\Contracts;

final readonly class WebPushResult
{
    public function __construct(
        public bool $success,
        public bool $expired,
        public int $statusCode,
    ) {}
}
