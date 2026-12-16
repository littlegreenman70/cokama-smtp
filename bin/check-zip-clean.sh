#!/usr/bin/env bash
# Verify a built plugin zip contains no development files and no Freemius code.
#
# Usage: bin/check-zip-clean.sh <path-to.zip> [expected-slug]

set -euo pipefail

ZIP="${1:?usage: check-zip-clean.sh <path-to.zip> [expected-slug]}"
EXPECTED="${2:-}"
[[ -f "${ZIP}" ]] || { echo "FAIL: zip not found: ${ZIP}" >&2; exit 1; }

TMP="$(mktemp -d)"
trap 'rm -rf "${TMP}"' EXIT

unzip -q "${ZIP}" -d "${TMP}"
mapfile_or_read() { :; }

TOP_COUNT="$(find "${TMP}" -mindepth 1 -maxdepth 1 -type d | wc -l | tr -d ' ')"
ROOT_FILE_COUNT="$(find "${TMP}" -mindepth 1 -maxdepth 1 ! -type d | wc -l | tr -d ' ')"
if [[ "${TOP_COUNT}" != "1" || "${ROOT_FILE_COUNT}" != "0" ]]; then
	echo "FAIL: zip must contain exactly one top-level folder (${ZIP})" >&2
	exit 1
fi
SLUG="$(find "${TMP}" -mindepth 1 -maxdepth 1 -type d -exec basename {} \;)"
if [[ -n "${EXPECTED}" && "${SLUG}" != "${EXPECTED}" ]]; then
	echo "FAIL: top-level folder is ${SLUG}, expected ${EXPECTED}" >&2
	exit 1
fi
DIR="${TMP}/${SLUG}"

BAD=0
flag() { echo "FAIL [${SLUG}]: $*" >&2; BAD=1; }

# Root-level folders and files that must not ship.
ROOT_BAD="$(find "${DIR}" -mindepth 1 -maxdepth 1 \
	\( -name 'tests' -o -name 'test' -o -name 'Tests' -o -name 'bin' -o -name 'node_modules' \
	-o -name '.github' -o -name '.git*' -o -name 'docs' -o -name 'doc' -o -name 'examples' \
	-o -name 'e2e' -o -name 'screenshots' -o -name 'playwright*' -o -name 'test-results' \
	-o -name 'test-results' -o -name 'composer.lock' -o -name 'package*.json' \
	-o -name 'build' -o -name '*.log' -o -name '.DS_Store' -o -name 'phpunit*' \
	-o -name 'phpcs*' -o -name 'phpstan*' -o -name 'psalm*' -o -name 'AGENTS.md' \
	-o -name 'CLAUDE.md' -o -name 'PROMPT*' -o -name 'NIGHTLY*' -o -name 'REPORT*' \) -print)"
[[ -z "${ROOT_BAD}" ]] || { echo "${ROOT_BAD}" >&2; flag "development files in plugin root"; }

# Nested development folders anywhere in the bundle.
NESTED_DIRS="$(find "${DIR}" -mindepth 2 -type d \
	\( -name 'test' -o -name 'tests' -o -name 'Tests' -o -name 'docs' -o -name 'doc' \
	-o -name 'examples' -o -name '.github' -o -name '.git' -o -name 'PHPUnit' \) -print)"
[[ -z "${NESTED_DIRS}" ]] || { echo "${NESTED_DIRS}" >&2; flag "development folders nested in zip"; }

# Development files anywhere in the bundle.
BAD_FILES="$(find "${DIR}" -type f \
	\( -name '.DS_Store' -o -name '*.log' -o -name '*.map' -o -name 'phpunit*' \
	-o -name 'phpcs*' -o -name 'phpstan*' -o -name 'psalm*' -o -name '.editorconfig' \
	-o -name '.gitattributes' -o -name '.gitignore' -o -name '.travis.yml' \
	-o -name 'CHANGELOG*' -o -name 'UPGRADE*' -o -name 'CONTRIBUTING*' -o -name 'Makefile' \
	-o -name 'REPORT*' -o -name 'PROMPT*' -o -name 'NIGHTLY*' -o -name 'AGENTS.md' \
	-o -name 'CLAUDE.md' -o -name 'GLOSSARY.md' \
	-o -name '*.dist' -o -name '.php-cs-fixer*' -o -name '*.zip' \) -print)"
[[ -z "${BAD_FILES}" ]] || { echo "${BAD_FILES}" >&2; flag "development files in zip"; }

# Composer manifests of vendored packages (root manifest is allowed).
for VDIR in "${DIR}/vendor" "${DIR}/vendor-prefixed"; do
	[[ -d "${VDIR}" ]] || continue
	MANIFESTS="$(find "${VDIR}" -type f \( -name 'composer.json' -o -name 'composer.lock' \) -print)"
	[[ -z "${MANIFESTS}" ]] || { echo "${MANIFESTS}" >&2; flag "vendored composer manifests"; }
done

# No Freemius references in member names or file contents.
FREEMIUS_NAMES="$(cd "${DIR}" && find . -iname '*freemius*' -print)"
[[ -z "${FREEMIUS_NAMES}" ]] || { echo "${FREEMIUS_NAMES}" >&2; flag "Freemius filenames found"; }
FREEMIUS_TEXT="$(grep -r -a -i -l 'freemius' "${DIR}" || true)"
[[ -z "${FREEMIUS_TEXT}" ]] || { echo "${FREEMIUS_TEXT}" >&2; flag "Freemius text found"; }

FILES="$(find "${DIR}" -type f | wc -l | tr -d ' ')"
BYTES="$(stat -f%z "${ZIP}" 2>/dev/null || stat -c%s "${ZIP}")"

if [[ "${BAD}" != "0" ]]; then
	echo "FAIL: ${SLUG} files=${FILES} zip_bytes=${BYTES}" >&2
	exit 1
fi
echo "CLEAN: ${SLUG} files=${FILES} zip_bytes=${BYTES}"
