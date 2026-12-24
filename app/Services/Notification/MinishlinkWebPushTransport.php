<?php

namespace App\Services\Notification;

use App\Contracts\WebPushResult;
use App\Contracts\WebPushTransport;
use App\Exceptions\MissingVapidConfiguration;
use App\Models\PushSubscription;
use App\Rules\KnownPushServiceEndpoint;
use GuzzleHttp\Client as GuzzleClient;
use Http\Adapter\Guzzle7\Client as Guzzle7Adapter;
use Http\Discovery\Psr17FactoryDiscovery;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class MinishlinkWebPushTransport implements WebPushTransport
{
    public function send(PushSubscription $subscription, string $payload): WebPushResult
    {
        if (! KnownPushServiceEndpoint::accepts($subscription->endpoint)) {
            throw new \InvalidArgumentException('Endpoint push tidak didukung.');
        }

        $vapid = config('classhub.web_push');
        if (! is_array($vapid)
            || blank($vapid['subject'] ?? null)
            || blank($vapid['public_key'] ?? null)
            || blank($vapid['private_key'] ?? null)) {
            throw new MissingVapidConfiguration;
        }

        $httpClient = new Guzzle7Adapter(new GuzzleClient([
            'allow_redirects' => false,
            'connect_timeout' => 5,
            'timeout' => 15,
            'verify' => true,
        ]));
        $requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $streamFactory = Psr17FactoryDiscovery::findStreamFactory();

        $webPush = new WebPush(
            auth: [
                'VAPID' => [
                    'subject' => $vapid['subject'],
                    'publicKey' => $vapid['public_key'],
                    'privateKey' => $vapid['private_key'],
                ],
            ],
            defaultOptions: ['TTL' => 60],
            client: $httpClient,
            requestFactory: $requestFactory,
            streamFactory: $streamFactory,
        );

        $report = $webPush->sendOneNotification(
            Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => 'aes128gcm',
            ]),
            $payload,
        );

        return new WebPushResult(
            success: $report->isSuccess(),
            expired: $report->isSubscriptionExpired(),
            statusCode: $report->getResponse()?->getStatusCode() ?? 0,
        );
    }
}
