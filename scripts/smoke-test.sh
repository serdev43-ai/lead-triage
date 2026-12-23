#!/usr/bin/env bash
# End-to-end check against a running demo stack: one lead per channel must reach the panel.
set -euo pipefail

BASE="${BASE_URL:-http://localhost:${APP_PORT:-8088}}"
EMAIL="${ADMIN_EMAIL:-manager@example.test}"
PASSWORD="${ADMIN_PASSWORD:-demo-password}"
JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT
RUN="smoke-$(date +%s)-$RANDOM"

call() { # method path [json]
  local token
  token="$(awk '$6 == "XSRF-TOKEN" { print $7 }' "$JAR" | sed 's/%3D/=/g')"
  curl -sS --fail-with-body --max-time 15 -b "$JAR" -c "$JAR" -X "$1" "$BASE$2" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' -H "X-XSRF-TOKEN: $token" \
    ${3:+--data "$3"}
}

curl -fsS --max-time 15 "$BASE/up" > /dev/null
echo "OK: application is up"

call GET /api/panel/me > /dev/null 2>&1 || true # sets the CSRF cookie
call POST /api/panel/login "{\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}" > /dev/null
echo "OK: login"

ID="$(python3 -c 'import uuid; print(uuid.uuid4())')"
call POST /api/leads "{\"id\":\"$ID\",\"name\":\"$RUN\",\"email\":\"smoke@example.test\",\"message\":\"Urgent: the shop is down\"}" > /dev/null
call POST /api/panel/demo/telegram "{\"name\":\"$RUN\",\"message\":\"Потрібен новий сайт\"}" > /dev/null
call POST /api/panel/demo/email "{\"name\":\"$RUN\",\"message\":\"Guten Tag, wir möchten eine Webseite\"}" > /dev/null

for _ in $(seq 45); do
  READY="$(call GET "/api/panel/leads?q=$RUN&status=open" | python3 -c '
import json, sys
row = "{source}:{language}:{urgency}"
print(" ".join(sorted(row.format(**lead) for lead in json.load(sys.stdin)["data"])))')"
  [ "$READY" = "email:de:normal telegram:uk:normal web:en:high" ] && break
  sleep 1
done

if [ "$READY" != "email:de:normal telegram:uk:normal web:en:high" ]; then
  echo "FAIL: expected three processed leads, got: ${READY:-none}" >&2
  exit 1
fi
echo "OK: leads from the website, Telegram and email are classified"
