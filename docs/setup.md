# Setup and Configuration

This guide assumes a clean or staging WordPress installation where you can install plugins/themes and run the demo installer. Do not deploy to production until staging checks pass.

## 1. Host prerequisites

- WordPress 6.4+ (PHP 8.1–8.3), MySQL 5.7+ or MariaDB 10.4+.
- HTTPS with a valid certificate.
- PHP extensions: `openssl` (with AES-256-GCM), `mbstring`, `intl` recommended, `mysqli`, `zip` optional.
- Writable `wp-content/uploads` (the plugin creates `wp-content/uploads/psy-private` on activation).
- Apache with `.htaccess` support, or Nginx with the equivalent rules in `docs/deployment.md`.
- Working mail delivery (SMTP plugin or host mail). Registration welcome mail, password reset, WordPress privacy confirmation links, report emails are sent with `wp_mail()`.

## 2. Install order

Build or download the archives first (see README: `bash bin/build-zips.sh`, `php bin/package.php`, or CI artifacts), then:

1. **Appearance → Themes → Add New → Upload Theme**: `psychology-platform.zip`; activate it.
2. **Plugins → Add New → Upload Plugin**: `psychology-assessments.zip`; activate.
3. Upload and activate `psychology-reports.zip`.
4. Upload and activate `psychology-couples.zip`.
5. Install/activate WooCommerce and run its setup wizard enough to create Shop/Cart/Checkout/My Account pages (or let the demo installer create missing ones).

Activation creates database tables, custom roles/capabilities and the private upload directory. If OpenSSL lacks AES-256-GCM, free-text answers and couples invitations cannot be created securely; check **Site Health**/PHP info first.

## 3. WordPress and Persian localization

1. **Settings → General → Site Language**: select `فارسی` (fa_IR). Set the site title/tagline (the demo installer can set neutral Persian defaults if stock English defaults remain).
2. **Dashboard → Updates**: install the Persian language pack for WordPress and WooCommerce. The platform's own UI is written in Persian, but WooCommerce templates, emails and checkout labels depend on its fa_IR translation files.
3. **Settings → Permalinks**: choose a pretty structure (for example `/blog/%postname%/` or `/%postname%/`) and save. Pretty permalinks are required for clean product/blog URLs and the core sitemap.
4. **Settings → General → Membership**: enable “Anyone can register” and set the new user role to “Subscriber”. The demo installer enables these; verify them before exposing registration.
5. Make sure `wp_robots`/search engine visibility matches your launch stage. Private screens are filtered to `noindex` by the theme.

## 4. WooCommerce configuration

1. **WooCommerce → Settings → General → Currency**: choose **ریال ایران (IRR)** or **تومان ایران (IRT)**. The platform registers IRT and the Persian labels; Iranian currencies display with zero decimals and Persian digits. Prices are stored as entered; there is no automatic conversion.
2. **WooCommerce → Settings → Products → General**: set “Add to cart behaviour” and keep virtual/downloadable packages virtual. Adding materials in the product editor marks the product virtual automatically.
3. **WooCommerce → Settings → Accounts & Privacy**:
   - Allow account creation during checkout (the platform redirects guests to the login page before checkout, so orders are tied to accounts).
   - Guest checkout is effectively replaced by the platform login redirect.
4. **Payments**: enable a real Iranian/rial payment gateway plugin and test it in sandbox/test mode. No gateway is bundled.
5. **Emails**: connect SMTP; verify sender address/domain and test Woo order emails.
6. **Shop pages**: the demo installer maps/creates `store`, `cart`, `checkout` and `account` pages if missing and sets the Woo options. Check **WooCommerce → Settings → Advanced → Page setup** points to:
   - Shop → فروشگاه پکیج‌ها
   - Cart → سبد خرید
   - Checkout → تسویه حساب
   - My account → حساب کاربری (the theme redirects logged-in users to the custom dashboard)
7. The checkout page should use the classic shortcode `[woocommerce_checkout]` (same for `[woocommerce_cart]`) as produced by the installer, or the Woo blocks if your translation pack styles them correctly. The theme stylesheet targets the classic markup; verify both if you switch.
8. **Coupons** work through WooCommerce's built-in coupon feature (not enabled by the demo installer).

