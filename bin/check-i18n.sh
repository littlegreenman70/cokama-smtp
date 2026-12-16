#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"

if [[ ! -x vendor/bin/phpcs ]]; then
	echo "vendor/bin/phpcs is missing. Run composer install first." >&2
	exit 1
fi

echo "== WordPress.WP.I18n =="
vendor/bin/phpcs --standard=phpcs.xml.dist --sniffs=WordPress.WP.I18n --report=full -q || {
	echo "WordPress.WP.I18n failed." >&2
	exit 1
}

echo "== JavaScript string literals =="
python3 - "${ROOT}" <<'JSPY'
import pathlib, re, sys

root = pathlib.Path(sys.argv[1])
skip_parts = {'node_modules', 'vendor', 'vendor-prefixed', 'build', 'tests', 'docs', 'bin', 'languages', '.git', 'test-results'}
files = []
for path in sorted(root.rglob('*.js')):
    rel = path.relative_to(root)
    if any(part in skip_parts for part in rel.parts):
        continue
    files.append(path)

gettext = re.compile(r'\b(__|_n|_x|_nx|sprintf|wp\.i18n\.(?:__|_n|_x|_nx|sprintf))\s*\(')
sinks = [
    re.compile(r'\.(?:textContent|innerHTML|placeholder)\s*=\s*([\'"`])([^\'"`]*[A-Za-z][^\'"`]*)\1'),
    re.compile(r'\.setAttribute\s*\(\s*[\'"](?:placeholder|aria-label)[\'"]\s*,\s*([\'"`])([^\'"`]*[A-Za-z][^\'"`]*)\1'),
    re.compile(r'\.(?:placeholder|ariaLabel)\s*=\s*([\'"`])([^\'"`]*[A-Za-z][^\'"`]*)\1'),
    re.compile(r'\balert\s*\(\s*([\'"`])([^\'"`]*[A-Za-z][^\'"`]*)\1'),
]
offenders = []
for path in files:
    lines = path.read_text(errors='ignore').splitlines()
    for number, line in enumerate(lines, 1):
        if gettext.search(line):
            continue
        for pattern in sinks:
            match = pattern.search(line)
            if not match:
                continue
            literal = match.group(2)
            if '${' in literal:
                continue
            text = re.sub(r'<[^>]*>', ' ', literal)
            text = re.sub(r'&\w+;', ' ', text)
            if not re.search(r'[A-Za-z]{2,}', text):
                continue
            offenders.append(f'{path.relative_to(root)}:{number}: {line.strip()}')
            break

if offenders:
    print('Unwrapped JavaScript user-facing strings:')
    for item in offenders:
        print(item)
    sys.exit(1)
print('0 unwrapped JavaScript user-facing strings (' + str(len(files)) + ' files checked)')
JSPY
