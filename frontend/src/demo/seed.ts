import type { LeadType, Source, Urgency } from '../types'
import { create, event, type StoredLead } from './store'

/** The leads of backend/database/seeders/DemoSeeder.php: type, urgency, language, sender, subject, body, summary. */
const SAMPLES: [LeadType, Urgency, string, string, string, string, string][] = [
  ['sales', 'high', 'en', 'Emma Clarke', 'Website redesign, launch in 3 weeks', 'Hi! We need a new website before our product launch on the 20th. Budget is around $8,000. Can we talk today?', 'Wants a website redesign before a product launch in three weeks, budget about $8,000.'],
  ['sales', 'normal', 'uk', 'Олена Коваль', 'Інтернет-магазин', 'Добрий день! Цікавить розробка інтернет-магазину на 200 товарів. Скільки це коштує і які терміни?', 'Asks for price and timeline of an online store with 200 products.'],
  ['support', 'high', 'en', 'Liam Murphy', 'Checkout is down', 'Our checkout page returns an error since this morning and we are losing orders. Please help urgently!', 'Checkout has been failing since the morning, the client is losing orders.'],
  ['support', 'normal', 'uk', 'Андрій Шевчук', 'Не приходять листи', 'Вітаю! Після оновлення сайту не приходять листи з форми зворотного зв’язку. Перевірте, будь ласка.', 'Contact form emails stopped arriving after a site update.'],
  ['partnership', 'low', 'en', 'Sofia Rossi', 'Agency partnership', 'We are a branding agency from Milan and look for a development partner for joint projects.', 'Milan branding agency is looking for a development partner.'],
  ['spam', 'low', 'en', 'SEO Expert', 'Rank #1 on Google', 'Buy 10,000 backlinks today and get to the first page of Google! Limited offer, click here.', 'Mass offer of paid backlinks.'],
  ['sales', 'normal', 'de', 'Jonas Weber', 'Anfrage Landingpage', 'Guten Tag, wir möchten eine Landingpage für unsere Praxis. Können Sie uns bitte ein Angebot schicken?', 'A medical practice asks for a quote for a landing page.'],
  ['support', 'low', 'pl', 'Marta Nowak', 'Zmiana numeru telefonu', 'Dzień dobry, proszę o zmianę numeru telefonu na stronie kontaktowej. Dziękuję!', 'Asks to change the phone number on the contact page.'],
  ['sales', 'high', 'uk', 'Дмитро Бойко', 'Терміново потрібен лендінг', 'Терміново потрібен лендінг до п’ятниці, бюджет 30 000 грн. Зателефонуйте мені, будь ласка: +380 50 000 00 01', 'Needs a landing page by Friday, budget 30,000 UAH, asks for a call.'],
  ['partnership', 'normal', 'uk', 'Ірина Мельник', 'Співпраця', 'Ми організовуємо конференцію для малого бізнесу і шукаємо партнерів. Чи цікава вам співпраця?', 'Small business conference is looking for partners.'],
]

const SOURCES: Source[] = ['web', 'email', 'telegram', 'web', 'email']
const COUNT = 56
const MINUTE = 60_000

/** Always the same sequence, so the demo looks the same to everybody. */
function randomizer(state: number) {
  return (from: number, to: number) => {
    state = (state * 48271) % 2147483647
    return from + (state % (to - from + 1))
  }
}

/** A believable two weeks of leads, the newest is a few minutes old. */
export function seed(now: number): StoredLead[] {
  const random = randomizer(42)
  return Array.from({ length: COUNT }, (_, i) => {
    const [type, urgency, language, name, subject, body, summary] = SAMPLES[random(0, SAMPLES.length - 1)]!
    const source = SOURCES[random(0, 4)]!
    const received = now - (12 + i * 355 + random(0, 180)) * MINUTE
    const email = source === 'telegram' ? null : `client${i + 1}@example.com`
    const chat = source === 'telegram' ? String(900000 + i) : null
    const lead = create(COUNT - i, source, body, received, {
      sender_name: name, sender_email: email, chat_id: chat, subject: source === 'telegram' ? null : subject,
      type, urgency, language, summary, classified_by: 'demo', classification_attempts: 1,
      contacts: { name, email, phone: body.includes('+380') ? '+380 50 000 00 01' : null, company: null },
    })
    event(lead, 'classified', received + random(2, 9) * 1000)
    if (type === 'spam') return { ...lead, status: 'spam' }

    lead.messages.push({
      id: lead.id * 100, purpose: 'acknowledgement', channel: chat ? 'telegram' : 'email', recipient: chat ?? email,
      body: 'Sample acknowledgement (demo data).', status: 'demo', error: null,
    })
    // The few newest leads are still waiting for a manager.
    if (i < 6) return { ...lead, status: 'open' }

    const taken = received + (urgency === 'high' ? random(3, 25) : random(20, 240)) * MINUTE
    event(lead, 'taken', taken, 'Manager')
    return { ...lead, status: i < 14 ? 'taken' : 'closed', taken_by: 'Manager', taken_at: new Date(taken).toISOString() }
  })
}
