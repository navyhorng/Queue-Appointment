<script setup lang="ts">
const auth = useAuthStore()
const { locale, isKhmer } = useLocale()

useHead(() => ({
  htmlAttrs: {
    lang: locale.value,
  },
}))

onMounted(() => {
  if (!auth.initialized) {
    auth.fetchUser()
  }
})
</script>

<template>
  <div
    class="flex min-h-screen flex-col bg-salon-bg font-sans text-salon-primary antialiased"
    :class="isKhmer ? 'leading-relaxed' : 'leading-normal'"
  >
    <CustomerHeader />

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 pb-24 pt-6 sm:px-6 md:pb-12 md:pt-8">
      <slot />
    </main>

    <CustomerFooter />
    <CustomerBottomNavigation />
  </div>
</template>
