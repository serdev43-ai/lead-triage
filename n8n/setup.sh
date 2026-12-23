#!/bin/sh
# Imports credentials and the workflow, then publishes it. Safe to run on every start.
set -eu

# n8n creates its encryption key only when the server starts, and credentials cannot be
# imported without it. So a new installation starts the server once and stops it again.
MARKER=/home/node/.n8n/.lead-triage-ready
if [ ! -f "$MARKER" ]; then
    n8n start > /tmp/first-start.log 2>&1 &
    PID=$!
    TRIES=0
    until wget -qO- http://127.0.0.1:5678/healthz/readiness > /dev/null 2>&1; do
        TRIES=$((TRIES + 1))
        if [ "$TRIES" -gt 90 ] || ! kill -0 "$PID" 2> /dev/null; then
            tail -30 /tmp/first-start.log
            exit 1
        fi
        sleep 1
    done
    kill "$PID"
    wait "$PID" || true
    touch "$MARKER"
fi

node -e '
const env = process.env
const mail = { user: env.N8N_MAIL_USERNAME, password: env.N8N_MAIL_PASSWORD }
process.stdout.write(JSON.stringify([
  { id: "leadpostgres0001", name: "Lead database", type: "postgres", data: {
      host: "db", port: 5432, database: "lead_triage", user: "lead_triage", password: env.DB_PASSWORD, ssl: "disable" } },
  { id: "leadimap00000001", name: "Leads mailbox (IMAP)", type: "imap", data: {
      ...mail, host: "greenmail", port: 3143, secure: false, allowUnauthorizedCerts: false } },
  { id: "leadsmtp00000001", name: "Leads mailbox (SMTP)", type: "smtp", data: {
      ...mail, host: "greenmail", port: 3025, secure: false, disableStartTls: true } },
  { id: "leadclaude000001", name: "Claude API key", type: "httpHeaderAuth", data: {
      name: "x-api-key", value: env.ANTHROPIC_API_KEY || "not-set" } },
  { id: "leadtelegram0001", name: "Telegram bot", type: "telegramApi", data: {
      accessToken: env.N8N_TELEGRAM_BOT_TOKEN || "not-set", baseUrl: "https://api.telegram.org" } },
]))' > /tmp/credentials.json

n8n import:credentials --input=/tmp/credentials.json
rm -f /tmp/credentials.json
n8n import:workflow --input=/n8n/lead-triage.workflow.json
n8n publish:workflow --id=leadtriage000001
