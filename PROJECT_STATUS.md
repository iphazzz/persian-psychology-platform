# Project Status

**Version:** 1.0.0  
**Scope:** custom WordPress theme + three custom plugins for a Persian psychology and relationship platform.

## Verification status

This codebase was authored in an environment without a PHP/MySQL runtime, shell, or ZIP utility. The following are **implemented in source** and still need to be **executed and verified** on a host or in CI:

| Check | Status | Where |
|---|---|---|
| PHP syntax lint (8.1–8.3) | Not yet executed here | CI `lint` job / `find ... php -l` |
| In-browser structural parsing during authoring | Partial (selected templates/snippets only; not a substitute for `php -l`) | — |
| JavaScript syntax check | Not yet executed here | CI `lint` job / `node --check` |
| PHPUnit unit tests | Written, not yet executed here | `tests/`, CI `test` job, `docs/testing.md` |
| WordPress runtime activation / smoke test | Not yet executed here | Host staging site |
| Browser end-to-end flows | Not yet executed here | Manual checklist in `docs/testing.md` |
| Installable ZIP archives | Build scripts written; no ZIPs pre-built in this repo | `bin/build-zips.sh`, `bin/package.php`, CI `package` job |

Do not treat any feature below as runtime-verified until those checks have passed on your host/CI.

## Implemented in source

### Phase 1 — WordPress architecture and foundation
- Repository layout (`theme/`, `plugins/`, `docs/`, `tests/`).
- Custom database schema with `dbDelta` migrations and version options:
  `psy_assessments`, `psy_assessment_versions`, `psy_questions`, `psy_options`, `psy_sessions`, `psy_responses`, `psy_results`, `psy_audit_log`, `psy_consents`, `psy_notifications`, `psy_invitations`, `psy_couples`, `psy_couple_reports`.
- Activation hooks, custom roles/capabilities, optional full uninstall cleanup, audit logger, rate limiter, flash messages, secure private uploads directory.

### Phase 2 — Theme, design system and Persian pages
- Custom classic theme `psychology-platform`; no page builder or commercial theme.
- RTL-first CSS design system (cream/paper, sage, clay, gold), Vazirmatn variable font (OFL) bundled locally.
- Templates: homepage, about, services, FAQ, contact, legal, app shell, auth, blog index/archive/single/search/404.
- Header/footer, mobile off-canvas navigation with focus trap, skip link, customizer controls for branding/colors/contact/homepage/legal placeholders.
- AJAX-refreshing cart count badge; responsive layouts; reduced-motion handling.

### Phase 3 — WooCommerce integration
- IRT (Toman) and IRR (Rial) currencies with zero decimals and Persian price digits.
- Product materials meta box (text/video/audio/PDF) using an admin repeater.
- Private file directory `wp-content/uploads/psy-private` with Apache/IIS deny rules; authenticated streaming endpoint with Range support and purchase checks.
- Checkout requires login; Woo account page redirects to the platform dashboard; cart/account/checkout use the custom Persian dashboard.
- Purchased packages viewer, order history, related products and recommendations in reports.

### Phase 4 — Assessment builder and experience
- Admin builder pages: assessments list, edit form with questions/options repeaters, scoring bands, advanced JSON config, categories.
- Immutable published versions; in-progress sessions stay bound to their original version.
- Version history panel on the edit screen with “ساخت پیش‌نویس از این نسخه” to derive a safe draft from any historical snapshot without touching the live assessment or past reports.
- Draft/published status, duplicate, unpublish, delete protection when sessions exist.
- Public catalogue, category filter, intro, step-by-step session, autosave REST endpoint, previous/next, save & exit, resume list, completion, validation.
- Sample assessments explicitly labelled non-clinical; approval requires a named approver and is blocked for demo content.

### Phase 5 — Scoring and reports
- Deterministic weighted scoring with reverse-scored questions and multiple dimensions; optional unanswered items excluded from min/max.
- Band selection by percentage or raw total; dimension bands with authored text.
- Report engine with interpretation, strengths, growth, relationship, patterns, exercises, recommendations, package links, dimension bars, print/PDF view, client-side print button.
- Admin report settings, result list, gated clinician preview with audit logging; global disclaimers and optional crisis notice.
- No diagnoses, compatibility scores, predictions or fabricated statistics.

### Phase 6 — Partner invitations and couples report
- Cryptographically secure tokens (192-bit), HMAC hash for lookup, AES-256-GCM encrypted copy for the creator, expiry, revocation, single acceptance via DB transaction, token reuse protection.
- Explicit creator consent checkbox before creating an invitation; partner must log in/register, review and explicitly consent, then answers the exact version the creator completed.
- Copy invite link and native Web Share (with clipboard fallback).
- One active invitation/couple per assessment and creator to keep status and consent unambiguous.
- Two-party consent records; settings for expiry, policy version/consent text, report intro/disclaimer, footer, default packages.
- Combined report compares dimensions side-by-side and uses authored copy; no compatibility percentage or relationship prediction.
- Either participant can withdraw sharing; the shared report is deleted and the relationship revoked. Reports remain accessible only to participants/authorized roles; raw answers never appear in the couples report.
- Individual results show a link back to the couple status/report when applicable; in-app notifications for acceptance/completion.