## 5. Theme settings (Customizer)

Go to **Appearance → Customize → تنظیمات قالب آرام‌نگار**:

- **برند و هویت**: brand name, tagline, footer blurb, logo (Site Identity / custom logo).
- **رنگ‌های برند**: ink, sage tones, clay, gold, paper, surface. Defaults meet accessible contrast; re-check if you change them.
- **اطلاعات تماس**: email, phone, address, hours, Instagram/Telegram URLs. Empty fields are hidden; the contact form sends to `contact_email` (fallback: admin email).
- **متن‌های صفحه اصلی**: hero kicker/title/text/CTAs/quote and final CTA. Empty CTA URLs fall back to the assessments page or store.
- **اطلاعات حقوقی و پانویس**: legal business name, registration/license number, legal address, footer note. Leave blank until real values exist; do not invent credentials.

Set a logo or keep the default typographic «آرام‌نگار» placeholder. Add `screenshot.png` to the theme folder once the site is styled if you want a theme thumbnail.

## 6. Demo content installation

Go to **آزمون‌های روان‌شناسی → نصب محتوای نمونه** (administrator only, `manage_options`) and click **نصب / تکمیل محتوای نمونه**.

It creates or reuses:

- Core pages: home, about, contact, FAQ, services, assessments, results history, dashboard, login, register, lost password, reset password, couples, blog, terms, privacy.
- WooCommerce pages: store, cart, checkout, account (if Woo is active).
- Classic menus: primary and footer, assigned to the theme locations.
- FAQ entries (custom post type `psy_faq`), blog category, three sample articles.
- Three sample products with text materials and two product categories (if Woo is active).
- Three sample assessments (self-awareness/stress, relationship communication, emotional needs) with questions, dimensions, bands, exercises, recommendations, demo product links and couples rules for the two relationship assessments.

It sets the front page/blog page, enables user registration (Subscriber role), and replaces stock English site title/tagline only if they still look like WordPress defaults. Re-running does not overwrite matched demo posts/pages/assessments; delete or edit content manually if you want a fresh install.

**Important clinical labeling:** seeded assessments are created with `is_demo=1` and `approval_status=unapproved`. They appear with «محتوای نمونه — غیربالینی» labels until you replace/approve them. See `docs/demo-content.md`.

## 7. Roles and least privilege

On activation:

