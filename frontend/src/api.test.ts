import { afterEach, expect, test, vi } from 'vitest'
import { api, ApiError } from './api'

afterEach(() => vi.unstubAllGlobals())

const reply = (status: number, body: unknown) => vi.fn(async () => new Response(JSON.stringify(body), { status }))

test('sends the CSRF token with every change', async () => {
  document.cookie = 'XSRF-TOKEN=abc%3D'
  const fetch = reply(200, {})
  vi.stubGlobal('fetch', fetch)

  await api.post('/panel/leads/1/take')

  expect(fetch).toHaveBeenCalledWith('/api/panel/leads/1/take', expect.objectContaining({
    method: 'POST',
    headers: expect.objectContaining({ 'X-XSRF-TOKEN': 'abc=' }),
  }))
})

test('turns validation answers into field messages', async () => {
  vi.stubGlobal('fetch', reply(422, { message: 'Invalid', errors: { email: ['Wrong email'] } }))

  const error = await api.post('/x').catch((e: unknown) => e)

  expect(error).toBeInstanceOf(ApiError)
  expect(error).toMatchObject({ status: 422, fields: { email: 'Wrong email' } })
})

test('reports a lost connection as status 0', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => { throw new TypeError('failed') }))
  await expect(api.get('/x')).rejects.toMatchObject({ status: 0 })
})
