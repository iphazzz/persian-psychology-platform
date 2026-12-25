#!/usr/bin/env bash
# Serve the test WordPress site with Apache + mod_php (Ubuntu / GitHub Actions).
#
# Usage: sudo bash tests/bin/serve-apache.sh [docroot] [port]
#
# Uses the same PHP version that `php` points to (installed by setup-php in CI).
# Apache runs with AllowOverride All so the WordPress permalink rules and the
# private-uploads .htaccess deny rule behave like a real Apache deployment.
set -euo pipefail

DOCROOT="${1:-/tmp/wordpress}"
PORT="${2:-8080}"
PHP_VERSION="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"

if ! command -v apache2 >/dev/null 2>&1 || [ ! -f "/etc/apache2/mods-available/php${PHP_VERSION}.load" ]; then
  echo "Installing Apache and mod_php ${PHP_VERSION}..."
  export DEBIAN_FRONTEND=noninteractive
  sudo apt-get update -qq
  # The ondrej/php PPA configured by setup-php in CI provides matching packages.
  sudo apt-get install -y -qq apache2 "libapache2-mod-php${PHP_VERSION}" >/dev/null
fi

# Ensure the extensions used by WordPress/WooCommerce are enabled for Apache too.
if command -v phpenmod >/dev/null 2>&1; then
  for ext in mysqli pdo_mysql mbstring intl gd zip curl xml dom simplexml bcmath exif fileinfo openssl; do
    sudo phpenmod -v "${PHP_VERSION}" -s apache2 "$ext" >/dev/null 2>&1 || true
  done
fi

sudo a2dismod mpm_event >/dev/null 2>&1 || true
sudo a2enmod mpm_prefork "php${PHP_VERSION}" rewrite headers >/dev/null 2>&1 || true
sudo a2dissite 000-default >/dev/null 2>&1 || true

# WordPress permalinks need .htaccess; create it if WP-CLI did not write it.
if [ ! -f "${DOCROOT}/.htaccess" ]; then
  cat > "${DOCROOT}/.htaccess" <<'EOF'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
EOF
fi

# WordPress may write to uploads at runtime; run it as the web server user.
if id www-data >/dev/null 2>&1; then
  sudo chown -R www-data:www-data "${DOCROOT}/wp-content/uploads" 2>/dev/null || true
fi

# Logs written by both WP-CLI (runner) and Apache (www-data) must be writable
# by both users, otherwise captured mail and PHP errors are silently dropped.
for shared_file in /tmp/psy-mails.log "${DOCROOT}/wp-content/debug.log"; do
  sudo touch "$shared_file" 2>/dev/null || true
  sudo chmod 666 "$shared_file" 2>/dev/null || true
done

sudo tee /etc/apache2/conf-available/psy-test-port.conf >/dev/null <<EOF
Listen ${PORT}
EOF
sudo a2enconf psy-test-port >/dev/null

sudo tee /etc/apache2/sites-available/psy-test.conf >/dev/null <<EOF
ServerName 127.0.0.1
<VirtualHost *:${PORT}>
    DocumentRoot ${DOCROOT}
    DirectoryIndex index.php index.html
    <Directory ${DOCROOT}>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog /tmp/apache-error.log
    CustomLog /tmp/apache-access.log combined
</VirtualHost>
EOF
sudo a2ensite psy-test >/dev/null

sudo apache2ctl configtest

# Ubuntu's AppArmor profile for Apache only allows /var/www and /var/log/apache2.
# The test site lives in /tmp, so unload the profile for this CI-only server.
if [ -f /etc/apparmor.d/usr.sbin.apache2 ] && command -v apparmor_parser >/dev/null 2>&1; then
  sudo apparmor_parser -R /etc/apparmor.d/usr.sbin.apache2 >/dev/null 2>&1 || true
fi

# Stop any instance started by the package installation (systemd or the init
# script) so the new configuration is loaded.
sudo apache2ctl stop >/tmp/apache-stop.log 2>&1 || true
sudo systemctl stop apache2 >/dev/null 2>&1 || true
for i in $(seq 1 10); do
  pgrep -x apache2 >/dev/null 2>&1 || break
  sleep 0.5
done
if pgrep -x apache2 >/dev/null 2>&1; then
  sudo pkill -x apache2 >/dev/null 2>&1 || true
  sleep 1
fi

# Start Apache directly instead of through the packaged systemd unit: its
# sandbox (PrivateTmp, ProtectSystem, MemoryDenyWriteExecute) hides /tmp and
# restricts the writable+executable memory PHP needs.
sudo mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2
sudo chown www-data:www-data /var/run/apache2 /var/lock/apache2 2>/dev/null || true
sudo bash -c 'set -a; . /etc/apache2/envvars; exec /usr/sbin/apache2 -k start' </dev/null >/tmp/apache-start.log 2>&1 || true
sleep 1
if ! pgrep -x apache2 >/dev/null 2>&1; then
  echo "Apache failed to start." >&2
  cat /tmp/apache-start.log >&2 || true
  sudo tail -n 30 /tmp/apache-error.log >&2 2>/dev/null || true
  exit 1
fi
echo "Apache is serving ${DOCROOT} on port ${PORT} with PHP ${PHP_VERSION}."
