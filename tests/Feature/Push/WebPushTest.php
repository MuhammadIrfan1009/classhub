<?php

use App\Actions\Classroom\CreateClassroom;
use App\Contracts\WebPushResult;
use App\Contracts\WebPushTransport;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Exceptions\NoPushSubscriptions;
use App\Exceptions\PushDeliveryFailed;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Notification\NotificationPreferenceService;
use App\Services\Notification\WebPushNotificationChannel;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->classroom = app(CreateClassroom::class)->execute($this->user, [
        'name' => 'Kelas Push',
        'institution' => 'Universitas Contoh',
        'faculty' => 'Fakultas Teknik',
        'study_program' => 'Informatika',
        'cohort_year' => 2026,
    ]);
    $this->membership = $this->user->activeMembershipFor($this->classroom);
});

test('pengaturan profil menampilkan kontrol perangkat dan preferensi kelas aktif', function () {
    $this->actingAs($this->user)
        ->get('/pengaturan-saya')
        ->assertOk()
        ->assertSeeText('Notifikasi di perangkat ini')
        ->assertSeeText('Preferensi notifikasi per kelas')
        ->assertSeeText('Kelas Push')
        ->assertSee('id="push-device-enable"', false)
        ->assertSee('name="push_enabled"', false)
        ->assertSee('name="notify_tasks"', false)
        ->assertSee('name="notify_announcements"', false)
        ->assertSee('name="notify_events"', false)
        ->assertSee('name="reminders_enabled"', false);
});

function makePushNotification(
    User $user,
    Classroom $classroom,
    NotificationType $type = NotificationType::TaskCreated,
    string $sourceType = 'task',
): Notification {
    $notification = new Notification;
    $notification->forceFill([
        'class_id' => $classroom->getKey(),
        'user_id' => $user->getKey(),
        'channel' => NotificationChannel::WebPush,
        'type' => $type,
        'source_type' => $sourceType,
        'source_id' => 1,
        'idempotency_key' => Str::uuid()->toString(),
        'payload' => ['title' => 'private-title@example.com', 'reference_timestamp' => now()->addDay()->getTimestamp()],
        'scheduled_at' => now(),
        'status' => NotificationStatus::Pending,
        'attempts' => 0,
    ])->save();

    return $notification;
}

final class RecordingWebPushTransport implements WebPushTransport
{
    /**
     * @param  array<int, WebPushResult>  $results
     */
    public function __construct(public array $results) {}

    /**
     * @var array<int, array{endpoint: string, payload: array<string, mixed>}>
     */
    public array $calls = [];

    public function send(PushSubscription $subscription, string $payload): WebPushResult
    {
        $this->calls[] = [
            'endpoint' => $subscription->endpoint,
            'payload' => json_decode($payload, true, flags: JSON_THROW_ON_ERROR),
        ];

        return array_shift($this->results) ?? new WebPushResult(false, false, 503);
    }
}

test('endpoint push dibatasi ke HTTPS layanan yang dikenal dan langganan terdaftar pada pemilik saat ini', function () {
    $endpoint = 'https://fcm.googleapis.com/fcm/send/subscription-token';
    $keys = ['p256dh' => 'public-key', 'auth' => 'auth-token'];

    $this->actingAs($this->user)
        ->postJson('/push-subscriptions', ['endpoint' => $endpoint, 'keys' => $keys])
        ->assertOk();

    $subscription = PushSubscription::query()->where('endpoint', $endpoint)->firstOrFail();
    expect($subscription->user_id)->toBe($this->user->getKey());

    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)
        ->postJson('/push-subscriptions', ['endpoint' => $endpoint, 'keys' => $keys])
        ->assertOk();

    expect(PushSubscription::query()->where('endpoint', $endpoint)->value('user_id'))->toBe($otherUser->getKey());
    expect($this->user->pushSubscriptions()->where('endpoint', $endpoint)->exists())->toBeFalse();
});

