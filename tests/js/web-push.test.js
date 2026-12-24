import assert from 'node:assert/strict';
import test from 'node:test';
import { initializeWebPush } from '../../resources/js/web-push.js';

function createEnvironment({ permission = 'default', subscription = null } = {}) {
    const listeners = {};
    const requests = [];
    const status = { textContent: '' };
    const buttons = Object.fromEntries(['enable', 'disable', 'test'].map((name) => [name, {
        hidden: true,
        disabled: false,
        addEventListener(type, callback) {
            listeners[`${name}-${type}`] = callback;
        },
    }]));
    const panel = {
        dataset: {
            vapidPublicKey: 'AQID',
            subscriptionUrl: '/push-subscriptions',
            currentSubscriptionUrl: '/push-subscriptions/current',
            testNotificationUrl: '/push-subscriptions/test',
        },
    };
    const currentSubscription = subscription ?? {
        toJSON() {
            return {
                endpoint: 'https://fcm.googleapis.com/fcm/send/example',
                keys: { p256dh: 'public-key', auth: 'auth-token' },
            };
        },
        async unsubscribe() {
            requests.push({ type: 'unsubscribe' });
            return true;
        },
    };
    let storedSubscription = subscription;
    const registration = {
        pushManager: {
            async getSubscription() {
                return storedSubscription;
            },
            async subscribe(options) {
                requests.push({ type: 'subscribe', options });
                storedSubscription = currentSubscription;

                return currentSubscription;
            },
        },
    };
    const window = {
        isSecureContext: true,
        PushManager: {},
        Notification: {
            permission,
            async requestPermission() {
                requests.push({ type: 'permission' });

                return 'granted';
            },
        },
        async fetch(url, options) {
            requests.push({ type: 'fetch', url, options });

            return {
                ok: true,
                async json() {
                    return { status: 'ok' };
                },
            };
        },
    };
    const navigator = {
        serviceWorker: {
            ready: Promise.resolve(registration),
        },
    };
    const document = {
        getElementById(id) {
            return {
                'push-device-settings': panel,
                'push-device-status': status,
                'push-device-enable': buttons.enable,
                'push-device-disable': buttons.disable,
                'push-device-test': buttons.test,
            }[id] ?? null;
        },
        querySelector() {
            return { content: 'csrf-token' };
        },
    };

    return { buttons, document, listeners, navigator, requests, status, window };
}

test('browser permission is requested only after the enable button is pressed', async () => {
    const environment = createEnvironment();
    initializeWebPush(environment);
    await new Promise((resolve) => setImmediate(resolve));

    assert.equal(environment.requests.some((request) => request.type === 'permission'), false);
    assert.equal(environment.buttons.enable.hidden, false);

    await environment.listeners['enable-click']();

    assert.equal(environment.requests.filter((request) => request.type === 'permission').length, 1);
    assert.equal(environment.requests.find((request) => request.type === 'subscribe').options.userVisibleOnly, true);
    assert.equal(environment.buttons.disable.hidden, false);
    assert.equal(environment.buttons.test.hidden, false);

    const subscriptionRequest = environment.requests.find((request) => request.type === 'fetch');
    assert.equal(subscriptionRequest.url, '/push-subscriptions');
    assert.equal(subscriptionRequest.options.headers['X-CSRF-TOKEN'], 'csrf-token');

    await environment.listeners['test-click']();
    assert.equal(environment.requests.at(-1).url, '/push-subscriptions/test');

    await environment.listeners['disable-click']();
    assert.equal(environment.requests.some((request) => request.type === 'unsubscribe'), true);
    assert.equal(environment.buttons.enable.hidden, false);
});

test('an existing device subscription is synchronized without requesting permission again', async () => {
    const subscription = {
        toJSON() {
            return {
                endpoint: 'https://fcm.googleapis.com/fcm/send/existing',
                keys: { p256dh: 'public-key', auth: 'auth-token' },
            };
        },
    };
    const environment = createEnvironment({ permission: 'granted', subscription });
    initializeWebPush(environment);
    await new Promise((resolve) => setImmediate(resolve));

    assert.equal(environment.requests.some((request) => request.type === 'permission'), false);
    assert.equal(environment.requests.some((request) => request.type === 'fetch'), true);
    assert.equal(environment.buttons.test.hidden, false);
    assert.equal(environment.status.textContent, 'Notifikasi aktif di perangkat ini.');
});
