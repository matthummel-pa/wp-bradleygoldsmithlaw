# Troubleshooting

Start with the symptom. Commands use WP-CLI (`wp`); on a WordPress Studio site use `studio wp` from the site folder.

## The site shows a white screen or "critical error" after installing the theme

The theme needs two folders that are not in git: `vendor/` (PHP packages) and `public/build/` (compiled CSS and JS). A zip made by `package/build-package.sh` or by the deploy workflow includes both. A plain GitHub download does not.

1. Check that `wp-content/themes/wp-bradleygoldsmithlaw/vendor/autoload.php` exists.
2. Check that `public/build/manifest.json` exists.
3. If either is missing, install the package zip, or run `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build` in the theme folder.
4. The server needs PHP 8.2 or newer (8.3 recommended). Check with `php -v`.

## Pages show as 404 after deploy or import

Permalinks need a refresh: `wp rewrite flush --hard`, or Settings > Permalinks > Save. Article URLs use `/%category%/%postname%/` with the category base `news`. The importer sets this.

## `/news/page/2/` is 404

Not used any more. The News page lists every article on one page. If an old link exists, flush permalinks.

## News topic buttons reload the page or do nothing

1. Hard refresh (Ctrl+Shift+R). A cached old script is the usual cause.
2. Confirm `public/build` is from the latest build (`npm run build`).
3. With JavaScript off the buttons are plain links to each topic page. That is expected.

## Article cards show no summary

The card shows the **Excerpt** only. Write one in the article's settings, or re-run the importer, which fills the excerpts from `tools/post-seo.json`.

## Search results show the wrong title or description

- With Rank Math active, edit them in the SEO panel (`rank_math_title`, `rank_math_description`).
- Without an SEO plugin the theme uses the values stored by the importer, then the excerpt.
- Google can take days to show a change. Request indexing in Search Console.

## The consultation form says it sent but no email arrives

1. Check the inboxes in Settings > Theme Settings > Consultation form.
2. Check spam. Hosts often need SMTP for reliable delivery. Install a mail plugin that sends through the host's mailer, then send a test.
3. Five requests an hour per IP is the limit; wait and retry.

## Google reviews or maps are blank

Reviews need a Places API key and Place IDs. Maps need a Maps Embed API key. Without them the site shows links instead. Check the key's API restrictions and that the billing account is active in Google Cloud.

## Analytics shows nothing

1. A Tag Manager or GA4 ID must be set in Theme Settings.
2. Editors and administrators are never measured. Test in a private window while logged out.
3. If "Wait for visitor consent" is on, the cookie banner must grant analytics first.

## The importer says it cannot read the content file

It looks for `theme-content.json`, then `content.json`, in the `bgl-import` folder in the WordPress root. Copy the file there, with a `media/` folder beside it. The staging installer does this for you.

## Importer overwrote a page I edited

Pages edited and approved in the editor carry a protection flag and are skipped. If a page lost its edits, restore it from Revisions (Pages > the page > Revisions), then ask for the flag to be set.

## The deploy workflow fails

The GitHub Actions deploy needs these secrets and variables, set once: `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_PORT`, `HOSTINGER_SSH_USER`, `HOSTINGER_SSH_KEY`, `HOSTINGER_WP_PATH` and the variables `SITE_URL`, `THEME_SLUG`. A failed health check rolls back on its own. To roll back by hand, run Actions > Deploy > Run workflow with an older commit.

## Local site problems

- After editing a Blade file: `studio wp acorn view:clear`.
- Hot reload: `npm run dev`.
- Composer or PHP complains about `openssl` or `mbstring`: use a PHP with those extensions enabled.

## Still stuck

Collect: the page address, what you expected, what happened, the time, and any message shown. Send it with the README's support contact.
