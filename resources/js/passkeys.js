import {
    Passkeys,
    NotSupportedError,
    PasskeyExistsError,
    ServerError,
    UnexpectedResponseError,
    UserCancelledError,
} from '@laravel/passkeys';

const describe = (error) => {
    if (error instanceof NotSupportedError) {
        return 'This browser or device does not support passkeys.';
    }

    if (error instanceof UserCancelledError) {
        return 'Passkey request cancelled.';
    }

    if (error instanceof PasskeyExistsError) {
        return 'This device already has a passkey for your account.';
    }

    if (error instanceof ServerError) {
        if (error.status === 423) {
            return 'Confirm your current password again before using a passkey.';
        }

        if (error.status === 429) {
            return 'Too many attempts. Wait a minute and try again.';
        }

        return 'The server could not complete the passkey request. Please try again.';
    }

    if (error instanceof UnexpectedResponseError) {
        return 'Please reload the page and try again.';
    }

    if (error?.cause instanceof TypeError) {
        return 'We could not reach the server. Check your connection and try again.';
    }

    return 'Something went wrong. Please try again.';
};

const notify = (message, type = 'error') => {
    window.toast?.(message, { type });
};

document.addEventListener('click', async (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-passkey-login]') : null;

    if (!(button instanceof HTMLButtonElement) || button.disabled) {
        return;
    }

    event.preventDefault();

    const label = button.querySelector('[data-passkey-label]');
    const original = label?.textContent ?? '';

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    if (label) {
        label.textContent = 'Waiting for your device…';
    }

    try {
        const remember = document.getElementById('remember');

        const response = await Passkeys.verify({
            remember: () => remember instanceof HTMLInputElement && remember.checked,
        });

        window.location.href = response.redirect ?? '/me';
    } catch (error) {
        if (error instanceof UnexpectedResponseError && error.redirected) {
            window.location.href = error.url;

            return;
        }

        if (error instanceof UserCancelledError) {
            notify('No passkey was used. Log in with email or password first, then set up a passkey from Security.');
        } else if (error instanceof ServerError && (error.status === 422 || error.status === 404)) {
            notify('Log in with email or password first, then set up a passkey from Security.');
        } else {
            notify(describe(error));
        }
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');

        if (label) {
            label.textContent = original;
        }
    }
});

const syncLoginButton = () => {
    const wrap = document.querySelector('[data-passkey-login-wrap]');

    if (!wrap) {
        return;
    }

    wrap.toggleAttribute('hidden', !Passkeys.isSupported());
};

window.addEventListener('passkey-register', async (event) => {
    const name = String(event.detail?.name ?? '').trim();

    if (name === '') {
        return;
    }

    const status = document.querySelector('[data-passkey-status]');

    if (status) {
        status.textContent = 'Waiting for your device…';
    }

    try {
        await Passkeys.register({ name });

        if (status) {
            status.textContent = '';
        }

        notify('Passkey added. You can now sign in with it.', 'success');
        window.dispatchEvent(new CustomEvent('passkey-registered', { detail: { name } }));
    } catch (error) {
        if (status) {
            status.textContent = '';
        }

        notify(describe(error));
    }
});

document.addEventListener('DOMContentLoaded', syncLoginButton);
document.addEventListener('livewire:navigated', syncLoginButton);
syncLoginButton();

if (document.body) {
    new MutationObserver(() => syncLoginButton()).observe(document.body, { childList: true, subtree: true });
}
