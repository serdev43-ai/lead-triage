#!/usr/bin/env bash
# End-to-end check against a running stack.
set -euo pipefail
BASE="${BASE_URL:-http://localhost:${APP_PORT:-8088}}"
curl -fsS "$BASE/up" > /dev/null
echo "OK: application is up"
