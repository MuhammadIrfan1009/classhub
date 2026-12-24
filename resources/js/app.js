import './bootstrap';
import Alpine from 'alpinejs';
import { initializePwaSupport } from './pwa';

window.Alpine = Alpine;

Alpine.start();

initializePwaSupport({ navigator, window, document });
