import { initDialogs } from './dialog.js';
import { initForms } from './form.js';
import { initHeroPause } from './hero.js';
import { initNavToggle, initSubmenus } from './nav.js';
import { initTracking } from './track.js';
import { initGoogleReviews } from './google-reviews.js';

const init = () => {
  initHeroPause();
  initDialogs();
  initForms();
  initNavToggle();
  initSubmenus();
  initTracking();
  initGoogleReviews();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