### Phase 7 — Dashboard and administration
- Dashboard tabs: overview, assessments, reports (individual + shared), purchased packages/viewer, orders, partner invitations, notifications, profile/password settings, privacy requests and consent history.
- Notifications are stored and marked read; unread counts shown in header/sidebar.
- WordPress admin: assessments, categories, demo content, report settings, result previews, couples settings, couples report previews, sessions/raw answers (privacy role only), audit log.
- Role split: `administrator` manages content/settings but does **not** receive `view_psy_answers`, `export_psy_data` or `manage_psy_privacy` by default; `psy_clinician` manages content and views summaries/reports; `psy_privacy_officer` views raw answers/audit log, processes WordPress privacy export/erase requests (platform exporter/eraser are capability-gated) and handles privacy/settings.

### Phase 8 — Security, privacy, accessibility, performance, SEO
- Nonces/CSRF on front-end and admin forms; capability and ownership checks; prepared SQL; sanitization/escaping; rate limits on login/register/reset/contact/autosave/accept/withdraw/package downloads.
- Encrypted free-text answers; hashed IP/User-Agent; audit log excludes answers; data export/erasure integrated with WordPress privacy tools; account deletion handled via privacy requests.
- Configurable retention settings (audit logs, notifications, abandoned solo sessions, expired/revoked invitations) enforced by a daily WP-Cron cleanup; completed results/reports remain until erasure/manual policy.
- No external AI calls; no analytics/CDN dependencies; local font; conditional assets; lazy images via WordPress.
- `noindex` for auth, dashboard, couples, result/session/report, cart/checkout/account views; sitemap advertised in `robots.txt`; structured data.
- WCAG-oriented markup: landmarks, labels, fieldsets, `aria-live`, progressbar, skip link, focus-visible, accordion via native `<details>`.

### Phase 9 — Testing, docs and packaging
- PHPUnit tests for scoring, Jalali conversion, encryption/token handling, couples report rules.
- GitHub Actions workflow for lint, tests and ZIP packaging.
- Documentation set in `docs/`.
- Demo installer creates pages/menus/FAQs/articles/products/assessments idempotently without overwriting matched demo content.

## Pending / requires environment or manual work

1. Run PHP lint, JS syntax checks, PHPUnit and the CI workflow; fix anything reported.
2. Activate on a staging WordPress + WooCommerce site and run through the manual QA checklist.
3. Install Persian language packs for WordPress and WooCommerce; verify all Woo/account/email strings are Persian on your actual versions.
4. Configure SMTP and test all emails (registration, password reset, privacy confirmation, contact form).
5. Configure a real payment gateway and run a test purchase; verify package access, secure media streaming and order history.
6. Verify Nginx private-directory deny rule if not using Apache; upload real private media/PDF files.
7. Have a qualified psychology professional review/replace demo assessments, scoring and interpretations; enter the approver name and mark non-demo assessments approved before using them outside demonstration.
8. Replace placeholder legal/privacy text, brand name, contact details, product images, sample packages and site identity.
9. Build the ZIPs (`bash bin/build-zips.sh` or CI artifacts) and deploy to staging first. No production deployment was performed.

## Known limitations and deliberate choices

- **PDF:** "دریافت نسخه PDF" uses a dedicated print-optimized view and the browser's Save as PDF engine, which preserves Persian shaping/RTL well without bundling a heavy PDF library. A server-side PDF adapter can be added later through the `psy_report_template` extension point/printing pipeline if required.
- **AI integration:** optional and not implemented; no assessment data leaves the site. If added later, use explicit informed consent and approved educational prompts only.
- **Couples content:** explanatory text comes from assessment `couples` configuration/global settings. If an administrator enables couples for an assessment without authoring that copy, the report shows factual dimension comparisons and omits empty interpretation sections rather than inventing text.
- **Invitation expiry:** handled lazily when invitations are viewed/accepted; no WP-Cron job is required, though adding one for housekeeping is possible.
- **Single site:** uninstall cleanup and activation target a standard single-site install. Multisite needs per-site activation/cleanup if used.
- **Demo products:** created without images; add product images and adjust prices/categories. Demo articles/pages/legal copy are sample content.
- **WooCommerce account:** redirected to the platform dashboard; Woo "My Account" endpoints beyond order-received are not exposed separately.
- **Roles on activation:** custom roles/caps are installed when `psychology-assessments` is activated. The standard administrator does not receive raw-answer access (`view_psy_answers`). Assign `مسئول حریم خصوصی و داده‌ها` to a trusted user for raw answers/audit access.
- **Theme screenshot:** `screenshot.png` is not included; add a real screenshot of the running site to `theme/psychology-platform/` before distributing the theme.
- **WooCommerce templates:** styling is done through hooks and CSS rather than overriding Woo template files, reducing breakage on Woo updates.
- **Currency conversion:** prices are stored in the WooCommerce store currency; IRR and IRT are both supported but the platform does not auto-convert between them. Pick one currency in Woo settings.
- **Data at rest:** free-text answers and invitation tokens are encrypted using keys derived from WordPress salts. Changing salts invalidates decryption of existing free-text answers and copyable invitation links; document salt rotation in operational procedures.

## Assumptions

- WordPress can write to `wp-content/uploads` and create `wp-content/uploads/psy-private`.
- OpenSSL in PHP supports `aes-256-gcm`.
- The site is served over HTTPS.
- The business/centre supplies its real identity, legal text, approved clinical content, prices, product files and payment/SMTP credentials.
- A qualified professional approves any assessment before it is marketed as approved content, and no assessment is described as a validated clinical instrument unless the operator has evidence for that claim.

## Recommended next steps

1. Push the repository to GitHub and let the CI workflow run; review lint/test/package results.
2. Deploy to staging, run the QA checklist, then replace demo content with approved content.
3. Add real product images, private files, email/SMTP and payment gateway configuration.
4. Conduct a security review of the hosting configuration (HTTPS, headers, backups, least-privilege DB user, private directory deny rule).
