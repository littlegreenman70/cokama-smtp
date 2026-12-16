#!/usr/bin/env bash
# Shared strip rules: remove development files from a staged plugin folder
# before zipping. Keeps each package's LICENSE.
#
# Usage: bin/strip-dev-files.sh <staged-plugin-dir>

set -euo pipefail

DIR="${1:?usage: strip-dev-files.sh <staged-plugin-dir>}"
[[ -d "${DIR}" ]] || { echo "Not a directory: ${DIR}" >&2; exit 1; }

# Root-level development folders and files.
find "${DIR}" -mindepth 1 -maxdepth 1 \
	\( -name 'tests' -o -name 'test' -o -name 'Tests' -o -name 'docs' -o -name 'doc' \
	-o -name 'examples' -o -name 'bin' -o -name 'node_modules' -o -name '.github' \
	-o -name '.git' -o -name 'e2e' -o -name 'screenshots' -o -name 'playwright-report' \
	-o -name 'test-results' -o -name 'build' -o -name 'composer.lock' \
	-o -name 'package*.json' -o -name 'playwright*' -o -name 'AGENTS.md' \
	-o -name 'CLAUDE.md' -o -name 'PROMPT*' -o -name 'NIGHTLY*' -o -name 'REPORT*' \
	-o -name 'GLOSSARY.md' \) \
	-exec rm -rf {} +

# Root-level metadata files.
find "${DIR}" -mindepth 1 -maxdepth 1 -type f \
	\( -name '.git*' -o -name '.DS_Store' -o -name '*.log' -o -name 'phpunit*' \
	-o -name 'phpcs*' -o -name 'phpstan*' -o -name 'psalm*' \
	-o -name '.editorconfig' -o -name '.travis.yml' -o -name '*.zip' \) -delete

# Development files inside bundled vendor folders.
for VDIR in "${DIR}/vendor" "${DIR}/vendor-prefixed"; do
	[[ -d "${VDIR}" ]] || continue

	find "${VDIR}" -type d \
		\( -name 'test' -o -name 'tests' -o -name 'Tests' -o -name 'docs' -o -name 'doc' \
		-o -name 'examples' -o -name '.github' -o -name '.git' -o -name 'PHPUnit' \) \
		-prune -exec rm -rf {} +

	find "${VDIR}" -type f \
		\( -name 'phpunit*' -o -name 'phpcs*' -o -name 'phpstan*' -o -name 'psalm*' \
		-o -name '.editorconfig' -o -name '.gitattributes' -o -name '.gitignore' \
		-o -name '.travis.yml' -o -name 'composer.json' -o -name 'composer.lock' \
		-o -name 'CHANGELOG*' -o -name 'UPGRADE*' -o -name 'CONTRIBUTING*' \
		-o -name 'Makefile' -o -name '*.dist' -o -name '.php-cs-fixer*' \
		-o -name 'REPORT*' -o -name 'PROMPT*' -o -name 'NIGHTLY*' -o -name 'AGENTS.md' \
		-o -name 'CLAUDE.md' -o -name 'GLOSSARY.md' \
		-o -name '*.map' -o -name '.DS_Store' -o -name '*.log' \) -delete
done

# Any leftover dotfiles or logs anywhere (never touch LICENSE).
find "${DIR}" -name '.DS_Store' -delete
find "${DIR}" -name '*.log' -delete
find "${DIR}" -name '*.map' -delete
