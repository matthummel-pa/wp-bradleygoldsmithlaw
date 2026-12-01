/**
 * Open and close native <dialog> popups.
 *
 * The browser handles the hard parts: focus is trapped while open, Escape closes it,
 * and focus returns to the button that opened it.
 */
export function initDialogs() {
  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');

    if (opener) {
      const dialog = document.getElementById(opener.dataset.dialogOpen);

      if (dialog?.showModal) {
        dialog.showModal();
      }

      return;
    }

    const closer = event.target.closest('[data-dialog-close]');

    if (closer) {
      closer.closest('dialog')?.close();

      return;
    }

    // A click on the dimmed backdrop lands on the dialog element itself.
    if (event.target instanceof HTMLDialogElement) {
      event.target.close();
    }
  });
}
