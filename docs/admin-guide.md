# Admin guide

For the people who edit the site. No code needed. Everything below is done in wp-admin.

## Where things are

| I want to change | Go to |
| --- | --- |
| Words and photos on a page | Pages > the page > edit. Every section is a block you can click and change. |
| An article | Posts > the article. The **Excerpt** box is the summary shown on cards. |
| An attorney's card or bio | Attorneys > the person. |
| The menu | Appearance > Menus. |
| Header bar, sidebar, footer columns | Appearance > Widgets. |
| Phone numbers in the top bar and call bar, colors, fonts, the consultation form, languages | Settings > Theme Settings. |
| Search title and description for a page | The SEO panel (Rank Math) under the editor. |

## Editing a page

Open the page and click any block. The blocks are the same ones used on the live site: hero, key facts, steps, cards, topics, testimonial, offices, panel and so on. Use the block toolbar to move, duplicate or remove one. Do not paste Custom HTML. If a section is missing, add the block from the **+** menu.

A page's **Excerpt** is the line under its title in the blue band and the fallback search description.

Pages that were hand-edited are protected from the content importer. Re-running the importer will not overwrite them.

## Articles: excerpt, title, description, tags

Each article has four pieces of text, and each does a different job.

| Field | Where | Used for | Length |
| --- | --- | --- | --- |
| Excerpt | Post settings > Excerpt | The summary on the News page, topic pages and Related articles. Cards show this text only and never cut the article. | One or two sentences |
| Search title | SEO panel | The title in Google results | About 60 characters |
| Search description | SEO panel | The text under the title in Google results | About 155 characters |
| Tags | Post settings > Tags | Grouping and related searches | Three to six |

An article with no excerpt shows no summary on its card. Write one for every new article.

## Topics (categories)

Posts > Categories. The News page shows each topic with an article count and filters by it. A topic description appears on the topic's own page and on the Resources topic cards. A topic with no articles is hidden.

## The News page

The News page lists every article and filters by topic or a word without reloading. The boxes under the list (how to use the articles, starting questions, topics, questions, call to action) are ordinary blocks on the News page. Edit them in Pages > News.

## Theme Settings

Settings > Theme Settings. The tabs:

- **Site basics:** name, tagline, mobile call bar numbers.
- **Colors and Fonts:** brand colors with contrast warnings. Fonts are downloaded and served from this site.
- **Consultation form:** fields and the inboxes that receive requests. Requests are emailed, never stored.
- **Reviews and tracking:** Google Tag Manager or GA4 ID, the consent option, Google Places key and Place IDs for reviews, and a Maps Embed key.
- **Languages:** built-in translations.

### Google keys

None of these are set yet on a new install, and the site works without them.

- **Analytics:** paste a `GTM-…` container ID or a `G-…` measurement ID. Nothing prints until one is set. See `docs/lead-funnel.md` for the events and the GA4 setup.
- **Reviews:** need a Places API key and the Place ID of each office. Google's terms require the reviews to be fetched fresh, so they are never stored. The Google Maps credit and a link back are shown with them.
- **Maps:** a Maps Embed API key lets the Contact page show live maps. Without one, each office shows a Get directions link.

Keep keys restricted to this domain in Google Cloud Console.

## The consultation form

The form on the Contact page emails each request to the inboxes in Theme Settings. After changing the address, send a test request and confirm it arrives, including in spam.

## Photos

Upload to Media. Give each photo that carries meaning a short description in the **Alt text** box: say what is shown, not keywords. Leave alt empty for purely decorative photos. Only use photos the firm owns or has a licence for. See `docs/photo-sourcing.md`.

## Before you publish a change

1. Read it aloud once. No invented facts, awards, results or client names.
2. Check the page on your phone.
3. Press Tab through the page: every button and link should show a visible outline.
4. Update the page's search description if you changed what it is about.

## Who to call

Support contact for the site build: see the README. Hosting and domain issues go to the hosting provider listed in your account, and the client owns both.
