#!/usr/bin/env bash
# Verify a temporary staging preview through its public Cloudflare quick tunnel URL.
#
# Required environment variables:
#   TUNNEL_URL, BASIC_USER, BASIC_PASS,
#   WP_ADMIN_USER, ADMIN_PASS, TEST_USER, TEST_PASS
set -euo pipefail

: "${TUNNEL_URL:?TUNNEL_URL is required}"
: "${BASIC_USER:?BASIC_USER is required}"
: "${BASIC_PASS:?BASIC_PASS is required}"
: "${WP_ADMIN_USER:?WP_ADMIN_USER is required}"
: "${ADMIN_PASS:?ADMIN_PASS is required}"
: "${TEST_USER:?TEST_USER is required}"
: "${TEST_PASS:?TEST_PASS is required}"

AUTH="${BASIC_USER}:${BASIC_PASS}"
HEADERS=/tmp/psy-staging-headers.txt
BODY=/tmp/psy-staging-body.html

fail() {
  echo "VERIFY FAILED: $*" >&2
  exit 1
}

# 1. Wait until the tunnel answers and confirm Basic Auth blocks anonymous access.
code=""
for _ in $(seq 1 90); do
  code="$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' "${TUNNEL_URL}/" 2>/dev/null || true)"
  if [ "$code" = "401" ] || [ "$code" = "200" ]; then
    break
  fi
  sleep 3
done
[ "$code" = "401" ] || fail "expected HTTP 401 without Basic Auth, got '${code:-000}'"
echo "OK unauthenticated requests are blocked with HTTP 401"

# 2. Authenticated home page: Persian RTL shell, staging banner and noindex header.
code="$(curl --max-time 30 -sS -u "$AUTH" -D "$HEADERS" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/" || true)"
if [ "$code" != "200" ]; then
  echo "--- response headers ---" >&2
  cat "$HEADERS" >&2 || true
  echo "--- body (first 600 bytes) ---" >&2
  head -c 600 "$BODY" >&2 || true
  echo >&2
  fail "home page returned HTTP ${code}"
fi
grep -qi '^x-robots-tag:.*noindex' "$HEADERS" || fail "home page is missing the X-Robots-Tag noindex header"
grep -q 'lang="fa-IR"' "$BODY" || fail "home page is missing lang=fa-IR"
grep -q 'dir="rtl"' "$BODY" || fail "home page is missing dir=rtl"
grep -q 'psy-staging-banner' "$BODY" || fail "home page is missing the staging banner"
grep -q 'خودت را بهتر بشناس' "$BODY" || fail "home page is missing the Persian hero content"
if grep -q 'Fatal error' "$BODY"; then
  fail "home page contains a PHP fatal error"
fi
echo "OK home page renders Persian RTL content with the staging banner and noindex header"

# 3. Public pages render.
for path in "about/" "contact/" "faq/" "services/" "assessments/" "results-history/" "couples/" "login/" "register/" "lost-password/" "reset-password/" "blog/" "terms/" "privacy/" "store/" "cart/"; do
  code="$(curl --max-time 30 -sS -u "$AUTH" -D "$HEADERS" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/${path}" || true)"
  echo "PAGE /${path} -> HTTP ${code}"
  if [ "$code" != "200" ]; then
    cat "$HEADERS" >&2 || true
    fail "/${path} returned HTTP ${code}"
  fi
  grep -q 'dir="rtl"' "$BODY" || fail "/${path} is missing dir=rtl"
  if grep -q 'Fatal error' "$BODY"; then
    fail "/${path} contains a PHP fatal error"
  fi
done

curl --max-time 30 -sS -u "$AUTH" -o "$BODY" "${TUNNEL_URL}/login/"
grep -q 'id="psy-login-user"' "$BODY" || fail "login page is missing the login form"
curl --max-time 30 -sS -u "$AUTH" -o "$BODY" "${TUNNEL_URL}/register/"
grep -q 'id="psy-reg-user"' "$BODY" || fail "register page is missing the registration form"
curl --max-time 30 -sS -u "$AUTH" -o "$BODY" "${TUNNEL_URL}/assessments/"
grep -q 'نمونه' "$BODY" || fail "assessments page is missing the sample/non-clinical label"
curl --max-time 30 -sS -u "$AUTH" -o "$BODY" "${TUNNEL_URL}/store/"
grep -q 'پکیج هفت‌روزه خودشناسی' "$BODY" || fail "store page is missing the sample product"
echo "OK public pages, login/register forms, sample assessment labels and store render"

# 4. Unknown URLs return the Persian 404 page.
code="$(curl --max-time 30 -sS -u "$AUTH" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/this-page-does-not-exist-$$/" || true)"
[ "$code" = "404" ] || fail "unknown URL returned HTTP ${code}"
echo "OK unknown URLs return HTTP 404"

