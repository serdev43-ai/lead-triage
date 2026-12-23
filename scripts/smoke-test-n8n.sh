#!/usr/bin/env bash
# End-to-end check of the n8n version (docker compose --profile n8n up).
set -euo pipefail

URL="${N8N_URL:-http://localhost:${N8N_PORT:-5678}}/webhook/lead"
RUN="n8n-$(date +%s)-$RANDOM"
sql() { docker compose exec -T db psql -U lead_triage -Atc "$1"; }
send() { # id message
  curl -fsS --max-time 15 -o /dev/null -X POST "$URL" -H 'Content-Type: application/json' \
    --data "{\"id\":\"$RUN-$1\",\"name\":\"$RUN\",\"email\":\"smoke@example.test\",\"message\":\"$2\"}"
}

# The first start takes a while: the webhook appears after the workflow is activated.
for _ in $(seq 90); do send urgent "Терміново! Не працює оплата" 2> /dev/null && break; sleep 1; done
send urgent "Терміново! Не працює оплата" # a duplicate must be ignored
send spam "Buy 1000 backlinks"

docker compose exec -T mail php -r '
$s = fsockopen("greenmail", 3025); fgets($s);
$mail = "Message-ID: <'"$RUN"'@example.test>\r\nFrom: '"$RUN"' <smoke@example.test>\r\nTo: n8n@example.test\r\n"
    ."Subject: Angebot\r\nContent-Type: text/plain; charset=utf-8\r\n\r\nWir möchten eine Webseite\r\n.";
foreach (["HELO x", "MAIL FROM:<smoke@example.test>", "RCPT TO:<n8n@example.test>", "DATA", $mail] as $line) {
    fwrite($s, "$line\r\n"); fgets($s);
}'

WANT="email:de:normal:open web:en:low:spam web:uk:high:open"
for _ in $(seq 30); do
  GOT="$(sql "select string_agg(row, ' ' order by row) from (select concat_ws(':', source, language, urgency, status) as row from n8n_leads where sender_name = '$RUN') t")"
  [ "$GOT" = "$WANT" ] && break
  sleep 1
done
[ "$GOT" = "$WANT" ] || { echo "FAIL: expected '$WANT', got '$GOT'" >&2; exit 1; }
echo "OK: n8n classified the website, spam and email leads, the duplicate was ignored"
