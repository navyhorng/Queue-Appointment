<script setup lang="ts">
const { t } = useLocale()
</script>

<template>
  <footer class="hidden border-t border-salon-border bg-white/60 md:block">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-6 py-5 text-xs text-salon-muted">
      <p>{{ t('footer.rights') }}</p>
      <p>{{ t('footer.hours') }}</p>
    </div>
  </footer>
</template>
