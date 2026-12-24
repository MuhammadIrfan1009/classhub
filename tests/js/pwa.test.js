import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';
import { inflateSync } from 'node:zlib';
import { initializePwaSupport } from '../../resources/js/pwa.js';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const origin = 'https://classhub.test';

async function readProjectFile(relativePath) {
    return readFile(path.join(root, relativePath));
}

function decodePng(buffer) {
    assert.deepEqual(buffer.subarray(0, 8), Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]));

    let width;
    let height;
    let bitDepth;
    let colorType;
    const imageData = [];

    for (let offset = 8; offset < buffer.length;) {
        const length = buffer.readUInt32BE(offset);
        const type = buffer.toString('ascii', offset + 4, offset + 8);
        const data = buffer.subarray(offset + 8, offset + 8 + length);

        if (type === 'IHDR') {
            width = data.readUInt32BE(0);
            height = data.readUInt32BE(4);
            bitDepth = data[8];
            colorType = data[9];
        } else if (type === 'IDAT') {
            imageData.push(data);
        }

        offset += length + 12;
        if (type === 'IEND') {
            break;
        }
    }

    assert.equal(bitDepth, 8);
    assert.equal(colorType, 6);

    const decoded = inflateSync(Buffer.concat(imageData));
    const rowLength = width * 4;
    const pixels = Buffer.alloc(height * rowLength);
    let inputOffset = 0;

    for (let y = 0; y < height; y++) {
        assert.equal(decoded[inputOffset], 0, 'PNG rows use the unfiltered format');
        inputOffset++;
        decoded.copy(pixels, y * rowLength, inputOffset, inputOffset + rowLength);
        inputOffset += rowLength;
    }

    return { width, height, pixels };
}

function createWorkerHarness({ fetchImplementation = async () => ({
    ok: true,
    type: 'basic',
    clone() {
        return this;
    },
}) } = {}) {
    const handlers = {};
    const cacheStorage = new Map();
    const deletedCaches = [];
    const fetchCalls = [];
    const shownNotifications = [];
    const openedWindows = [];
    let activeClients = [];
    let skipWaitingCalled = false;
    let clientsClaimed = false;

    const keyFor = (request) => new URL(typeof request === 'string' ? request : request.url, origin).href;
    const caches = {
        async open(name) {
            if (!cacheStorage.has(name)) {
                const entries = new Map();
                cacheStorage.set(name, {
                    entries,
                    async add(url) {
                        entries.set(keyFor(url), { cached: url });
                    },
                    async match(request) {
                        return entries.get(keyFor(request));
                    },
                    async put(request, response) {
                        entries.set(keyFor(request), response);
                    },
                    async keys() {
                        return [...entries.keys()];
                    },
                });
            }

            return cacheStorage.get(name);
        },
        async keys() {
            return [...cacheStorage.keys()];
        },
        async delete(name) {
            deletedCaches.push(name);
            return cacheStorage.delete(name);
        },
    };

    const self = {
        location: { origin },
        clients: {
            async claim() {
                clientsClaimed = true;
            },
            async matchAll() {
                return activeClients;
            },
            async openWindow(url) {
                openedWindows.push(url);
            },
        },
        registration: {
            showNotification(title, options) {
                shownNotifications.push({ title, options });
                return Promise.resolve();
            },
        },
        addEventListener(type, callback) {
            handlers[type] = callback;
        },
        skipWaiting() {
            skipWaitingCalled = true;
        },
    };

    const source = readFileSync(path.join(root, 'public/sw.js'));
    vm.runInNewContext(source, {
        self,
        caches,
        fetch: async (request) => {
            fetchCalls.push(request);
            return fetchImplementation(request);
        },
        URL,
        Promise,
    });

    return {
        handlers,
        cacheStorage,
        deletedCaches,
        fetchCalls,
        shownNotifications,
        openedWindows,
        setActiveClients(clients) {
            activeClients = clients;
        },
        get skipWaitingCalled() {
            return skipWaitingCalled;
        },
        get clientsClaimed() {
            return clientsClaimed;
        },
    };
}

function dispatchFetch(handler, url, method = 'GET', mode = 'cors') {
    let responsePromise = null;
    handler({
        request: { url: new URL(url, origin).href, method, mode },
        respondWith(promise) {
            responsePromise = Promise.resolve(promise);
        },
    });

    return responsePromise;
}

