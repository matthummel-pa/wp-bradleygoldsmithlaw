#!/usr/bin/env bash
#
# Install the Bradley Goldsmith Law theme and its starting content on a STAGING WordPress site.
#
# Run it on the server (over SSH) from inside the unpacked package folder:
#
#   bash install.sh /path/to/wordpress            # asks you to confirm a backup first
#   bash install.sh /path/to/wordpress --yes      # no questions (for scripts)
#   bash install.sh /path/to/wordpress --clean    # also trash WordPress's sample content
#
# What it does, in order:
#   1. Checks WP-CLI, WordPress, the PHP version and that the package is complete.
#   2. Refuses to run on the live domain.
#   3. Installs and activates the theme from theme/*.zip.
#   4. Copies content/theme-content.json and content/media to <site>/bgl-import.
#   5. Runs the content importer (pages, articles, attorneys, menus, widgets, photos).
#   6. Flushes permalinks and caches.
#   7. Deletes <site>/bgl-import again, because it is inside the web root. Use --keep-content to keep it.
#
# Safe to run again: the importer matches by slug and updates in place. Pages the importer should not
# overwrite after someone edits them are described in docs/migration.md.

set -euo pipefail

PRODUCTION_HOSTS="bradleygoldsmithlaw.com www.bradleygoldsmithlaw.com"
THEME_SLUG="wp-bradleygoldsmithlaw"

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
wp_path=""
assume_yes=0
keep_content=0
clean=0
allow_production=0

say()  { printf '\n==> %s\n' "$*"; }
note() { printf '    %s\n' "$*"; }
fail() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

for arg in "$@"; do
  case "$arg" in
    --yes) assume_yes=1 ;;
    --keep-content) keep_content=1 ;;
    --clean) clean=1 ;;
    --allow-production) allow_production=1 ;;
    -h|--help) sed -n '2,23p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 0 ;;
    -*) fail "Unknown option: $arg (try --help)" ;;
    *) [ -z "$wp_path" ] && wp_path="$arg" || fail "Only one WordPress path is expected." ;;
  esac
done

[ -n "$wp_path" ] || fail "Give the path to the WordPress folder, for example: bash install.sh /home/user/public_html"
wp_path="${wp_path%/}"

# ---------- 1. Checks ----------
say "Checking the server and the package"

command -v wp >/dev/null 2>&1 || fail "WP-CLI (wp) is not installed or not on PATH."
WP=(wp --path="$wp_path" --skip-plugins --skip-themes)

"${WP[@]}" core is-installed >/dev/null 2>&1 || fail "No WordPress install found at $wp_path (wp core is-installed failed)."

php_version="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
php -r 'exit(version_compare(PHP_VERSION, "8.2", ">=") ? 0 : 1);' || fail "PHP 8.2 or newer is needed. This server has $php_version."
note "PHP $php_version, WordPress $("${WP[@]}" core version)"

zip_file="$(ls "$here"/theme/*.zip 2>/dev/null | head -1 || true)"
[ -n "$zip_file" ] || fail "No theme zip in $here/theme. Run package/build-package.sh first, or copy the zip there."
[ -f "$here/content/theme-content.json" ] || fail "content/theme-content.json is missing. See content/README.md."
[ -d "$here/content/media" ] || fail "content/media is missing. See content/README.md."
note "Theme: $(basename "$zip_file")"
note "Content: theme-content.json and $(find "$here/content/media" -type f | wc -l | tr -d ' ') media files"

# ---------- 2. Never the live site ----------
site_url="$("${WP[@]}" option get siteurl)"
site_host="$(printf '%s' "$site_url" | sed -E 's#^[a-z]+://([^/:]+).*#\1#')"
for blocked in $PRODUCTION_HOSTS; do
  if [ "$site_host" = "$blocked" ] && [ "$allow_production" -ne 1 ]; then
    fail "This looks like the live site ($site_host). This installer is for staging. Stopping."
  fi
done
note "Target: $site_url"

# ---------- Backup reminder ----------
if [ "$assume_yes" -ne 1 ]; then
  printf '\nThis replaces the active theme and creates or updates pages, posts, menus and widgets on %s.\n' "$site_url"
  printf 'Have you taken a backup of the database and uploads? Type yes to continue: '
  read -r answer
  [ "$answer" = "yes" ] || fail "Stopped. Take a backup and run it again."
fi

# ---------- 3. Theme ----------
say "Installing the theme"
"${WP[@]}" theme install "$zip_file" --force --activate
note "Active theme: $("${WP[@]}" theme list --status=active --field=name)"

# ---------- 4. Content ----------
say "Copying the content into place"
import_dir="$wp_path/bgl-import"
cleanup() {
  if [ "$keep_content" -ne 1 ] && [ -d "$import_dir" ]; then
    rm -rf "$import_dir"
    note "Removed $import_dir (it was inside the web root)."
  fi
}
trap cleanup EXIT

mkdir -p "$import_dir"
cp "$here/content/theme-content.json" "$import_dir/theme-content.json"
mkdir -p "$import_dir/media"
cp -R "$here/content/media/." "$import_dir/media/"

# ---------- 5. Import ----------
say "Running the importer (this can take a few minutes: it adds every photo to the media library)"
importer_args=()
[ "$clean" -eq 1 ] && importer_args+=(clean)
# Plugins and themes are loaded for this step so the theme's own code and blocks are available.
wp --path="$wp_path" eval-file "wp-content/themes/$THEME_SLUG/tools/import-content.php" "${importer_args[@]}"

# ---------- 6. Permalinks and caches ----------
say "Flushing permalinks and caches"
wp --path="$wp_path" rewrite flush --hard 2>/dev/null || wp --path="$wp_path" rewrite flush
wp --path="$wp_path" cache flush >/dev/null 2>&1 || true

# ---------- Verify ----------
say "Checking the result"
front="$(wp --path="$wp_path" option get page_on_front)"
pages="$(wp --path="$wp_path" post list --post_type=page --post_status=publish --format=count)"
posts="$(wp --path="$wp_path" post list --post_type=post --post_status=publish --format=count)"
bios="$(wp --path="$wp_path" post list --post_type=attorney --post_status=publish --format=count)"
note "Front page ID: $front   Pages: $pages   Articles: $posts   Attorneys: $bios"
[ "$front" != "0" ] || fail "The front page was not set. Check the importer output above."

if command -v curl >/dev/null 2>&1; then
  for path in "/" "/contact/" "/resources/" "/accessibility/"; do
    code="$(curl -s -o /dev/null -w '%{http_code}' -L "${site_url%/}$path" || echo "000")"
    note "$path -> HTTP $code"
  done
fi

say "Done"
note "Next: open ${site_url%/}/wp-admin/options-general.php?page=bgl-settings and finish the checklist in package/README.md."
note "Remember: add the Hostinger deploy secrets before merging to main, and set the SEO plugin's title patterns."
