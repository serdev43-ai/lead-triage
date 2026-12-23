import { locale, t } from './i18n'

/** 7 -> "7 min", 95 -> "1 h 35 min", 3000 -> "2 d 2 h" */
export function duration(minutes: number): string {
  const total = Math.round(minutes)
  if (total < 60) return `${total} ${t('min')}`
  if (total < 1440) return join(Math.floor(total / 60), t('h'), total % 60, t('min'))
  return join(Math.floor(total / 1440), t('d'), Math.floor((total % 1440) / 60), t('h'))
}

function join(big: number, bigUnit: string, small: number, smallUnit: string): string {
  return small === 0 ? `${big} ${bigUnit}` : `${big} ${bigUnit} ${small} ${smallUnit}`
}

export function age(date: string, now = Date.now()): string {
  const minutes = (now - new Date(date).getTime()) / 60000
  return minutes < 1 ? t('now') : duration(minutes)
}

export function dateTime(date: string): string {
  return new Date(date).toLocaleString(locale.value, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

/** The API sends plain calendar days, so no time zone conversion may happen here. */
export function weekday(date: string): string {
  return new Date(`${date}T00:00:00`).toLocaleDateString(locale.value, { weekday: 'short', day: 'numeric' })
}
