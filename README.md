# Bradley Goldsmith Law theme

Custom WordPress theme for [Bradley Goldsmith Law, LLC](https://bradleygoldsmithlaw.com), a Pennsylvania law firm (special education and school law in Wyomissing, estate planning in Lansdale).

The repo root is the theme folder: `wp-content/themes/wp-bradleygoldsmithlaw`.

| | |
|---|---|
| Stack | Sage 11, Acorn, Blade, Tailwind CSS v4, Vite 8 |
| Requires | WordPress 6.6+, PHP 8.3, Node 22, Composer 2 |
| Editor | Block editor only. Every section is a real block. No page builder, no Custom HTML block |
| Staging | https://bradleygoldsmith.matthummel.com |
| Status | In development. Not live |

## Documentation and support

| | |
|---|---|
| [`docs/README.md`](docs/README.md) | Index of every guide |
| [`docs/admin-guide.md`](docs/admin-guide.md) | For editors: pages, articles, excerpts, settings, Google keys |
| [`docs/troubleshooting.md`](docs/troubleshooting.md) | Symptom, cause, fix |
| [`package/README.md`](package/README.md) | Install the theme and starting content on a staging site |

**Support.** Open an issue on this repository with the page address, what you expected, what happened and when. For anything urgent about the live site, use the contact details in your support agreement. The client owns the domain, hosting, database and code.

## Quick start

```bash
git clone https://github.com/matthummel-pa/wp-bradleygoldsmithlaw.git
cd wp-bradleygoldsmithlaw
composer install
npm ci
npm run build      # production assets in public/build
npm run dev        # Vite dev server with hot reload
```

Link or copy the folder into `wp-content/themes/` and activate it. Without `vendor/` and `public/build/` the theme will not load.

Local sites in this project run on [WordPress Studio](https://developer.wordpress.com/studio/). Use `studio wp ...` there in place of `wp ...`.

## What is in the theme

### Blocks

All blocks are dynamic: `block.json` in `resources/blocks/<name>/`, a Blade view in `resources/views/blocks/<name>.blade.php`, registered in `app/blocks.php`. Editor code is plain JavaScript (no JSX) in `resources/blocks/index.js`.

| Block | Purpose |
|---|---|
| `bgl/hero`, `bgl/doors`, `bgl/door` | Home page hero with the two self-selection paths |
| `bgl/section` | Full-width band (white, tint or navy) |
| `bgl/facts`, `bgl/fact` | Short key-fact strip |
| `bgl/steps`, `bgl/step` | Horizontal numbered steps |
| `bgl/cards`, `bgl/card` | Link cards (practice areas, services) |
| `bgl/attorneys` | Attorney cards with a bio dialog |
| `bgl/testimonial` | One client quote |
| `bgl/latest-posts` | Newest articles, optionally from one category |
| `bgl/topics` | Topic cards with article counts |
| `bgl/panel` | Navy call-to-action panel |
| `bgl/offices`, `bgl/office` | Office name, service, address, phone, hours |
| `bgl/contact-form` | Consultation form |
| `bgl/toc` | "On this page" links, built from the page's H2s |
| `bgl/copyright` | Copyright line with the current year |

### Content types

- `attorney` (`/attorneys/<name>/`), with practice, office and phone fields. See `app/attorneys.php`.

### Widget areas

Header utility bar, header navigation, header button, sidebar, four footer columns and a footer legal row. Navigation, sidebar and footer content are managed under Appearance > Widgets, not in templates. See `app/setup.php`.

### Theme Settings

Settings > Theme Settings (`app/settings.php`, `app/settings-tabs.php`, `app/fonts.php`):

- **Site basics:** site name, tagline, home, blog and form pages, mobile call bar numbers.
- **Colors:** brand color overrides with WCAG contrast warnings.
- **Fonts:** search Google Fonts, preview, then download and self-host. No requests go to Google from the front end.
- **Consultation form:** field builder (text, email, phone, long text, dropdown, choices, tick box) and the inboxes requests go to.
- **Languages:** built-in translations with `/<code>/` URLs, `hreflang` and RTL. No multilingual plugin.

### Consultation form

Posts to `POST /wp-json/bgl/v1/consultation` (`app/forms.php`). Requests are emailed and never stored. Spam checks: honeypot, signed timestamp, and five requests an hour per IP. Fields are validated server-side against the configured field list.

### News

The News page lists every article on one page. Topic buttons and a search box filter the cards in the browser without reloading (`resources/js/news-filter.js`); the chosen topic is kept in the address as `#topic`, and without JavaScript the buttons are links to each topic page. Cards are not links themselves: the title and a "Read the full article" link are, and the link carries the article title for screen readers. Cards show the written excerpt only. Each article's excerpt, search title, search description and tags are in `tools/post-seo.json` and are applied by the importer.

### Accessibility

WCAG 2.2 AA is the target. There is a public Accessibility Statement page, which needs the firm's approval before launch, and a screen reader pass has not been done yet. `docs/troubleshooting.md` and the admin guide cover what editors should check.

### SEO

`app/schema.php` prints a meta description and JSON-LD (`LegalService` with both offices, `Person` on attorney pages, `Article` on posts). It switches itself off when Rank Math, Yoast, AIOSEO or SEOPress is active.

## Project layout

```
app/                 PHP: setup, blocks, attorneys, forms, languages, settings, fonts, schema
app/View/Composers/  Data for Blade views
resources/blocks/    block.json files and editor scripts
resources/css/       tokens.css (design tokens), app.css, blocks.css, site.css, admin.css, editor.css
resources/js/        Front end, editor and admin scripts
resources/views/     Blade templates, partials, sections and block views
tools/               Content export and import, GitHub and Hostinger setup scripts
docs/                Project brief and migration notes
.github/             Deploy workflow and its scripts
```

Design tokens live in `resources/css/tokens.css` (`@theme static`). Vite generates `theme.json` from them, so the editor palette and the front end stay in sync.

## Conventions

- PHP 8.3, WordPress Coding Standards for naming and escaping, formatted with Pint: `vendor/bin/pint`.
- Sanitize input, escape output, nonce and capability checks on every admin action.
- WCAG 2.2 AA: one `h1` per page, visible focus, logical CSS properties for RTL, reduced motion respected.
- No hard-coded copy or section markup in templates. Content comes from blocks, widgets and settings.
- Branch from `main`, open a pull request, squash merge. Do not push to `main`.

## Staging package

`package/` holds an installer and a build script that produce a zip with the theme, the starting content (`theme-content.json`) and the photos. The content and photos are client property and are not committed. See [`package/README.md`](package/README.md).

## Content migration

The current site's public content is exported and imported with two scripts. The export is client content and stays out of this repo (`bgl-import/` is git-ignored).

```bash
python3 tools/export-live.py <site-root>/bgl-import
wp eval-file wp-content/themes/wp-bradleygoldsmithlaw/tools/import-content.php clean
```

Details, the URL map and the staging steps are in [`docs/migration.md`](docs/migration.md).

## Deployment

`.github/workflows/deploy.yml` runs on every push to `main` and can be run by hand for any commit or tag:

1. Lint with Pint, install production Composer packages, build assets.
2. Pack the theme and upload it over SSH.
3. Swap the theme folder on the server.
4. Health check the home page, REST API and CSS. A failed check rolls back to the previous build.
5. Attach the build to the `theme-latest` release as a rollback copy.

One-time setup, run from your own machine:

```bash
bash tools/github-setup.sh matthummel-pa/wp-bradleygoldsmithlaw
bash tools/hostinger-secrets.sh matthummel-pa/wp-bradleygoldsmithlaw <domain>
gh variable set SITE_URL   -R matthummel-pa/wp-bradleygoldsmithlaw -b "https://<domain>"
gh variable set THEME_SLUG -R matthummel-pa/wp-bradleygoldsmithlaw -b "wp-bradleygoldsmithlaw"
```

| Name | Kind | Value |
|---|---|---|
| `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_PORT`, `HOSTINGER_SSH_USER` | Environment secret (`production`) | From hPanel > Advanced > SSH Access |
| `HOSTINGER_SSH_KEY` | Environment secret (`production`) | Private deploy key |
| `HOSTINGER_WP_PATH` | Environment secret (`production`) | WordPress root on the server |
| `SITE_URL` | Repository variable | Site the workflow deploys to and health checks |
| `THEME_SLUG` | Repository variable | `wp-bradleygoldsmithlaw` |

The workflow deploys theme code only. Pages, media, widgets and settings live in the database and move with a database import (see `docs/migration.md`).

Until launch, point `SITE_URL` and the secrets at staging, not at the client's live host.

## License

Theme code: MIT (see `LICENSE.md`). Site content, photos and the firm's name and logo belong to Bradley Goldsmith Law, LLC and are not part of this repository.
