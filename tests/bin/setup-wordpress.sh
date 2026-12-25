#!/usr/bin/env bash
# Provision a reproducible WordPress + WooCommerce site for integration/E2E testing
# or a local Docker preview.
#
# Environment variables (all optional):
#   WP_DIR (default /tmp/wordpress)      WordPress core directory
#   WP_URL (default http://127.0.0.1:8080)
#   WP_VERSION (default 7.2)             WordPress core version
#   WOO_VERSION (default 11.4.1)         WooCommerce plugin version
#   DB_NAME / DB_USER / DB_PASS / DB_HOST / DB_PREFIX
#   WP_ADMIN_USER / WP_ADMIN_PASS / WP_ADMIN_EMAIL
#   WP_CLI_PHAR (default /tmp/wp-cli.phar)
#   SKIP_DOWNLOAD=1                      Do not download WordPress core if missing
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

WP_DIR="${WP_DIR:-/tmp/wordpress}"
WP_URL="${WP_URL:-http://127.0.0.1:8080}"
WP_VERSION="${WP_VERSION:-7.2}"
WOO_VERSION="${WOO_VERSION:-11.4.1}"
DB_NAME="${DB_NAME:-wordpress}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PREFIX="${DB_PREFIX:-wp_}"
WP_ADMIN_USER="${WP_ADMIN_USER:-e2eadmin}"
WP_ADMIN_PASS="${WP_ADMIN_PASS:-AdminPass!2026}"
WP_ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@example.test}"
WP_CLI_PHAR="${WP_CLI_PHAR:-/tmp/wp-cli.phar}"

log() {
  printf '==> %s\n' "$1"
}

if [ ! -f "$WP_DIR/wp-settings.php" ]; then
  if [ "${SKIP_DOWNLOAD:-0}" = "1" ]; then
    echo "WordPress core not found at $WP_DIR and SKIP_DOWNLOAD=1" >&2
    exit 1
  fi
  log "Downloading WordPress ${WP_VERSION}"
  mkdir -p "$WP_DIR"
  curl -fsSL --retry 5 --retry-delay 3 --retry-all-errors "https://downloads.wordpress.org/release/wordpress-${WP_VERSION}.tar.gz" -o /tmp/psy-wordpress-core.tar.gz
  tar --strip-components=1 -xzf /tmp/psy-wordpress-core.tar.gz -C "$WP_DIR"
  rm -f /tmp/psy-wordpress-core.tar.gz
fi

if [ ! -f "$WP_CLI_PHAR" ]; then
  log "Downloading WP-CLI"
  curl -fsSL --retry 5 --retry-delay 3 --retry-all-errors "https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar" -o "$WP_CLI_PHAR"
  chmod +x "$WP_CLI_PHAR"
fi

wp() {
  php "$WP_CLI_PHAR" --path="$WP_DIR" --allow-root "$@"
}

if [ ! -f "$WP_DIR/wp-config.php" ]; then
  log "Writing wp-config.php"
  wp config create \
    --dbname="$DB_NAME" \
    --dbuser="$DB_USER" \
    --dbpass="$DB_PASS" \
    --dbhost="$DB_HOST" \
    --dbprefix="$DB_PREFIX" \
    --skip-check
fi

wp config set WP_DEBUG true --raw >/dev/null
wp config set WP_DEBUG_LOG true --raw >/dev/null
wp config set WP_DEBUG_DISPLAY false --raw >/dev/null
wp config set DISABLE_WP_CRON true --raw >/dev/null
wp config set AUTOMATIC_UPDATER_DISABLED true --raw >/dev/null
wp config set WP_ENVIRONMENT_TYPE local >/dev/null
wp config set FS_METHOD direct >/dev/null

wp db create >/dev/null 2>&1 || true

if ! wp core is-installed >/dev/null 2>&1; then
  log "Installing WordPress at ${WP_URL}"
  wp core install \
    --url="$WP_URL" \
    --title="آرام‌نگار" \
    --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASS" \
    --admin_email="$WP_ADMIN_EMAIL" \
    --skip-email
fi

# Keep the canonical site URL in sync with the requested value (and the local
# port when running behind Docker/port mapping).
wp option update home "$WP_URL" >/dev/null
wp option update siteurl "$WP_URL" >/dev/null

