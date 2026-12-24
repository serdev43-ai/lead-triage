import { beforeEach, expect, test } from 'vitest'
import type { Lead, LeadPage, Stats } from '../types'
import { handle } from './backend'
import { classify } from './rules'
import { reset } from './store'

const NOW = Date.parse('2026-12-24T10:00:00Z')
beforeEach(reset)

// The same examples as in backend/tests/Unit/MockClassifierTest.php.
test.each([
  ['Терміново потрібен лендінг, телефон +380 50 111 22 33', 'sales', 'high', 'uk'],
  ['После обновления сайт не работает', 'support', 'normal', 'ru'],
  ['We would like to partner with your studio', 'partnership', 'normal', 'en'],
  ['Buy 1000 backlinks today!', 'spam', 'low', 'en'],
  ['Wir möchten eine neue Webseite', 'sales', 'normal', 'de'],
  ['Strona nie działa, pilne! mail: jan@example.com', 'support', 'high', 'pl'],
])('sorts "%s" like the server', (body, type, urgency, language) => {
  expect(classify({ body, subject: null, sender_name: 'Test', sender_email: null })).toMatchObject({ type, urgency, language })
})

const leads = (query = '', now = NOW) => handle('GET', `/panel/leads?${query}`, {}, now).data as LeadPage
const send = (message: string, now = NOW) => handle('POST', '/panel/demo/telegram', { name: 'Ann', message }, now)

test('a new lead goes through the queue, gets a reply and an alert', () => {
  leads()
  expect(send('Our site is down, call +380 50 111 22 33').status).toBe(202)
  expect(leads().data[0]).toMatchObject({ status: 'received', type: null })

  const row = leads('', NOW + 5000).data[0]!
  expect(row).toMatchObject({ status: 'open', type: 'support', urgency: 'high' })
  const lead = handle('GET', `/panel/leads/${row.id}`, {}, NOW + 5000).data as Lead
  expect(lead.messages.map((message) => [message.purpose, message.status])).toEqual([['acknowledgement', 'demo'], ['manager_alert', 'demo']])
  expect(lead.messages[1]!.body).toContain('+380 50 111 22 33')
})

test('a lead is taken once, then closed', () => {
  const id = leads('status=open').data[0]!.id
  expect(handle('POST', `/panel/leads/${id}/take`, {}, NOW).data).toMatchObject({ status: 'taken', taken_by: 'Manager' })
  expect(handle('POST', `/panel/leads/${id}/take`, {}, NOW).status).toBe(409)
  expect(handle('POST', `/panel/leads/${id}/close`, {}, NOW).data).toMatchObject({ status: 'closed' })
})

test('a postponed lead comes back with an alert', () => {
  const id = leads('status=open').data[0]!.id
  handle('POST', `/panel/leads/${id}/snooze`, {}, NOW)
  const lead = handle('GET', `/panel/leads/${id}`, {}, NOW + 61 * 60_000).data as Lead
  expect(lead.status).toBe('open')
  expect(lead.messages.at(-1)!.body).toContain('lead #')
})

test('a lead rescued from spam gets its confirmation', () => {
  const id = leads('status=spam').data[0]!.id
  const lead = handle('POST', `/panel/leads/${id}/classify`, { type: 'sales', urgency: 'normal' }, NOW).data as Lead
  expect(lead).toMatchObject({ status: 'open', type: 'sales' })
  expect(lead.messages).toHaveLength(1)
})

test('spam is hidden, filters and pages work, statistics add up', () => {
  const all = leads()
  expect(all.pages).toBe(Math.ceil(all.total / 20))
  expect(all.total + leads('status=spam').total).toBe(56)
  expect(leads('q=milan').data.every((lead) => lead.type === 'partnership')).toBe(true)

  const stats = handle('GET', '/panel/stats', {}, NOW).data as Stats
  expect(stats.per_day.reduce((sum, day) => sum + day.leads + day.spam, 0)).toBe(stats.total)
  expect(stats.per_day).toHaveLength(7)
  expect(stats.reaction_minutes).toBeGreaterThan(3)
})
