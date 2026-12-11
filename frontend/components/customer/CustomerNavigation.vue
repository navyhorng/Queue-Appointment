<script setup lang="ts">
const route = useRoute()
const auth = useAuthStore()
const { t } = useLocale()

interface NavItem {
  to: string
  label: string
  match: (path: string) => boolean
}

const navItems = computed<NavItem[]>(() => [
  { to: '/', label: t('nav.home'), match: (p) => p === '/' },
  { to: '/services', label: t('nav.services'), match: (p) => p.startsWith('/services') },
  { to: '/booking', label: t('nav.booking'), match: (p) => p.startsWith('/booking') || p === '/book' },
  { to: '/queue', label: t('nav.queue'), match: (p) => p.startsWith('/queue') },
  { to: '/appointments', label: t('nav.appointments'), match: (p) => p.startsWith('/appointments') },
  { to: '/profile', label: t('nav.profile'), match: (p) => p.startsWith('/profile') },
])
</script>

<template>
  <nav aria-label="Primary navigation" class="hidden items-center gap-1 md:flex">
    <NuxtLink
      v-for="item in navItems"
      :key="item.to"
      :to="item.to"
      class="rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
      :class="
        item.match(route.path)
          ? 'bg-salon-accent/10 text-salon-accent'
          : 'text-salon-primary/80 hover:bg-salon-bg hover:text-salon-primary'
      "
    >
      {{ item.label }}
    </NuxtLink>

    <NuxtLink
      v-if="auth.isAuthenticated && auth.user && auth.role !== 'customer'"
      :to="auth.homeRouteForRole(auth.user.role)"
      class="ml-1 rounded-lg border border-salon-border px-3 py-1.5 text-xs font-semibold text-salon-primary hover:bg-salon-bg"
    >
      {{ t('nav.staffWorkspace') }}
    </NuxtLink>
  </nav>
</template>
