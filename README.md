# Custom Persian Psychology & Relationship Platform

A production-oriented WordPress platform for Persian-language psychology and relationship education. It ships as one custom classic theme and three custom plugins, with no page builder and no commercial theme dependency.

> **Brand placeholder:** the default brand name «آرام‌نگار» and its tagline are configurable placeholders. Replace them, the contact details, the legal copy and the sample assessments with your approved business and clinical content before launch.
>
> **Verification:** every push runs GitHub Actions (`.github/workflows/ci.yml`): PHP 8.1–8.3 lint, JS and shell syntax checks, the WordPress 7.2 PHPUnit suite, WordPress + WooCommerce API integration and privacy-capability checks, 39 Playwright browser E2E tests on WordPress 7.2 + WooCommerce 11.4.1 + PHP 8.2 + MySQL 8, and ZIP packaging. See [PROJECT_STATUS.md](PROJECT_STATUS.md) for the latest results and the steps that still need a staging host.

## What is included

| Component | Location | Purpose |
|---|---|---|
| Custom theme | `theme/psychology-platform/` | RTL Persian design system, homepage, page templates, auth screens, user dashboard, blog, contact form, SEO, WooCommerce skin |
| Assessments plugin | `plugins/psychology-assessments/` | Assessment builder, immutable versions, step-by-step sessions, autosave, scoring engine, privacy export/erasure, audit log, demo installer, secure package delivery |
| Reports plugin | `plugins/psychology-reports/` | Rule-based report engine, charts, print/PDF view, clinician preview with audit logging, global report settings |
| Couples plugin | `plugins/psychology-couples/` | Encrypted single-use invitations, acceptance + consent, partner assessment, combined report, revocation/withdrawal, admin review |
| Tests | `tests/` | PHPUnit tests for scoring, Jalali conversion, encryption, couples report rules and redirect targets; integration, privacy and Playwright E2E suites |
| Packaging & CI | `bin/`, `.github/workflows/ci.yml`, `docker-compose.yml` | PHP/JS lint, WordPress 7.2 PHPUnit, WordPress + WooCommerce integration/E2E checks, installable ZIP build + checksums, Docker Compose staging preview |
| Docs | `docs/` | Setup, deployment, administration, testing, security/privacy, architecture, schema, page map, demo content |

## Core capabilities

- Fully RTL Persian public site, `lang="fa-IR"`, Vazirmatn variable font bundled under the SIL Open Font License (`theme/psychology-platform/assets/fonts/OFL.txt`), Persian digits and Jalali dates in platform-owned UI.
- Homepage built from real data: published assessments, WooCommerce packages, latest articles, FAQs, couples section, process, CTAs.
- All requested public routes covered with reusable templates and shortcodes (see [docs/page-map.md](docs/page-map.md)).
- Assessment builder: unlimited questions, single-choice and Likert scales, optional short/long text, weighted and reverse scoring, multiple dimensions, configurable bands, authored interpretations, exercises, recommendations, product links, draft/published status and immutable versions.
- Step-by-step assessment experience with progress bar, previous/next, automatic save (REST + non-JS server fallback), pause/resume, required validation and completion summary.
- Report engine: interpretation, strengths, growth areas, relationship notes, behavioural patterns, exercises, recommendations, related packages, accessible CSS charts, print/PDF view with RTL Persian typography.
- Couples workflow: unique 192-bit token (hashed for lookup, AES-256-GCM encrypted for re-copy), expiry, revocation, single acceptance, two-party consent records, same-version partner assessment, rule-based combined report, no compatibility score or predictions, withdrawal removes the shared report for both.
- User dashboard: overview, assessments, reports, purchased packages + secure viewer, order history, partner invitations, notifications, profile/password, privacy requests and consent records.
- WooCommerce: IRT (Toman) and IRR (Rial) currencies, zero decimals for Iranian currencies, Persian digits in prices, package materials meta box, authenticated private-file delivery with Range support, purchase-based access checks, login-required checkout, account redirects to the dashboard.
- Privacy/security: separate `مسئول حریم خصوصی و داده‌ها` role for raw answers, audit log without answers, WordPress privacy exporter/eraser, nonces, capability checks, ownership checks, rate limits, prepared SQL, output escaping, encryption for free-text responses and invitation tokens.
- SEO/accessibility: dynamic titles/descriptions, Open Graph, JSON-LD (WebSite, Organization, Article, Product, FAQ), core XML sitemap, `noindex` for private screens, skip link, focus styles, keyboard-friendly mobile navigation, reduced-motion support.

