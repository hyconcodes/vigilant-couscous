import './theme';
import './toasts';
import './beth';
import './push';
import './password-toggle';
import './otp';
import './passkeys';
import './flex-pass';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Installation is optional; the app works without it.
        });
    });
}
