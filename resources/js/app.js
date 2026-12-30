import './bootstrap';

import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';
import shell from './shell/sidebar';
import menu from './shell/menu';
import themeToggle from './shell/theme';
import { initAvatars } from './shell/avatars';
import { initToasts } from './shell/toasts';
import { initConfirm } from './shell/confirm';
import { initForms } from './shell/forms';
import clickableRows from './module1/clickable-rows';
import liveSearch from './module1/live-search';
import profile from './module1/profile';
import { initSegmented } from './motion/interactions';
import { initPageEntrance } from './motion/page';

Alpine.plugin(persist);
Alpine.data('shell', shell);
Alpine.data('menu', menu);
Alpine.data('themeToggle', themeToggle);
Alpine.data('profile', profile);
Alpine.data('liveSearch', liveSearch);
Alpine.data('clickableRows', clickableRows);

window.Alpine = Alpine;
Alpine.start();

initAvatars();
initToasts();
initConfirm();
initForms();
initPageEntrance();
initSegmented();
