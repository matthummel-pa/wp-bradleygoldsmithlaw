import { initDialogs } from './dialog.js';
import { initForms } from './form.js';
import { initHeroPause } from './hero.js';
import { initNavToggle, initSubmenus } from './nav.js';
import { initTracking } from './track.js';

const init = () => {
  initHeroPause();
  initDialogs();
  initForms();
  initNavToggle();
  initSubmenus();
  initTracking();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
