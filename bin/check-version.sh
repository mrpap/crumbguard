#!/usr/bin/env bash
# Release version check.
#
#   bin/check-version.sh            the four version places agree; prints the version
#   bin/check-version.sh <git-ref>  ...and the version is higher than the one at <git-ref> (e.g. origin/main)
#
# The four places: the plugin header "Version:", CRUMBGUARD_VERSION, readme.txt
# "Stable tag:" and a "= X.Y.Z =" entry under == Changelog == in readme.txt.
set -euo pipefail
cd "$(dirname "$0")/.."

MAIN=crumbguard.php
header_of() { sed -n 's/^[ *]*Version:[[:space:]]*//p' | head -n1 | tr -d '[:space:]'; }

HEADER="$(header_of <"$MAIN")"
CONSTANT="$(sed -n "s/^define( 'CRUMBGUARD_VERSION', '\([^']*\)' );/\1/p" "$MAIN" | head -n1)"
STABLE="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt | head -n1 | tr -d '[:space:]')"

fail=0
err() { echo "::error::$*" >&2; fail=1; }

[ -n "$HEADER" ] || err "No Version: header in $MAIN."
[ "$HEADER" = "$CONSTANT" ] || err "$MAIN: Version: $HEADER but CRUMBGUARD_VERSION $CONSTANT."
[ "$HEADER" = "$STABLE" ] || err "readme.txt: Stable tag: $STABLE but the plugin is version $HEADER."
if ! sed -n '/^== Changelog ==/,$p' readme.txt | grep -qx "= ${HEADER//./\\.} ="; then
	err "readme.txt: no changelog entry \"= $HEADER =\" under == Changelog ==."
fi

if [ "${1:-}" != "" ]; then
	BASE="$(git show "$1:$MAIN" 2>/dev/null | header_of || true)"
	if [ -n "$BASE" ]; then
		if [ "$BASE" = "$HEADER" ] || [ "$(printf '%s\n%s\n' "$BASE" "$HEADER" | sort -V | tail -n1)" != "$HEADER" ]; then
			err "Version $HEADER is not higher than $BASE on $1. Raise the version before merging into main."
		fi
	fi
fi

[ "$fail" = 0 ] || exit 1
echo "$HEADER"
