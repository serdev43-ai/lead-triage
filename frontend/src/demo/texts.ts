/** Copies of backend/lang: the automatic replies and the alert to the manager. */
type Reply = { greeting: string; received: string; normal: string; urgent: string; signature: string }

export const REPLIES: Record<string, Reply> = {
  en: { greeting: 'Hello!', received: 'Thank you for contacting us. Your request number is :id.', normal: 'A manager will reply within one business day.', urgent: 'We marked your request as urgent and have already notified a manager.', signature: 'Best regards,' },
  uk: { greeting: 'Вітаємо!', received: 'Дякуємо за звернення. Номер вашого запиту: :id.', normal: 'Менеджер відповість вам протягом одного робочого дня.', urgent: 'Ми позначили ваш запит як терміновий і вже повідомили менеджера.', signature: 'З повагою,' },
  ru: { greeting: 'Здравствуйте!', received: 'Спасибо за обращение. Номер вашего запроса: :id.', normal: 'Менеджер ответит вам в течение одного рабочего дня.', urgent: 'Мы отметили ваш запрос как срочный и уже сообщили менеджеру.', signature: 'С уважением,' },
  de: { greeting: 'Guten Tag!', received: 'Vielen Dank für Ihre Nachricht. Ihre Anfragenummer lautet :id.', normal: 'Wir antworten Ihnen innerhalb eines Werktages.', urgent: 'Wir haben Ihre Anfrage als dringend markiert und bereits einen Mitarbeiter informiert.', signature: 'Mit freundlichen Grüßen' },
  pl: { greeting: 'Dzień dobry!', received: 'Dziękujemy za wiadomość. Numer zgłoszenia: :id.', normal: 'Odpowiemy w ciągu jednego dnia roboczego.', urgent: 'Oznaczyliśmy zgłoszenie jako pilne i powiadomiliśmy już opiekuna.', signature: 'Z poważaniem' },
}

export const ALERTS = {
  urgent: '🔴 Urgent lead #:id',
  postponed: '🔔 Postponed lead #:id',
  from: 'From: :sender (:source)',
  contacts: 'Contacts: :contacts',
}
