# Staging package

Everything needed to put the theme and its starting content on a **staging** WordPress site.

```
package/
  install.sh            Run on the server. Installs the theme, imports content and photos.
  build-package.sh      Run on your machine. Builds the theme zip and collects content and photos.
  theme/                wp-bradleygoldsmithlaw.zip (built)
  content/              theme-content.json and media/ (built, not in git)
  VERSION               Commit and time the package was built from
```

The built files are not in git. The copy and photos belong to the client and some photos are licensed stock, and this repository is public. Build the package locally or download it from wherever the team stores it.

## Make the package (your machine)

Needs git, Node 22, Composer, PHP 8.3 and Python 3. Commit your work first: the theme is built from the last commit.

```bash
bash package/build-package.sh --export /path/to/bgl-import
```

`bgl-import` is the folder made by `tools/export-live.py` (a `content.json` and a `media/` folder). The script copies it as `theme-content.json`, keeps only the photos the site uses, builds the theme the way the deploy workflow does, and writes `dist/bgl-staging-package-<commit>.zip`.

## Install on staging (the server)

1. Take a backup of the database and uploads.
2. Upload and unzip `bgl-staging-package-*.zip`. You get a `package/` folder.
3. Over SSH, from inside it:

```bash
bash install.sh /path/to/wordpress
```

Options: `--yes` skips the backup question, `--clean` also trashes WordPress's sample content, `--keep-content` leaves `bgl-import` in the web root (not recommended).

The script:

1. Checks WP-CLI, WordPress, PHP 8.2 or newer and the package.
2. Stops if the site is `bradleygoldsmithlaw.com`. It is for staging only.
3. Installs and activates the theme.
4. Copies the content and photos to `bgl-import`.
5. Runs `tools/import-content.php`: pages, articles with their excerpts, search titles, descriptions and tags, attorneys, menus, widgets and photos.
6. Flushes permalinks and caches, checks the home, Contact, Resources and Accessibility pages, and deletes `bgl-import`.

It is safe to run again. Items are matched by slug and updated in place.

## After installing

1. Settings > Theme Settings: confirm the phone numbers, the form inbox, and add any Google keys. See `docs/admin-guide.md`.
2. Send a test consultation request.
3. Install and set up Rank Math (title patterns, sitemap, Search Console).
4. Click through every page and the News filter on a phone.
5. Items marked CONFIRM in `docs/project-brief.md` still need the client's answer before launch.

## Content that needs the client's sign-off

- The Accessibility Statement.
- The Estate Planning page copy and the Resources glossary: attorney review.
- Lansdale ZIP, fax and hours; Wyomissing hours.

Do not launch before these are approved.
