import enMessages from '~/locales/en.json'
import kmMessages from '~/locales/km.json'
import type { Appointment } from '~/types/appointment'
import type { Service } from '~/types/service'

export type AppLocale = 'en' | 'km'

type MessageTree = {
  [key: string]: string | MessageTree
}

const dictionaries: Record<AppLocale, MessageTree> = {
  en: enMessages as MessageTree,
  km: kmMessages as MessageTree,
}

function resolveKey(tree: MessageTree, key: string): string | null {
  const parts = key.split('.')
  let current: string | MessageTree | undefined = tree

  for (const part of parts) {
    if (typeof current !== 'object' || current === null || !(part in current)) {
      return null
    }
    current = current[part]
  }

  return typeof current === 'string' ? current : null
}

export function useLocale() {
  const locale = useCookie<AppLocale>('queuekh_locale', {
    sameSite: 'lax',
    default: () => 'en',
  })

  function setLocale(next: AppLocale) {
    locale.value = next
  }

  function toggleLocale() {
    locale.value = locale.value === 'en' ? 'km' : 'en'
  }

  function t(key: string, params?: Record<string, string | number>): string {
    const active = locale.value === 'km' ? 'km' : 'en'
    const template = resolveKey(dictionaries[active], key) ?? resolveKey(dictionaries.en, key) ?? key

    if (!params) {
      return template
    }

    return template.replace(/\{(\w+)\}/g, (_, token: string) => {
      const value = params[token]
      return value === undefined ? `{${token}}` : String(value)
    })
  }

  const isKhmer = computed(() => locale.value === 'km')

  function serviceName(item: Service | Appointment): string {
    if ('service_name' in item) {
      return isKhmer.value && item.service_name_km ? item.service_name_km : item.service_name
    }
    return isKhmer.value && item.name_km ? item.name_km : item.name
  }

  function serviceDescription(service: Service): string {
    const description = isKhmer.value && service.description_km ? service.description_km : service.description
    return description || t('services.defaultDescription')
  }

  return {
    locale,
    isKhmer,
    setLocale,
    toggleLocale,
    t,
    serviceName,
    serviceDescription,
  }
}
