<script setup lang="ts">
const { locale, setLocale, t } = useLocale()
</script>

<template>
  <div
    role="group"
    :aria-label="t('nav.languageLabel')"
    class="inline-flex items-center rounded-full border border-salon-border bg-salon-bg p-0.5 text-xs font-medium"
  >
    <button
      type="button"
      :aria-pressed="locale === 'en'"
      class="rounded-full px-2.5 py-1 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
      :class="locale === 'en' ? 'bg-salon-primary text-white shadow-sm' : 'text-salon-muted hover:text-salon-primary'"
      @click="setLocale('en')"
    >
      EN
    </button>
    <button
      type="button"
      :aria-pressed="locale === 'km'"
      class="rounded-full px-2.5 py-1 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
      :class="locale === 'km' ? 'bg-salon-primary text-white shadow-sm' : 'text-salon-muted hover:text-salon-primary'"
      @click="setLocale('km')"
    >
      ខ្មែរ
    </button>
  </div>
</template>
