# Testing Documentation

The repository ships with four automated test layers (lint, PHPUnit unit tests, API-level integration/privacy checks and Playwright browser tests) plus a manual QA checklist for staging. The CI workflow provisions a complete WordPress + WooCommerce environment for the integration layer; the same environment can be started locally with Docker Compose.

## 1. Automated checks in CI

Workflow: `.github/workflows/ci.yml` (triggers: push to `main`, pull requests, manual `workflow_dispatch`).

- **lint**: PHP syntax check for every `.php` file on PHP 8.1, 8.2 and 8.3; `bash -n` for shell scripts; `node --check` for all JavaScript files (theme, plugins, Playwright specs).
- **unit**: installs Composer dependencies (PHPUnit 9.6, PHPUnit Polyfills, `wp-phpunit/wp-phpunit` 7.2.0), downloads WordPress 7.2 core, runs `vendor/bin/phpunit` against MySQL 8.
- **integration**: provisions WordPress 7.2 + WooCommerce 11.4.1 with the custom theme, the three plugins and demo content using `tests/bin/setup-wordpress.sh`, seeds deterministic fixtures, runs the API-level integration checks (`tests/bin/integration-checks.php`), the capability-gated privacy checks (`tests/bin/privacy-checks.php`) and the Playwright E2E suite (`tests/e2e/`). The site is served by Apache + mod_php (`tests/bin/serve-apache.sh`), which applies the same `.htaccess` rewrite and private-uploads deny rules as a real Apache deployment. Artifacts: screenshots, Playwright HTML report, traces/screenshots on failure, Apache/mail/debug logs.
- **package**: builds the four installable ZIP archives with `bin/build-zips.sh`, validates archive integrity/entries, verifies the PHP `ZipArchive` fallback (`bin/package.php`), rebuilds and uploads `psychology-platform-zips` (four ZIPs + `SHA256SUMS.txt`).

## 2. Local test setup

### Unit tests

Requirements: PHP 8.1+ CLI with `mysqli`, `openssl`, `mbstring`, `intl`, `zip`; Composer; MySQL/MariaDB.

```bash
mkdir -p /tmp/wordpress
curl -fsSL https://downloads.wordpress.org/release/wordpress-7.2.tar.gz | tar -xz --strip-components=1 -C /tmp/wordpress
composer install
mysql -h 127.0.0.1 -uroot -proot -e 'CREATE DATABASE IF NOT EXISTS wordpress_test'
WP_TESTS_DB_NAME=wordpress_test WP_TESTS_DB_USER=root WP_TESTS_DB_PASS=root WP_TESTS_DB_HOST=127.0.0.1 \
  vendor/bin/phpunit --configuration phpunit.xml.dist
```

`tests/bootstrap.php` loads the three plugin main files on `muplugins_loaded`; plugin activation logic creates the platform tables in the test database. WooCommerce and the theme are not loaded for these unit tests. See `tests/wp-tests-config.php` for the environment variables used for the database connection.

### Integration + browser E2E

Requirements: PHP 8.1+ CLI with `mysqli`, `pdo_mysql`, `openssl`, `mbstring`, `intl`, `zip`, `gd`, `curl`, `xml`, `dom`, `bcmath`; MySQL 8; Node.js 20; `curl`; `zip`/`unzip`.

```bash
# 1. Start MySQL and create the wordpress database, then:
WP_DIR=/tmp/wordpress WP_URL=http://127.0.0.1:8080 \
DB_NAME=wordpress DB_USER=root DB_PASS=root DB_HOST=127.0.0.1 \
  bash tests/bin/setup-wordpress.sh

# 2. Seed fixtures and run API-level checks
WP_CLI_PHAR=/tmp/wp-cli.phar
php "$WP_CLI_PHAR" --path=/tmp/wordpress --allow-root eval-file tests/bin/seed-test-fixtures.php
php "$WP_CLI_PHAR" --path=/tmp/wordpress --allow-root eval-file tests/bin/integration-checks.php
WP_DIR=/tmp/wordpress php tests/bin/privacy-checks.php

# 3. Serve the site and run Playwright
bash tests/bin/serve-wordpress.sh /tmp/wordpress 8080 &
cd tests/e2e
npm install
npx playwright install chromium
WP_BASE_URL=http://127.0.0.1:8080 npx playwright test
```

