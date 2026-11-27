export default defineNuxtRouteMiddleware(async () => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchUser()
  }

  if (auth.isAuthenticated && auth.user) {
    return navigateTo(auth.homeRouteForRole(auth.user.role))
  }
})
