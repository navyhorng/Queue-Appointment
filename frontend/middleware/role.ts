import type { UserRole } from '~/types/auth'

export default defineNuxtRouteMiddleware(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchUser()
  }

  if (!auth.isAuthenticated || !auth.user) {
    return navigateTo('/login')
  }

  const allowedRoles = to.meta.roles as UserRole[] | undefined
  if (allowedRoles && !allowedRoles.includes(auth.user.role)) {
    return navigateTo(auth.homeRouteForRole(auth.user.role))
  }
})
