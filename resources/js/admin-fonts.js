/**
 * Fonts tab in Theme Settings: live preview of a Google font before it is downloaded.
 *
 * The preview loads the font files straight from Google into this browser only.
 * Choosing "Use and download" then posts the normal install form, and the server
 * downloads the files so visitors are served from this site.
 */
const dialog = document.getElementById('bgl-font-dialog');

if (dialog && typeof dialog.showModal === 'function') {
  const form = dialog.querySelector('form');
  const title = dialog.querySelector('#bgl-font-dialog-title');
  const sample = dialog.querySelector('[data-bgl-font-sample]');
  const heading = dialog.querySelector('[data-bgl-font-heading]');
  const input = dialog.querySelector('#bgl-font-sample');
  const weights = dialog.querySelector('[data-bgl-font-weights]');
  const status = dialog.querySelector('.bgl-font-dialog__status');
  const loaded = new Set();

  const syncSample = () => {
    heading.textContent = input.value.trim() || title.textContent;
  };

  /** Build the "Styles to download" checkboxes for the chosen font. */
  const renderWeights = (list) => {
    weights.replaceChildren(
      ...list.map(({ value, label, checked }) => {
        const wrapper = document.createElement('label');
        const box = document.createElement('input');

        box.type = 'checkbox';
        box.name = 'bgl_weights[]';
        box.value = value;
        box.checked = Boolean(checked);
        wrapper.append(box, ` ${label}`);

        return wrapper;
      })
    );
  };

  /** Fetch the font's file addresses from this site, then load them into the page. */
  const loadFont = async (slug, family) => {
    if (loaded.has(slug)) {
      return;
    }

    const url = new URL(dialog.dataset.ajax, window.location.href);
    url.search = new URLSearchParams({ action: 'bgl_font_faces', slug, _wpnonce: dialog.dataset.nonce }).toString();

    const response = await fetch(url, { credentials: 'same-origin' });
    const result = await response.json();

    if (!response.ok || !result.success || !result.data.faces.length) {
      throw new Error('no faces');
    }

    await Promise.all(
      result.data.faces.slice(0, 9).map(async ({ weight, src }) => {
        const face = new FontFace(family, `url("${src}")`, { weight: String(weight), style: 'normal' });

        document.fonts.add(await face.load());
      })
    );

    loaded.add(slug);
  };

  document.addEventListener('click', async (event) => {
    const opener = event.target.closest('[data-bgl-font-preview]');

    if (!opener) {
      return;
    }

    const { slug, name } = opener.dataset;
    const family = `BGL preview ${slug}`;

    title.textContent = name;
    form.elements.bgl_font.value = slug;
    renderWeights(JSON.parse(opener.dataset.weights || '[]'));
    syncSample();
    sample.style.fontFamily = 'inherit';
    status.textContent = dialog.dataset.loading;
    dialog.showModal();

    try {
      await loadFont(slug, family);

      // Ignore a slow response for a font the person has already moved on from.
      if (form.elements.bgl_font.value === slug) {
        sample.style.fontFamily = `"${family}", serif`;
        status.textContent = '';
      }
    } catch (error) {
      status.textContent = dialog.dataset.failed;
    }
  });

  input.addEventListener('input', syncSample);
  dialog.querySelector('[data-bgl-font-close]').addEventListener('click', () => dialog.close());

  // A click on the dimmed backdrop lands on the dialog element itself.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
}
