<script setup lang="ts">
import type { CustomerQueueEntry } from '~/types/queue'
import { formatPhnomPenhDate, formatPhnomPenhTimeFromIso } from '~/utils/date'

defineProps<{
  entry: CustomerQueueEntry
}>()

const { t, locale } = useLocale()
</script>

<template>
  <section class="overflow-hidden rounded-card border border-salon-border bg-white shadow-xs">
    <div class="bg-salon-primary px-6 py-6 text-white">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="text-xs font-medium uppercase tracking-wider text-white/75">
            {{ t('queue.ticketLabel') }}
          </p>
          <p class="mt-1 text-5xl font-bold tracking-tight">
            Q{{ entry.queueNumber }}
          </p>
        </div>

        <QueueStatus :status="entry.status" />
      </div>

      <p class="mt-4 text-xs text-white/80">
        {{ t('queue.queueDateLabel') }}: {{ formatPhnomPenhDate(entry.queueDate, locale) }}
      </p>
    </div>

    <div class="space-y-4 p-6">
      <div
        class="rounded-xl border px-4 py-3.5 text-sm"
        :class="
          entry.status === 'called'
            ? 'border-blue-200 bg-blue-50 text-blue-900'
            : entry.status === 'serving'
              ? 'border-purple-200 bg-purple-50 text-purple-900'
              : entry.status === 'completed'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                : entry.status === 'skipped'
                  ? 'border-red-200 bg-red-50 text-red-900'
                  : 'border-amber-200 bg-amber-50 text-amber-900'
        "
      >
        {{ t(`queue.guidance.${entry.status}`) }}
      </div>

      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-xl bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.serviceLabel') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">{{ entry.appointment.service_name }}</dd>
        </div>

        <div class="rounded-xl bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.scheduledSlot') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">
            {{ entry.appointment.start_time }} – {{ entry.appointment.end_time }} (UTC+7)
          </dd>
        </div>

        <div v-if="entry.appointment.checked_in_at" class="rounded-xl bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.checkedInAt') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">
            {{ formatPhnomPenhTimeFromIso(entry.appointment.checked_in_at, locale) }}
          </dd>
        </div>

        <div v-if="entry.appointment.started_at" class="rounded-xl bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.startedAt') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">
            {{ formatPhnomPenhTimeFromIso(entry.appointment.started_at, locale) }}
          </dd>
        </div>
      </dl>

      <div class="pt-1">
        <NuxtLink
          :to="`/appointments/${entry.appointment.id}`"
          class="inline-flex min-h-[42px] items-center justify-center rounded-xl border border-salon-border bg-white px-4 py-2 text-xs font-semibold text-salon-primary hover:bg-salon-bg"
        >
          {{ t('queue.viewAppointmentCta') }}
        </NuxtLink>
      </div>
    </div>
  </section>
</template>
