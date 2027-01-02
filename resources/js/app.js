import { Passkeys } from '@laravel/passkeys';
import { syncPasskeyUserDetails } from './passkey-sync';
import './bootstrap';
import Alpine from 'alpinejs';

window.Passkeys = Passkeys;

window.Alpine = Alpine;
Alpine.start();

function runPasskeySyncAfterLogin() {
    if (window.schtutzPasskeySyncPending) {
        syncPasskeyUserDetails();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', runPasskeySyncAfterLogin);
} else {
    runPasskeySyncAfterLogin();
}