test('endpoint invalid dan langganan perangkat lain tidak bisa dihapus lewat sesi pengguna lain', function () {
    $invalidEndpoints = [
        'http://fcm.googleapis.com/fcm/send/token',
        'https://fcm.googleapis.com.attacker.test/fcm/send/token',
        'https://attacker.test/push/token',
        'https://fcm.googleapis.com:444/fcm/send/token',
        'https://fcm.googleapis.com',
    ];

    foreach ($invalidEndpoints as $endpoint) {
        $this->actingAs($this->user)
            ->postJson('/push-subscriptions', [
                'endpoint' => $endpoint,
                'keys' => ['p256dh' => 'public-key', 'auth' => 'auth-token'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('endpoint');
    }

    $otherUser = User::factory()->create();
    $otherSubscription = $otherUser->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/other-device',
        'public_key' => 'public-key',
        'auth_token' => 'auth-token',
    ]);

    $this->actingAs($this->user)
        ->withSession(['push_subscription_id' => $otherSubscription->getKey()])
        ->deleteJson('/push-subscriptions/current')
        ->assertNoContent();

    expect(PushSubscription::query()->whereKey($otherSubscription->getKey())->exists())->toBeTrue();
});

test('logout menghapus langganan perangkat yang terkait dengan sesi tersebut', function () {
    $subscription = $this->user->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/logout-device',
        'public_key' => 'public-key',
        'auth_token' => 'auth-token',
    ]);

    $this->actingAs($this->user)
        ->withSession(['push_subscription_id' => $subscription->getKey()])
        ->post('/logout');

    expect(PushSubscription::query()->whereKey($subscription->getKey())->exists())->toBeFalse();
});

test('notifikasi uji hanya dikirim ke langganan perangkat milik sesi sendiri', function () {
    $current = $this->user->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/current-device',
        'public_key' => 'public-key',
        'auth_token' => 'auth-token',
    ]);
    $otherUser = User::factory()->create();
    $other = $otherUser->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/other-device',
        'public_key' => 'other-public-key',
        'auth_token' => 'other-auth-token',
    ]);
    $transport = new RecordingWebPushTransport([new WebPushResult(true, false, 201)]);
    $this->app->instance(WebPushTransport::class, $transport);

    $this->actingAs($this->user)
        ->withSession(['push_subscription_id' => $other->getKey()])
        ->postJson('/push-subscriptions/test')
        ->assertNotFound();

    $this->actingAs($this->user)
        ->withSession(['push_subscription_id' => $current->getKey()])
        ->postJson('/push-subscriptions/test')
        ->assertOk()
        ->assertJson(['status' => 'sent']);

    expect($transport->calls)->toHaveCount(1)
        ->and($transport->calls[0]['endpoint'])->toBe($current->endpoint)
        ->and($transport->calls[0]['payload']['url'])->toBe('/pengaturan-saya');
});

test('mematikan preferensi kelas membatalkan notifikasi pending yang terkait', function () {
    $taskCreated = makePushNotification($this->user, $this->classroom, NotificationType::TaskCreated);
    $taskReminder = makePushNotification($this->user, $this->classroom, NotificationType::Reminder, 'task');
    $eventReminder = makePushNotification($this->user, $this->classroom, NotificationType::Reminder, 'event');
    $announcement = makePushNotification($this->user, $this->classroom, NotificationType::AnnouncementPublished, 'announcement');

    $this->actingAs($this->user)
        ->patch("/pengaturan-saya/notifikasi/{$this->membership->getKey()}", [
            'push_enabled' => '1',
            'notify_tasks' => '0',
            'notify_announcements' => '1',
            'notify_events' => '1',
            'reminders_enabled' => '1',
        ])
        ->assertRedirect('/pengaturan-saya');

    expect($taskCreated->fresh()->status)->toBe(NotificationStatus::Cancelled)
        ->and($taskReminder->fresh()->status)->toBe(NotificationStatus::Cancelled)
        ->and($eventReminder->fresh()->status)->toBe(NotificationStatus::Pending)
        ->and($announcement->fresh()->status)->toBe(NotificationStatus::Pending);
    expect($this->membership->notificationSetting()->firstOrFail()->class_id)->toBe($this->classroom->getKey());
});

