#!/usr/bin/env bash
# Build a release from a temp copy; the dev checkout is never modified (except build/, which is git-ignored).
#
#   bin/build-zip.sh          GitHub release:  build/crumbguard.zip
#                             Includes the GitHub update checker and the "Update URI" header, so sites
#                             installed from GitHub keep updating from GitHub releases.
#   bin/build-zip.sh wporg    WordPress.org:   build/crumbguard-wporg.zip and the unpacked
#                             build/wporg/crumbguard/ (what is sent to the plugin directory).
#                             No update checker, no vendor/, no "Update URI": WordPress.org updates it.
#                             No bundled translations: translate.wordpress.org provides them.
set -euo pipefail

TARGET="${1:-github}"
case "$TARGET" in
	github | wporg) ;;
	*) echo "Unknown target: $TARGET (use github or wporg)" >&2; exit 1 ;;
esac

SLUG=crumbguard
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

mkdir -p "$ROOT/build"
if [ "$TARGET" = github ]; then
	ZIP="$ROOT/build/$SLUG.zip"
else
	ZIP="$ROOT/build/$SLUG-wporg.zip"
	rm -rf "$ROOT/build/wporg"
fi
rm -f "$ZIP"

# 1. Temp copy without dev-only trees, then production dependencies (GitHub build only).
rsync -a --exclude=vendor --exclude=node_modules --exclude=build --exclude=tests/.wp-core --exclude=.git "$ROOT/" "$TMP/src/"
if [ "$TARGET" = github ]; then
	(cd "$TMP/src" && composer install --no-dev --optimize-autoloader --no-interaction -n --no-progress)
fi

# 2. Compiled translations (also tracked in git, regenerated in the copy only).
(cd "$TMP/src" && wp i18n make-mo languages && wp i18n make-php languages)

# 3. Stage runtime files only.
STAGE="$TMP/stage/$SLUG"
mkdir -p "$STAGE"
rsync -a --exclude-from="$TMP/src/.distignore" "$TMP/src/" "$STAGE/"

# 4. WordPress.org does not allow self-updaters: leave out the updater, its library, the
#    "Update URI" header and the readme line about the update filter. The plugin runs without them.
if [ "$TARGET" = wporg ]; then
	rm -rf "$STAGE/vendor" "$STAGE/includes/class-updater.php"
	sed -i.bak '/^ \* Update URI:/d' "$STAGE/$SLUG.php" && rm "$STAGE/$SLUG.php.bak"
	sed -i.bak '/_update_repo`/d' "$STAGE/readme.txt" && rm "$STAGE/readme.txt.bak"
	# Translations come from translate.wordpress.org, which WordPress loads on its own.
	rm -rf "$STAGE/languages"
	sed -i.bak '/^ \* Domain Path:/d' "$STAGE/$SLUG.php" && rm "$STAGE/$SLUG.php.bak"
	sed -i.bak "/add_action( 'init', array( \$this, 'load_translations' ) )/d" "$STAGE/includes/class-plugin.php" && rm "$STAGE/includes/class-plugin.php.bak"
	perl -0pi -e 's/\t\/\*\*\n\t \* Load the translations bundled.*?\n\t\}\n\n//s' "$STAGE/includes/class-plugin.php"
fi

# 5. Zip (and, for WordPress.org, the unpacked folder the deploy sends).
(cd "$TMP/stage" && zip -rq "$ZIP" "$SLUG")
if [ "$TARGET" = wporg ]; then
	mkdir -p "$ROOT/build/wporg"
	cp -R "$STAGE" "$ROOT/build/wporg/"
fi

echo "Built $ZIP"
