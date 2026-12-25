#!/usr/bin/env bash
# Build installable ZIP archives for the theme and the three platform plugins.
# Usage: bash bin/build-zips.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

if ! command -v zip >/dev/null 2>&1; then
  echo "zip is required. Install zip or run: php bin/package.php" >&2
  exit 1
fi

mkdir -p "$DIST"
rm -f "$DIST/psychology-platform.zip" "$DIST/psychology-assessments.zip" "$DIST/psychology-reports.zip" "$DIST/psychology-couples.zip" "$DIST/SHA256SUMS.txt"

build_zip() {
  local source_dir="$1"
  local slug="$2"
  local target="$STAGE/$slug"
  mkdir -p "$target"
  cp -R "$source_dir/." "$target/"
  find "$target" -name '.DS_Store' -delete
  (cd "$STAGE" && zip -rq "$DIST/$slug.zip" "$slug" -x '*.DS_Store' '*/.*.swp')
  echo "Built dist/$slug.zip"
}

build_zip "$ROOT/theme/psychology-platform" "psychology-platform"
build_zip "$ROOT/plugins/psychology-assessments" "psychology-assessments"
build_zip "$ROOT/plugins/psychology-reports" "psychology-reports"
build_zip "$ROOT/plugins/psychology-couples" "psychology-couples"

(
  cd "$DIST"
  sha256sum psychology-platform.zip psychology-assessments.zip psychology-reports.zip psychology-couples.zip > SHA256SUMS.txt
)
echo "Checksums written to dist/SHA256SUMS.txt"
