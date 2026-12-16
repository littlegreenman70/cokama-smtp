#!/usr/bin/env bash
# Rebuild languages/cokama-smtp.pot (including bundled core strings) and JS JSON files.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"
SLUG="cokama-smtp"
mkdir -p languages
wp i18n make-pot . "languages/${SLUG}.pot" --domain="${SLUG}" \
	--include="${SLUG}.php,uninstall.php,src,assets,vendor-prefixed" \
	--exclude=vendor,build,tests,bin,.github,.wordpress-org,assets/vendor,node_modules
python3 - "languages/${SLUG}.pot" <<'POTPY'
import sys
from pathlib import Path
p = Path(sys.argv[1])
t = p.read_text()
p.write_text(t.replace('plugin/iworksie-', 'plugin/cokama-'))
POTPY
if compgen -G "languages/${SLUG}-*.po" > /dev/null; then
	wp i18n make-json languages --no-purge --domain="${SLUG}"
fi