log "Configuring locale, timezone and permalinks"
wp option update timezone_string "Asia/Tehran" >/dev/null
wp option update blog_public 1 >/dev/null
wp language core install fa_IR --activate >/dev/null 2>&1 || echo "Warning: Persian core language pack could not be installed; continuing without it."
wp rewrite structure '/%postname%/' --hard >/dev/null 2>&1 || true

log "Copying theme and plugins from the repository"
rm -rf "$WP_DIR/wp-content/themes/psychology-platform"
cp -R "$REPO_ROOT/theme/psychology-platform" "$WP_DIR/wp-content/themes/psychology-platform"
for slug in psychology-assessments psychology-reports psychology-couples; do
  rm -rf "$WP_DIR/wp-content/plugins/$slug"
  cp -R "$REPO_ROOT/plugins/$slug" "$WP_DIR/wp-content/plugins/$slug"
done

if ! wp plugin is-installed woocommerce >/dev/null 2>&1; then
  log "Installing WooCommerce ${WOO_VERSION}"
  wp plugin install woocommerce --version="$WOO_VERSION" --activate
else
  wp plugin activate woocommerce >/dev/null 2>&1 || true
fi
wp language plugin install woocommerce fa_IR >/dev/null 2>&1 || echo "Warning: WooCommerce Persian language pack could not be installed."

log "Activating theme and platform plugins"
switch_out="$(wp eval 'switch_theme("psychology-platform"); wp_clean_themes_cache(); echo "stylesheet=" . get_stylesheet() . " template=" . get_template();' 2>&1 || true)"
log "switch_theme result: ${switch_out}"
active_theme="$(wp eval 'echo get_stylesheet();' 2>&1 | tr -d '\r\n' || true)"
if [ "$active_theme" != "psychology-platform" ]; then
  echo "wp switch_theme did not activate the theme (active: '${active_theme}'); forcing theme options." >&2
  wp option update stylesheet psychology-platform >/dev/null
  wp option update template psychology-platform >/dev/null
  active_theme="$(wp eval 'echo get_stylesheet();' 2>&1 | tr -d '\r\n' || true)"
fi
if [ "$active_theme" != "psychology-platform" ]; then
  echo "Theme activation failed: active stylesheet is '${active_theme}'." >&2
  echo "Theme list:" >&2
  wp theme list --fields=name,status,version >&2 || true
  echo "Themes directory:" >&2
  ls -la "$WP_DIR/wp-content/themes" >&2 || true
  exit 1
fi
log "Active theme: ${active_theme}"
for slug in psychology-assessments psychology-reports psychology-couples; do
  for attempt in 1 2 3; do
    set +e
    plug_out="$(wp plugin activate "$slug" 2>&1)"
    plug_code=$?
    set -e
    plug_active="no"
    if wp plugin is-active "$slug" >/dev/null 2>&1; then
      plug_active="yes"
    fi
    log "Activate ${slug} (attempt ${attempt}): exit=${plug_code} active=${plug_active} output=${plug_out}"
    if [ "$plug_active" = "yes" ]; then
      break
    fi
    sleep 1
  done
done
if ! wp plugin is-active psychology-assessments >/dev/null 2>&1; then
  echo "psychology-assessments is not active after activation." >&2
  wp plugin list --fields=name,status >&2 || true
  echo "Active theme now: $(wp eval 'echo get_stylesheet();' 2>&1 | tr -d '\r\n' || true)" >&2
  echo "--- Probe A: active_plugins option ---" >&2
  wp option get active_plugins --format=json >&2 || echo "(option read failed)" >&2
  set +e
  echo "--- Probe B: activation steps with markers (plugin inactive) ---" >&2
  steps="$(wp eval 'echo "start" . PHP_EOL; require_once WP_PLUGIN_DIR . "/psychology-assessments/psychology-assessments.php"; echo "loaded" . PHP_EOL; PSY_Install::activate(); echo "activated" . PHP_EOL;' 2>&1)"
  echo "steps_exit=$? output=${steps}" >&2
  echo "--- Probe C: direct activate_plugin() call ---" >&2
  direct="$(wp eval 'require_once ABSPATH . "wp-admin/includes/plugin.php"; echo "before=" . json_encode(get_option("active_plugins")) . PHP_EOL; $r = activate_plugin("psychology-assessments/psychology-assessments.php"); echo "result=" . (is_wp_error($r) ? $r->get_error_code() . ":" . $r->get_error_message() : var_export($r, true)) . PHP_EOL; echo "after=" . json_encode(get_option("active_plugins")) . PHP_EOL;' 2>&1)"
  echo "direct_exit=$? output=${direct}" >&2
  set -e
  echo "--- Probe D: debug.log ---" >&2
  if [ -f "$WP_DIR/wp-content/debug.log" ]; then
    cat "$WP_DIR/wp-content/debug.log" >&2
  else
    echo "(no debug.log)" >&2
  fi
  exit 1
