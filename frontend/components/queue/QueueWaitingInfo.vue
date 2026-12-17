<script setup lang="ts">
import type { CustomerQueueEntry } from '~/types/queue'

const props = defineProps<{
  entry: CustomerQueueEntry
}>()

const { t } = useLocale()

const hasAnyBackendMetrics = computed(
  () =>
    props.entry.currentlyServingNumber !== null ||
    props.entry.peopleAhead !== null ||
    props.entry.estimatedWaitMinutes !== null,
)
</script>

<template>
  <section class="rounded-card border border-salon-border bg-white p-5 shadow-xs space-y-4">
    <div class="grid grid-cols-3 gap-2.5 sm:gap-3">
      <div class="rounded-xl border border-salon-border/70 bg-salon-bg p-3.5 text-center sm:p-4 sm:text-left">
        <p class="text-[11px] font-semibold text-salon-muted sm:text-xs">
          {{ t('queue.servingNumberLabel') }}
        </p>
        <p class="mt-1.5 text-xl font-bold text-salon-serving sm:text-2xl">
          <template v-if="entry.currentlyServingNumber !== null">
            Q{{ entry.currentlyServingNumber }}
          </template>
          <span v-else class="text-xs font-medium text-salon-muted">
            {{ t('queue.unavailableMetric') }}
          </span>
        </p>
      </div>

      <div class="rounded-xl border border-salon-border/70 bg-salon-bg p-3.5 text-center sm:p-4 sm:text-left">
        <p class="text-[11px] font-semibold text-salon-muted sm:text-xs">
          {{ t('queue.peopleAheadLabel') }}
        </p>
        <p class="mt-1.5 text-xl font-bold text-salon-primary sm:text-2xl">
          <template v-if="entry.peopleAhead !== null">
            {{ entry.peopleAhead }}
          </template>
          <span v-else class="text-xs font-medium text-salon-muted">
            {{ t('queue.unavailableMetric') }}
          </span>
        </p>
      </div>

      <div class="rounded-xl border border-salon-border/70 bg-salon-bg p-3.5 text-center sm:p-4 sm:text-left">
        <div class="flex flex-wrap items-center justify-center gap-1 sm:justify-between">
          <p class="text-[11px] font-semibold text-salon-muted sm:text-xs">
            {{ t('queue.estimatedWaitLabel') }}
          </p>
          <span
            v-if="entry.estimatedWaitMinutes !== null"
            class="hidden rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold text-salon-muted sm:inline"
          >
            {{ t('queue.estimateTag') }}
          </span>
        </div>
        <p class="mt-1.5 text-xl font-bold text-salon-accent sm:text-2xl">
          <template v-if="entry.estimatedWaitMinutes !== null">
            ~{{ t('common.minutes', { count: entry.estimatedWaitMinutes }) }}
          </template>
          <span v-else class="text-xs font-medium text-salon-muted">
            {{ t('queue.unavailableMetric') }}
          </span>
        </p>
      </div>
    </div>

    <p v-if="!hasAnyBackendMetrics" class="text-xs text-salon-muted">
      {{ t('queue.metricsDisclaimer') }}
    </p>
  </section>
</template>
