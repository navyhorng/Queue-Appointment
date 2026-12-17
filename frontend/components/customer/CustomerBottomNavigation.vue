<script setup lang="ts">
const route = useRoute()
const auth = useAuthStore()
const { t } = useLocale()

interface BottomNavItem {
  to: string
  label: string
  icon: 'home' | 'services' | 'booking' | 'queue' | 'profile'
  active: boolean
  featured?: boolean
}

const items = computed<BottomNavItem[]>(() => [
  {
    to: '/',
    label: t('nav.home'),
    icon: 'home',
    active: route.path === '/',
  },
  {
    to: '/services',
    label: t('nav.services'),
    icon: 'services',
    active: route.path.startsWith('/services'),
  },
  {
    to: '/booking',
    label: t('nav.booking'),
    icon: 'booking',
    active: route.path.startsWith('/booking') || route.path === '/book',
    featured: true,
  },
  {
    to: '/queue',
    label: t('nav.queue'),
    icon: 'queue',
    active: route.path.startsWith('/queue') || route.path.startsWith('/appointments'),
  },
  {
    to: '/profile',
    label: t('nav.profile'),
    icon: 'profile',
    active: route.path.startsWith('/profile') || route.path === '/login' || route.path === '/register',
  },
])
</script>

<template>
  <nav
    aria-label="Mobile bottom navigation"
    :style="auth.inTelegram ? { paddingBottom: 'calc(var(--tg-safe-area-inset-bottom, env(safe-area-inset-bottom)) + var(--tg-content-safe-area-inset-bottom, 0px))' } : undefined"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-salon-border bg-white/95 shadow-[0_-4px_20px_rgba(41,37,36,0.06)] backdrop-blur-md pb-[env(safe-area-inset-bottom)] md:hidden"
  >
    <div class="mx-auto grid max-w-lg grid-cols-5 px-1">
      <NuxtLink
        v-for="item in items"
        :key="item.to"
        :to="item.to"
        class="group flex min-h-[64px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-[11px] font-medium transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-salon-accent"
        :class="item.active ? 'text-salon-accent font-semibold' : 'text-salon-muted hover:text-salon-primary'"
      >
        <!-- Signature Center Booking Action Pill -->
        <span
          v-if="item.featured"
          class="flex h-9 w-12 items-center justify-center rounded-2xl transition"
          :class="
            item.active
              ? 'bg-salon-accent text-white shadow-sm'
              : 'bg-salon-accent/12 text-salon-accent group-hover:bg-salon-accent/20'
          "
        >
          <svg
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5A2.25 2.25 0 0 1 5.25 5.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
          </svg>
        </span>

        <!-- Standard Tab Icon with Active Pill -->
        <span
          v-else
          class="flex h-8 w-11 items-center justify-center rounded-full transition"
          :class="item.active ? 'bg-salon-accent/12 text-salon-accent' : 'text-salon-muted group-hover:text-salon-primary'"
        >
          <svg
            v-if="item.icon === 'home'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.9"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5.25 9.75V20.25h13.5V9.75" />
          </svg>

          <svg
            v-else-if="item.icon === 'services'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.9"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
          </svg>

          <svg
            v-else-if="item.icon === 'queue'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.9"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>

          <svg
            v-else
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.9"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
          </svg>
        </span>

        <span class="max-w-full truncate leading-tight">{{ item.label }}</span>
      </NuxtLink>
    </div>
  </nav>
</template>
