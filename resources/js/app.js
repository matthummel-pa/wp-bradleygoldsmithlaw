import { initDialogs } from './dialog.js';
import { initForms } from './form.js';
import { initHeroPause } from './hero.js';
import { initNavToggle, initSubmenus } from './nav.js';
import { initTracking } from './track.js';
import { initGoogleReviews } from './google-reviews.js';
import { initMaps } from './maps.js';
import { initNewsFilter } from './news-filter.js';

const init = () => {
  initHeroPause();
  initDialogs();
  initForms();
  initNavToggle();
  initSubmenus();
  initTracking();
  initGoogleReviews();
  initMaps();
  initNewsFilter();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
