/**
 * Consultation form: send without a page reload and report the result accessibly.
 * Errors are tied to their fields with aria-invalid, and the status message is announced.
 */
export function initForms() {
  document.querySelectorAll('[data-bgl-form]').forEach((form) => {
    const status = form.querySelector('.bgl-form__status');
    const button = form.querySelector('[type="submit"]');

    const showErrors = (fields = {}) => {
      form.querySelectorAll('[data-error-for]').forEach((slot) => {
        const name = slot.dataset.errorFor;
        const input = form.elements[name];

        slot.textContent = fields[name] || '';
        input?.toggleAttribute('aria-invalid', Boolean(fields[name]));
      });

      // Move focus to the first field that needs fixing.
      const first = Object.keys(fields)[0];
      form.elements[first]?.focus();
    };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      showErrors();
      status.textContent = '';
      status.classList.remove('is-error', 'is-success');
      button.disabled = true;

      try {
        const data = Object.fromEntries(new FormData(form).entries());
        data.ts = Number(data.ts);

        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(data),
        });
        const result = await response.json();

        if (!response.ok) {
          showErrors(result?.data?.fields);
          throw new Error(result?.message || '');
        }

        form.reset();
        status.textContent = result.message;
        status.classList.add('is-success');
        status.focus();
      } catch (error) {
        status.textContent = error.message || form.dataset.fallbackError || 'Something went wrong. Please call the office.';
        status.classList.add('is-error');
      } finally {
        button.disabled = false;
      }
    });
  });
}
