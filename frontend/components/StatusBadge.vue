<script setup lang="ts">
import type { AppointmentStatus } from '~/types/appointment'

const props = defineProps<{
  status: AppointmentStatus
  label?: string
}>()

const badgeClasses = computed(() => {
  const map: Record<AppointmentStatus, string> = {
    pending: 'bg-amber-100 text-amber-800 border-amber-200',
    confirmed: 'bg-sky-100 text-sky-800 border-sky-200',
    checked_in: 'bg-indigo-100 text-indigo-800 border-indigo-200',
    serving: 'bg-purple-100 text-purple-800 border-purple-200',
    completed: 'bg-emerald-100 text-emerald-800 border-emerald-200',
    cancelled: 'bg-slate-100 text-slate-700 border-slate-200',
    rejected: 'bg-rose-100 text-rose-800 border-rose-200',
    no_show: 'bg-orange-100 text-orange-800 border-orange-200',
  }

  return map[props.status]
})

const displayLabel = computed(() => {
  if (props.label) return props.label
  return props.status.replace('_', ' ')
})
</script>

<template>
  <span
    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize"
    :class="badgeClasses"
  >
    {{ displayLabel }}
  </span>
</template>