What these checks cover:

- `tests/bin/integration-checks.php`: all 13 platform tables created; demo pages/assessments/products; encrypted free-text answers at rest; weighted scoring; stored rule-based report and HTML rendering; encrypted invitation tokens with hash lookup and single acceptance; couples shared report creation and withdrawal; retention cleanup keeping completed results.
- `tests/bin/privacy-checks.php` (must run with plain PHP, not WP-CLI, because the exporter/eraser bypass capability gates under WP-CLI): standard administrator export/erase is limited to the access note/retained message; privacy officer export/erase includes platform data; role capability matrix.
- `tests/e2e/01-smoke.spec.js`: public routes, `lang="fa-IR"`/RTL shell, FAQ disclosures, forms, login redirects for checkout/account, 404, sitemap/robots and unauthenticated REST autosave rejection.
- `tests/e2e/02-assessment-flow.spec.js`: registration, catalogue/category filter, start, autosave via REST, reload restore, save & exit + resume, completion, report, print/PDF view, dashboard/history, cross-account report denial, logout.
- `tests/e2e/03-couples-flow.spec.js`: creator registration, couples-enabled assessment, invitation with consent, partner registration via redirect, acceptance/consent, partner assessment, shared report for both participants (no compatibility score), third-party denial, withdrawal removing the shared report.
- `tests/e2e/04-account-store.spec.js`: password recovery email link and reset, profile update, contact form email, product → cart → COD checkout → order received, packages viewer, secure PDF streaming (200, Range 206, direct 403, logged-out 401, non-buyer 403), order history ownership.
- `tests/e2e/05-roles-privacy.spec.js`: privacy export request email, administrator vs privacy officer vs clinician admin access, raw-answer view audit logging, retention settings screen.
- `tests/e2e/90-screenshots.spec.js`: desktop/mobile screenshots saved to `tests/e2e/screenshots/` and uploaded as CI artifacts.

Test-only helpers (not part of the plugins): `tests/bin/serve-apache.sh` configures Apache + mod_php for the CI integration job, `tests/bin/serve-wordpress.sh` supervises PHP's built-in server for local runs, `tests/bin/router.php` emulates the web-server rules for the built-in server (including 403 for `wp-content/uploads/psy-private/`), `tests/bin/mu-plugins/psy-test-harness.php` captures mail to `/tmp/psy-mails.log` and makes COD orders `processing` immediately, `tests/bin/seed-test-fixtures.php` creates fixture users/data and writes `/tmp/psy-fixtures.json`.

### WordPress + WooCommerce preview with Docker Compose

A development/staging preview with WordPress 7.2, WooCommerce 11.4.1, MySQL 8 and Apache runs with Docker:

```bash
cp .env.example .env      # optional: adjust ports/passwords
docker compose up --build
# open http://localhost:8080 — admin at /wp-admin/ using WP_ADMIN_USER/WP_ADMIN_PASS
```

The `setup` container provisions WordPress, WooCommerce, the theme, the three plugins, demo content, permalinks, Persian locale (best effort) and COD test checkout; the `wordpress` container serves the site with Apache (`AllowOverride All`, so the private uploads `.htaccess` deny rule applies). Captured test emails are inside the WordPress container at `/tmp/psy-mails.log`:

```bash
docker compose exec wordpress cat /tmp/psy-mails.log
```

This preview uses the same test mail harness (no real email is sent) and the demo COD gateway; replace both for a real staging deployment. It is not a production deployment.

### Included PHPUnit tests

| File | Covers |
|---|---|
| `tests/ScoringEngineTest.php` | Weighted scoring, reverse-scored items, dimension percentages, band selection by percent and raw total, optional unanswered questions excluded from min/max |
| `tests/JalaliTest.php` | Gregorian→Jalali boundary dates (Nowruz/leap years) and mid-year conversions |
| `tests/EncryptionTest.php` | AES-256-GCM roundtrip with Persian text, wrong-context failure, tamper failure, token format/uniqueness/hash determinism |
| `tests/CouplesReportEngineTest.php` | Combined report rules: shared/different dimensions, `a_higher`/`b_higher` text selection, configured sections/exercises, absence of any compatibility-score field |
| `tests/RedirectTargetTest.php` | Safe redirect targets: empty target fallback, internal URLs with query strings preserved, encoded targets decoded, external hosts rejected |