# 5. robots.txt disallows crawling and REST index responds.
code="$(curl --max-time 30 -sS -u "$AUTH" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/robots.txt" || true)"
[ "$code" = "200" ] || fail "robots.txt returned HTTP ${code}"
grep -q 'Disallow: /' "$BODY" || fail "robots.txt does not disallow crawling"
code="$(curl --max-time 30 -sS -u "$AUTH" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/wp-json/" || true)"
[ "$code" = "200" ] || fail "/wp-json/ returned HTTP ${code}"
grep -q '"name"' "$BODY" || fail "/wp-json/ did not return the REST index"
echo "OK robots.txt blocks crawling and the REST index responds"

# 6. Private upload directory is denied by Apache rules.
code="$(curl -L --max-time 30 -sS -u "$AUTH" -o /dev/null -w '%{http_code}' "${TUNNEL_URL}/wp-content/uploads/psy-private/" || true)"
[ "$code" = "403" ] || fail "private uploads directory returned HTTP ${code} instead of 403"
echo "OK private upload directory is denied with HTTP 403"

# 7. wp-admin requires a WordPress login.
code="$(curl --max-time 30 -sS -u "$AUTH" -D "$HEADERS" -o /dev/null -w '%{http_code}' "${TUNNEL_URL}/wp-admin/" || true)"
[ "$code" = "302" ] || fail "/wp-admin/ expected HTTP 302 for anonymous visitors, got ${code}"
grep -qi '^location:.*wp-login\.php' "$HEADERS" || fail "/wp-admin/ redirects somewhere unexpected"
echo "OK wp-admin redirects anonymous visitors to wp-login.php"

# 8. Administrator can log in through the public URL.
ADMIN_JAR=/tmp/psy-staging-admin-cookies.txt
rm -f "$ADMIN_JAR"
curl --max-time 30 -sS -u "$AUTH" -c "$ADMIN_JAR" -o "$BODY" "${TUNNEL_URL}/wp-login.php"
curl --max-time 30 -sS -u "$AUTH" -b "$ADMIN_JAR" -c "$ADMIN_JAR" -D "$HEADERS" -o /dev/null \
  --data-urlencode "log=${WP_ADMIN_USER}" \
  --data-urlencode "pwd=${ADMIN_PASS}" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=${TUNNEL_URL}/wp-admin/" \
  --data-urlencode "testcookie=1" \
  "${TUNNEL_URL}/wp-login.php"
grep -qi 'wordpress_logged_in' "$ADMIN_JAR" || fail "administrator login did not set the auth cookie"
code="$(curl --max-time 30 -sS -u "$AUTH" -b "$ADMIN_JAR" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/wp-admin/" || true)"
[ "$code" = "200" ] || fail "/wp-admin/ returned HTTP ${code} after administrator login"
grep -q 'id="wpwrap"' "$BODY" || fail "administrator dashboard did not render the WordPress admin shell"
echo "OK administrator login works over the public URL"

# 9. Temporary test user can log in through the Persian login page.
USER_JAR=/tmp/psy-staging-user-cookies.txt
rm -f "$USER_JAR"
curl --max-time 30 -sS -u "$AUTH" -c "$USER_JAR" -o "$BODY" "${TUNNEL_URL}/login/"
NONCE="$(grep -o 'name="_wpnonce" value="[^"]*"' "$BODY" | head -n 1 | sed 's/.*value="//;s/"$//')"
[ -n "$NONCE" ] || fail "login page did not include a nonce"
curl --max-time 30 -sS -u "$AUTH" -b "$USER_JAR" -c "$USER_JAR" -D "$HEADERS" -o /dev/null \
  --data-urlencode "action=psy_login" \
  --data-urlencode "redirect_to=${TUNNEL_URL}/dashboard/" \
  --data-urlencode "_wpnonce=${NONCE}" \
  --data-urlencode "user_login=${TEST_USER}" \
  --data-urlencode "user_password=${TEST_PASS}" \
  "${TUNNEL_URL}/wp-admin/admin-post.php"
grep -qi 'wordpress_logged_in' "$USER_JAR" || fail "test user login did not set the auth cookie"
code="$(curl --max-time 30 -sS -u "$AUTH" -b "$USER_JAR" -o "$BODY" -w '%{http_code}' "${TUNNEL_URL}/dashboard/" || true)"
[ "$code" = "200" ] || fail "/dashboard/ returned HTTP ${code} after test user login"
if grep -q 'id="psy-login-user"' "$BODY"; then
  fail "test user was redirected back to the login form"
fi
echo "OK temporary test user login works over the public URL"

echo "STAGING VERIFICATION PASSED"
