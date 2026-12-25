# Architecture

## 1. Repository layout

```text
theme/
  psychology-platform/         Custom classic theme (presentation, auth, dashboard UI, SEO, Woo skin)
plugins/
  psychology-assessments/      Assessment domain, scoring, sessions, privacy, audit, notifications, package delivery, demo installer
  psychology-reports/          Rule-based individual report rendering and print/PDF view
  psychology-couples/          Partner invitations, consent, combined report, withdrawal
docs/                            Setup, deployment, administration, testing, privacy and schema documentation
tests/                           PHPUnit unit tests (WordPress test suite via Composer)
tests/bin/                       WordPress provisioning, fixtures, API integration/privacy checks, PHP server router and test harness mu-plugin
tests/e2e/                       Playwright browser end-to-end tests (smoke, assessment, couples, store/account, roles/privacy, screenshots)
docker/ + docker-compose.yml     Local/staging preview stack (WordPress 7.2, WooCommerce 11.4.1, PHP 8.2 Apache, MySQL 8)
bin/                             ZIP builders (shell zip + PHP ZipArchive fallback)
.github/workflows/ci.yml         Lint + PHPUnit + WordPress/WooCommerce integration & E2E + package artifacts
```

The theme contains presentation and user-facing account workflows; business rules and sensitive persistence live in plugins. Plugins never depend on theme functions except optional helpers (for example `psy_icon()` wraps `PSY_Icons` and reports/couples provide their own CSS variables with fallbacks).

## 2. Dependency order

1. `psychology-assessments` (base tables, helpers, encryption, audit, notifications, scoring, session service, privacy, Woo integration).
2. `psychology-reports` (requires `PSY_Assessments_Repository`, `PSY_Sessions_Repository`, `PSY_Report_Renderer`).
3. `psychology-couples` (requires `PSY_Sessions_Repository`, `PSY_Assessments_Repository`, `PSY_Report_Engine`).
4. `psychology-platform` theme.
5. WooCommerce (optional for assessments but required for the store and packages).

If reports/couples are activated before assessments, they register an admin notice and wait for `plugins_loaded` priority 10/12.

## 3. Domain model

- **Assessment definition** (`psy_assessments` + `psy_questions` + `psy_options`) is the editable working copy.
- **Assessment version** (`psy_assessment_versions`) is an immutable JSON snapshot created on publish. Published assessments are always served from the latest snapshot with `status='published'`; in-progress sessions and results pin `version_id` and keep using their original snapshot even if the assessment is later edited/unpublished. This protects report integrity and consent ("same version").
- **Session** (`psy_sessions`) belongs to a user, pins an assessment version, tracks `current_index`, status, optional `couple_id`, hashed IP/UA. `context` distinguishes `self` vs `partner`.
- **Response** (`psy_responses`) has one row per session/question (`option_id` + raw option score, or encrypted free text for text questions).
- **Result** (`psy_results`) stores totals, normalized score, band key, dimension scores JSON and the frozen report JSON.
- **Consent** (`psy_consents`) stores purpose, context ID (invitation ID for couples), policy version, granted/revoked timestamps and hashed IP.
- **Audit log** (`psy_audit_log`) stores metadata only; no raw answers or report bodies.
- **Couples** (`psy_invitations`, `psy_couples`, `psy_couple_reports`) tracks token hash/encrypted token, status transitions, participants, results and the shared report.

## 4. Request flows

### Individual assessment

1. Intro page (`?psy_assessment=ID`) reads the latest published snapshot.
2. `admin_post_psy_start_assessment` (nonce + login + rate limit) creates or reuses an in-progress session via `PSY_Session_Service`.
3. Each question is a normal server-rendered form (`admin_post_psy_save_step`) so the flow works without JavaScript. `assessment.js` additionally saves the current answer to `POST /wp-json/psy/v1/sessions/{uuid}/answers` with the REST nonce.
4. The service validates required questions, scores via `PSY_Scoring_Engine`, stores a result, logs an audit event (IDs only), adds a notification and fires `psy_assessment_completed`.
5. `psychology-reports` listens, builds the report from the frozen definition and stores `report_data`.
6. Result page `?psy_result=ID` is gated by owner or `view_psy_sensitive_reports`; the renderer shows a print/PDF toolbar.

