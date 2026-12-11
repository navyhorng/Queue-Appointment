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
    <div class="grid gap-3 sm:grid-cols-3">
      <div class="rounded-xl bg-salon-bg p-4">
        <p class="text-xs font-medium text-salon-muted">{{ t('queue.servingNumberLabel') }}</p>
        <p class="mt-1 text-lg font-bold text-salon-primary">
          <template v-if="entry.currentlyServingNumber !== null">
            Q{{ entry.currentlyServingNumber }}
          </template>
          <span v-else class="text-sm font-medium text-salon-muted">
            {{ t('queue.unavailableMetric') }}
          </span>
        </p>
      </div>

      <div class="rounded-xl bg-salon-bg p-4">
        <p class="text-xs font-medium text-salon-muted">{{ t('queue.peopleAheadLabel') }}</p>
        <p class="mt-1 text-lg font-bold text-salon-primary">
          <template v-if="entry.peopleAhead !== null">
            {{ entry.peopleAhead }}
          </template>
          <span v-else class="text-sm font-medium text-salon-muted">
            {{ t('queue.unavailableMetric') }}
          </span>
        </p>
      </div>

      <div class="rounded-xl bg-salon-bg p-4">
        <p class="text-xs font-medium text-salon-muted">{{ t('queue.estimatedWaitLabel') }}</p>
        <p class="mt-1 text-lg font-bold text-salon-primary">
          <template v-if="entry.estimatedWaitMinutes !== null">
            ~{{ t('common.minutes', { count: entry.estimatedWaitMinutes }) }}
          </template>
          <span v-else class="text-sm font-medium text-salon-muted">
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
