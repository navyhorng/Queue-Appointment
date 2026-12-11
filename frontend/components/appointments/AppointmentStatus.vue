<script setup lang="ts">
import type { AppointmentStatus } from '~/types/appointment'

const props = defineProps<{
  status: AppointmentStatus
}>()

const { t } = useLocale()

const styles = computed(() => {
  const map: Record<AppointmentStatus, { pill: string; dot: string }> = {
    pending: {
      pill: 'border-amber-200 bg-amber-50 text-amber-800',
      dot: 'bg-salon-warning',
    },
    confirmed: {
      pill: 'border-blue-200 bg-blue-50 text-blue-800',
      dot: 'bg-salon-info',
    },
    checked_in: {
      pill: 'border-teal-200 bg-teal-50 text-teal-800',
      dot: 'bg-teal-600',
    },
    serving: {
      pill: 'border-purple-200 bg-purple-50 text-purple-800',
      dot: 'bg-salon-serving',
    },
    completed: {
      pill: 'border-emerald-200 bg-emerald-50 text-emerald-800',
      dot: 'bg-salon-success',
    },
    cancelled: {
      pill: 'border-slate-200 bg-slate-100 text-slate-700',
      dot: 'bg-salon-muted',
    },
    rejected: {
      pill: 'border-red-200 bg-red-50 text-red-800',
      dot: 'bg-salon-danger',
    },
    no_show: {
      pill: 'border-red-200 bg-red-50 text-red-800',
      dot: 'bg-salon-danger',
    },
  }

  return map[props.status]
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold leading-none"
    :class="styles.pill"
  >
    <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="styles.dot" aria-hidden="true" />
    <span>{{ t(`status.${status}`) }}</span>
  </span>
</template>
