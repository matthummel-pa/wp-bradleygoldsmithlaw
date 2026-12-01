#!/usr/bin/env bash
#
# Build the staging package: a production build of the theme as a zip, plus the content and photos the installer needs.
#
#   bash package/build-package.sh --export /path/to/bgl-import
#
# Options:
#   --export DIR   Folder made by tools/export-live.py (content.json and media/). Default: ~/Studio/wp-bradleygoldsmithlaw/bgl-import
#   --no-content   Build only the theme zip. Leaves package/content as it is.
#   --no-archive   Do not make the single dist/ archive at the end.
#   --php-dir DIR  Folder holding a php.ini with the openssl and mbstring extensions, for machines (often Windows) whose
#                  default PHP lacks them and so cannot run Composer. Used only if Composer fails without it.
#                  Default: ~/.cache/playbook-php
#
# The theme is built from the last COMMIT (git archive), in a temporary folder, with production-only Composer
# packages and a fresh npm build, so it matches what the deploy workflow would ship. Commit first.
#
# What this writes (all of it is git-ignored, because the content and photos belong to the client and some are licensed stock):
#   package/theme/wp-bradleygoldsmithlaw.zip
#   package/content/theme-content.json
#   package/content/media/...
#   dist/bgl-staging-package-<commit>.zip     (the whole package folder, ready to upload)

set -euo pipefail

THEME_SLUG="wp-bradleygoldsmithlaw"
repo="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
pkg="$repo/package"
export_dir="$HOME/Studio/wp-bradleygoldsmithlaw/bgl-import"
with_content=1
with_archive=1
php_dir="$HOME/.cache/playbook-php"

say()  { printf '\n==> %s\n' "$*"; }
note() { printf '    %s\n' "$*"; }
fail() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

while [ $# -gt 0 ]; do
  case "$1" in
    --export) export_dir="${2:?--export needs a folder}"; shift 2 ;;
    --no-content) with_content=0; shift ;;
    --no-archive) with_archive=0; shift ;;
    --php-dir) php_dir="${2:?--php-dir needs a folder}"; shift 2 ;;
    -h|--help) sed -n '2,20p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) fail "Unknown option: $1 (try --help)" ;;
  esac
done

for tool in git node npm composer php; do
  command -v "$tool" >/dev/null 2>&1 || fail "$tool is needed but was not found."
done
PY="$(command -v python3 || command -v python || true)"
[ -n "$PY" ] || fail "Python is needed to write zip files (zip is not available everywhere)."

cd "$repo"
sha="$(git rev-parse --short HEAD)"
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  note "Warning: you have uncommitted changes. The package is built from the last commit ($sha), so they are not in it."
fi

# A zip writer that works with or without the zip command. Usage: make_zip <folder-to-zip> <output.zip> <name-of-top-folder>
make_zip() {
  "$PY" - "$1" "$2" "$3" <<'PYEOF'
import os, sys, zipfile
src, out, top = sys.argv[1], sys.argv[2], sys.argv[3]
os.makedirs(os.path.dirname(out), exist_ok=True)
if os.path.exists(out):
    os.remove(out)
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for root, dirs, files in os.walk(src):
        dirs.sort()
        for name in sorted(files):
            full = os.path.join(root, name)
            rel = os.path.relpath(full, src).replace(os.sep, '/')
            z.write(full, f'{top}/{rel}')
print(out)
PYEOF
}

# ---------- Theme ----------
say "Building the theme from commit $sha"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
git archive HEAD | tar -x -C "$work"

# Composer on some machines exits 0 even when it fails, so the result is checked by looking for the files, not the exit code.
composer_install() {
  composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress >/dev/null 2>&1 || true
}