function createInstallEnvironment({ installed = false, dismissed = false } = {}) {
    const listeners = {};
    const storage = new Map();
    const buttonListeners = {};
    const elements = {
        'pwa-install-help': { hidden: true },
        'pwa-install-button': {
            hidden: true,
            addEventListener(type, callback) {
                buttonListeners[type] = callback;
            },
        },
        'pwa-install-dismiss': {
            addEventListener(type, callback) {
                buttonListeners[`dismiss-${type}`] = callback;
            },
        },
    };

    if (dismissed) {
        storage.set('classhub-install-help-dismissed', 'true');
    }

    const window = {
        isSecureContext: false,
        localStorage: {
            getItem(key) {
                return storage.get(key) ?? null;
            },
            setItem(key, value) {
                storage.set(key, value);
            },
        },
        matchMedia() {
            return { matches: installed };
        },
        addEventListener(type, callback) {
            listeners[type] = callback;
        },
    };

    return {
        document: { getElementById: (id) => elements[id] ?? null },
        navigator: { standalone: false },
        window,
        elements,
        listeners,
        storage,
        buttonListeners,
    };
}

test('manifest dan semua ikon PWA valid, berdimensi benar, dan apple-touch-icon opak', async () => {
    const manifest = JSON.parse((await readProjectFile('public/manifest.webmanifest')).toString());
    const iconSizes = new Map([
        ['/icons/classhub-192.png', 192],
        ['/icons/classhub-512.png', 512],
        ['/icons/classhub-maskable-512.png', 512],
    ]);

    assert.equal(manifest.name, 'CLASSHUB');
    assert.equal(manifest.start_url, '/kelas');
    assert.equal(manifest.display, 'standalone');
    assert.equal(manifest.theme_color, '#2449c6');
    assert.ok(manifest.icons.some((icon) => icon.purpose === 'maskable'));

    for (const icon of manifest.icons) {
        const decoded = decodePng(await readProjectFile(`public${icon.src}`));
        assert.equal(decoded.width, iconSizes.get(icon.src));
        assert.equal(decoded.height, iconSizes.get(icon.src));
        assert.ok(decoded.pixels.every((_, index) => index % 4 !== 3 || decoded.pixels[index] === 255));
        assert.ok(hasWhiteIconShape(decoded.pixels));

        if (icon.purpose === 'maskable') {
            assert.ok(isInsideMaskableSafeArea(decoded));
        }
    }

    const appleIcon = decodePng(await readProjectFile('public/apple-touch-icon.png'));
    assert.equal(appleIcon.width, 180);
    assert.equal(appleIcon.height, 180);
    assert.ok(appleIcon.pixels.every((_, index) => index % 4 !== 3 || appleIcon.pixels[index] === 255));
    assert.ok(hasWhiteIconShape(appleIcon.pixels));

    const svg = (await readProjectFile('public/icons/classhub.svg')).toString();
    assert.match(svg, /viewBox="0 0 512 512"/);
    assert.match(svg, /fill="#2449c6"/);
});

function hasWhiteIconShape(pixels) {
    for (let index = 0; index < pixels.length; index += 4) {
        if (pixels[index] > 240 && pixels[index + 1] > 240 && pixels[index + 2] > 240) {
            return true;
        }
    }

    return false;
}

function isInsideMaskableSafeArea({ width, height, pixels }) {
    const centerX = width / 2;
    const centerY = height / 2;
    const safeRadiusSquared = (width * 0.4) ** 2;

    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const offset = (y * width + x) * 4;
            if (pixels[offset] > 240 && pixels[offset + 1] > 240 && pixels[offset + 2] > 240) {
                const distanceSquared = (x + 0.5 - centerX) ** 2 + (y + 0.5 - centerY) ** 2;
                if (distanceSquared > safeRadiusSquared) {
                    return false;
                }
            }
        }
    }

    return true;
}

