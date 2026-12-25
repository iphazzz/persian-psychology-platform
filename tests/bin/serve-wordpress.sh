#!/usr/bin/env bash
# Supervise PHP's built-in web server for the automated test environment.
#
# Usage: tests/bin/serve-wordpress.sh [docroot] [port] [router]
#
# Runs PHP's built-in server with several workers under a small supervisor.
# SIGPIPE is ignored so aborted browser requests do not kill workers, and the
# server is restarted automatically if it ever exits.
set -u

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DOCROOT="${1:-${WP_DIR:-/tmp/wordpress}}"
PORT="${2:-8080}"
ROUTER="${3:-$SCRIPT_DIR/router.php}"
LOG="${PSY_SERVER_LOG:-/tmp/php-server.log}"

# A few workers keep concurrent browser asset requests fast; the supervisor
# below replaces the server if it ever stops.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"

trap '' PIPE

while true; do
  php -S "127.0.0.1:${PORT}" -t "$DOCROOT" "$ROUTER" >> "$LOG" 2>&1
  code=$?
  printf '[supervisor %s] php server exited with code %s; restarting\n' "$(date -u +%H:%M:%S)" "$code" >> "$LOG"
  sleep 0.3
done
