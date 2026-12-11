<script setup lang="ts">
const auth = useAuthStore()
const { t } = useLocale()
</script>

<template>
  <header class="sticky top-0 z-30 border-b border-salon-border bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
      <NuxtLink
        to="/"
        class="flex min-w-0 items-center gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent rounded-lg"
      >
        <span
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-salon-accent text-sm font-bold text-white"
          aria-hidden="true"
        >
          Q
        </span>
        <div class="min-w-0">
          <p class="truncate text-base font-bold leading-tight text-salon-primary">
            {{ t('brand.name') }}
          </p>
          <p class="hidden truncate text-[11px] leading-tight text-salon-muted sm:block">
            {{ t('brand.location') }}
          </p>
        </div>
      </NuxtLink>

      <CustomerNavigation />

      <div class="flex shrink-0 items-center gap-2.5">
        <LanguageSwitcher />

        <NuxtLink
          v-if="!auth.isAuthenticated"
          to="/login"
          class="hidden rounded-xl bg-salon-primary px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-salon-primary/90 md:inline-flex"
        >
          {{ t('nav.signIn') }}
        </NuxtLink>
      </div>
    </div>
  </header>
</template>