fi

log "Configuring WooCommerce for Iranian Toman and test checkout"
wp option update woocommerce_currency "IRT" >/dev/null
wp option update woocommerce_currency_pos "right_space" >/dev/null
wp option update woocommerce_price_num_decimals 0 >/dev/null
wp option update woocommerce_price_thousand_sep "٬" >/dev/null
wp option update woocommerce_price_decimal_sep "٫" >/dev/null
wp option update woocommerce_default_country "IR:THR" >/dev/null
wp option update woocommerce_store_address "خیابان نمونه، پلاک ۱" >/dev/null
wp option update woocommerce_store_city "تهران" >/dev/null
wp option update woocommerce_store_postcode "1234567890" >/dev/null
wp option update woocommerce_calc_taxes "no" >/dev/null
wp option update woocommerce_enable_guest_checkout "no" >/dev/null
wp option update woocommerce_enable_checkout_login_reminder "no" >/dev/null
wp option update woocommerce_enable_signup_and_login_from_checkout "no" >/dev/null
wp option update woocommerce_coming_soon "no" >/dev/null
wp option update woocommerce_store_pages_only "no" >/dev/null
wp option update woocommerce_allow_tracking "no" >/dev/null
wp option update woocommerce_cod_settings '{"enabled":"yes","title":"پرداخت در محل (محیط آزمایشی)","description":"پرداخت هنگام تحویل در محیط آزمایشی.","instructions":"این روش پرداخت فقط برای محیط آزمایشی فعال است.","enable_for_methods":[],"enable_for_virtual":"yes"}' --format=json >/dev/null

log "Running demo content seeder"
seeder_out="$(wp eval '$s = PSY_Demo_Seeder::run(); echo wp_json_encode( $s ) . PHP_EOL;' 2>&1 || true)"
log "Seeder result: ${seeder_out}"
if ! printf '%s' "$seeder_out" | grep -q '"pages"'; then
  echo "Seeder error (first lines):" >&2
  printf '%s\n' "$seeder_out" | head -n 28 >&2
  echo "Active theme now: $(wp eval 'echo get_stylesheet();' 2>&1 | tr -d '\r\n' || true)" >&2
  echo "Plugin list:" >&2
  wp plugin list --fields=name,status >&2 || true
  exit 1
fi

if [ ! -d "$WP_DIR/wp-content/mu-plugins" ]; then
  mkdir -p "$WP_DIR/wp-content/mu-plugins"
fi
cp "$REPO_ROOT/tests/bin/mu-plugins/psy-test-harness.php" "$WP_DIR/wp-content/mu-plugins/psy-test-harness.php"

log "Finalizing rewrites and private upload directory"
wp eval 'PSY_Secure_Files::prepare_directory();' >/dev/null
wp rewrite flush --hard >/dev/null 2>&1 || true
wp cache flush >/dev/null 2>&1 || true

if [ "$(id -u)" = "0" ] && id www-data >/dev/null 2>&1; then
  chown -R www-data:www-data "$WP_DIR/wp-content/uploads" 2>/dev/null || true
  chmod -R u+rwX,g+rwX "$WP_DIR/wp-content/uploads" 2>/dev/null || true
fi

if [ ! -f "$WP_DIR/wp-content/themes/psychology-platform/style.css" ]; then
  echo "Theme copy failed." >&2
  exit 1
fi
for slug in psychology-assessments psychology-reports psychology-couples; do
  if [ ! -f "$WP_DIR/wp-content/plugins/$slug/$slug.php" ]; then
    echo "Plugin copy failed: $slug" >&2
    exit 1
  fi
done

log "WordPress ${WP_VERSION} + WooCommerce ${WOO_VERSION} is ready at ${WP_URL}"
