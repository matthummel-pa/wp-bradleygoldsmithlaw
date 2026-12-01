/**
 * Click-to-load maps.
 *
 * A Google map sends the visitor's request (and their address) to Google and may set cookies, so it is not loaded
 * with the page. A button stands in for it; pressing it swaps in the map. Only a Google Maps Embed address is accepted.
 * The embed is the free Maps Embed API, which needs the Google key saved under Theme Settings.
 */
export function initMaps() {
  document.addEventListener('click', (event) => {
    const button = event.target.closest('.bgl-map__button');
    const wrapper = button?.closest('[data-map-embed]');

    if (!wrapper) {
      return;
    }

    const src = wrapper.dataset.mapEmbed || '';

    if (!src.startsWith('https://www.google.com/maps/embed/')) {
      return;
    }

    const frame = document.createElement('iframe');
    frame.src = src;
    frame.title = wrapper.dataset.mapTitle || 'Map';
    frame.loading = 'lazy';
    frame.referrerPolicy = 'no-referrer-when-downgrade';
    frame.allowFullscreen = true;
    wrapper.replaceChildren(frame);
    frame.focus();

    document.dispatchEvent(new CustomEvent('bgl:map-load', { detail: { office: wrapper.dataset.office || '' } }));
  });
}
