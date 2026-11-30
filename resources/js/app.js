import { initHeroPause } from './hero.js';

const init = () => {
  initHeroPause();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
