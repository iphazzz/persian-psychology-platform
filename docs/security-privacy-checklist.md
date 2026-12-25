# Security and Privacy Checklist

This checklist separates controls **implemented in source** from tasks that must be verified or completed operationally. Psychological assessment data is treated as sensitive personal data.

## A. Implemented in source (verify on staging)

### Authentication and authorization
- [x] All platform forms use WordPress nonces (login, register, password reset, contact, start/save assessment, couples create/accept/revoke/withdraw, profile/password, privacy requests, admin builder/settings).
- [x] REST autosave requires a logged-in user, valid REST nonce via cookie auth, session ownership and rate limiting.
- [x] Capability checks on every admin screen and `admin_post` handler; server-side ownership checks for sessions/results/orders/packages.
- [x] Result/report viewing allowed only to owner or roles with `view_psy_sensitive_reports`; couples status/report only to creator/accepted partner (or explicit sensitive-report capability in wp-admin preview).
- [x] Raw answers viewer restricted to `view_psy_answers`; standard administrators do not receive it by default.
- [x] Platform privacy exporter requires `export_psy_data` and the eraser requires `manage_psy_privacy`; standard administrators processing Tools → Export/Erase without the privacy role get an access note / retained message instead of raw answers or silent deletion. The `مسئول حریم خصوصی و داده‌ها` role includes the WordPress Tools privacy capabilities; a `map_meta_cap` filter maps WordPress's `manage_options`-based privacy capabilities to `manage_psy_privacy` so the role can use the Tools screens without full administrator options access.
- [x] Password change requires current password and re-authenticates the user; old sessions destroyed.
- [x] Registration validates username characters, uniqueness, email, password length ≥10, matching confirmation and terms acceptance; honeypot and rate limits.

