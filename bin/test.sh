#!/usr/bin/env bash
# Runs every automated test against a FRESH synthetic database (development only).
# Usage: bin/test.sh            (expects .env pointing at a dev database)
set -euo pipefail
cd "$(dirname "$0")/.."
PORT="${TEST_PORT:-8765}"
BASE="http://127.0.0.1:${PORT}"

echo "== PHP unit tests";        php tests/unit/run.php
echo "== JS unit tests";         node --test tests/unit/honors.test.mjs

echo "== Resetting dev database with synthetic data"
php bin/migrate.php --fresh >/dev/null
php bin/seed.php >/dev/null
rm -f storage/logs/app.log

PHP_CLI_SERVER_WORKERS=4 php -S "127.0.0.1:${PORT}" -t public public/index.php >/tmp/dtech-test-server.log 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
sleep 1

echo "== Integration / acceptance tests"; php tests/integration/run.php "$BASE"

if command -v python3 >/dev/null && python3 -c "import playwright" 2>/dev/null; then
  echo "== Browser tests (reseeding)"
  php bin/migrate.php --fresh >/dev/null && php bin/seed.php >/dev/null
  python3 tests/e2e/ui_check.py "$BASE" tests/e2e/screenshots
else
  echo "== Browser tests skipped (pip install playwright && python3 -m playwright install chromium)"
fi
