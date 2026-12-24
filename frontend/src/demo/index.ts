import { watchEffect } from 'vue'
import { locale } from '../i18n'
import { handle } from './backend'
import './demo.css'
import { reset } from './store'

const CODE = 'https://github.com/serdev43-ai/lead-triage'
const TEXTS = {
  en: {
    about: 'Browser demo: invented leads, no server. The sorting rules are the free ones from the project, not Claude. Nothing is sent, your changes stay in this browser.',
    reset: 'Start again', code: 'Full version and code',
  },
  uk: {
    about: 'Демо в браузері: вигадані заявки, без сервера. Сортують безкоштовні правила з проєкту, а не Claude. Нічого не надсилається, зміни лишаються у вашому браузері.',
    reset: 'Почати спочатку', code: 'Повна версія і код',
  },
}

/** Replaces the server: requests to /api are answered by the code of this page. */
export function install() {
  const network = window.fetch.bind(window)
  window.fetch = async (input, init) => {
    if (typeof input !== 'string' || !input.startsWith('/api/')) return network(input, init)
    await new Promise((resolve) => setTimeout(resolve, 120))
    const { status, data } = handle(init?.method ?? 'GET', input.slice(4), init?.body ? JSON.parse(String(init.body)) : undefined)
    return new Response(JSON.stringify(data), { status, headers: { 'Content-Type': 'application/json' } })
  }

  const bar = document.createElement('aside')
  bar.className = 'demo-bar'
  const about = document.createElement('span')
  const again = document.createElement('button')
  again.onclick = () => {
    reset()
    location.reload()
  }
  const code = document.createElement('a')
  code.href = CODE
  bar.append(about, again, code)
  document.body.prepend(bar)
  watchEffect(() => {
    const text = TEXTS[locale.value]
    about.textContent = text.about
    again.textContent = text.reset
    code.textContent = text.code
  })
}
