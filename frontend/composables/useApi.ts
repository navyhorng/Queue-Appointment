import type { ApiResponse } from '~/types/auth'

export function useApi() {
  const config = useRuntimeConfig()
  const nuxt = useNuxtApp()
  const { token: miniToken } = useTelegram()
  const browserToken = useCookie<string | null>('queuekh_token', {
    sameSite: 'lax',
    default: () => null,
  })
  const token = computed(() => miniToken.value ?? browserToken.value)

  async function request<T>(
    path: string,
    options: Parameters<typeof $fetch<ApiResponse<T>>>[1] = {},
  ): Promise<ApiResponse<T>> {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(options.headers as Record<string, string> | undefined),
    }
    const currentMiniToken = miniToken.value
    const isLaunch = path.startsWith('/auth/telegram')
    if (token.value && !isLaunch) {
      headers.Authorization = `Bearer ${token.value}`
    }

    try {
      return await $fetch<ApiResponse<T>>(`${config.public.apiBase}${path}`, {
        ...options,
        headers,
      })
    } catch (error: unknown) {
      const status = (error as { status?: number }).status
      if (currentMiniToken && currentMiniToken === miniToken.value && !isLaunch && path !== '/logout'
        && (status === 401 || status === 403)) {
        await nuxt.runWithContext(() => {
          useAuthStore().clearSession()
          return navigateTo('/telegram?expired=1', { replace: true })
        })
      }
      throw error
    }
  }

  return { request, token, browserToken }
}
