# Lead Triage

[![CI](https://github.com/serdev43-ai/lead-triage/actions/workflows/ci.yml/badge.svg)](https://github.com/serdev43-ai/lead-triage/actions/workflows/ci.yml)

[Українською](README.uk.md)

Requests from a website form, email and Telegram land in one list. An LLM sorts them, the client gets a reply in their own language within seconds, and a manager is alerted only when something is urgent.

**[Live demo](https://serdev43-ai.github.io/lead-triage/)**: in your browser, no installation. The same screens and rules on invented leads; the free rules sort them, not Claude, and nothing is sent.

![Lead list with an open lead](docs/screenshots/leads.jpg)

## The problem

A small company receives requests in three places. Somebody has to open each one, work out what it is about, throw away spam, copy contacts into a table, answer "we got it" and pass urgent ones on. Urgent requests wait in the same pile as newsletters.

| | Before | After |
|---|---|---|
| Sorting, copying contacts, confirming | about 4 min per request, by hand | 0 min, automatic |
| First answer to the client | when somebody opens the mailbox | seconds after arrival (email: up to 10 s more) |
| Urgent request | found by chance | alert with "Take" and "Postpone" buttons |
| Spam | read by a person | hidden, can be restored |

**This is an estimate, not a measurement.** With 30 requests a week: 30 × 4 min = 2 hours a week. Replace both numbers with your own. The panel measures the real reaction time from the first day.

## Run it

Only Docker is needed. No keys, no accounts, no cost.

```bash
docker compose up
```

Open <http://localhost:8088> and log in with `manager@example.test` / `demo-password`. On the **Try it** page you can send a request through any of the three channels and watch it arrive.

By default a rule-based mock replaces the LLM, a local test server replaces the mailbox, and Telegram messages are written to a journal instead of being sent. The public form is at <http://localhost:8088/contact>.

![Statistics for the last seven days](docs/screenshots/stats.jpg)

## How it works

```mermaid
flowchart LR
  TG[Telegram bot] --> IN[Intake: store and deduplicate]
  EM[Email, IMAP] --> IN
  WEB[Website form] --> IN
  IN --> DB[(PostgreSQL)]
  IN --> Q[Redis queue]
  Q --> AI[LLM + JSON schema]
  AI -->|invalid answer, up to 3 attempts| AI
  AI -->|spam| SP[Hidden]
  AI -->|still invalid or API down| MR[Manual review]
  AI -->|valid| R[Rules in code]
  R --> ACK[Reply in the client's language]
  R -->|urgent| MG[Telegram alert: Take / Postpone]
  MR --> MG
  DB --> UI[Vue panel]
```

Decisions worth knowing about:

- **Store first, think later.** A lead is saved before the LLM sees it. If the API is down, the job is retried and then passed to a person. Nothing is lost.
- **The model fills in fields, the code acts.** The answer must pass a JSON schema and extra rules. An extracted email or phone number that is not in the message is rejected as invented, and the model gets the reason and another attempt.
- **Prompt injection has little to gain.** The client's text is passed as data, the model has no tools, and the reply is a fixed template. The worst outcome is a wrong label, which a manager corrects in the panel.
- **No reply loops.** Newsletters, bounces and auto-replies are never answered, our replies are marked `Auto-Submitted`, and one address gets at most five confirmations an hour.
- **Two managers, one lead.** "Take" locks the row, so the second click gets "already taken" both in the panel and in Telegram.

| Part | Where |
|---|---|
| Intake from all channels | [`backend/app/Intake`](backend/app/Intake) |
| LLM, validation, mock | [`backend/app/Llm`](backend/app/Llm) |
| Status changes, routing, sending | [`backend/app/Services`](backend/app/Services) |
| Panel | [`frontend/src`](frontend/src) |
| n8n version | [`n8n`](n8n) |

Stack: Laravel 13, PHP 8.4, Vue 3 + TypeScript, PostgreSQL 17, Redis 8, Docker Compose.

## Connect real services

Copy `.env.example` to `.env`, fill in what you need and run `docker compose up -d` again. Each part can be switched separately.

- **Claude:** `LLM_DRIVER=claude` and `ANTHROPIC_API_KEY`. The default model is `claude-haiku-5-5`, a cheap and fast model made for classification and extraction. Set another model in `ANTHROPIC_MODEL` if you need one.
- **Telegram:** create a bot with @BotFather, set `TELEGRAM_BOT_TOKEN` and `TELEGRAM_MANAGER_CHAT_ID`. Everyone in the manager chat can press the buttons. `MANAGER_LOCALE` switches alerts between `en`, `uk` and `ru`. For a public server set `TELEGRAM_MODE=webhook` and `TELEGRAM_WEBHOOK_SECRET`, then run `docker compose exec app php artisan telegram:webhook`.
- **Email:** set the `IMAP_*`, `SMTP_*` and `MAIL_FROM_ADDRESS` variables. Real SMTP servers must support TLS.
- **Before going public:** change `ADMIN_PASSWORD` and `DB_PASSWORD` before the first start, set `DEMO_MODE=false`, and put the panel behind HTTPS with `SESSION_SECURE_COOKIE=true`.

## The same process in n8n

```bash
docker compose --profile n8n up
```

The workflow is imported and published automatically. The first start can take two or three minutes. The editor is at <http://localhost:5678> (n8n asks you to create a local owner account), the form endpoint is `POST /webhook/lead`. It uses its own table and its own test mailbox, `n8n@example.test`. The Telegram trigger is switched off until you add a separate bot and a public HTTPS address.

| | n8n | Own code |
|---|---|---|
| Size here | 32 nodes, 7 of them with JavaScript | about 1,900 lines of PHP plus the panel |
| Changing a step | drag, connect, publish | edit, test, deploy |
| Seeing what happened | every run is visible on the canvas | event history in the lead card, logs |
| Automated tests | none for single nodes, only end to end | 45 backend and 14 frontend tests on every push |
| Failure in the middle | a run stops, and somebody has to restart it | the queue retries, stuck leads are picked up again |
| Limits met here | the email node cannot set `Auto-Submitted` | everything has to be written |
| Panel for managers | has to be added separately | included |
| Review of changes | a large JSON diff | an ordinary pull request |

**When to choose which.** n8n is right for a first version, for one or two sources, and when the person who changes the process is not a developer. Own code pays off when a lost request costs money, when rules have to be tested, and when managers need their own interface. A practical path is to prove the process in n8n and move it to code once it settles.

## Development

```bash
cd backend && composer install && php artisan test
```

```bash
cd frontend && npm ci && npm test
```

```bash
./scripts/smoke-test.sh
```

Node 24 or newer is required for the frontend tests. The smoke test needs a running demo stack and sends one lead through every channel. GitHub Actions runs linters and tests on every push, then starts the whole stack from scratch and runs the smoke test.

## Known limits

- The mock knows a few dozen keywords in five languages. It is there to show the process, not the quality of an LLM.
- Classification quality has not been measured on real requests yet.
- The Telegram branch of the n8n version has not been run against a real bot.
- Attachments are not read. A Telegram message without text gets a request to describe the task.
- If the worker is killed right after a message is sent, that message can be sent twice.
