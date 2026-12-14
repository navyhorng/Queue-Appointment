interface TelegramMiniApp {
  initData: string
  ready: () => void
  expand: () => void
  close: () => void
  BackButton?: {
    show: () => void
    hide: () => void
    onClick: (callback: () => void) => void
    offClick: (callback: () => void) => void
  }
  onEvent: (event: 'activated', callback: () => void) => void
  offEvent: (event: 'activated', callback: () => void) => void
}

declare global {
  interface Window {
    Telegram?: { WebApp?: TelegramMiniApp }
  }
}

export function useTelegram() {
  // Assigned only after a client-side launch. Never persist the Mini App token.
  const token = useState<string | null>('telegram-token', () => null)
  const active = computed(() => Boolean(token.value))
  const app = () => import.meta.client ? window.Telegram?.WebApp : undefined

  return { token, active, app }
}
