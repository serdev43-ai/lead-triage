import { ref, watchEffect } from 'vue'

const en = {
  leads: 'Leads', stats: 'Statistics', demo: 'Try it', logout: 'Log out', login: 'Log in',
  email: 'Email', password: 'Password', loginTitle: 'Lead Triage', loginHint: 'Demo access is already filled in.',
  search: 'Search name, email or text', all: 'All', status: 'Status', type: 'Type', urgency: 'Urgency', source: 'Source',
  reset: 'Reset filters', found: 'Leads: {n}', empty: 'No leads match these filters.', loading: 'Loading…',
  prev: 'Previous', next: 'Next', page: 'Page {n} of {m}', choose: 'Choose a lead to see the details.', back: 'Back to the list',
  take: 'Take', snooze: 'Postpone', close: 'Close lead', original: 'Original message', contacts: 'Contacts', none: 'not given',
  name: 'Name', phone: 'Phone', company: 'Company', history: 'History', messages: 'Sent automatically', noMessages: 'Nothing was sent.',
  correct: 'Correct the classification', save: 'Save', by: 'Classified by {n}, attempts: {m}', takenBy: 'Taken by {n}',
  until: 'Postponed until {n}', reason: 'Reason: {n}', to: 'To: {n}', managerChat: 'manager chat', automated: 'Automated message, no reply is sent',
  conflict: 'Somebody has already changed this lead. The card is updated.', network: 'No connection to the server.', failed: 'Something went wrong. Try again.',
  weekTitle: 'The last 7 days', total: 'Leads received', reaction: 'Average reaction time', spamShare: 'Spam filtered out', waiting: 'Waiting now',
  before: 'previous 7 days: {n}', noData: 'no data', perDay: 'Leads per day', byType: 'By type', bySource: 'By source', useful: 'Leads', spam: 'Spam', asTable: 'Show as a table', day: 'Day',
  demoTitle: 'Send a test request', demoText: 'It goes through the same pipeline as a real one: queue, classification, reply to the client, alert to the manager.',
  channel: 'Channel', sample: 'Sample messages', yourName: 'Your name', message: 'Message', send: 'Send', sent: 'Sent. The lead will appear in the list in a few seconds.', sentEmail: 'The email is sent. The mailbox is checked every 10 seconds.', openList: 'Open the list',
  contactTitle: 'Tell us about your task', contactText: 'We reply in your language and pass urgent requests to a manager right away.', subject: 'Subject (optional)', thanks: 'Thank you! We received your request and sent a confirmation to your email.', again: 'Send another request',
  min: 'min', h: 'h', d: 'd', now: 'just now',
  'status.received': 'Processing', 'status.needs_review': 'Needs review', 'status.open': 'Waiting', 'status.taken': 'In progress', 'status.snoozed': 'Postponed', 'status.closed': 'Closed', 'status.spam': 'Spam',
  'type.sales': 'Sales', 'type.support': 'Support', 'type.partnership': 'Partnership', 'type.spam': 'Spam',
  'urgency.high': 'Urgent', 'urgency.normal': 'Normal', 'urgency.low': 'Low',
  'source.telegram': 'Telegram', 'source.email': 'Email', 'source.web': 'Website',
  'event.received': 'Received', 'event.classified': 'Classified', 'event.needs_review': 'Sent to manual review', 'event.taken': 'Taken', 'event.snoozed': 'Postponed', 'event.woken': 'Back in the queue', 'event.closed': 'Closed', 'event.reclassified': 'Classification corrected', 'event.message_failed': 'Message not delivered',
  'purpose.acknowledgement': 'Confirmation to the client', 'purpose.manager_alert': 'Alert to the manager',
  'message.pending': 'Sending', 'message.sent': 'Sent', 'message.demo': 'Demo, not sent', 'message.skipped': 'Skipped', 'message.failed': 'Failed',
}

export type Key = keyof typeof en

