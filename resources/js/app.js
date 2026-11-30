import { initDialogs } from './dialog.js';
import { initForms } from './form.js';
import { initHeroPause } from './hero.js';
import { initNavToggle } from './nav.js';

const init = () => {
  initHeroPause();
  initDialogs();
  initForms();
  initNavToggle();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