### Not covered by automated tests (must be verified manually/staging)

- Real SMTP deliverability, SPF/DKIM and email rendering across clients (the test environment captures `wp_mail` output instead of sending).
- A real payment gateway (CI uses WooCommerce Cash on Delivery marked as paid immediately).
- Host-specific web-server configuration (Nginx rules, caching, CDN, HTTPS/HSTS, backups).
- Real device testing, screen-reader testing and print-to-PDF fidelity beyond Chromium screenshots.
- Clinical review of demo questions/interpretations/scoring.

## 3. Manual QA checklist (staging)

Use two test accounts (A = creator, B = partner) with a real inbox/SMTP.

### A. Installation and localization

- [ ] Activate theme and plugins in order; no PHP notices/fatals in debug log.
- [ ] Tables `wp_psy_*` exist; uploads/psy-private exists with deny files.
- [ ] Site language fa_IR; public `<html lang="fa-IR" dir="rtl">`.
- [ ] No visible English strings on homepage, assessments, reports, dashboard, auth, cart, checkout, order confirmation, emails.
- [ ] Vazirmatn loads locally; Persian digits/Jalali dates appear in UI.

### B. Auth and account

- [ ] Register a new user; welcome email/auto-login works; weak/short password, mismatched passwords, duplicate username/email show Persian errors.
- [ ] Log out and log in with username and with email; wrong credentials show generic Persian error; repeated attempts hit rate limit.
- [ ] Forgot password sends a Persian link; reset page sets a new password; old link becomes invalid after use/expiry.
- [ ] Logged-in user opening login/register is redirected to dashboard card; logged-out dashboard shows login CTA.
- [ ] Change display name; change password with wrong current password rejected; correct change re-authenticates and closes old sessions.
- [ ] Logout works.

### C. Assessment flow (demo assessment)

- [ ] Catalogue lists published demo assessments with «نمونه» badge; category pills filter.
- [ ] Intro shows demo warning, time, question count, privacy note; start requires login.
- [ ] Starting creates session and shows question 1 with progress bar.
- [ ] Selecting an option shows «ذخیره شد»; reloading restores the answer; throttling/offline state shows Persian messages.
- [ ] Next blocks unanswered required question; Previous works; Save & Exit returns to dashboard and shows in-progress item; resume returns to saved step.
- [ ] Last question completes; result page shows report with dimension bars, interpretation, strengths, growth, relationship, patterns, exercises, recommendations, related package(s), disclaimer, demo labels.
- [ ] Print/PDF opens print view; browser print preview is RTL Persian, A4, no site header/footer/sidebar; charts/bars print legibly.
- [ ] Answering a text question (use a custom test assessment) stores/decrypts correctly; raw DB value is encrypted `enc:v1:...`.
- [ ] Completing twice (double click/replay) produces one result.
- [ ] Result history page and dashboard tabs list the result and active sessions.

### D. Scoring/versioning/admin

- [ ] Create a draft assessment with mixed weighted/reverse items, 2+ bands, dimensions and product IDs. Verify draft is hidden publicly.
- [ ] Publish; verify version 1. Starting a session, then editing and publishing version 2 keeps the in-progress session on version 1.
- [ ] Unpublish hides from catalogue; existing reports remain viewable by owner.
- [ ] Delete refused when sessions exist; duplicate creates draft copy.
- [ ] Invalid advanced JSON/bands/options show Persian errors; duplicate slug rejected.
- [ ] Demo + approved is rejected; approved without approver name is rejected.
- [ ] Invalid/missing band shows factual score without invented text.

### E. Couples flow

