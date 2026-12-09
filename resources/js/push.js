const pushSupported = () =>
    'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

const urlBase64ToUint8Array = (base64String) => {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    const output = new Uint8Array(raw.length);

    for (let i = 0; i < raw.length; i++) {
        output[i] = raw.charCodeAt(i);
    }

    return output;
};

const setPushStatus = (root, message) => {
    const status = root.querySelector('[data-push-status]');

    if (status) {
        status.textContent = message;
    }
};

const setPushButtons = (root, subscribed) => {
    root.querySelector('[data-push-enable]')?.classList.toggle('hidden', subscribed);
    root.querySelector('[data-push-disable]')?.classList.toggle('hidden', !subscribed);
};

const refreshPushStatus = async () => {
    const root = document.querySelector('[data-push-settings]');

    if (!root) {
        return;
    }

    if (!pushSupported()) {
        setPushStatus(root, 'Push notifications are not supported in this browser.');
        setPushButtons(root, false);
        root.querySelector('[data-push-enable]')?.setAttribute('disabled', 'disabled');

        return;
    }

    if (!root.dataset.publicKey) {
        setPushStatus(root, 'Push notifications are not configured on this server yet.');
        setPushButtons(root, false);
        root.querySelector('[data-push-enable]')?.setAttribute('disabled', 'disabled');

        return;
    }

    if (Notification.permission === 'denied') {
        setPushStatus(root, 'Notifications are blocked in your browser settings.');
        setPushButtons(root, false);

        return;
    }

    try {
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription();

        if (subscription) {
            setPushStatus(root, 'Notifications are on for this device.');
            setPushButtons(root, true);
        } else {
            setPushStatus(root, 'Notifications are off for this device.');
            setPushButtons(root, false);
        }
    } catch {
        setPushStatus(root, 'Notifications are off for this device.');
        setPushButtons(root, false);
    }
};

const enablePush = async (root) => {
    if (!pushSupported()) {
        setPushStatus(root, 'Push notifications are not supported in this browser.');

        return;
    }

    if (!root.dataset.publicKey) {
        setPushStatus(root, 'Push notifications are not configured on this server yet.');

        return;
    }

    setPushStatus(root, 'Asking your browser…');

    try {
        const permission = await Notification.requestPermission();

        if (permission !== 'granted') {
            setPushStatus(root, 'Notifications were not allowed. You can change this in your browser settings.');

            return;
        }

        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(root.dataset.publicKey),
        });

        const payload = subscription.toJSON();
        const response = await fetch(root.dataset.subscribeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({
                endpoint: subscription.endpoint,
                key: payload.keys?.p256dh ?? '',
                token: payload.keys?.auth ?? '',
                content_encoding: payload.contentEncoding ?? 'aes128gcm',
            }),
        });

        if (!response.ok) {
            throw new Error('Could not save the subscription.');
        }

        setPushStatus(root, 'Notifications are on for this device.');
        setPushButtons(root, true);

        window.dispatchEvent(new CustomEvent('toast', {
            detail: { type: 'success', message: 'Push notifications enabled.' },
        }));
    } catch {
        setPushStatus(root, 'Could not enable notifications. Try again from Settings.');
        setPushButtons(root, false);
    }
};

const disablePush = async (root) => {
    try {
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription();

        if (subscription) {
            await fetch(root.dataset.unsubscribeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ endpoint: subscription.endpoint }),
            });

            await subscription.unsubscribe();
        }

        setPushStatus(root, 'Notifications are off for this device.');
        setPushButtons(root, false);
    } catch {
        setPushStatus(root, 'Could not turn off notifications. Try again.');
    }
};

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;

    if (!target) {
        return;
    }

    const enable = target.closest('[data-push-enable]');
    const disable = target.closest('[data-push-disable]');
    const root = target.closest('[data-push-settings]');

    if (!root) {
        return;
    }

    if (enable) {
        event.preventDefault();
        enablePush(root);
    }

    if (disable) {
        event.preventDefault();
        disablePush(root);
    }
});

document.addEventListener('DOMContentLoaded', refreshPushStatus);
document.addEventListener('livewire:navigated', refreshPushStatus);

window.PraxmindPush = {
    enable: enablePush,
    disable: disablePush,
    refresh: refreshPushStatus,
};

const maybeShowPushNudge = (event) => {
    const message = String(event.detail?.message ?? '');

    if (! /step done|comment posted|reply posted/i.test(message)) {
        return;
    }

    if (localStorage.getItem('praxmind-push-nudge') === '1') {
        return;
    }

    if (!pushSupported() || Notification.permission !== 'default') {
        return;
    }

    document.querySelector('[data-push-nudge]')?.classList.remove('hidden');
};

window.addEventListener('toast', maybeShowPushNudge);
window.addEventListener('toast-shown', maybeShowPushNudge);

let deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    document.querySelector('[data-install-prompt]')?.classList.remove('hidden');
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    document.querySelector('[data-install-prompt]')?.classList.add('hidden');
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;

    if (!target) {
        return;
    }

    if (target.closest('[data-install-button]') && deferredInstallPrompt) {
        deferredInstallPrompt.prompt();
        deferredInstallPrompt = null;
        document.querySelector('[data-install-prompt]')?.classList.add('hidden');
    }
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;

    if (!target) {
        return;
    }

    const nudge = target.closest('[data-push-nudge]');

    if (!nudge) {
        return;
    }

    if (target.closest('[data-push-nudge-dismiss]')) {
        localStorage.setItem('praxmind-push-nudge', '1');
        nudge.classList.add('hidden');
    }

    if (target.closest('[data-push-nudge-enable]')) {
        localStorage.setItem('praxmind-push-nudge', '1');
        nudge.classList.add('hidden');
        window.PraxmindPush.enable(nudge);
    }
});

if (document.readyState !== 'loading') {
    refreshPushStatus();
}
