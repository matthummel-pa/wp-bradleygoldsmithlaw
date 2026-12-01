/**
 * Lead funnel events, sent to Google Tag Manager's data layer (or to gtag when only GA4 is set up).
 *
 * Events use snake_case names and carry no personal data: a page type, a button's own wording and
 * where on the page it sits. Never a name, number, email or anything typed into the form.
 *
 * Funnel (see docs/lead-funnel.md):
 *   interest      page_view on the home page, a practice page or an article
 *   consideration review_open, map_load, social_click, directions_click
 *   intent        cta_click, phone_click, form_start
 *   lead          generate_lead (the form was sent and accepted)
 */

/**
 * Send one event.
 *
 * @param {string} name   Event name.
 * @param {Object} params Extra values, all plain strings or numbers.
 */
export function track(name, params = {}) {
  if (typeof window.gtag === 'function' && !window.google_tag_manager) {
    window.gtag('event', name, params);

    return;
  }

  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event: name, ...params });
}

/** Where on the page a link sits, in a few stable words. */
const locationOf = (el) => {
  if (el.closest('.call-bar')) return 'call_bar';
  if (el.closest('.site-header__utility')) return 'top_bar';
  if (el.closest('.site-header')) return 'header';
  if (el.closest('.site-footer')) return 'footer';
  if (el.closest('.page-band')) return 'page_header';
  if (el.closest('.bgl-hero')) return 'hero';
  if (el.closest('.sidebar')) return 'sidebar';
  if (el.closest('.bgl-panel')) return 'closing_panel';
  if (el.closest('.bgl-form')) return 'form';

  return 'content';
};

const clean = (text) => (text || '').replace(/\s+/g, ' ').trim().slice(0, 60);

export function initTracking() {
  const consultPath = window.bglTrack?.consultPath || '/contact/';

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href], button');

    if (!link) {
      return;
    }

    const where = locationOf(link);
    const href = link.getAttribute('href') || '';

    if (href.startsWith('tel:')) {
      track('phone_click', { link_location: where, link_text: clean(link.textContent) });

      return;
    }

    if (/google\.[a-z.]+\/maps|maps\.google|goo\.gl\/maps/i.test(href)) {
      track('directions_click', { link_location: where });

      return;
    }

    const network = href.match(/(facebook|instagram|linkedin|x|twitter|youtube)\.com/i);

    if (network) {
      track('social_click', { social_network: network[1].toLowerCase(), link_location: where });

      return;
    }

    if (link.matches('.bgl-review__more')) {
      track('review_open', { link_location: where });

      return;
    }

    // Any button or link that leads to the consultation form.
    let path = '';

    try {
      path = new URL(href, window.location.href).pathname;
    } catch (error) {
      path = '';
    }

    if (path && path.replace(/\/$/, '') === consultPath.replace(/\/$/, '') && window.location.pathname.replace(/\/$/, '') !== path.replace(/\/$/, '')) {
      track('cta_click', { link_location: where, cta_text: clean(link.textContent), destination: 'consultation_form' });
    }
  });

  // The first time someone starts filling in the form.
  document.addEventListener(
    'focusin',
    (event) => {
      const form = event.target.closest('[data-bgl-form]');

      if (form && !form.dataset.tracked) {
        form.dataset.tracked = '1';
        track('form_start', { form_name: 'consultation' });
      }
    },
    { passive: true }
  );

  // Sent by form.js when the request was accepted: the lead itself.
  document.addEventListener('bgl:lead', (event) => {
    track('generate_lead', { form_name: 'consultation', legal_area: clean(event.detail?.area) });
  });

  document.addEventListener('bgl:form-error', () => {
    track('form_error', { form_name: 'consultation' });
  });

  document.addEventListener('bgl:map-load', (event) => {
    track('map_load', { office: clean(event.detail?.office) });
  });
}
