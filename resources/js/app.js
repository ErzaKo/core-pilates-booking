import './bootstrap';

import Alpine from 'alpinejs';
import booking from './booking';
import gallery from './gallery';

window.Alpine = Alpine;

Alpine.data('booking', booking);
Alpine.data('gallery', gallery);

Alpine.start();
