import type { AppLocale } from '~/composables/useLocale'

export function getPhnomPenhToday(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Phnom_Penh',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date())
}

export function formatUsd(amount: number | string): string {
  const num = typeof amount === 'string' ? Number.parseFloat(amount) : amount
  return `$${num.toFixed(2)}`
}

export function formatPhnomPenhDate(dateStr: string, locale: AppLocale = 'en'): string {
  const parsed = new Date(`${dateStr}T12:00:00+07:00`)
  if (Number.isNaN(parsed.getTime())) {
    return dateStr
  }

  return new Intl.DateTimeFormat(locale === 'km' ? 'km-KH' : 'en-US', {
    timeZone: 'Asia/Phnom_Penh',
    weekday: 'short',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  }).format(parsed)
}

export function formatPhnomPenhTimeFromIso(iso: string | null, locale: AppLocale = 'en'): string | null {
  if (!iso) return null
  const parsed = new Date(iso)
  if (Number.isNaN(parsed.getTime())) return null

  return new Intl.DateTimeFormat(locale === 'km' ? 'km-KH' : 'en-GB', {
    timeZone: 'Asia/Phnom_Penh',
    hour: '2-digit',
    minute: '2-digit',
  }).format(parsed)
}

export function isAppointmentInFuture(dateStr: string, startTime: string): boolean {
  const normalized = startTime.length === 5 ? `${startTime}:00` : startTime
  const start = new Date(`${dateStr}T${normalized}+07:00`)
  if (Number.isNaN(start.getTime())) return false
  return start.getTime() > Date.now()
}

export interface ParsedApiError {
  statusCode: number | undefined
  message: string
  fieldErrors: Record<string, string[]>
}

export function extractApiError(err: unknown, fallbackMessage: string): ParsedApiError {
  const fetchErr = err as {
    statusCode?: number
    status?: number
    data?: {
      message?: string
      errors?: Record<string, string[]>
    }
  }

  return {
    statusCode: fetchErr.statusCode ?? fetchErr.status,
    message: fetchErr.data?.message || fallbackMessage,
    fieldErrors: fetchErr.data?.errors || {},
  }
}
