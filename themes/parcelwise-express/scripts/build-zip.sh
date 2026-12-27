#!/usr/bin/env bash
# Builds the theme zip to upload in WordPress (Appearance → Themes → Add New → Upload Theme).
# The zip holds one folder named after the theme's slug with the committed theme files only:
# the checks, tests and tools marked export-ignore in .gitattributes are left out.
#
# Usage: bash scripts/build-zip.sh   (or npm run build:zip)  ->  dist/<slug>.zip
set -euo pipefail

cd "$(dirname "$0")/.."
slug="$(sed -n 's/^Text Domain: *//p' style.css | tr -d '\r' | head -n 1)"
version="$(sed -n 's/^Version: *//p' style.css | tr -d '\r' | head -n 1)"
if [ -z "$slug" ] || [ -z "$version" ]; then
	echo "style.css needs a Text Domain and a Version." >&2
	exit 1
fi
if [ -n "$(git status --porcelain -- . ':!dist')" ]; then
	echo "Note: uncommitted changes are not in the zip (it is built from the last commit)." >&2
fi

mkdir -p dist
git archive --format=zip --prefix="$slug/" -o "dist/$slug.zip" HEAD
echo "dist/$slug.zip ($slug $version, $(git archive HEAD | tar -t | grep -vc '/$') files)"
