<?php

namespace App\Http\Controllers;

use App\Http\Requests\Push\StorePushSubscriptionRequest;
use App\Exceptions\MissingVapidConfiguration;
use App\Exceptions\PushDeliveryFailed;
use App\Exceptions\PushSubscriptionExpired;
use App\Models\PushSubscription;
use App\Services\Notification\WebPushNotificationChannel;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $now = now();
        $data = $request->validated();

        PushSubscription::query()->upsert([[
            'user_id' => $request->user()->getKey(),
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
            'last_used_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['endpoint'], [
            'user_id',
            'public_key',
            'auth_token',
            'user_agent',
            'last_used_at',
            'updated_at',
        ]);

        $subscription = PushSubscription::query()
            ->where('endpoint', $data['endpoint'])
            ->firstOrFail();

        $request->session()->put('push_subscription_id', $subscription->getKey());

        return response()->json(['status' => 'enabled']);
    }

    public function destroyCurrent(Request $request): Response
    {
        $subscriptionId = $request->session()->get('push_subscription_id');
        if (is_int($subscriptionId) || (is_string($subscriptionId) && ctype_digit($subscriptionId))) {
            $request->user()
                ->pushSubscriptions()
                ->whereKey((int) $subscriptionId)
                ->delete();
        }

        $request->session()->forget('push_subscription_id');

        return response()->noContent();
    }

    public function sendTest(Request $request, WebPushNotificationChannel $channel): JsonResponse
    {
        $subscriptionId = $request->session()->get('push_subscription_id');
        if (! is_int($subscriptionId) && (! is_string($subscriptionId) || ! ctype_digit($subscriptionId))) {
            abort(404);
        }

        $subscription = $request->user()
            ->pushSubscriptions()
            ->findOrFail((int) $subscriptionId);

        try {
            $channel->sendTest($subscription);
        } catch (PushSubscriptionExpired) {
            $request->session()->forget('push_subscription_id');

            return response()->json(['message' => 'Langganan perangkat sudah tidak aktif. Aktifkan kembali.'], 410);
        } catch (MissingVapidConfiguration) {
            return response()->json(['message' => 'Web Push belum dikonfigurasi untuk aplikasi ini.'], 503);
        } catch (PushDeliveryFailed) {
            return response()->json(['message' => 'Notifikasi uji gagal terkirim. Coba lagi nanti.'], 503);
        }

        return response()->json(['status' => 'sent']);
    }
}
