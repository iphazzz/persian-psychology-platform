# Deployment and Hosting Guide

No production deployment was performed as part of this work. Follow this guide on a staging environment first; do not push/deploy to production without the site owner's authorization.

## 1. Hosting requirements

| Item | Requirement |
|---|---|
| WordPress | 6.4+ (6.7+ recommended) |
| PHP | 8.1, 8.2 or 8.3 with `openssl` (AES-256-GCM), `mbstring`, `mysqli`, `intl` and `zip` recommended |
| Database | MySQL 5.7+ / MariaDB 10.4+, InnoDB, utf8mb4 |
| Web server | Apache 2.4 with `.htaccess`/`mod_rewrite`, or Nginx with equivalent rewrite + private-folder deny rules |
| TLS | HTTPS required for auth cookies, invitation links and privacy requests |
| Mail | SMTP provider or host mail with SPF/DKIM |
| Filesystem | Writable `wp-content/uploads`; private files in `wp-content/uploads/psy-private` |
| Memory | 256 MB PHP memory recommended |

## 2. Build and install artifacts

```bash
git clone <your-repo-url> psychology-platform
cd psychology-platform
bash bin/build-zips.sh    # or: php bin/package.php
```

Install the theme and plugins in the order listed in `docs/setup.md` on staging, then repeat on production after sign-off. Keep `dist/SHA256SUMS.txt` with the release artifacts; verify checksums before upload.

If you deploy from CI, download the `psychology-platform-zips` artifact from the GitHub Actions run rather than committing ZIP files into the repository.

## 2.1 Development/staging preview with Docker Compose

For a local staging preview without touching production, run the same stack the CI integration job uses:

```bash
cp .env.example .env      # optional: change port/passwords/site URL
docker compose up --build
```

- Site: `http://localhost:8080` (or `WP_URL`/`WP_PORT` from `.env`).
- Admin: `http://localhost:8080/wp-admin/` with `WP_ADMIN_USER` / `WP_ADMIN_PASS` (defaults `admin` / `AdminPass!2026`, change these in `.env`).
- The stack pins WordPress 7.2, WooCommerce 11.4.1, PHP 8.2 and MySQL 8.
- Emails are captured in `/tmp/psy-mails.log` inside the `wordpress` service (`docker compose exec wordpress cat /tmp/psy-mails.log`) and COD orders are marked `processing` immediately by the test harness. Configure real SMTP and a real payment gateway for an actual staging environment.
- Demo content and three sample assessments are installed; private package files live in the `wp_data` volume under `wp-content/uploads/psy-private` (Apache `.htaccess` deny rules are active because the image enables `AllowOverride All`).

Run `docker compose down` to stop; add `-v` to remove the WordPress/database volumes and start clean.

## 2.2 Temporary online staging preview (GitHub Actions + Cloudflare quick tunnel)

When a local Docker host is not available (for example from a phone), `.github/workflows/staging-preview.yml` provisions the same stack on an `ubuntu-latest` GitHub Actions runner and publishes it at a temporary `https://<random>.trycloudflare.com` URL:

- Trigger it from **Actions → Temporary staging preview → Run workflow**, or by pushing a change to the workflow file itself.
- The workflow downloads WordPress 7.2 and WooCommerce 11.4.1, activates the theme and the three plugins, runs `PSY_Demo_Seeder::run()` (clearly labelled fictional sample content), enables registration, disables search indexing (`blog_public=0`, `X-Robots-Tag: noindex`, `robots.txt` disallow) and protects every URL with Apache HTTP Basic Auth.
- A staging-only mu-plugin (`tests/bin/mu-plugins/psy-staging-preview.php`) adds a Persian "temporary staging preview / fictional data" banner on every page and in wp-admin, plus a `noindex` fallback header. Cash on delivery is the only payment method and is labelled as a test method; the CI test harness (`tests/bin/mu-plugins/psy-test-harness.php`) marks COD orders `processing` immediately and captures all outgoing mail to `/tmp/psy-mails.log` instead of sending it.
- The job stays online for up to 345 minutes (job timeout 355 minutes) and then exits; the tunnel, database and all uploaded/test data disappear with the runner. GitHub-hosted jobs have a hard 6-hour limit, so this is a preview, not a durable staging host. It consumes GitHub Actions minutes from the repository's monthly allowance.
- Before publishing anything, `tests/bin/verify-staging.sh` checks the public URL end to end: Basic Auth 401 without credentials, Persian RTL pages, sample labels, 404, robots/`noindex`, REST index, denied private uploads directory, wp-admin protection, and real login as both the administrator and the temporary test user.
- Runtime values (preview URL, Basic Auth and WordPress credentials, expiry time) are generated on the runner and relayed through a random `ntfy.sh` topic; a one-time Password Pusher link is created when available. Credentials never live in the repository. Do not put real personal or clinical data into the preview, and do not treat it as production.

For a longer-lived staging site (custom domain, real SMTP, persistent database, real payment gateway sandbox), deploy the four ZIP artifacts to a regular WordPress host as described in the rest of this guide.

## 3. Recommended `wp-config.php` settings

Set these in the hosting environment, never in the repository:

```php
define( 'WP_ENVIRONMENT_TYPE', 'production' );
define( 'DISALLOW_FILE_EDIT', true );          // optional hardening
define( 'FORCE_SSL_ADMIN', true );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
// Optional full cleanup on plugin uninstall (default keeps data):
// define( 'PSY_DELETE_DATA_ON_UNINSTALL', true );
```

Generate fresh WordPress salts on the server (do not reuse development salts). If you rotate salts later, note that encrypted free-text answers and copyable invitation tokens derive their keys from the salts — rotate only with a migration/backup plan.

