<script setup lang="ts">
import type { CustomerQueueStatus } from '~/types/queue'

const props = defineProps<{
  status: CustomerQueueStatus
}>()

const { t } = useLocale()

const styles = computed(() => {
  const map: Record<CustomerQueueStatus, { badge: string; dot: string }> = {
    waiting: { badge: 'border-amber-200 bg-amber-50 text-amber-900', dot: 'bg-salon-warning' },
    called: { badge: 'border-blue-200 bg-blue-50 text-blue-900', dot: 'bg-salon-info' },
    serving: { badge: 'border-purple-200 bg-purple-50 text-purple-900', dot: 'bg-salon-serving' },
    completed: { badge: 'border-emerald-200 bg-emerald-50 text-emerald-900', dot: 'bg-salon-success' },
    skipped: { badge: 'border-red-200 bg-red-50 text-red-900', dot: 'bg-salon-danger' },
  }
  return map[props.status]
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
    :class="styles.badge"
  >
    <span class="h-2 w-2 rounded-full" :class="styles.dot" aria-hidden="true" />
    <span>{{ t(`queue.statuses.${status}`) }}</span>
  </span>
</template>
