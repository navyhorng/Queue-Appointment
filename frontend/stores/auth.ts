import { defineStore } from 'pinia'
import type { AuthPayload, User, UserRole, WebCredentials } from '~/types/auth'

interface RegisterInput {
  name: string
  email: string
  phone?: string
  password: string
  password_confirmation: string
}

interface LoginInput {
  email: string
  password: string
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const initialized = ref(false)
  const loading = ref(false)

  const { request, token, browserToken } = useApi()
  const { token: miniToken, active: inTelegram } = useTelegram()
  const { resetDraft, lastConfirmedAppointment } = useBooking()

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const role = computed<UserRole | null>(() => user.value?.role ?? null)

  function homeRouteForRole(userRole: UserRole): string {
    if (userRole === 'owner') return '/admin'
    if (userRole === 'staff') return '/staff/queue'
    return '/appointments'
  }

  async function fetchUser(): Promise<User | null> {
    if (!token.value) {
      user.value = null
      initialized.value = true
      return null
    }

    const activeToken = token.value
    try {
      const res = await request<User>('/user')
      if (activeToken !== token.value) return user.value
      user.value = res.data
      return res.data
    } catch {
      if (activeToken === token.value) clearSession()
      return null
    } finally {
      initialized.value = true
    }
  }

  async function login(payload: LoginInput): Promise<User> {
    loading.value = true
    try {
      const res = await request<AuthPayload>('/login', {
        method: 'POST',
        body: payload,
      })
      browserToken.value = res.data.token
      user.value = res.data.user
      initialized.value = true
      return res.data.user
    } finally {
      loading.value = false
    }
  }

  async function register(payload: RegisterInput): Promise<User> {
    loading.value = true
    try {
      const res = await request<AuthPayload>('/register', {
        method: 'POST',
        body: payload,
      })
      browserToken.value = res.data.token
      user.value = res.data.user
      initialized.value = true
      return res.data.user
    } finally {
      loading.value = false
    }
  }

  async function signInTelegram(initData: string, credentials?: LoginInput): Promise<void> {
    loading.value = true
    try {
      const path = credentials ? '/auth/telegram/link' : '/auth/telegram'
      const res = await request<AuthPayload>(path, {
        method: 'POST',
        body: { init_data: initData, ...credentials },
      })
      resetDraft()
      lastConfirmedAppointment.value = null
      miniToken.value = res.data.token
      user.value = res.data.user
      initialized.value = true
    } finally {
      loading.value = false
    }
  }

  async function setWebCredentials(credentials: WebCredentials): Promise<void> {
    loading.value = true
    try {
      const res = await request<User>('/user/web-credentials', { method: 'POST', body: credentials })
      user.value = res.data
    } finally {
      loading.value = false
    }
  }

  function clearSession() {
    if (inTelegram.value) miniToken.value = null
    else browserToken.value = null
    user.value = null
    initialized.value = true
    resetDraft()
    lastConfirmedAppointment.value = null
  }

  async function logout(): Promise<void> {
    loading.value = true
    try {
      if (token.value) {
        await request<null>('/logout', { method: 'POST' })
      }
    } catch {
      // Clear local session even if token was already invalidated
    } finally {
      clearSession()
      loading.value = false
    }
  }

  return {
    user,
    inTelegram,
    signInTelegram,
    setWebCredentials,
    clearSession,
    initialized,
    loading,
    isAuthenticated,
    role,
    homeRouteForRole,
    fetchUser,
    login,
    register,
    logout,
  }
})
