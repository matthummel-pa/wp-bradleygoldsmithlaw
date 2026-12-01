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

/**
 * Submenus: each menu item with children gets a real button beside its link.
 * The link still goes to its page; the button opens and closes the list of child pages.
 * Escape closes the list and returns focus to its button, and leaving the item closes it.
 * Without JavaScript the child pages simply show on hover and keyboard focus (see the CSS).
 */
export function initSubmenus() {
  const items = document.querySelectorAll('.site-header__nav .menu-item-has-children');
  const closeAll = (except = null) => {
    items.forEach((item) => {
      if (item !== except) {
        item.classList.remove('is-open');
        item.querySelector(':scope > .submenu-toggle')?.setAttribute('aria-expanded', 'false');
      }
    });
  };

  items.forEach((item, index) => {
    const link = item.querySelector(':scope > a');
    const submenu = item.querySelector(':scope > .sub-menu');

    if (!link || !submenu) {
      return;
    }

    const template = item.closest('.site-header__nav')?.dataset.submenuLabel || '%s submenu';
    const button = document.createElement('button');
    submenu.id = submenu.id || `site-submenu-${index}`;
    button.type = 'button';
    button.className = 'submenu-toggle';
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', submenu.id);
    button.innerHTML =
      '<span class="sr-only"></span><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
    button.querySelector('.sr-only').textContent = template.replace('%s', link.textContent.trim());
    link.after(button);

    button.addEventListener('click', () => {
      const open = button.getAttribute('aria-expanded') !== 'true';
      closeAll(item);
      item.classList.toggle('is-open', open);
      button.setAttribute('aria-expanded', String(open));
    });

    item.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && item.classList.contains('is-open')) {
        event.stopPropagation();
        closeAll();
        button.focus();
      }
    });

    item.addEventListener('focusout', (event) => {
      if (!item.contains(event.relatedTarget)) {
        closeAll();
      }
    });
  });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.menu-item-has-children')) {
      closeAll();
    }
  });
}
