export const STATUSES = ['received', 'needs_review', 'open', 'taken', 'snoozed', 'closed', 'spam'] as const
export const TYPES = ['sales', 'support', 'partnership', 'spam'] as const
export const URGENCIES = ['high', 'normal', 'low'] as const
export const SOURCES = ['telegram', 'email', 'web'] as const

export type Status = (typeof STATUSES)[number]
export type LeadType = (typeof TYPES)[number]
export type Urgency = (typeof URGENCIES)[number]
export type Source = (typeof SOURCES)[number]

export const LEAD_COLUMNS = [
  'id', 'source', 'status', 'type', 'urgency', 'language', 'sender_name', 'sender_email', 'taken_by', 'received_at', 'taken_at', 'snoozed_until',
] as const

export interface LeadRow {
  id: number
  source: Source
  status: Status
  type: LeadType | null
  urgency: Urgency | null
  language: string | null
  sender_name: string | null
  sender_email: string | null
  summary: string | null
  taken_by: string | null
  received_at: string
  taken_at: string | null
  snoozed_until: string | null
}

export interface Lead extends LeadRow {
  subject: string | null
  body: string
  is_automated: boolean
  contacts: Record<'name' | 'email' | 'phone' | 'company', string | null> | null
  classified_by: string | null
  classification_attempts: number
  review_reason: string | null
  events: { id: number; name: string; actor: string; created_at: string }[]
  messages: {
    id: number
    purpose: 'acknowledgement' | 'manager_alert'
    channel: 'telegram' | 'email'
    recipient: string | null
    body: string
    status: 'pending' | 'sent' | 'demo' | 'skipped' | 'failed'
    error: string | null
  }[]
}

export interface LeadPage {
  data: LeadRow[]
  total: number
  pages: number
}

export interface Stats {
  total: number
  previous_total: number
  spam: number
  reaction_minutes: number | null
  previous_reaction_minutes: number | null
  waiting: number
  by_type: Partial<Record<LeadType, number>>
  by_source: Partial<Record<Source, number>>
  per_day: { date: string; leads: number; spam: number }[]
}

export interface User {
  name: string
  demo_mode: boolean
}
