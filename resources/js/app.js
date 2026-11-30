import { initDialogs } from './dialog.js';
import { initForms } from './form.js';
import { initHeroPause } from './hero.js';

const init = () => {
  initHeroPause();
  initDialogs();
  initForms();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
