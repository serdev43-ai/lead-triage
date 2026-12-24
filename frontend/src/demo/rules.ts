import type { Lead, LeadType, Urgency } from '../types'

/** The same keyword rules as backend/app/Llm/MockClassifier.php. rules.test.ts holds the same examples as its test. */
const TYPES: [LeadType, string[]][] = [
  ['spam', ['backlink', 'casino', 'crypto', 'viagra', 'click here', 'rank #1', 'казино', 'криптовалют', 'заробіток без', 'заработок без', 'wygrana']],
  ['partnership', ['partner', 'cooperat', 'collaborat', 'співпрац', 'партнер', 'сотруднич', 'współprac', 'zusammenarbeit', 'kooperation']],
  ['support', ['error', 'broken', 'is down', 'not working', "doesn't work", 'help', 'bug', 'не працює', 'помилк', 'не приход', 'зламал', 'не работает', 'ошибк', 'сломал', 'nie działa', 'błąd', 'zmian', 'funktioniert nicht', 'fehler']],
]
const URGENT = ['urgent', 'asap', 'immediately', 'is down', 'losing', 'today', 'терміново', 'сьогодні', 'втрачаємо', 'срочно', 'сегодня', 'теряем', 'pilne', 'dzisiaj', 'dringend', 'sofort', 'heute']
const RELAXED = ['no rush', 'whenever', 'не поспіша', 'не горить', 'не срочно', 'не терміново', 'bez pośpiechu', 'keine eile']

export interface Classification {
  type: LeadType
  urgency: Urgency
  language: string
  summary: string
  contacts: NonNullable<Lead['contacts']>
}

export const cut = (text: string, width: number) => (text.length > width ? `${text.slice(0, width - 1)}…` : text)

function languageOf(text: string): string {
  if (/[іїєґ]/u.test(text)) return 'uk'
  if (/[а-я]/u.test(text)) return 'ru'
  if (/[ąćęłńśźż]/u.test(text)) return 'pl'
  if (/[äöüß]|\b(und|wir|ich|bitte)\b/u.test(text)) return 'de'
  return 'en'
}

export function classify(lead: Pick<Lead, 'subject' | 'body' | 'sender_name' | 'sender_email'>): Classification {
  const text = `${lead.subject ?? ''}\n${lead.body}`.trim()
  const lower = text.toLowerCase()
  const has = (words: string[]) => words.some((word) => lower.includes(word))
  const type = TYPES.find(([, words]) => has(words))?.[0] ?? 'sales'
  return {
    type,
    urgency: type === 'spam' || has(RELAXED) ? 'low' : has(URGENT) ? 'high' : 'normal',
    language: languageOf(lower),
    summary: cut(lead.body.replace(/\s+/gu, ' ').trim(), 200),
    contacts: {
      name: lead.sender_name,
      email: /[\w.+-]+@[\w-]+(\.[\w-]+)+/u.exec(text)?.[0] ?? lead.sender_email,
      phone: /\+?\d[\d\s().-]{7,}\d/.exec(text)?.[0] ?? null,
      company: null,
    },
  }
}
