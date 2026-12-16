#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
export TZ=UTC
install -d "$work/css/recipe-lab"
install -m 0644 files_recipelab.xml script.php "$work/"
install -m 0644 css/user.css "$work/css/"
install -m 0644 css/recipe-lab/*.svg "$work/css/recipe-lab/"
(cd "$work" && {
  files=(files_recipelab.xml script.php css/user.css css/recipe-lab/*.svg)
  touch -t 202601010000 "${files[@]}"
  zip -q -0 -X recipelab-1.1.0.zip "${files[@]}"
})
mv "$work/recipelab-1.1.0.zip" .
sha256sum recipelab-1.1.0.zip
