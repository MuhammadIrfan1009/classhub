function decodeApplicationServerKey(value) {
    const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64.padEnd(Math.ceil(base64.length / 4) * 4, '=');
    const decoded = atob(padded);

    return Uint8Array.from(decoded, (character) => character.charCodeAt(0));
}

export function initializeWebPush({ navigator, window, document }) {
    const panel = document.getElementById('push-device-settings');
    if (!panel) {
        return;
    }

    const status = document.getElementById('push-device-status');
    const enableButton = document.getElementById('push-device-enable');
    const disableButton = document.getElementById('push-device-disable');
    const testButton = document.getElementById('push-device-test');
    const publicKey = panel.dataset.vapidPublicKey;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const showState = (active) => {
        enableButton.hidden = active;
        disableButton.hidden = !active;
        testButton.hidden = !active;
    };

    const setBusy = (busy) => {
        [enableButton, disableButton, testButton].forEach((button) => {
            button.disabled = busy;
        });
    };

    const request = async (url, method, body = undefined) => {
        const response = await window.fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
            },
            ...(body === undefined ? {} : { body: JSON.stringify(body) }),
        });

        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            throw new Error(result.message || 'Permintaan notifikasi gagal diproses.');
        }

        return response;
    };

    if (!window.isSecureContext
        || !('serviceWorker' in navigator)
        || !('PushManager' in window)
        || !window.Notification) {
        status.textContent = 'Browser atau koneksi ini belum mendukung notifikasi push.';
        return;
    }

    if (!publicKey) {
        status.textContent = 'Web Push belum dikonfigurasi untuk aplikasi ini.';
        return;
    }

    const registerSubscription = async (subscription) => {
        await request(panel.dataset.subscriptionUrl, 'POST', subscription.toJSON());
        showState(true);
        status.textContent = 'Notifikasi aktif di perangkat ini.';
    };

    const initialize = async () => {
        if (window.Notification.permission === 'denied') {
            status.textContent = 'Izin notifikasi ditolak. Ubah izin CLASSHUB melalui pengaturan browser.';
            return;
        }

        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription();

        if (subscription && window.Notification.permission === 'granted') {
            await registerSubscription(subscription);
            return;
        }

        showState(false);
        status.textContent = 'Notifikasi belum aktif di perangkat ini.';
    };

    enableButton.hidden = false;
    enableButton.addEventListener('click', async () => {
        setBusy(true);

        try {
            const permission = await window.Notification.requestPermission();
            if (permission !== 'granted') {
                showState(false);
                status.textContent = 'Izin notifikasi belum diberikan.';
                return;
            }

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: decodeApplicationServerKey(publicKey),
            });

            await registerSubscription(subscription);
        } catch (error) {
            showState(false);
            status.textContent = error.message || 'Notifikasi tidak dapat diaktifkan.';
        } finally {
            setBusy(false);
        }
    });

    disableButton.addEventListener('click', async () => {
        setBusy(true);

        try {
            await request(panel.dataset.currentSubscriptionUrl, 'DELETE');
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();
            if (subscription) {
                await subscription.unsubscribe();
            }

            showState(false);
            status.textContent = 'Notifikasi dimatikan di perangkat ini.';
        } catch (error) {
            status.textContent = error.message || 'Notifikasi tidak dapat dimatikan.';
        } finally {
            setBusy(false);
        }
    });

    testButton.addEventListener('click', async () => {
        setBusy(true);

        try {
            await request(panel.dataset.testNotificationUrl, 'POST');
            status.textContent = 'Notifikasi uji dikirim ke perangkat ini.';
        } catch (error) {
            status.textContent = error.message || 'Notifikasi uji gagal dikirim.';
        } finally {
            setBusy(false);
        }
    });

    initialize().catch((error) => {
        showState(false);
        status.textContent = error.message || 'Status notifikasi perangkat tidak dapat diperiksa.';
    });
}
