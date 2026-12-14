export default defineNuxtRouteMiddleware((to) => {
  if (to.path === '/telegram') return

  const { active } = useTelegram()
  // A reload loses the in-memory session. Never restore a browser account in its place.
  if (!active.value) {
    if (to.query.mini === '1') return navigateTo('/telegram?expired=1', { replace: true })
    return
  }

  if (to.query.mini !== '1') {
    return navigateTo({ path: to.path, query: { ...to.query, mini: '1' }, hash: to.hash })
  }
})
