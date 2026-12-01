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

        slot.textContent = fields[name] || '';
        // A group of radio buttons shares one name, so mark each control.
        form.querySelectorAll(`[name="${CSS.escape(name)}"]`).forEach((control) => {
          control.toggleAttribute('aria-invalid', Boolean(fields[name]));
        });
      });

      // Move focus to the first field that needs fixing.
      const first = Object.keys(fields)[0];

      if (first) {
        form.querySelector(`[name="${CSS.escape(first)}"]`)?.focus();
      }
    };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      showErrors();
      status.textContent = '';
      status.classList.remove('is-error', 'is-success');
      button.disabled = true;

      try {
        // Spam-check values travel beside the answers; everything else is an answer.
        const data = { fields: {} };

        new FormData(form).forEach((value, key) => {
          if (['website', 'ts', 'sig'].includes(key)) {
            data[key] = key === 'ts' ? Number(value) : value;
          } else {
            data.fields[key] = value;
          }
        });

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

        // The tracker hears only the legal area chosen (a fixed label), never what was typed.
        document.dispatchEvent(new CustomEvent('bgl:lead', { detail: { area: data.fields.area || '' } }));
        form.reset();
        status.textContent = result.message;
        status.classList.add('is-success');
        status.focus();
      } catch (error) {
        document.dispatchEvent(new CustomEvent('bgl:form-error'));
        status.textContent = error.message || form.dataset.fallbackError || 'Something went wrong. Please call the office.';
        status.classList.add('is-error');
      } finally {
        button.disabled = false;
      }
    });
  });
}
