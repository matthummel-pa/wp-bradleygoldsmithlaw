/**
 * Small-screen menu: the Menu button shows and hides the navigation.
 * Escape closes it and returns focus to the button.
 */
export function initNavToggle() {
  const toggle = document.querySelector('[data-nav-toggle]');
  const menu = toggle && document.getElementById(toggle.getAttribute('aria-controls'));

  if (!menu) {
    return;
  }

  const setOpen = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
  };

  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      toggle.focus();
    }
  });
}