- `administrator` receives `manage_psy_assessments`, `manage_psy_reports`, `manage_psy_couples`, `manage_psy_settings`.
- `psy_clinician` («کارشناس روان‌شناسی (مدیریت محتوا)»): builder + report settings + `view_psy_sensitive_reports` (aggregate results/reports, **not raw answers**). Includes `edit_posts` (needed for wp-admin menus, and required because WooCommerce's admin lock-down redirects users without it to the My Account page; the plugin also exempts platform staff roles through the `woocommerce_prevent_admin_access` filter).
- `psy_privacy_officer` («مسئول حریم خصوصی و داده‌ها»): `view_psy_answers`, `view_psy_audit_log`, `export_psy_data`, `manage_psy_privacy`, `manage_psy_settings`, plus the WordPress privacy-tool capabilities (`export_others_personal_data`, `erase_others_personal_data`, `manage_privacy_options`) and `edit_posts` so the Tools menu is available. WordPress maps those three privacy capabilities to `manage_options` by default; the plugin's `map_meta_cap` filter maps them to `manage_psy_privacy` for accounts that hold it, so this role can use Tools → Export/Erase Personal Data without receiving `manage_options`. It does not manage assessments or plugins.

The standard administrator role deliberately does **not** receive `view_psy_answers`, `export_psy_data` or `manage_psy_privacy`. Create a trusted user and assign **مسئول حریم خصوصی و داده‌ها** for raw-answer viewing and privacy operations. A clinician can be created with **کارشناس روان‌شناسی (مدیریت محتوا)**. If a standard administrator runs Tools → Export Personal Data without the privacy role, the platform section shows only an access note; an erase attempt reports that platform data was retained. Assign the privacy role to the person who processes data-subject requests.

## 8. Private package files

1. On activation the plugin creates `wp-content/uploads/psy-private/` with `.htaccess`, `web.config` and `index.php`.
2. Upload media/PDF files there using SFTP/File Manager (not the Media Library, whose files are public). Use file names matching the sanitized relative path you enter in the product (for example `session-1.mp4`).
3. Allowed extensions: `pdf`, `mp4`, `m4v`, `webm`, `ogv`, `mp3`, `m4a`, `wav`, `ogg`.
4. Apache reads the bundled `.htaccess`; IIS reads `web.config`. **Nginx does not read `.htaccess`** — add the `location` rule from `docs/deployment.md`.
5. Files are served through `admin-post.php?action=psy_material` only for logged-in buyers with a paid order; links are nonce-protected and not public.

Do not put API keys, `.env` files, private keys or production credentials in the repository.

## 9. Configure assessments and reports

1. **آزمون‌های روان‌شناسی → دسته‌بندی‌ها**: create categories.
2. **آزمون‌های روان‌شناسی → افزودن آزمون جدید**:
   - General details, estimated time, category, draft/published status.
   - Questions/options, dimension keys, weights, reverse scoring, required flags.
   - Bands: key, label, min/max, summary, interpretation, strengths, growth, relationship notes, patterns, exercises (`title | description`), recommendations, Woo product IDs, color.
   - Advanced JSON: dimensions labels, dimension-level bands, report overrides, couples configuration. See `docs/admin-guide.md` for the schema.
   - Check the non-diagnosis acknowledgement. Mark “نمونه” for sample content; mark “تأییدشده” only with the real approver's name.
3. **گزارش‌های تحلیلی**: set default intro, disclaimer, optional crisis notice (only with verified real emergency numbers), footer note, print button.
4. **تنظیمات دعوت زوجین**: expiry (default 7 days), policy version, consent text, shared-report intro/disclaimer/footer, default package IDs. Bump the policy version whenever the consent text changes meaningfully.
5. Test on staging: publish a test assessment, complete it, inspect the report and print view, then create/accept a couples invitation with two test accounts.

## 10. Dashboard, privacy and notifications

- Users can request a data export or erasure under **داشبورد → حریم خصوصی**. WordPress emails a confirmation link; processing happens under **Tools → Export Personal Data / Erase Personal Data**. The platform registers its exporter/eraser callbacks.
- The eraser removes assessment sessions/responses/results/reports, notifications, consents, couples invitations/couples/shared reports for the user and anonymizes audit actor/IP fields. WooCommerce orders follow WooCommerce's own privacy eraser. WordPress user accounts are handled by WordPress core tools.
- Notifications are in-app only (no email notifications for reports/couples by default); messages contain no sensitive answers.
- Invitation expiry is applied lazily when invitations are listed or accepted.
- **Retention cleanup** runs daily via WP-Cron (`psy_retention_cleanup`) using values set in **داده‌ها و حریم خصوصی → نگهداری داده‌ها** (privacy officer): audit logs, notifications, abandoned solo in-progress sessions, and expired/revoked invitations with revoked couples/shared reports. Completed results/reports are not auto-deleted. Ensure WP-Cron works on the host or configure a system cron.
- WordPress privacy export/erase processing requires the **مسئول حریم خصوصی و داده‌ها** role (or a role with `export_psy_data` / `manage_psy_privacy`); standard administrators without that role get only an access note / retained message for platform data.

## 11. Staging smoke test

Before launch, at minimum:

1. Register a test user, log in, reset password via email.
2. Complete a demo assessment, reload mid-way to verify resume, check autosave message, complete and print the report.
3. Verify the demo labels and disclaimer appear.
4. Create a couples invitation, accept it with a second account, complete both assessments, check the shared report and withdraw sharing.
5. Buy a test package through the gateway, confirm access from the dashboard, request an invalid direct file URL while logged out, and confirm denial.
6. Submit the contact form and confirm mail delivery.
7. Submit privacy export/erase requests and process them in Tools.
8. Confirm the privacy officer role sees raw answers/audit log while a standard administrator does not by default.
