<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Logout;

class RemovePushSubscriptionOnLogout
{
    public function handle(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $request = request();
        $subscriptionId = $request->session()->get('push_subscription_id');

        if (is_int($subscriptionId) || (is_string($subscriptionId) && ctype_digit($subscriptionId))) {
            $event->user->pushSubscriptions()
                ->whereKey((int) $subscriptionId)
                ->delete();
        }

        $request->session()->forget('push_subscription_id');
    }
}
