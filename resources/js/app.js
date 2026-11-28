import './bootstrap';

import Alpine from 'alpinejs';
import booking from './booking';

window.Alpine = Alpine;

Alpine.data('booking', booking);

Alpine.start();