### Input/output and CSRF/XSS/SQL
- [x] Inputs sanitized by type (`sanitize_text_field`, `sanitize_textarea_field`, `sanitize_email`, `sanitize_key`, `absint`, `wp_kses_post` for trusted admin HTML); JSON config recursively sanitized with preserved booleans/numbers.
- [x] Outputs escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post` for sanitized HTML, `wp_json_encode` with HEX flags for inline JSON-LD).
- [x] SQL uses `$wpdb->prepare()` for values; table names come from fixed allowlists/prefixes. Dynamic `IN (...)` lists use `absint`/`intval` mapped IDs only.
- [x] Database writes use explicit `$wpdb` format arrays; unique keys prevent duplicate responses/results/couples/reports.
- [x] Confirmation prompts and double-submit protections on sensitive UI actions; server-side state checks remain authoritative.

### Rate limiting and abuse protection
- [x] Transient buckets keyed by HMAC(IP+subject): login (8/15 min), register (5/h), lost password (5/15 min), reset (8/15 min), contact (5/h), start assessment (20/10 min), step save (120/10 min), REST autosave (240/10 min), couples create (10/h), accept (12/10 min), withdraw (10/h), privacy requests (3/day), password change (5/h), material downloads (180/10 min).
- [x] Invitation tokens are 192-bit random hex, unguessable; lookup uses HMAC-SHA256 hash; constant-time hash comparison is not required because lookup is by indexed hash, and password checks use WordPress hashing.
- [x] Invitation acceptance is transactional with row locking (`SELECT ... FOR UPDATE`), status/expiry/self checks, duplicate couple conflict check and single-use semantics.

### Data protection and minimization
- [x] Free-text answers encrypted at rest with AES-256-GCM (`enc:v1:`); empty/invalid encryption refuses plaintext storage.
- [x] Invitation tokens encrypted at rest for creator re-display; only token hash is indexed.
- [x] IP addresses and User-Agent stored only as keyed HMAC hashes, not raw.
- [x] Audit log stores IDs/safe metadata only; no answer text, report bodies, tokens or email bodies.
- [x] No external AI/analytics/CDN calls; Vazirmatn font is local.
- [x] Couples report never includes raw answers or individual report text; participants are not named inside the stored report; individual reports remain private.
- [x] Withdrawal deletes the shared report and revokes the relationship for both; individual data stays with owners.
- [x] Dashboard order detail requires order customer ID = current user; package viewer checks paid order ownership on every request.
- [x] Configurable retention settings (audit logs, notifications, abandoned solo sessions, expired/revoked invitations and revoked couples) enforced by a daily WP-Cron cleanup; completed results/reports remain until user erasure or manual policy action. Documented in the admin guide.
- [x] Data export and erasure registered with WordPress privacy tools; erasure removes platform records, couples records and anonymizes audit actor/IP; Woo orders remain under Woo privacy tools.
- [x] Consent records include purpose, context, policy version, timestamp and hashed IP; both parties' sharing consent is checked before shared report generation/display.

### Package content protection
- [x] Private files live under `uploads/psy-private`, denied by bundled `.htaccess` and `web.config`; `index.php` added.
- [x] Path sanitization rejects traversal/null bytes; resolved real path must stay inside private directory.
- [x] Streaming endpoint verifies login, nonce, rate limit, purchase, material existence/type and allowed extension; sends `X-Content-Type-Options: nosniff`, private no-store cache headers, `X-Robots-Tag: noindex`, and supports Range.
- [x] Media/PDF URLs are not public direct file URLs.

### Transport/session/configuration (WordPress-level, verify host)
- [x] Auth cookies are secure when HTTPS (`is_ssl()` passed to auth cookie functions); `FORCE_SSL_ADMIN` recommended in deployment docs.
- [x] No secrets, salts, API keys or real user data in the repository.

## B. Operational tasks (must be done/verified by operator)

### Hosting and infrastructure
- [ ] HTTPS site-wide with HSTS considered; HTTP→HTTPS redirect.
- [ ] **Nginx only:** add `location ^~ /wp-content/uploads/psy-private/ { deny all; }`; verify direct URL returns 403.
- [ ] Verify Apache `.htaccess` override works or add vhost deny rule.
- [ ] Deny PHP execution in uploads.
- [ ] Least-privilege database user; strong DB password; localhost-only DB if possible.
- [ ] Fresh WordPress salts in production; no reuse of dev salts; secure `wp-config.php` permissions (e.g. 440/640).
- [ ] Disable file editing (`DISALLOW_FILE_EDIT`) and avoid debug display on production.
- [ ] Security headers (nosniff, frame options, referrer policy, permissions policy); CSP rollout in report-only first.
- [ ] Admin login protection (strong unique passwords, 2FA plugin/host-level if available, limit wp-login.php at WAF if appropriate).
- [ ] Automated updates for WordPress/plugins in staging first; keep WooCommerce and WordPress supported versions.

### Mail and privacy operations
- [ ] SMTP configured with SPF/DKIM; test registration, reset, privacy confirmation, contact form and Woo emails.
- [ ] Privacy policy and terms completed by a qualified legal advisor with real business identity, retention periods, data processors (host/SMTP/payment) and user rights contact.
- [ ] Appoint a privacy officer; assign `مسئول حریم خصوصی و داده‌ها` role; document who may view raw answers.
- [ ] Retention policy defined and followed: configure **داده‌ها و حریم خصوصی → نگهداری داده‌ها** (audit logs, notifications, abandoned solo sessions, expired/revoked invitations; completed results/reports are kept until user erasure or manual policy action) and ensure WP-Cron runs; periodically review old records, audit logs and backups.
- [ ] Process privacy export/erase requests within your stated deadline; verify export delivery method is secure (WordPress personal data export link + email).
- [ ] Backup encryption and access control; off-site copies; periodic restore drills.
- [ ] Incident response procedure: containment, audit-log review, credential rotation, notification obligations. Note that rotating salts affects encrypted content.

### Clinical/content governance
- [ ] Qualified psychology professional reviews/replaces all demo questions, scoring rules, bands, interpretations, exercises, recommendations and couples texts.
- [ ] No assessment is described as “validated”, “standardized” or diagnostic without evidence; demo labels removed only when content is actually approved; approver's real name entered.
- [ ] Crisis notice (if used) contains real, verified emergency/helpline information for the service region.
- [ ] No fabricated testimonials, success rates, credentials, statistics or business/legal information.
- [ ] Content review process and version control (use assessment versions; keep change notes internally).

### Application verification
- [ ] Run the manual QA checklist in `docs/testing.md`, including CSRF/XSS/SQL-injection probes, role isolation, couples token reuse/expiry/concurrency, package access denial, order ownership and privacy export/erasure.
- [ ] Confirm page caching/CDN excludes logged-in, dashboard, assessment, couples, report, REST, cart/checkout/account routes and private file streaming.
- [ ] Confirm `uploads/psy-private` files are not indexed by search engines or exposed via directory listing.
- [ ] Confirm error logs do not contain answers, tokens, emails bodies or credentials.
- [ ] If integrating external services/AI later: add explicit informed consent, minimize fields sent, never send raw answers by default, sign data-processing terms, and update the privacy policy.

## C. Known boundaries

- Encryption protects free-text answers and tokens at rest; option IDs/scores/dimension JSON/report text are not encrypted at the database layer and rely on DB access controls, TLS, backups and WordPress hardening.
- WordPress salts are the root of encryption keys. Losing or rotating them without a plan makes existing encrypted free-text answers unreadable and invitation copy links non-decryptable (token lookup by hash still works until expiry if the token is already known).
- Rate limiting uses transients; an object cache flush can reset counters. For high-security deployments, add host/WAF rate limiting on `wp-login.php`, `admin-post.php` and the REST namespace.
- The plugin does not enforce 2FA or password rotation; use WordPress security plugins/host controls if needed.
- Standard WordPress administrators can install plugins/edit roles and therefore could grant themselves capabilities; least-privilege role assignment assumes only trusted people are administrators.
- WooCommerce/payment data is governed by WooCommerce and the gateway; no card data is stored by this platform.
