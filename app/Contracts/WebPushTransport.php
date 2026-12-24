<?php

namespace App\Contracts;

use App\Models\PushSubscription;

interface WebPushTransport
{
    public function send(PushSubscription $subscription, string $payload): WebPushResult;
}
