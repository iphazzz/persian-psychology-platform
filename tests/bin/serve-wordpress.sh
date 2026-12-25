#!/usr/bin/env bash
# Supervise PHP's built-in web server for the automated test environment.
#
# Usage: tests/bin/serve-wordpress.sh [docroot] [port] [router]
#
# Runs a single-process PHP built-in server (multi-worker mode can die under
# concurrent browser traffic), ignores SIGPIPE so aborted browser requests do
# not terminate the server, and restarts it automatically if it ever exits.
set -u

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DOCROOT="${1:-${WP_DIR:-/tmp/wordpress}}"
PORT="${2:-8080}"
ROUTER="${3:-$SCRIPT_DIR/router.php}"
LOG="${PSY_SERVER_LOG:-/tmp/php-server.log}"

trap '' PIPE

while true; do
  php -S "127.0.0.1:${PORT}" -t "$DOCROOT" "$ROUTER" >> "$LOG" 2>&1
  code=$?
  printf '[supervisor %s] php server exited with code %s; restarting\n' "$(date -u +%H:%M:%S)" "$code" >> "$LOG"
  sleep 0.3
done
