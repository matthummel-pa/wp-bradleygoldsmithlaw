import { initDialogs } from './dialog.js';
import { initHeroPause } from './hero.js';

const init = () => {
  initHeroPause();
  initDialogs();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
