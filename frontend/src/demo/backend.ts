import { LEAD_COLUMNS, type Lead, type LeadPage, type LeadType, type Source, type Stats, type Status, type Urgency, type User } from '../types'
import { classify, cut } from './rules'
import { create, event, read, write, type StoredLead } from './store'
import { ALERTS, REPLIES } from './texts'

/** The server of the demo: the same rules as in backend/app, but in the browser and without a real queue, mail and Telegram. */
const ZONE = 'Europe/Kyiv'
const COMPANY = 'Northwind Studio'
const MANAGER: User = { name: 'Manager', demo_mode: true }
const PAGE = 20
const MINUTE = 60_000
const SNOOZE = 60 * MINUTE
const MAX_REPLIES_PER_HOUR = 5
const QUEUE_DELAY = 1500
/** The real mailbox is checked every 10 seconds. */
const MAIL_DELAY = 6000
const WAITING: Status[] = ['open', 'snoozed', 'needs_review']

export interface Answer {
  status: number
  data: unknown
}

const ok = (data: unknown, status = 200): Answer => ({ status, data })
const refuse = (status: number, message: string): Answer => ({ status, data: { message } })

const fill = (text: string, values: Record<string, string | number>) => text.replace(/:(\w+)/g, (all, name: string) => String(values[name] ?? all))

// --- LeadRouter ---

function acknowledge(leads: StoredLead[], lead: StoredLead, now: number) {
  const recipient = lead.chat_id ?? lead.sender_email
  if (!recipient || lead.messages.some((message) => message.purpose === 'acknowledgement')) return
  const recent = leads.filter((other) =>
    now - Date.parse(other.received_at) < 60 * MINUTE &&
    other.messages.some((message) => message.purpose === 'acknowledgement' && message.recipient === recipient)).length
  const text = REPLIES[lead.language ?? 'en'] ?? REPLIES.en!
  lead.messages.push({
    id: lead.id * 100 + lead.messages.length, purpose: 'acknowledgement', channel: lead.chat_id ? 'telegram' : 'email', recipient,
    body: [text.greeting, fill(text.received, { id: lead.id }), lead.urgency === 'high' ? text.urgent : text.normal, `${text.signature}\n${COMPANY}`].join('\n\n'),
    ...(recent >= MAX_REPLIES_PER_HOUR
      ? { status: 'skipped' as const, error: 'Too many replies to this recipient within an hour' }
      : { status: 'demo' as const, error: null }),
  })
}

function alertManager(lead: StoredLead) {
  const contacts = [lead.contacts?.email, lead.contacts?.phone].filter(Boolean).join(', ')
  lead.messages.push({
    id: lead.id * 100 + lead.messages.length, purpose: 'manager_alert', channel: 'telegram', recipient: null, status: 'demo', error: null,
    body: [
      fill(lead.urgency === 'high' ? ALERTS.urgent : ALERTS.postponed, { id: lead.id }),
      fill(ALERTS.from, { sender: lead.sender_name ?? lead.sender_email ?? 'unknown', source: lead.source }),
      ...(contacts ? [fill(ALERTS.contacts, { contacts })] : []),
      '', lead.summary ?? cut(lead.body, 300),
    ].join('\n'),
  })
}

function route(leads: StoredLead[], lead: StoredLead, now: number, first = true) {
  if (lead.status !== 'open') return
  acknowledge(leads, lead, now)
  const alerted = first && lead.messages.some((message) => message.purpose === 'manager_alert')
  if (!alerted && (lead.urgency === 'high' || !first)) alertManager(lead)
}

// --- the queue and the scheduler ---

/** Everything that would have happened in the background since the last request. */
function tick(leads: StoredLead[], now: number): boolean {
  let changed = false
  for (const lead of leads) {
    if (lead.status === 'received' && (lead.process_at ?? 0) <= now) {
      const result = classify(lead)
      Object.assign(lead, result, { status: result.type === 'spam' ? 'spam' : 'open', classified_by: 'mock', classification_attempts: 1 })
      event(lead, 'classified', now)
      route(leads, lead, now)
      changed = true
    }
    if (lead.status === 'snoozed' && lead.snoozed_until && Date.parse(lead.snoozed_until) <= now) {
      Object.assign(lead, { status: 'open', snoozed_until: null })
      event(lead, 'woken', now)
      route(leads, lead, now, false)
      changed = true
    }
  }
  return changed
}

const line = (value: unknown) => String(value ?? '').replace(/\s+/gu, ' ').trim() || null

function receive(leads: StoredLead[], source: Source, body: Record<string, unknown>, now: number): Answer {
  const text = String(body.message ?? '').trim()
  if (text.length < 5 || !line(body.name)) return { status: 422, data: { message: 'The message is too short.', errors: {} } }
  // The honeypot: a bot gets the same answer as a person.
  if (body.website) return ok({ status: 'accepted' }, 202)
  const key = typeof body.id === 'string' ? body.id : crypto.randomUUID()
  if (!leads.some((lead) => lead.external_id === key)) {
    const id = Math.max(0, ...leads.map((lead) => lead.id)) + 1
    const random = (from: number, size: number) => from + Math.floor(Math.random() * size)
    leads.push(create(id, source, text, now, {
      external_id: key,
      sender_name: line(body.name),
      sender_email: source === 'telegram' ? null : source === 'email' ? `client${random(1000, 9000)}@example.test` : line(body.email),
      chat_id: source === 'telegram' ? String(random(100000, 900000)) : null,
      subject: source === 'email' ? cut(text, 50) : line(body.subject),
      process_at: now + (source === 'email' ? MAIL_DELAY : QUEUE_DELAY),
    }))
  }
  return ok({ status: 'accepted' }, 202)
}

