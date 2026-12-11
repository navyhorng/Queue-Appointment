<script setup lang="ts">
import type { CustomerQueueStatus } from '~/types/queue'

const props = defineProps<{
  status: CustomerQueueStatus
}>()

const { t } = useLocale()

const orderedSteps = computed(() => [
  { key: 'waiting' as const, label: t('queue.statuses.waiting') },
  { key: 'called' as const, label: t('queue.statuses.called') },
  { key: 'serving' as const, label: t('queue.statuses.serving') },
  { key: 'completed' as const, label: t('queue.statuses.completed') },
])

const activeIndex = computed(() => {
  if (props.status === 'skipped') return -1
  return orderedSteps.value.findIndex((s) => s.key === props.status)
})
</script>

<template>
  <section
    v-if="status !== 'skipped'"
    aria-label="Queue progress"
    class="rounded-card border border-salon-border bg-white p-5 shadow-xs"
  >
    <ol class="grid grid-cols-4 gap-2">
      <li
        v-for="(step, idx) in orderedSteps"
        :key="step.key"
        class="flex flex-col items-center text-center"
      >
        <span
          class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold"
          :class="[
            idx < activeIndex
              ? 'bg-salon-success text-white'
              : idx === activeIndex
                ? 'bg-salon-accent text-white ring-4 ring-salon-accent/20'
                : 'border border-salon-border bg-salon-bg text-salon-muted',
          ]"
        >
          {{ idx + 1 }}
        </span>
        <span
          class="mt-2 text-[11px] font-semibold sm:text-xs"
          :class="idx <= activeIndex ? 'text-salon-primary' : 'text-salon-muted'"
        >
          {{ step.label }}
        </span>
      </li>
    </ol>
  </section>
</template>
