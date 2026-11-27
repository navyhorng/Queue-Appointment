import type { ApiResponse } from '~/types/auth'

export function useApi() {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('queuekh_token', {
    sameSite: 'lax',
    default: () => null,
  })

  async function request<T>(
    path: string,
    options: Parameters<typeof $fetch<ApiResponse<T>>>[1] = {},
  ): Promise<ApiResponse<T>> {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(options.headers as Record<string, string> | undefined),
    }

    if (token.value) {
      headers.Authorization = `Bearer ${token.value}`
    }

    return await $fetch<ApiResponse<T>>(`${config.public.apiBase}${path}`, {
      ...options,
      headers,
    })
  }

  return { request, token }
}