(
  cd "$work"
  composer_install
  if [ ! -f vendor/autoload.php ] && [ -f "$php_dir/php.ini" ]; then
    note "Composer could not run with the default PHP; retrying with $php_dir/php.ini"
    PHPRC="$php_dir" composer_install
  fi
  [ -f vendor/autoload.php ] || { echo "ERROR: Composer did not install the theme's PHP packages (vendor/autoload.php is missing). Check that PHP has the openssl extension, or use --php-dir." >&2; exit 1; }
  [ -d vendor/roots/acorn ] || { echo "ERROR: roots/acorn is missing from vendor." >&2; exit 1; }
  npm ci --silent
  npm run build --silent
)
[ -f "$work/public/build/manifest.json" ] || [ -f "$work/public/build/.vite/manifest.json" ] || fail "The build made no Vite manifest."

# The same files the deploy workflow ships (see .github/scripts/pack-theme.sh): no dev files, no sources for built assets.
stage="$work/_stage/$THEME_SLUG"
mkdir -p "$stage"
tar -C "$work" \
  --exclude='./_stage' --exclude='.git' --exclude='.github' --exclude='.claude' --exclude='node_modules' \
  --exclude='docs' --exclude='tests' --exclude='.env' --exclude='.env.*' --exclude='*.log' --exclude='*.zip' \
  --exclude='CLAUDE.md' --exclude='AGENTS.md' --exclude='.mcp.json' --exclude='phpcs.xml*' --exclude='phpstan*' \
  --exclude='composer.lock' --exclude='package.json' --exclude='package-lock.json' --exclude='vite.config.*' \
  --exclude='resources/js' --exclude='resources/css' --exclude='package' --exclude='dist' -cf - . | tar -C "$stage" -xf -

mkdir -p "$pkg/theme"
rm -f "$pkg/theme/"*.zip
make_zip "$stage" "$pkg/theme/$THEME_SLUG.zip" "$THEME_SLUG" >/dev/null
note "theme/$THEME_SLUG.zip ($(du -h "$pkg/theme/$THEME_SLUG.zip" | cut -f1))"

# ---------- Content and photos ----------
if [ "$with_content" -eq 1 ]; then
  say "Collecting the content and photos from $export_dir"
  [ -f "$export_dir/content.json" ] || [ -f "$export_dir/theme-content.json" ] || fail "No content.json in $export_dir. Run tools/export-live.py first."
  json="$export_dir/theme-content.json"
  [ -f "$json" ] || json="$export_dir/content.json"

  mkdir -p "$pkg/content/media"
  rm -rf "$pkg/content/media"/* "$pkg/content/theme-content.json"
  cp "$json" "$pkg/content/theme-content.json"

  # Only the photos the site actually uses: names written in the importer plus names listed in the content file.
  { grep -oE '[A-Za-z0-9_.()-]+\.(jpe?g|png|webp|gif|svg)' "$repo/tools/import-content.php" "$repo/tools/home-content.html" || true
    grep -oE '[A-Za-z0-9_.()-]+\.(jpe?g|png|webp|gif|svg)' "$json" || true
  } | sed 's#^.*:##' | sort -u > "$work/used-media.txt"

  copied=0
  while IFS= read -r name; do
    if [ -f "$export_dir/media/$name" ]; then
      cp "$export_dir/media/$name" "$pkg/content/media/$name"
      copied=$((copied + 1))
    fi
  done < "$work/used-media.txt"
  note "theme-content.json and $copied photos ($(du -sh "$pkg/content/media" | cut -f1))"
fi

# ---------- Version stamp and archive ----------
printf 'commit %s\nbuilt %s\n' "$sha" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > "$pkg/VERSION"

if [ "$with_archive" -eq 1 ]; then
  say "Making the archive"
  stage_pkg="$work/_pkg/package"
  mkdir -p "$stage_pkg"
  tar -C "$pkg" --exclude='.gitignore' -cf - . | tar -C "$stage_pkg" -xf -
  archive="$repo/dist/bgl-staging-package-$sha.zip"
  make_zip "$stage_pkg" "$archive" "package" >/dev/null
  note "dist/bgl-staging-package-$sha.zip ($(du -h "$archive" | cut -f1))"
fi

say "Done"
note "Upload the archive, unzip it on the staging server, then: bash package/install.sh /path/to/wordpress"
note "Do not commit package/content, package/theme/*.zip or dist/: they hold the client's copy and photos."