## Requirements

- WordPress 6.4+ (CI-verified on WordPress 7.2 with WooCommerce 11.4.1), PHP 8.1+ (CI lints 8.1–8.3 and runs the test stack on 8.2), MySQL 5.7+ / MariaDB 10.4+ (CI uses MySQL 8)
- WooCommerce (for the store and package viewer; CI-tested with 11.4.1)
- OpenSSL with AES-256-GCM in PHP (standard on modern hosts)
- HTTPS, working `wp_mail`/SMTP for registration, password reset, privacy requests and the contact form
- Apache (`mod_rewrite`, `.htaccess`) or Nginx with equivalent rules

Detailed setup is in [docs/setup.md](docs/setup.md).

## Quick start

1. Build or obtain the installable archives:
   - `bash bin/build-zips.sh` (requires `zip`), or `php bin/package.php` (requires `ZipArchive`), or download the artifacts from the CI `package` job.
2. Upload and activate in this order:
   1. `psychology-platform.zip` as the theme
   2. `psychology-assessments.zip`
   3. `psychology-reports.zip`
   4. `psychology-couples.zip`
3. Set the WordPress site language to `فارسی` and install the Persian language pack for WordPress and WooCommerce from **Dashboard → Updates**.
4. Configure WooCommerce currency (IRR or IRT), a payment gateway, shop/cart/checkout pages, and SMTP.
5. Go to **آزمون‌های روان‌شناسی → نصب محتوای نمونه** and run the installer. It creates pages, menus, sample FAQs/articles, sample products and three sample assessments labelled «نمونه — غیربالینی».
6. Review every sample assessment with a qualified psychology professional, replace the sample questions/scoring/interpretations, then mark an assessment as approved in the builder before publishing it as non-demo content.

## Build installable ZIPs

```bash
# Option A (zip utility)
bash bin/build-zips.sh

# Option B (PHP ZipArchive)
php bin/package.php
```

Outputs (in `dist/`, generated and ignored by git):

- `psychology-platform.zip`
- `psychology-assessments.zip`
- `psychology-reports.zip`
- `psychology-couples.zip`
- `SHA256SUMS.txt`

The same archives are produced by `.github/workflows/ci.yml` as downloadable artifacts.

## Tests

Unit tests use the WordPress PHPUnit test library installed through Composer (`wp-phpunit/wp-phpunit`, pinned to WordPress 7.2):

```bash
mkdir -p /tmp/wordpress
curl -fsSL https://downloads.wordpress.org/release/wordpress-7.2.tar.gz | tar -xz --strip-components=1 -C /tmp/wordpress
composer install
WP_TESTS_DB_NAME=wordpress_test WP_TESTS_DB_USER=root WP_TESTS_DB_PASS=root WP_TESTS_DB_HOST=127.0.0.1 vendor/bin/phpunit
```

Integration checks and Playwright browser tests run in the CI `integration` job against WordPress 7.2 + WooCommerce 11.4.1 + PHP 8.2 + MySQL 8. That job provisions the site with `tests/bin/setup-wordpress.sh`, seeds fixtures, runs the API integration and privacy-capability checks, serves the site with Apache + mod_php (`tests/bin/serve-apache.sh`) and runs the 39 browser tests in `tests/e2e/`. The same stack can be started locally with `docker compose up --build` to preview the platform and run the browser tests. See [docs/testing.md](docs/testing.md) for details.

GitHub Actions jobs: `lint` (PHP 8.1/8.2/8.3, shell, JS), `unit` (PHPUnit), `diagnose` (WordPress runtime smoke), `integration` (API checks + Playwright E2E) and `package` (four ZIPs + `SHA256SUMS.txt`). Downloadable artifacts: `psychology-platform-zips` (theme + three plugins + checksums) and `e2e-artifacts` (screenshots, Playwright report, logs).

## Clinical-content rule

The platform does **not** claim that any bundled assessment is a validated clinical instrument. The sample assessments are explicitly marked `is_demo` and shown with «محتوای نمونه — غیربالینی». A non-demo assessment can be marked as approved only after an administrator enters the name of the professional who reviewed it; the report then shows the recorded approval name. Results are educational and are not presented as medical diagnoses.

## Licensing and attribution

- Platform code: GPL-2.0-or-later (consistent with WordPress).
- Vazirmatn font: SIL Open Font License 1.1; license text is bundled at `theme/psychology-platform/assets/fonts/OFL.txt`.

No production credentials, API keys, salts, payment secrets or real user psychological data are stored in this repository.
