import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import { locale } from '../i18n'
import LeadCard from './LeadCard.vue'

const lead = {
  id: 5, source: 'web', status: 'open', type: 'sales', urgency: 'high', language: 'en',
  sender_name: 'Emma', sender_email: 'e@example.com', summary: 'Needs a website', subject: null,
  body: '<img src=x onerror=alert(1)>', is_automated: false, taken_by: null, taken_at: null, snoozed_until: null,
  received_at: '2026-01-01T10:00:00Z', contacts: null, classified_by: 'mock', classification_attempts: 1,
  review_reason: null, events: [], messages: [],
}
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status })
const render = () => mount(LeadCard, {
  props: { id: 5 },
  global: { stubs: { RouterLink: true }, mocks: { $route: { query: {} } } },
})

beforeEach(() => {
  locale.value = 'en'
})
afterEach(() => vi.unstubAllGlobals())

test('client text is never rendered as HTML', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => json(lead)))
  const card = render()
  await flushPromises()

  expect(card.find('img').exists()).toBe(false)
  expect(card.text()).toContain('<img src=x')
  card.unmount()
})

test('a lost race shows who took the lead', async () => {
  const taken = { ...lead, status: 'taken', taken_by: 'Boris' }
  vi.stubGlobal('fetch', vi.fn()
    .mockResolvedValueOnce(json(lead))
    .mockResolvedValueOnce(json({ message: 'conflict' }, 409))
    .mockResolvedValueOnce(json(taken)))
  const card = render()
  await flushPromises()

  await card.find('button.primary').trigger('click')
  await flushPromises()

  expect(card.text()).toContain('Somebody has already changed this lead')
  expect(card.text()).toContain('Taken by Boris')
  expect(card.emitted('changed')).toHaveLength(1)
  card.unmount()
})
