#!/usr/bin/env bash
# Verify a release zip contains only runtime files and the right update channel.
#
#   bin/check-zip.sh [zip] [github|wporg]
#
# github (default): must contain the GitHub update checker and the "Update URI" header.
# wporg:            must contain neither (WordPress.org does not allow self-updaters), and no
#                   bundled translations or load_plugin_textdomain (translate.wordpress.org provides them).
set -euo pipefail

ZIP="${1:-build/crumbguard.zip}"
TARGET="${2:-github}"
SLUG=crumbguard
[ -f "$ZIP" ] || { echo "Zip not found: $ZIP" >&2; exit 1; }

LIST="$(unzip -Z1 "$ZIP")"
fail=0

bad="$(grep -E '(^|/)(docs|tests|node_modules|\.github|\.wordpress-org|planning|\.claude|\.git)(/|$)|\.md$|composer\.json|phpunit|CLAUDE|(^|/)\.DS_Store$|(^|/)phpcs\.xml|(^|/)package\.json$' <<<"$LIST" || true)"
if [ -n "$bad" ]; then
	echo "Forbidden entries in zip:" >&2
	printf '%s\n' "$bad" >&2
	fail=1
fi

need=("$SLUG/$SLUG.php" "$SLUG/readme.txt")
if [ "$TARGET" = github ]; then
	need+=("$SLUG/languages/$SLUG-sv_SE.mo" "$SLUG/vendor/yahnis-elsts/" "$SLUG/includes/class-updater.php")
fi
for entry in "${need[@]}"; do
	if ! grep -qF -- "$entry" <<<"$LIST"; then
		echo "Missing required entry: $entry" >&2
		fail=1
	fi
done

if [ "$TARGET" = github ]; then
	if ! unzip -p "$ZIP" "$SLUG/$SLUG.php" | grep -q '^ \* Update URI:'; then
		echo "GitHub build lacks the Update URI header." >&2
		fail=1
	fi
else
	if grep -qE '(^|/)vendor/|class-updater\.php' <<<"$LIST"; then
		echo "WordPress.org build contains the updater or vendor/." >&2
		fail=1
	fi
	if unzip -p "$ZIP" | grep -aqE 'PluginUpdateChecker|Update URI:|_update_repo'; then
		echo "WordPress.org build still mentions the update checker or an Update URI." >&2
		fail=1
	fi
	if grep -qE '(^|/)languages/' <<<"$LIST"; then
		echo "WordPress.org build contains bundled translations." >&2
		fail=1
	fi
	if unzip -p "$ZIP" | grep -aqE 'load_plugin_textdomain|Domain Path:|ob_start\( array'; then
		echo "WordPress.org build still loads its own translations or opens an output buffer." >&2
		fail=1
	fi
fi

[ "$fail" -eq 0 ] || exit 1
echo "zip OK ($TARGET)"
