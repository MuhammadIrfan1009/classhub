import './bootstrap';
import Alpine from 'alpinejs';
import { initializePwaSupport } from './pwa';
import { initializeWebPush } from './web-push';

window.Alpine = Alpine;

Alpine.start();

initializePwaSupport({ navigator, window, document });
initializeWebPush({ navigator, window, document });
