/**
 * Google reviews, loaded in the visitor's browser straight from the Places API (New).
 *
 * Nothing is stored on this site, because Google's terms restrict saving review content.
 * Each review shows the author's avatar, name and profile link, a link back to the review on Google Maps,
 * and the Google Maps credit, and the block says how the reviews are ordered. Reviews are shown as Google
 * returns them: they are not filtered by star rating or reworded.
 *
 * @link https://developers.google.com/maps/documentation/places/web-service/place-details
 * @link https://developers.google.com/maps/documentation/places/web-service/policies
 */

const MAX_CHARS = 260;
let dialogCount = 0;

/** Make an element. Children are nodes or plain strings; strings are inserted as text, never as HTML. */
const h = (tag, props = {}, ...children) => {
  const el = document.createElement(tag);

  Object.entries(props).forEach(([key, value]) => {
    if (value === undefined || value === null || value === false) return;
    if (key === 'class') el.className = value;
    else el.setAttribute(key, value === true ? '' : String(value));
  });

  children.flat().forEach((child) => {
    if (child !== undefined && child !== null) el.append(child instanceof Node ? child : document.createTextNode(child));
  });

  return el;
};

const stars = (rating, label) => {
  const el = h('span', { class: 'bgl-stars', role: 'img', 'aria-label': label }, '★★★★★');
  el.style.setProperty('--rating', String(Math.max(0, Math.min(5, Number(rating) || 0))));

  return el;
};

/** Only https links are used, so data from Google can never inject a script address. */
const safeUrl = (url) => (/^https:\/\//i.test(url || '') ? url : '');

const shorten = (text) => {
  if (text.length <= MAX_CHARS) return '';

  return `${text.split(/\s+/).slice(0, 38).join(' ')}…`;
};

function reviewCard(review, labels) {
  const text = (review.text?.text || review.originalText?.text || '').trim();
  const author = review.authorAttribution || {};
  const name = author.displayName || '';
  const short = shorten(text);
  const link = safeUrl(review.googleMapsUri);
  const profile = safeUrl(author.uri);
  const avatar = safeUrl(author.photoUri);
  const ratingLabel = labels.rating.replace('%s', String(review.rating));

  const card = h('article', { class: 'bgl-greview' });
  const head = h('div', { class: 'bgl-greview__author' });

  if (avatar) {
    head.append(h('img', { src: avatar, alt: '', width: 40, height: 40, loading: 'lazy', referrerpolicy: 'no-referrer' }));
  }

  head.append(
    h(
      'span',
      {},
      profile ? h('a', { href: profile, target: '_blank', rel: 'noopener noreferrer' }, name) : h('strong', {}, name),
      review.relativePublishTimeDescription ? h('span', { class: 'bgl-greview__when' }, review.relativePublishTimeDescription) : null
    )
  );

  card.append(head, stars(review.rating, ratingLabel));

  if (text) {
    card.append(h('blockquote', { class: 'bgl-greview__text' }, h('p', {}, short || text)));
  }

  if (short) {
    const id = `bgl-greview-${(dialogCount += 1)}`;
    const dialog = h(
      'dialog',
      { class: 'bgl-dialog bgl-dialog--review', id, 'aria-labelledby': `${id}-title` },
      h('button', { type: 'button', class: 'bgl-dialog__close', 'data-dialog-close': true, 'aria-label': labels.close }, '×'),
      h('h2', { class: 'bgl-dialog__title', id: `${id}-title` }, name),
      stars(review.rating, ratingLabel),
      h('blockquote', { class: 'bgl-dialog__quote' }, h('p', {}, text)),
      link ? h('a', { class: 'bgl-greview__source', href: link, target: '_blank', rel: 'noopener noreferrer' }, labels.view) : null
    );

    card.append(
      h(
        'button',
        { type: 'button', class: 'bgl-text-button bgl-review__more', 'aria-haspopup': 'dialog', 'data-dialog-open': id },
        labels.more,
        h('span', { class: 'sr-only' }, ` — ${name}`)
      ),
      dialog
    );
  }

  if (link) {
    card.append(h('a', { class: 'bgl-greview__source', href: link, target: '_blank', rel: 'noopener noreferrer' }, labels.view));
  }

  return card;
}

/**
 * Build the block from Google's answer. Returns false (and leaves the block empty) when there is nothing to show.
 */
export function renderGoogleReviews(section, place, labels, count) {
  const reviews = (place.reviews || []).filter((review) => review.rating).slice(0, count);

  if (!place.rating || !reviews.length) {
    return false;
  }

  const all = safeUrl(place.googleMapsUri);
  const total = place.userRatingCount ? labels.count.replace('%s', String(place.userRatingCount)) : '';

  section.replaceChildren(
    h(
      'div',
      { class: 'site-container' },
      h('h2', { class: 'bgl-greviews__title' }, labels.title),
      h(
        'p',
        { class: 'bgl-greviews__summary' },
        h('strong', { class: 'bgl-greviews__score' }, place.rating.toFixed(1)),
        stars(place.rating, labels.rating.replace('%s', place.rating.toFixed(1))),
        total ? h('span', {}, total) : null,
        all ? h('a', { href: all, target: '_blank', rel: 'noopener noreferrer' }, labels.all) : null
      ),
      h('div', { class: 'bgl-greviews__list' }, reviews.map((review) => reviewCard(review, labels))),
      h(
        'p',
        { class: 'bgl-greviews__notice' },
        // The Google Maps credit: kept as written and never translated.
        h('span', { translate: 'no', class: 'bgl-greviews__credit' }, 'Google Maps'),
        ' — ',
        labels.notice
      )
    )
  );

  return true;
}

async function load(section) {
  const { place, key, count, lang } = section.dataset;
  const labels = {
    title: section.dataset.labelTitle,
    rating: section.dataset.labelRating,
    count: section.dataset.labelCount,
    all: section.dataset.labelAll,
    view: section.dataset.labelView,
    more: section.dataset.labelMore,
    close: section.dataset.labelClose,
    notice: section.dataset.labelNotice,
  };

  try {
    const url = new URL(`https://places.googleapis.com/v1/places/${encodeURIComponent(place)}`);
    url.searchParams.set('languageCode', (lang || 'en').split('-')[0]);

    const response = await fetch(url, {
      headers: { 'X-Goog-Api-Key': key, 'X-Goog-FieldMask': 'rating,userRatingCount,googleMapsUri,reviews' },
      referrerPolicy: 'strict-origin-when-cross-origin',
    });

    if (!response.ok) {
      return;
    }

    renderGoogleReviews(section, await response.json(), labels, Math.max(1, Math.min(5, Number(count) || 3)));
  } catch (error) {
    // Google did not answer: show nothing rather than a broken box.
  }
}

/**
 * Load each block when it nears the screen, so pages that never scroll to it never ask Google (and never cost an API call).
 */
export function initGoogleReviews() {
  const sections = document.querySelectorAll('[data-google-reviews]');

  if (!sections.length) {
    return;
  }

  if (!('IntersectionObserver' in window)) {
    sections.forEach(load);

    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          observer.unobserve(entry.target);
          load(entry.target);
        }
      });
    },
    { rootMargin: '300px' }
  );

  sections.forEach((section) => observer.observe(section));
}
