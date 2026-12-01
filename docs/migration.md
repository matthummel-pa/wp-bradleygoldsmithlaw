# Content export and staging migration

Staging target: `https://bradleygoldsmith.matthummel.com` (fresh WordPress 7.1.5, Twenty Twenty-Five, on Hostinger).
Live source: `https://bradleygoldsmithlaw.com` (nothing on the live site is changed by any step here).

## What was exported (30 Nov 2026)

`tools/export-live.py` reads the public REST API and the three public bio pages. No login is used.

| Type | Count | Notes |
| --- | --- | --- |
| Articles | 23 | 2018 to 2020. Elementor markup reduced to paragraphs, headings, lists, one table, one image. |
| Pages | 14 | 12 used. `calendar` is an empty events page. `covid-19` is imported as a draft. |
| Attorney bios | 3 | Bio text, headshot, practice and phone. |
| Testimonials | 1 | Sue W., word for word. |
| Categories | 21 | `resources` is the parent of the topic categories. |
| Media files | 62 | All originals are saved. 12 are added to the media library (logo, icon, headshots, page photos, one article image). |

The export lives in `<site-root>/bgl-import/` (`content.json` plus `media/`). Keep it out of this public repo: the copy and photos belong to the client, and some photos are licensed stock.

## How it is imported

```
python3 tools/export-live.py <site-root>/bgl-import
studio wp eval-file wp-content/themes/wp-bradleygoldsmithlaw/tools/import-content.php clean
```

The importer can be run again. It matches by slug and file name. `clean` moves WordPress sample content to the trash.

Layout choices the importer makes:

- Practice area pages use the "Page with sidebar" template. The sidebar holds "On this page" and the contact panel.
- Practice Areas is the live intro plus one card per area. Juvenile Justice is not on the live overview, so its card uses the first sentence of its own page.
- About is the live copy followed by the attorney cards block.
- Pages rebuilt with rewritten copy carry the `_bgl_keep` flag and are skipped on later runs.
- The home page layout is `tools/home-content.html` (block markup, no client words). The importer fills the testimonial from the export. To rebuild home from that file, add `home` to the command; this replaces edits made in the editor. The same goes for `contact`, which rebuilds the Contact layout (form and offices in two columns, plus "What happens next").
- About is written in `tools/import-content.php` from facts already on the live site and in `docs/project-brief.md` (key points, cards, steps, attorneys, offices, three FAQs, closing panel). It carries `_bgl_keep` too. To rebuild it from code, delete that flag on the page, run the importer, then set the flag again.
- Home and Contact are not overwritten. The home testimonial is filled with the Sue W. text.
- Header, sidebar and footer widgets are set once, then left to the Widgets screen. Add `widgets` to the command to rebuild them.
- The top bar keeps the firm's motto (the Kennedy quote from the current header) and one phone line per service. The footer uses the current site's "About Us" text and lists each location under the service it handles.

Long paragraphs are broken into short ones of one or two sentences. No words change. Practice pages also get the home page's "How it works" steps and a "Related articles" list (same-named category when there is one).

Spelling slips corrected on the way in: "Truency" to "Truancy", "advocay" to "advocacy", and a stray backslash after "2010)" in one bio. Nothing else in the client's copy is reworded.

## URLs

Permalinks are set to `/%category%/%postname%/` with category base `news`, the same as live. Every live URL below keeps its address.

| Live URL | New site |
| --- | --- |
| `/`, `/about/`, `/contact/`, `/news/`, `/privacy-policy/` | same |
| `/practice-areas/` and its six child pages | same |
| `/attorneys/<name>/` (3) | same, plus a new index at `/attorneys/` |
| `/resources/<category>/<article>/` (23) | same |
| `/news/resources/<category>/` | same |
| `/calendar/` | not rebuilt. 301 to `/news/` |
| `/about/covid-19/` | draft. 301 to `/news/` unless the firm wants it kept |

Add the two redirects in Rank Math (Redirections) before launch. They are not needed on staging.

## Moving to staging

Files for the move are in `C:\Users\mattr\code\wp-bradleygoldsmithlaw-migration\` (outside the repo):

- `bgl-theme.zip`: the built theme (`public/build` and `vendor` included).
- `site-backup.zip`: full Studio export (database and `wp-content`).

Steps, with WP-CLI over SSH on Hostinger:

1. Back up the staging site in hPanel first, even though it is a fresh install.
2. Upload `wp-content/uploads` from the backup, and unzip the theme into `wp-content/themes/`.
3. `wp db import <the .sql from site-backup.zip>`
4. `wp search-replace 'http://localhost:8886' 'https://bradleygoldsmith.matthummel.com' --all-tables --dry-run`, check the count, then run it without `--dry-run`.
5. `wp theme activate wp-bradleygoldsmithlaw`, `wp acorn optimize:clear`, `wp rewrite flush`.
6. `wp option update blog_public 0` so search engines stay out of staging. It is currently open to indexing.
7. Create a new admin user for yourself and remove the local `admin` account.
8. Theme Settings: set the two inboxes for the consultation form, then send a test request.

The repo also has the Hostinger deploy workflow (`.github/workflows/deploy.yml`, set up with `tools/hostinger-secrets.sh`). It deploys `main` to the `production` environment, so do not point it at the client's live host until launch.

## Still needed from the client

- Lansdale ZIP code, fax and office hours. Live says "Sunnytown Pike" and "Landsdale"; the new site uses Sumneytown Pike, Lansdale.
- An estate planning page. Live has none.
- Who awarded the "Top Lawyer 2024" badge. It is not placed anywhere until that is known.
- Whether to keep the COVID-19 page.
- A different photo for Juvenile Justice. The live one (hands through cell bars) was left off on purpose.
- Newer articles. The latest post is from April 2020.

## After a deploy

- Run `wp rewrite flush` once. The News index pagination rule (`/news/page/2/`) is added at runtime and only takes effect after the rewrite rules are rebuilt. Without it, `/news/page/2/` and later pages return 404 because the category base is also `news`.
