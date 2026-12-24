<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannelDriver;
use App\Contracts\WebPushTransport;
use App\Enums\NotificationDeliveryStatus;
use App\Exceptions\NoPushSubscriptions;
use App\Exceptions\PushDeliveryFailed;
use App\Exceptions\PushSubscriptionExpired;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Models\PushSubscription;
use Illuminate\Support\Str;

class WebPushNotificationChannel implements NotificationChannelDriver
{
    public function __construct(private WebPushTransport $transport) {}

    public function send(Notification $notification): string
    {
        $subscriptions = PushSubscription::query()
            ->where('user_id', $notification->user_id)
            ->get();

        if ($subscriptions->isEmpty()) {
            throw new NoPushSubscriptions;
        }

        $hasSentDelivery = false;
        $failedDeliveries = false;

        foreach ($subscriptions as $subscription) {
            $endpointHash = hash('sha256', $subscription->endpoint);
            $delivery = NotificationDelivery::query()->firstOrNew([
                'notification_id' => $notification->getKey(),
                'endpoint_hash' => $endpointHash,
            ]);

            if ($delivery->status === NotificationDeliveryStatus::Sent
                || $delivery->status === NotificationDeliveryStatus::Expired) {
                $hasSentDelivery = $hasSentDelivery || $delivery->status === NotificationDeliveryStatus::Sent;

                continue;
            }

            if (! $delivery->exists) {
                $delivery->forceFill([
                    'class_id' => $notification->class_id,
                    'status' => NotificationDeliveryStatus::Pending,
                    'attempts' => 0,
                ]);
            }

            $delivery->forceFill([
                'status' => NotificationDeliveryStatus::Pending,
                'attempts' => $delivery->attempts + 1,
            ])->save();

            $payload = json_encode($this->payloadFor($notification), JSON_THROW_ON_ERROR);
            $result = $this->transport->send($subscription, $payload);

            if ($result->expired) {
                $delivery->forceFill([
                    'status' => NotificationDeliveryStatus::Expired,
                    'provider_code' => (string) $result->statusCode,
                ])->save();

                PushSubscription::query()
                    ->whereKey($subscription->getKey())
                    ->where('user_id', $notification->user_id)
                    ->delete();

                continue;
            }

            if (! $result->success) {
                $delivery->forceFill([
                    'status' => NotificationDeliveryStatus::Failed,
                    'provider_code' => (string) $result->statusCode,
                ])->save();
                $failedDeliveries = true;

                continue;
            }

            $delivery->forceFill([
                'status' => NotificationDeliveryStatus::Sent,
                'provider_code' => (string) $result->statusCode,
                'sent_at' => now(),
            ])->save();

            PushSubscription::query()
                ->whereKey($subscription->getKey())
                ->where('user_id', $notification->user_id)
                ->update(['last_used_at' => now(), 'updated_at' => now()]);

            $hasSentDelivery = true;
        }

        if ($failedDeliveries) {
            throw new PushDeliveryFailed;
        }

        if (! $hasSentDelivery) {
            throw new NoPushSubscriptions;
        }

        return 'webpush-'.Str::uuid()->toString();
    }

    public function sendTest(PushSubscription $subscription): void
    {
        $payload = json_encode([
            'title' => 'CLASSHUB',
            'body' => 'Notifikasi uji berhasil diterima perangkat ini.',
            'url' => '/pengaturan-saya',
        ], JSON_THROW_ON_ERROR);

        $result = $this->transport->send($subscription, $payload);

        if ($result->expired) {
            PushSubscription::query()
                ->whereKey($subscription->getKey())
                ->where('user_id', $subscription->user_id)
                ->delete();

            throw new PushSubscriptionExpired;
        }

        if (! $result->success) {
            throw new PushDeliveryFailed;
        }

        $subscription->forceFill(['last_used_at' => now()])->save();
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    private function payloadFor(Notification $notification): array
    {
        $title = match ($notification->type->value) {
            'reminder' => 'Pengingat CLASSHUB',
            'task_created' => 'Tugas baru di CLASSHUB',
            'task_deadline_changed' => 'Tenggat tugas berubah di CLASSHUB',
            'announcement_published' => 'Pengumuman baru di CLASSHUB',
            default => 'Notifikasi CLASSHUB',
        };

        $route = match ($notification->source_type) {
            'task' => route('classes.tasks.show', [
                'class' => $notification->class_id,
                'task' => $notification->source_id,
            ], false),
            'announcement' => route('classes.announcements.show', [
                'class' => $notification->class_id,
                'announcement' => $notification->source_id,
            ], false),
            'event' => route('classes.events.show', [
                'class' => $notification->class_id,
                'eventId' => $notification->source_id,
            ], false),
            default => '/pengaturan-saya',
        };

        return [
            'title' => $title,
            'body' => 'Buka CLASSHUB untuk melihat detail.',
            'url' => $route,
        ];
    }
}
