/**
 * Pause and play control for the hero animation (WCAG 2.2.2 Pause, Stop, Hide).
 */
export function initHeroPause() {
  document.querySelectorAll('[data-hero-pause]').forEach((button) => {
    const visual = button.closest('.bgl-hero')?.querySelector('.bgl-hero__visual');

    if (!visual) {
      return;
    }

    button.addEventListener('click', () => {
      const paused = visual.dataset.paused !== 'true';

      visual.dataset.paused = String(paused);
      button.setAttribute('aria-pressed', String(paused));
      button.textContent = paused ? button.dataset.labelPlay : button.dataset.labelPause;
    });
  });
}