Keep `WP_DEBUG` off on production; log errors to a file outside the web root if possible.

## 4. Web server rules

### Apache

WordPress's standard rewrite block is required. The plugin writes `uploads/psy-private/.htaccess` with deny rules on activation; confirm `AllowOverride AuthConfig` (or `All`) permits it. If the host blocks `.htaccess` overrides, add to the vhost:

```apache
<Directory "/path/to/wp-content/uploads/psy-private">
    Require all denied
</Directory>
```

Also deny direct access to PHP execution in uploads:

```apache
<Directory "/path/to/wp-content/uploads">
    <FilesMatch "\.php$">
        Require all denied
    </FilesMatch>
</Directory>
```

(Keep `index.php` inside `psy-private` harmless; denying PHP in uploads is safer. If your host uses PHP handlers that execute uploads PHP, the directory deny above already covers `psy-private`.)

### Nginx

```nginx
# Private package files: denied for direct requests; streamed only via admin-post.php
location ^~ /wp-content/uploads/psy-private/ {
    deny all;
    return 403;
}

# Do not execute PHP inside uploads
location ~* ^/wp-content/uploads/.*\.php$ {
    deny all;
}
```

FastCGI caching must bypass logged-in users and private routes (`/dashboard/`, `/couples/`, `/assessments/` with `psy_*` query args, `admin-post.php`, `wp-json/psy/v1/*`, Woo cart/checkout/account). If you use a page cache, exclude cookies `wordpress_logged_in_*`, `wp-postpass_*`, `woocommerce_items_in_cart`, `woocommerce_cart_hash`.

## 5. HTTPS and security headers

Terminate TLS at the host/proxy and forward `X-Forwarded-Proto` correctly, or WordPress may generate redirect loops or mark cookies non-secure. If TLS terminates at a proxy, configure HTTPS detection in `wp-config.php` for your host:

```php
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
    $_SERVER['HTTPS'] = 'on';
}
```

Suggested headers at the web server:

```nginx
add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
```

A strict Content-Security-Policy needs testing because WordPress admin, the customizer and payment gateways use inline assets; introduce CSP in report-only mode first.

## 6. Database and tables

- Ensure the DB user has only privileges needed for the WordPress database (no global root).
- Tables are created on plugin activation and upgraded when `psy_db_version` / `psy_couples_db_version` mismatch. After deploying plugin updates, load wp-admin once to trigger `maybe_upgrade()`.
- Use InnoDB for transaction support (couples acceptance/report storage). Confirm the host default storage engine is InnoDB; if not, convert `wp_psy_*` tables with `ALTER TABLE ... ENGINE=InnoDB;` during a maintenance window.
- Back up the database and uploads together. Encrypted responses/report data and `uploads/psy-private` form one logical backup set.

## 7. Backups and restore

Recommended schedule:

- Daily database dumps (all tables, especially `wp_psy_*`), retained off-site and encrypted.
- Daily/weekly file backup of `wp-content/uploads` including `psy-private`, plus theme/plugins and `wp-config.php` (stored securely).
- Before plugin/theme updates or salt rotation: on-demand backup.

Restore drill on staging:

1. Restore database.
2. Restore `wp-content` (including `psy-private`) and verify permissions.
3. Verify login, an existing assessment report, coupons/orders, and package download (streaming returns 206 for range requests).
4. Verify the private folder is not directly downloadable (`https://site/wp-content/uploads/psy-private/<file>` must return 403).

## 8. Deployment procedure (after authorization)

1. Put the site in a controlled maintenance window if needed (do not block `admin-ajax.php`, `admin-post.php`, REST or payment webhooks).
2. Back up database + files.
3. Upload the theme/plugin ZIPs via wp-admin (or deploy extracted, versioned folders) matching the tested release.
4. Activate in order: theme → assessments → reports → couples; update WooCommerce pages/options if asked.
5. Visit wp-admin once (migrations), then **Settings → Permalinks → Save** if rewrite rules changed.
6. Run the smoke tests from `docs/testing.md` (registration, login, test assessment, report print, couples flow, test order or live low-value order, privacy request).
7. Clear caches (page cache, object cache if used, CDN if any) while excluding logged-in/private routes.
8. Verify `robots.txt` includes `Sitemap: https://<domain>/wp-sitemap.xml` and private pages return `noindex` in HTML.

Rollback: restore the previous theme/plugin folders and database backup if the schema changed. Since no destructive migration is performed in 1.0.0, code rollback alone suffices if no new data was created.

## 9. Operations checklist

- [ ] SMTP configured and tested; SPF/DKIM aligned.
- [ ] WooCommerce currency is IRR or IRT; price display shows Persian digits and «ریال/تومان».
- [ ] Persian language packs installed for WordPress and WooCommerce; spot-check cart, checkout, order confirmation, account emails.
- [ ] Payment gateway tested end-to-end; test order status transitions to processing/completed; package becomes accessible.
- [ ] `wp-content/uploads/psy-private` direct access returns 403; authenticated stream plays/seeks and does not expose public URLs.
- [ ] Page cache excludes logged-in/private/dashboard/couples/result/REST routes.
- [ ] Cron (`wp-cron` or system cron) running for WordPress privacy request emails and scheduled tasks.
- [ ] Admin accounts use strong unique passwords/2FA at host level if available; least-privilege roles assigned.
- [ ] Privacy officer designated; audit log review scheduled.
- [ ] Legal/privacy pages and clinical approvals completed by the responsible people.
- [ ] Backups scheduled, off-site and restore-tested.
- [ ] No production secrets committed to git; check `.gitignore` before pushing.