test('service worker hanya menangani GET pada allowlist statis', async () => {
    const worker = createWorkerHarness();
    const installPromise = new Promise((resolve) => worker.handlers.install({ waitUntil: resolve }));
    await installPromise;
    assert.equal(worker.skipWaitingCalled, true);

    const allowed = [
        '/offline.html',
        '/manifest.webmanifest',
        '/apple-touch-icon.png',
        '/icons/classhub-192.png',
        '/build/assets/app.css',
    ];
    for (const path of allowed) {
        const responsePromise = dispatchFetch(worker.handlers.fetch, path);
        assert.ok(responsePromise, `${path} is handled`);
        await responsePromise;
    }

    const denied = [
        '/kelas',
        '/kelas/12',
        '/kelas/12/foto',
        '/kelas/12/dokumen/8/unduh',
        '/login',
        '/logout',
        'https://cdn.example.test/build/assets/app.js',
    ];
    for (const path of denied) {
        assert.equal(dispatchFetch(worker.handlers.fetch, path), null, `${path} is not intercepted`);
    }
    assert.equal(dispatchFetch(worker.handlers.fetch, '/build/assets/app.js', 'POST'), null);
    assert.equal(dispatchFetch(worker.handlers.fetch, '/logout', 'POST'), null);
    assert.equal(worker.fetchCalls.length, allowed.length - 1);

    const cache = worker.cacheStorage.get('classhub-static-v3');
    const cacheUrls = await cache.keys();
    assert.equal(cacheUrls.length, allowed.length);
    assert.ok(cacheUrls.every((url) => {
        const pathname = new URL(url).pathname;

        return pathname === '/offline.html'
            || pathname === '/manifest.webmanifest'
            || pathname === '/apple-touch-icon.png'
            || pathname.startsWith('/icons/')
            || pathname.startsWith('/build/');
    }));
    assert.ok(!cacheUrls.some((url) => new URL(url).pathname.startsWith('/kelas')));
});

test('navigasi GET memakai respons jaringan tanpa menyimpan halaman kelas', async () => {
    const networkResponse = { status: 200, body: 'kelas dari jaringan' };
    const worker = createWorkerHarness({
        fetchImplementation: async () => networkResponse,
    });
    const installPromise = new Promise((resolve) => worker.handlers.install({ waitUntil: resolve }));
    await installPromise;

    const response = await dispatchFetch(worker.handlers.fetch, '/kelas', 'GET', 'navigate');

    assert.equal(response, networkResponse);
    assert.equal(worker.fetchCalls.length, 1);
    const cacheUrls = await worker.cacheStorage.get('classhub-static-v3').keys();
    assert.deepEqual(cacheUrls, [`${origin}/offline.html`]);
    assert.ok(!cacheUrls.some((url) => new URL(url).pathname === '/kelas'));
});

test('navigasi GET mengabaikan salinan halaman kelas yang ada di cache', async () => {
    const networkResponse = { status: 200, body: 'halaman terbaru' };
    const cachedResponse = { status: 200, body: 'halaman lama' };
    const worker = createWorkerHarness({
        fetchImplementation: async () => networkResponse,
    });
    const installPromise = new Promise((resolve) => worker.handlers.install({ waitUntil: resolve }));
    await installPromise;
    const cache = worker.cacheStorage.get('classhub-static-v3');
    await cache.put(`${origin}/kelas`, cachedResponse);

    const response = await dispatchFetch(worker.handlers.fetch, '/kelas', 'GET', 'navigate');

    assert.equal(response, networkResponse);
    assert.equal(worker.fetchCalls.length, 1);
    assert.equal(await cache.match(`${origin}/kelas`), cachedResponse);
});

test('navigasi GET offline memakai halaman offline dari cache', async () => {
    const worker = createWorkerHarness({
        fetchImplementation: async () => {
            throw new TypeError('Failed to fetch');
        },
    });
    const installPromise = new Promise((resolve) => worker.handlers.install({ waitUntil: resolve }));
    await installPromise;

    const response = await dispatchFetch(worker.handlers.fetch, '/kelas', 'GET', 'navigate');

    assert.deepEqual(response, { cached: '/offline.html' });
    const cacheUrls = await worker.cacheStorage.get('classhub-static-v3').keys();
    assert.deepEqual(cacheUrls, [`${origin}/offline.html`]);
    assert.ok(!cacheUrls.some((url) => new URL(url).pathname === '/kelas'));
});

test('navigasi GET meneruskan respons HTTP error dari server', async () => {
    for (const status of [403, 404, 500]) {
        const networkResponse = { status };
        const worker = createWorkerHarness({
            fetchImplementation: async () => networkResponse,
        });
        const installPromise = new Promise((resolve) => worker.handlers.install({ waitUntil: resolve }));
        await installPromise;

        const response = await dispatchFetch(worker.handlers.fetch, '/kelas/12', 'GET', 'navigate');

        assert.equal(response, networkResponse);
        const cacheUrls = await worker.cacheStorage.get('classhub-static-v3').keys();
        assert.deepEqual(cacheUrls, [`${origin}/offline.html`]);
    }
});

