import type { Lead, LeadType, Source, Urgency } from '../types'
import { seed } from './seed'

/** What the database keeps besides the fields of the panel. */
export interface StoredLead extends Lead {
  external_id: string
  chat_id: string | null
  /** The visitor's lead waits for the "queue" until this moment. */
  process_at?: number
}

const KEY = 'lead-triage-demo'
const LIFETIME = 24 * 3600 * 1000

interface Saved {
  at: number
  leads: StoredLead[]
}

let memory: Saved | undefined

/** Read on every request, so two open tabs show the same leads. Old demo data is replaced: its dates are counted from today. */
export function read(now = Date.now()): StoredLead[] {
  try {
    memory = (JSON.parse(localStorage.getItem(KEY) ?? 'null') as Saved | null) ?? undefined
  } catch {
    // Private mode or damaged data: the copy in memory is enough.
  }
  if (!memory || now - memory.at > LIFETIME) write(seed(now), now)
  return memory!.leads
}

export function write(leads: StoredLead[], at = memory?.at ?? Date.now()): void {
  memory = { at, leads }
  try {
    localStorage.setItem(KEY, JSON.stringify(memory))
  } catch {
    // The same as above.
  }
}

export function reset(): void {
  memory = undefined
  try {
    localStorage.removeItem(KEY)
  } catch {
    // The same as above.
  }
}

export function event(lead: StoredLead, name: string, at: number, actor = 'system'): void {
  lead.events.push({ id: lead.id * 100 + lead.events.length, name, actor, created_at: new Date(at).toISOString() })
}

export function create(id: number, source: Source, body: string, at: number, more: Partial<StoredLead>): StoredLead {
  const lead: StoredLead = {
    id, source, body, status: 'received', type: null as LeadType | null, urgency: null as Urgency | null, language: null,
    sender_name: null, sender_email: null, summary: null, taken_by: null, received_at: new Date(at).toISOString(), taken_at: null,
    snoozed_until: null, subject: null, is_automated: false, contacts: null, classified_by: null, classification_attempts: 0,
    review_reason: null, events: [], messages: [], external_id: `demo-${id}`, chat_id: null, ...more,
  }
  event(lead, 'received', at)
  return lead
}
