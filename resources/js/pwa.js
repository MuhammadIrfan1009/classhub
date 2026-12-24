const dismissedKey = 'classhub-install-help-dismissed';

export function initializePwaSupport({ navigator, window, document }) {
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.error('Service worker CLASSHUB gagal didaftarkan.', error);
        });
    }

    const installHelp = document.getElementById('pwa-install-help');
    if (!installHelp) {
        return;
    }

    const installButton = document.getElementById('pwa-install-button');
    const dismissButton = document.getElementById('pwa-install-dismiss');
    const isInstalled = () => window.matchMedia('(display-mode: standalone)').matches
        || navigator.standalone === true;

    let dismissed = false;
    try {
        dismissed = window.localStorage.getItem(dismissedKey) === 'true';
    } catch (error) {
        console.warn('Status petunjuk pemasangan tidak dapat dibaca.', error);
    }

    if (dismissed || isInstalled()) {
        return;
    }

    installHelp.hidden = false;

    const rememberDismissal = () => {
        try {
            window.localStorage.setItem(dismissedKey, 'true');
        } catch (error) {
            console.warn('Status petunjuk pemasangan tidak dapat disimpan.', error);
        }
    };

    dismissButton.addEventListener('click', () => {
        installHelp.hidden = true;
        rememberDismissal();
    });

    window.addEventListener('appinstalled', () => {
        installHelp.hidden = true;
        rememberDismissal();
    });

    let installPrompt = null;
    window.addEventListener('beforeinstallprompt', (event) => {
        if (isInstalled()) {
            return;
        }

        event.preventDefault();
        installPrompt = event;
        installButton.hidden = false;
    });

    installButton.addEventListener('click', async () => {
        if (!installPrompt) {
            return;
        }

        try {
            installPrompt.prompt();
            const choice = await installPrompt.userChoice;
            if (choice.outcome === 'accepted') {
                installHelp.hidden = true;
                rememberDismissal();
            }
        } catch (error) {
            console.error('Dialog pemasangan CLASSHUB gagal dibuka.', error);
        } finally {
            installPrompt = null;
            installButton.hidden = true;
        }
    });
}