test('filter acara dan pengingat bekerja sebagai dua syarat terpisah', function () {
    $taskNotice = makePushNotification($this->user, $this->classroom, NotificationType::TaskCreated);
    $taskReminder = makePushNotification($this->user, $this->classroom, NotificationType::Reminder, 'task');
    $eventReminder = makePushNotification($this->user, $this->classroom, NotificationType::Reminder, 'event');
    $preferences = app(NotificationPreferenceService::class);

    expect($preferences->isEnabled($taskNotice))->toBeTrue()
        ->and($preferences->isEnabled($taskReminder))->toBeTrue()
        ->and($preferences->isEnabled($eventReminder))->toBeTrue();

    $settings = new NotificationSetting;
    $settings->forceFill([
        'class_id' => $this->classroom->getKey(),
        'class_member_id' => $this->membership->getKey(),
        'push_enabled' => true,
        'notify_tasks' => false,
        'notify_announcements' => true,
        'notify_events' => true,
        'reminders_enabled' => true,
    ])->save();

    expect($preferences->isEnabled($taskNotice))->toBeFalse()
        ->and($preferences->isEnabled($taskReminder))->toBeFalse()
        ->and($preferences->isEnabled($eventReminder))->toBeTrue();

    $settings->forceFill(['notify_tasks' => true, 'notify_events' => false])->save();
    expect($preferences->isEnabled($taskReminder))->toBeTrue()
        ->and($preferences->isEnabled($eventReminder))->toBeFalse();

    $settings->forceFill(['notify_events' => true, 'reminders_enabled' => false])->save();
    expect($preferences->isEnabled($taskNotice))->toBeTrue()
        ->and($preferences->isEnabled($taskReminder))->toBeFalse()
        ->and($preferences->isEnabled($eventReminder))->toBeFalse();
});

test('retry mengirim ulang hanya ke perangkat yang belum berhasil dan payload tidak memuat data pribadi', function () {
    $first = $this->user->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/device-one',
        'public_key' => 'public-key-one',
        'auth_token' => 'auth-token-one',
    ]);
    $second = $this->user->pushSubscriptions()->create([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/device-two',
        'public_key' => 'public-key-two',
        'auth_token' => 'auth-token-two',
    ]);
    $notification = makePushNotification($this->user, $this->classroom);
    $transport = new RecordingWebPushTransport([
        new WebPushResult(true, false, 201),
        new WebPushResult(false, false, 503),
        new WebPushResult(true, false, 201),
    ]);
    $this->app->instance(WebPushTransport::class, $transport);
    $channel = app(WebPushNotificationChannel::class);

    try {
        $channel->send($notification);
    } catch (PushDeliveryFailed) {
    }

    $channel->send($notification);

    expect($transport->calls)->toHaveCount(3)
        ->and($transport->calls[0]['endpoint'])->toBe($first->endpoint)
        ->and($transport->calls[1]['endpoint'])->toBe($second->endpoint)
        ->and($transport->calls[2]['endpoint'])->toBe($second->endpoint);
    expect(NotificationDelivery::query()
        ->where('notification_id', $notification->getKey())
        ->where('status', NotificationDeliveryStatus::Sent->value)
        ->count())->toBe(2);

    $serializedPayload = json_encode($transport->calls[0]['payload']);
    expect($serializedPayload)->not->toContain('private-title@example.com')
        ->not->toContain($this->user->email)
        ->and($transport->calls[0]['payload']['url'])->toStartWith('/kelas/');
});

test('respons push 404 atau 410 menghapus langganan dan menandai receipt expired', function () {
    foreach ([404, 410] as $statusCode) {
        $subscription = $this->user->pushSubscriptions()->create([
            'endpoint' => "https://fcm.googleapis.com/fcm/send/expired-device-{$statusCode}",
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
        ]);
        $notification = makePushNotification($this->user, $this->classroom);
        $this->app->instance(WebPushTransport::class, new RecordingWebPushTransport([
            new WebPushResult(false, true, $statusCode),
        ]));

        try {
            app(WebPushNotificationChannel::class)->send($notification);
        } catch (NoPushSubscriptions) {
        }

        expect(PushSubscription::query()->whereKey($subscription->getKey())->exists())->toBeFalse();
        expect(NotificationDelivery::query()
            ->where('notification_id', $notification->getKey())
            ->value('status'))->toBe(NotificationDeliveryStatus::Expired);
    }
});

test('.env.example tidak menyertakan VAPID key', function () {
    $environment = file_get_contents(base_path('.env.example'));

    expect($environment)->toContain('WEB_PUSH_VAPID_PUBLIC_KEY=')
        ->toContain('WEB_PUSH_VAPID_PRIVATE_KEY=')
        ->not->toMatch('/^WEB_PUSH_VAPID_(?:PUBLIC|PRIVATE)_KEY=.+$/m');
});