// --- the panel ---

function list(leads: StoredLead[], query: URLSearchParams): LeadPage {
  const text = query.get('q')?.toLowerCase()
  const found = leads.filter((lead) => {
    for (const field of ['status', 'type', 'urgency', 'source'] as const) if (query.get(field) && lead[field] !== query.get(field)) return false
    // Spam is hidden until somebody asks for it.
    if (!query.get('status') && query.get('type') !== 'spam' && lead.status === 'spam') return false
    return !text || [lead.sender_name, lead.sender_email, lead.subject, lead.body, lead.summary].some((value) => value?.toLowerCase().includes(text))
  }).sort((a, b) => Date.parse(b.received_at) - Date.parse(a.received_at) || b.id - a.id)
  const start = (Math.max(1, Number(query.get('page')) || 1) - 1) * PAGE
  return {
    data: found.slice(start, start + PAGE).map((lead) => ({
      ...(Object.fromEntries(LEAD_COLUMNS.map((name) => [name, lead[name]])) as unknown as Lead),
      summary: lead.summary ?? cut(lead.body, 160),
    })),
    total: found.length,
    pages: Math.max(1, Math.ceil(found.length / PAGE)),
  }
}

const dayOf = (time: number | string) => new Date(time).toLocaleDateString('en-CA', { timeZone: ZONE })

/** Average time from arrival to "Take", in minutes. */
function reaction(leads: StoredLead[]): number | null {
  const minutes = leads.filter((lead) => lead.taken_at).map((lead) => (Date.parse(lead.taken_at!) - Date.parse(lead.received_at)) / MINUTE)
  return minutes.length ? Math.round((minutes.reduce((sum, value) => sum + value, 0) / minutes.length) * 10) / 10 : null
}

/** The last seven calendar days in the manager's time zone, today included. */
function stats(leads: StoredLead[], now: number): Stats {
  const today = Date.parse(`${dayOf(now)}T12:00:00Z`)
  const day = (ago: number) => new Date(today - ago * 24 * 60 * MINUTE).toISOString().slice(0, 10)
  const between = (from: string, to: string) => leads.filter((lead) => dayOf(lead.received_at) >= from && dayOf(lead.received_at) <= to)
  const week = between(day(6), day(0))
  const previous = between(day(13), day(7))
  const count = <T extends string>(values: (T | null)[]) => {
    const result: Partial<Record<T, number>> = {}
    for (const value of values) if (value) result[value] = (result[value] ?? 0) + 1
    return result
  }
  return {
    total: week.length,
    previous_total: previous.length,
    spam: week.filter((lead) => lead.status === 'spam').length,
    reaction_minutes: reaction(week),
    previous_reaction_minutes: reaction(previous),
    waiting: leads.filter((lead) => lead.status === 'open' || lead.status === 'needs_review').length,
    by_type: count(week.map((lead) => lead.type)),
    by_source: count(week.map((lead) => lead.source)),
    per_day: Array.from({ length: 7 }, (_, i) => {
      const date = day(6 - i)
      const own = week.filter((lead) => dayOf(lead.received_at) === date)
      const spam = own.filter((lead) => lead.status === 'spam').length
      return { date, leads: own.length - spam, spam }
    }),
  }
}

/** LeadWorkflow: false when somebody was faster or the lead is already finished. */
function change(leads: StoredLead[], lead: StoredLead, action: string, body: Record<string, unknown>, now: number): boolean {
  const from = action === 'close' ? ['taken'] : action === 'classify' ? [...WAITING, 'spam'] : WAITING
  if (!from.includes(lead.status)) return false
  const at = new Date(now).toISOString()
  switch (action) {
    case 'take':
      Object.assign(lead, { status: 'taken', taken_by: MANAGER.name, taken_at: at, snoozed_until: null })
      break
    case 'snooze':
      Object.assign(lead, { status: 'snoozed', snoozed_until: new Date(now + SNOOZE).toISOString() })
      break
    case 'close':
      lead.status = 'closed'
      break
    case 'classify': {
      const type = body.type as LeadType
      Object.assign(lead, { type, urgency: body.urgency as Urgency, status: type === 'spam' ? 'spam' : 'open', snoozed_until: null, review_reason: null })
    }
  }
  event(lead, { take: 'taken', snooze: 'snoozed', close: 'closed', classify: 'reclassified' }[action]!, now, MANAGER.name)
  // A lead rescued from spam still has to get its confirmation.
  if (action === 'classify') route(leads, lead, now)
  return true
}

export function handle(method: string, address: string, body: Record<string, unknown> = {}, now = Date.now()): Answer {
  const { pathname: path, searchParams: query } = new URL(address, 'http://demo')
  const leads = read(now)
  if (tick(leads, now)) write(leads)

  if (path === '/panel/me' || path === '/panel/login') return ok(MANAGER)
  if (path === '/panel/logout') return ok({})
  if (path === '/panel/stats') return ok(stats(leads, now))
  if (path === '/panel/leads') return ok(list(leads, query))

  const source = ({ '/leads': 'web', '/panel/demo/telegram': 'telegram', '/panel/demo/email': 'email' } as Record<string, Source>)[path]
  if (source && method === 'POST') {
    const answer = receive(leads, source, body, now)
    write(leads)
    return answer
  }

  const [, id, action] = /^\/panel\/leads\/(\d+)(?:\/(take|snooze|close|classify))?$/.exec(path) ?? []
  const lead = leads.find((item) => item.id === Number(id))
  if (!lead) return refuse(404, 'Not found')
  if (action) {
    if (!change(leads, lead, action, body, now)) return refuse(409, 'The lead has already been changed by someone else.')
    write(leads)
  }
  return ok(structuredClone(lead))
}
