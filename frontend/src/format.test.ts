import { beforeEach, expect, test } from 'vitest'
import { age, duration, weekday } from './format'
import { locale } from './i18n'

beforeEach(() => {
  locale.value = 'en'
})

test('durations are short and readable', () => {
  expect(duration(7.4)).toBe('7 min')
  expect(duration(59.7)).toBe('1 h')
  expect(duration(95)).toBe('1 h 35 min')
  expect(duration(3000)).toBe('2 d 2 h')
})

test('units follow the interface language', () => {
  locale.value = 'uk'
  expect(duration(95)).toBe('1 год 35 хв')
})

test('fresh leads are "just now"', () => {
  expect(age('2026-01-01T10:00:00Z', Date.parse('2026-01-01T10:00:30Z'))).toBe('just now')
})

test('calendar days do not shift with the time zone', () => {
  expect(weekday('2026-03-09')).toContain('9')
})