test('service worker menghapus cache statis lama dan mempertahankan cache di luar namespace', async () => {
    const worker = createWorkerHarness();
    worker.cacheStorage.set('classhub-static-v2', new Map());
    worker.cacheStorage.set('other-application-cache', new Map());

    let activationPromise;
    worker.handlers.activate({ waitUntil(promise) { activationPromise = promise; } });
    await activationPromise;

    assert.deepEqual(worker.deletedCaches, ['classhub-static-v2']);
    assert.equal(worker.clientsClaimed, true);
    assert.deepEqual([...worker.cacheStorage.keys()], ['other-application-cache']);
});

test('service worker menampilkan push tanpa data pribadi dan klik hanya membuka halaman satu situs', async () => {
    const worker = createWorkerHarness();
    const payload = {
        title: 'Pengingat CLASSHUB',
        body: 'Buka CLASSHUB untuk melihat detail.',
        url: '/kelas/12/tugas/4',
    };
    let pushPromise;
    worker.handlers.push({
        data: { json: () => payload },
        waitUntil(promise) {
            pushPromise = promise;
        },
    });
    await pushPromise;

    assert.deepEqual(JSON.parse(JSON.stringify(worker.shownNotifications)), [{
        title: payload.title,
        options: {
            body: payload.body,
            data: { url: payload.url },
        },
    }]);

    let clickPromise;
    let closed = false;
    worker.handlers.notificationclick({
        notification: {
            data: { url: payload.url },
            close() {
                closed = true;
            },
        },
        waitUntil(promise) {
            clickPromise = promise;
        },
    });
    await clickPromise;

    assert.equal(closed, true);
    assert.deepEqual(worker.openedWindows, [`${origin}${payload.url}`]);

    worker.handlers.notificationclick({
        notification: {
            data: { url: 'https://outside.example/path' },
            close() {},
        },
        waitUntil() {
            assert.fail('Cross-origin click must not open a window.');
        },
    });
    assert.deepEqual(worker.openedWindows, [`${origin}${payload.url}`]);
});

test('halaman offline tidak menyertakan data pengguna atau token CSRF', async () => {
    const offline = (await readProjectFile('public/offline.html')).toString();

    assert.doesNotMatch(offline, /csrf-token|csrf_token|email|class_id/i);
    assert.match(offline, /Tidak ada koneksi/);
});

test('petunjuk pemasangan dapat ditutup dan tidak muncul lagi atau saat aplikasi sudah terpasang', async () => {
    const environment = createInstallEnvironment();
    initializePwaSupport(environment);
    assert.equal(environment.elements['pwa-install-help'].hidden, false);

    environment.buttonListeners['dismiss-click']();
    assert.equal(environment.elements['pwa-install-help'].hidden, true);
    assert.equal(environment.storage.get('classhub-install-help-dismissed'), 'true');

    const dismissedEnvironment = createInstallEnvironment({ dismissed: true });
    initializePwaSupport(dismissedEnvironment);
    assert.equal(dismissedEnvironment.elements['pwa-install-help'].hidden, true);

    const installedEnvironment = createInstallEnvironment({ installed: true });
    initializePwaSupport(installedEnvironment);
    assert.equal(installedEnvironment.elements['pwa-install-help'].hidden, true);

    const iosInstalledEnvironment = createInstallEnvironment();
    iosInstalledEnvironment.navigator.standalone = true;
    initializePwaSupport(iosInstalledEnvironment);
    assert.equal(iosInstalledEnvironment.elements['pwa-install-help'].hidden, true);
});

test('petunjuk pemasangan memakai prompt browser dan ditutup saat aplikasi dipasang', async () => {
    const environment = createInstallEnvironment();
    initializePwaSupport(environment);

    let promptCalled = false;
    let defaultPrevented = false;
    environment.listeners.beforeinstallprompt({
        preventDefault() {
            defaultPrevented = true;
        },
        prompt() {
            promptCalled = true;
        },
        userChoice: Promise.resolve({ outcome: 'accepted' }),
    });

    assert.equal(defaultPrevented, true);
    assert.equal(environment.elements['pwa-install-button'].hidden, false);
    await environment.buttonListeners.click();
    assert.equal(promptCalled, true);
    assert.equal(environment.elements['pwa-install-help'].hidden, true);

    const appInstalledEnvironment = createInstallEnvironment();
    initializePwaSupport(appInstalledEnvironment);
    appInstalledEnvironment.listeners.appinstalled();
    assert.equal(appInstalledEnvironment.elements['pwa-install-help'].hidden, true);
});