- [ ] Account A completes a couples-enabled assessment; couples page lists the eligible result.
- [ ] A creates invitation; copy button works; link contains a 48-hex token; DB stores hash + encrypted token, not plaintext.
- [ ] Logged-out B opening link sees login/register CTAs preserving redirect; after login/register returns to invitation.
- [ ] A opening their own invite sees creator card; revoke pending works and revoking link no longer accepts.
- [ ] Expiry: set expiry short/test, pending invitation shows expired and cannot be accepted.
- [ ] B accepts with consent unchecked → error; checked → redirected to partner assessment; A is notified.
- [ ] Reusing link by B/C, self-acceptance by A, accepting twice, concurrent acceptance: only one couple/report; other attempts show Persian messages.
- [ ] B completes; combined report is generated once; both get notifications and can view it.
- [ ] Report shows side-by-side bars, «هم‌راستا/تفاوت», authored texts, exercises/recommendations/packages, no compatibility score/prediction, and no raw answers/individual report content.
- [ ] A third logged-in account cannot access status/report by guessing UUID.
- [ ] Either participant withdraws: shared report deleted, couple/invitation revoked, both denied afterwards, individual reports remain, other user notified.
- [ ] If A revokes/changes consent so it is not active, no shared report is generated (or access is denied).

### F. Store/packages (WooCommerce)

- [ ] Shop, category pages, single product, cart, checkout, order confirmation render in Persian RTL and match the theme.
- [ ] Checkout requires login; login returns to checkout; order is tied to the account.
- [ ] Test gateway payment: order becomes processing/completed; package appears under dashboard packages; order appears in order history with details.
- [ ] Material sections display; text content renders safely; video/audio seek/play (Range requests return 206); PDF opens inline.
- [ ] Logged-out direct private file URL returns 403 (Apache/Nginx); logged-in non-buyer streaming endpoint returns 403/“not owner”; buyer receives file; audit log records views/denials.
- [ ] Path traversal attempts in material file names are neutralized; disallowed extensions ignored.
- [ ] Coupon/discount and related products work; prices show Persian digits with IRR/IRT symbol and no decimals.
- [ ] Guest cannot view another user's order via `?psy_tab=orders&psy_order=ID`.

### G. Privacy/security/roles

- [ ] Standard administrator does not see raw-answer menu; privacy officer does; clinician sees clinician previews.
- [ ] Viewing raw answers logs `sensitive_answers_viewed`; clinician preview logs audited event; audit log shows no answer text/report body.
- [ ] Dashboard privacy: export request sends confirmation email; confirming and running Tools → Export Personal Data **as the privacy officer role** produces a structured export with results, own answers, consents, couples info. Running it as a standard administrator without the privacy role shows only the access note for the platform section. Erase (as privacy officer) removes platform data and revokes couples participation; audit rows are anonymized. A standard admin erase attempt reports platform data retained.
- [ ] Retention: configure thresholds under **داده‌ها و حریم خصوصی → نگهداری داده‌ها**; with test rows backdated beyond thresholds, run `do_action('psy_retention_cleanup')` via WP-Cron/cron or a scheduled run and verify only audit rows, notifications, abandoned solo sessions, and expired/revoked invitations (+ revoked couples/reports) are removed; completed results/reports remain. New audit event `retention_cleanup` appears.
- [ ] Contact form: validation, honeypot, rate limit, successful mail, failure message.
- [ ] CSRF: submitting forms with a stale/removed nonce is rejected; REST autosave without nonce/login returns 401.
- [ ] XSS probes in contact fields, display name, builder prompts/band texts, product material title/text are escaped/ sanitized on output.
- [ ] SQL injection probes in filters/search/category slugs do not error.

### H. Accessibility, performance, SEO

- [ ] Keyboard-only: skip link, header/menu toggle with Esc/focus return/focus trap, assessment options and buttons, FAQ details, dashboard nav, forms, print toolbar.
- [ ] Screen-reader smoke test on assessment step (fieldset/legend, required state, progressbar, live save status) and report headings/bars.
- [ ] Mobile 360–430px: no horizontal scroll on home, assessment, report, auth, dashboard, checkout.
- [ ] Reduced motion respected.
- [ ] Lighthouse/axe smoke test: landmarks, labels, contrast, heading order.
- [ ] Private screens return `noindex` robots meta; sitemap lists public pages; Open Graph/JSON-LD validate with a structured-data testing tool; no console errors.
- [ ] Caching excludes logged-in/private routes; private files never served from a public CDN/cache.

## 4. Defect reporting

Record environment (WP/Woo/PHP/MySQL versions, browser/device), steps, expected/actual, request IDs, screenshots and relevant log lines **without** copying raw psychological answers into public issue trackers. Use synthetic test accounts only.