### Couples assessment

1. Creator completes a couples-enabled assessment; the result is bound to a `self` session with `couple_id=0`.
2. `psy_couples_create` → `PSY_Couples_Repository::create_invitation()` verifies ownership, couples eligibility, no prior active invitation/couple, creates a token, stores hash + encrypted copy, records creator consent for `couples_share_report` (context = invitation ID), sets expiry.
3. Invitee opens `?psy_invite=TOKEN`, must log in/register, sees the consent text, checks consent; `accept_atomic()` locks the invitation row, rechecks pending/expiry/self/conflicts, inserts the couple, updates the invitation, records partner consent — all in one transaction.
4. A partner session is created from the invitation's pinned version (`start_for_definition`) and tied to the `couple_id`.
5. On partner completion, `on_assessment_completed()` verifies consent for both users, builds the combined report (`PSY_Couples_Report_Engine`), stores it and marks couple/invitation completed. Notifications link both participants to the report.
6. Either participant can call `withdraw_shared()`; the shared report is deleted, the couple is revoked, consents are withdrawn for the actor, and the other participant is notified.

### Store and package access

1. Products are normal WooCommerce simple/virtual products; the theme hooks provide styling and a materials meta box.
2. Checkout requires a logged-in account (redirects to the platform login), so every paid order is tied to a user.
3. `PSY_WooCommerce::get_purchased_product_ids()` collects items from orders with `processing`/`completed` status.
4. The package viewer checks purchase before rendering text materials; media/PDF links use nonce-protected `admin-post.php?action=psy_material` endpoints that re-check login, purchase, file path containment and ownership, then stream with `Range` support from `uploads/psy-private`.

## 5. Presentation and assets

- Theme templates call theme helpers and plugin shortcodes; no business logic is embedded in frontend components.
- Assessment question/report text is stored in the database (assessment settings + frozen report data), never hard-coded in JavaScript/CSS.
- The assessment stylesheet is enqueued by the theme before `main.css` so the homepage can reuse the same assessment card component.
- Reports/couples styles enqueue only on relevant pages. No external font/CDN/icon libraries are loaded.
- Mobile nav, password toggles, confirms, autosave, copy-link and print are handled by small vanilla JS files.

## 6. Capabilities and sensitive data boundary

| Capability | Administrator | psy_clinician | psy_privacy_officer |
|---|---|---|---|
| `manage_psy_assessments`, `manage_psy_reports`, `manage_psy_settings` | Yes | assessments/reports only | settings only |
| `view_psy_sensitive_reports` | Not by default | Yes | No |
| `view_psy_answers` | **No by default** | No | Yes |
| `view_psy_audit_log` | Not by default | No | Yes |
| `manage_psy_couples` | Yes | No | No |
| `edit_posts` (wp-admin access; also exempted from WooCommerce's `woocommerce_prevent_admin_access` lock-down) | Yes | Yes | Yes |

Raw answer viewing happens only on **داده‌ها و حریم خصوصی → نشست‌ها و پاسخ‌ها** or through WordPress privacy export. Each detail view logs `sensitive_answers_viewed`. Clinician report previews log `clinical_report_viewed` / `clinical_couples_report_viewed`. Audit entries store IDs and safe metadata only.

## 7. Extension points

- `psy_score_result` filter — approved custom scoring adjustments.
- `psy_report_data`, `psy_couples_report_data` filters — adjust report data before it is frozen.
- `psy_report_template`, theme overrides at `psychology/report.php` and `psychology/couple-report.php`.
- `psy_assessment_completed` action — integrate further modules.
- `psy_assessments_loaded`, `psy_couples_loaded` actions for modules that need all dependencies.
- `PSY_DELETE_DATA_ON_UNINSTALL` / `psy_delete_data_on_uninstall` for opt-in destructive uninstall.