const uk: Record<Key, string> = {
  leads: 'Заявки', stats: 'Статистика', demo: 'Спробувати', logout: 'Вийти', login: 'Увійти',
  email: 'Email', password: 'Пароль', loginTitle: 'Lead Triage', loginHint: 'Демо-доступ уже заповнено.',
  search: 'Пошук за ім’ям, email або текстом', all: 'Усі', status: 'Статус', type: 'Тип', urgency: 'Терміновість', source: 'Джерело',
  reset: 'Скинути фільтри', found: 'Заявок: {n}', empty: 'За цими фільтрами заявок немає.', loading: 'Завантаження…',
  prev: 'Назад', next: 'Далі', page: 'Сторінка {n} з {m}', choose: 'Оберіть заявку, щоб побачити деталі.', back: 'До списку',
  take: 'Взяти', snooze: 'Відкласти', close: 'Закрити заявку', original: 'Повідомлення клієнта', contacts: 'Контакти', none: 'не вказано',
  name: 'Ім’я', phone: 'Телефон', company: 'Компанія', history: 'Історія', messages: 'Надіслано автоматично', noMessages: 'Нічого не надсилалося.',
  correct: 'Виправити класифікацію', save: 'Зберегти', by: 'Класифікував: {n}, спроб: {m}', takenBy: 'В роботі: {n}',
  until: 'Відкладено до {n}', reason: 'Причина: {n}', to: 'Кому: {n}', managerChat: 'чат менеджера', automated: 'Автоматичний лист, відповідь не надсилається',
  conflict: 'Хтось уже змінив цю заявку. Картку оновлено.', network: 'Немає зв’язку із сервером.', failed: 'Щось пішло не так. Спробуйте ще раз.',
  weekTitle: 'Останні 7 днів', total: 'Отримано заявок', reaction: 'Середній час реакції', spamShare: 'Відсіяно спаму', waiting: 'Очікують зараз',
  before: 'попередні 7 днів: {n}', noData: 'немає даних', perDay: 'Заявки за днями', byType: 'За типом', bySource: 'За джерелом', useful: 'Заявки', spam: 'Спам', asTable: 'Показати таблицею', day: 'День',
  demoTitle: 'Надіслати тестову заявку', demoText: 'Вона проходить той самий шлях, що й справжня: черга, класифікація, відповідь клієнту, сповіщення менеджеру.',
  channel: 'Канал', sample: 'Приклади повідомлень', yourName: 'Ваше ім’я', message: 'Повідомлення', send: 'Надіслати', sent: 'Надіслано. Заявка з’явиться у списку за кілька секунд.', sentEmail: 'Лист надіслано. Скринька перевіряється кожні 10 секунд.', openList: 'Відкрити список',
  contactTitle: 'Розкажіть про ваше завдання', contactText: 'Ми відповідаємо вашою мовою, а термінові запити одразу передаємо менеджеру.', subject: 'Тема (необов’язково)', thanks: 'Дякуємо! Ми отримали ваш запит і надіслали підтвердження на email.', again: 'Надіслати ще один запит',
  min: 'хв', h: 'год', d: 'дн', now: 'щойно',
  'status.received': 'Обробляється', 'status.needs_review': 'На перевірці', 'status.open': 'Очікує', 'status.taken': 'В роботі', 'status.snoozed': 'Відкладено', 'status.closed': 'Закрито', 'status.spam': 'Спам',
  'type.sales': 'Продаж', 'type.support': 'Підтримка', 'type.partnership': 'Партнерство', 'type.spam': 'Спам',
  'urgency.high': 'Терміново', 'urgency.normal': 'Звичайна', 'urgency.low': 'Низька',
  'source.telegram': 'Telegram', 'source.email': 'Email', 'source.web': 'Сайт',
  'event.received': 'Отримано', 'event.classified': 'Класифіковано', 'event.needs_review': 'Передано на перевірку', 'event.taken': 'Взято в роботу', 'event.snoozed': 'Відкладено', 'event.woken': 'Повернуто в чергу', 'event.closed': 'Закрито', 'event.reclassified': 'Класифікацію виправлено', 'event.message_failed': 'Повідомлення не доставлено',
  'purpose.acknowledgement': 'Підтвердження клієнту', 'purpose.manager_alert': 'Сповіщення менеджеру',
  'message.pending': 'Надсилається', 'message.sent': 'Надіслано', 'message.demo': 'Демо, не надсилалося', 'message.skipped': 'Пропущено', 'message.failed': 'Помилка',
}

const dictionaries = { en, uk }
export type Locale = keyof typeof dictionaries

const saved = localStorage.getItem('locale')
export const locale = ref<Locale>(saved === 'uk' || saved === 'en' ? saved : navigator.language.startsWith('uk') ? 'uk' : 'en')

watchEffect(() => {
  localStorage.setItem('locale', locale.value)
  document.documentElement.lang = locale.value
})

export function t(key: Key, values: Record<string, string | number> = {}): string {
  const text = dictionaries[locale.value][key] ?? key
  return text.replace(/\{(\w+)\}/g, (_, name: string) => String(values[name] ?? ''))
}
