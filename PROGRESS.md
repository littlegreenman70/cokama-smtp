# Progress

## 1.0.0 (2026-11-26)

- [x] Settings, encryption, wp-config constants
- [x] Microsoft 365 (Graph, client credentials), Google (Gmail API, OAuth), SMTP
- [x] Plain-English error translator (AADSTS, Graph, Google, SMTP)
- [x] Diagnostics: mailer, sign-in, From, SPF, DKIM, DMARC, secret expiry, recent failures, conflicts, stored secrets
- [x] Email log (capped), resend, failure + expiry alerts, admin notice
- [x] WP-CLI `wp iworksie-smtp test|status`
- [x] Unit + integration tests, CI matrix PHP 7.4–8.3 × WP 6.5–latest
- [ ] Real-tenant test (Microsoft 365 and Google) by Cormac
- [ ] Screenshots and artwork

## CI fixes (2026-11-27)

- [x] install-wp-tests.sh tag matching for WP 6.5 / 6.7 integration matrix
- [x] Plugin Check: CatcherBase ABSPATH, Dns/Screens OffloadedContent false positives

## 2026-11-28 final 1.0.0 pass
- Plural forms for log retention copy. Plugin Check DirectDB false positives ignored with line-level reasons (custom `{$wpdb->prefix}iwiesm_log` table).
- Lint/analyse/unit/integration/build/Plugin Check re-run; zip refreshed in ~/Downloads.

## 2026-11-29 version 1.2.18
- [x] Bumped Version header, constant, Stable tag, pot, changelog to 1.2.18

## 2026-11-29 version 1.2.19
- [x] Bumped Version header, constant, Stable tag, pot and changelog to 1.2.19

## 1.2.19 footer

- Pass site_page_url + service_line into shared core footer.

## 1.2.19 phpcs (2026-11-30 Europe/Dublin)

- PHP 8.3 quality: aligned Core::boot array arrows after site_page_url was added.

## v1.2.20 Cokama rename (2026-12-01 Europe/Dublin)

- Renamed to Cokama SMTP (`cokama-smtp`, `COKAMA_SMTP_`, `cokama_smtp_`).
- Shared core 1.3.0 (`cokama/tools-core`).
- Path helpers use WordPress directory APIs. Output escaped late.

## 2026-12-01 (Prompt 15 follow-up)

- Require tagged `cokama/tools-core` ^1.3 so CI can resolve the renamed core on GitHub main.

## Prompt 15: translation pass (2026-12-15)

- Every PHP, JS and user-facing literal wrapped with gettext functions using the literal `cokama-smtp` domain, with `/* translators: */` comments and numbered placeholders where needed.
- `languages/cokama-smtp.pot` regenerated after the core domain rewrite so it includes bundled core strings.
- Draft `de_DE`, `fr_FR`, `es_ES`, `it_IT`, `nl_NL` `.po`, `.mo` and JS `.json` files added; `bin/build-i18n.sh` and `bin/build.php` include `languages/` in builds.
- `bin/check-i18n.sh` added and wired into CI; readme changelog and translate.wordpress.org FAQ entry added under 1.2.21.
- Translation proof PHPUnit integration test added; quick targeted run passed. Next: nightly review (full PHPUnit, Playwright, screenshots, local smoke, Plugin Check, zip build, CI checks).
