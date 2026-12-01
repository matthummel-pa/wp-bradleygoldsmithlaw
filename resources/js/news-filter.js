/**
 * Topic filter for the News index: shows and hides article cards on the same page, no reload.
 *
 * The topic links work without JavaScript (they go to each topic's page). Here they become filters.
 * The chosen topic is kept in the address as #topic-slug, so a filtered view can be shared and the back button works.
 */
export function initNewsFilter() {
  const root = document.querySelector('[data-news-filter]');
  const grid = document.querySelector('[data-news-grid]');

  if (!root || !grid) {
    return;
  }

  const links = [...root.querySelectorAll('[data-filter]')];
  const cards = [...grid.querySelectorAll('.post-card')];
  const status = root.querySelector('[data-filter-status]');
  const empty = document.querySelector('[data-filter-empty]');
  const searchBox = root.querySelector('.news-filter__search');
  const search = root.querySelector('#news-search');
  const names = new Map(links.map((link) => [link.dataset.filter, link.firstChild.textContent.trim()]));
  const featured = cards.find((card) => card.classList.contains('post-card--featured'));

  let topic = 'all';

  // The search box is only useful with JavaScript, so it stays hidden until here.
  searchBox.hidden = false;

  const text = (card) => card.textContent.toLowerCase();
  const haystacks = new Map(cards.map((card) => [card, text(card)]));

  const apply = () => {
    const query = search.value.trim().toLowerCase();
    let shown = 0;

    cards.forEach((card) => {
      const inTopic = topic === 'all' || card.dataset.topics.split(' ').includes(topic);
      const matches = query === '' || haystacks.get(card).includes(query);
      const visible = inTopic && matches;

      card.hidden = !visible;
      shown += visible ? 1 : 0;
    });

    // The large first card only makes sense in the unfiltered list.
    if (featured) {
      featured.classList.toggle('post-card--featured', topic === 'all' && query === '');
    }

    links.forEach((link) => {
      if (link.dataset.filter === topic) {
        link.setAttribute('aria-current', 'true');
      } else {
        link.removeAttribute('aria-current');
      }
    });

    empty.hidden = shown !== 0;

    const label = names.get(topic) ?? '';
    const noun = shown === 1 ? 'article' : 'articles';

    status.textContent = topic === 'all' && query === ''
      ? `Showing all ${shown} articles.`
      : `Showing ${shown} ${noun}${topic === 'all' ? '' : ` in ${label}`}${query ? ` matching “${search.value.trim()}”` : ''}.`;
  };

  const choose = (slug, push) => {
    topic = names.has(slug) ? slug : 'all';

    if (push) {
      history.pushState({ topic }, '', topic === 'all' ? location.pathname + location.search : `#${topic}`);
    }

    apply();
  };

  links.forEach((link) => {
    link.addEventListener('click', (event) => {
      // Let the browser handle a new-tab click; a plain click filters.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
        return;
      }

      event.preventDefault();
      choose(link.dataset.filter, true);
    });
  });

  search.addEventListener('input', apply);

  document.querySelector('[data-filter-reset]')?.addEventListener('click', (event) => {
    event.preventDefault();
    search.value = '';
    choose('all', true);
  });

  window.addEventListener('popstate', () => choose(location.hash.slice(1), false));

  choose(location.hash.slice(1), false);
}
