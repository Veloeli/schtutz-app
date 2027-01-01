import { Passkeys } from '@laravel/passkeys';
import './bootstrap';
import Alpine from 'alpinejs';

window.Passkeys = Passkeys;

window.Alpine = Alpine;
Alpine.start();