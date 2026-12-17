<script setup lang="ts">
const auth = useAuthStore()
const { t } = useLocale()
</script>

<template>
  <header class="sticky top-0 z-30 border-b border-salon-border/80 bg-[#FAF8F5]/90 backdrop-blur-md">
    <div
      class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 sm:px-6 md:max-lg:h-auto md:max-lg:flex-wrap md:max-lg:gap-y-1 md:max-lg:py-2"
      :class="auth.inTelegram ? 'h-14' : 'h-16'"
    >
      <NuxtLink
        to="/"
        class="flex min-w-0 items-center gap-2.5 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
      >
        <SalonLogo />
        <div class="min-w-0">
          <p class="truncate text-sm font-bold leading-tight text-salon-primary sm:text-base">
            {{ t('brand.salonName') }}
          </p>
          <p class="truncate text-[11px] leading-tight text-salon-muted">
            {{ t('brand.location') }}
          </p>
        </div>
      </NuxtLink>

      <CustomerNavigation class="md:max-lg:order-last md:max-lg:w-full md:max-lg:justify-center" />

      <div class="flex shrink-0 items-center gap-2">
        <LanguageSwitcher />

        <NuxtLink
          v-if="!auth.isAuthenticated && !auth.inTelegram"
          to="/login"
          class="hidden rounded-xl bg-salon-primary px-4 py-2 text-xs font-semibold text-white transition hover:bg-salon-primary/90 md:inline-flex"
        >
          {{ t('nav.signIn') }}
        </NuxtLink>
      </div>
    </div>
  </header>
</template>
