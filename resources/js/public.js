import Alpine from 'alpinejs';
import authForm from './public/auth-form';
import { playAuthEntrance } from './public/auth-motion';
import { initToasts } from './shell/toasts';

Alpine.data('authForm', authForm);

const pageReady = document.body.classList.contains('l')
    ? import('./public/landing').then(({ default: landing }) => Alpine.data('landing', landing))
    : Promise.resolve();

pageReady.then(() => {
    Alpine.start();
    playAuthEntrance();
    initToasts();
});
