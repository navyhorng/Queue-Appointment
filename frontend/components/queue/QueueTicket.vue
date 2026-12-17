<script setup lang="ts">
import type { CustomerQueueEntry } from '~/types/queue'
import { formatPhnomPenhDate, formatPhnomPenhTimeFromIso } from '~/utils/date'

defineProps<{
  entry: CustomerQueueEntry
}>()

const { t, locale, serviceName } = useLocale()
</script>

<template>
  <section class="overflow-hidden rounded-card border border-salon-border bg-white shadow-sm">
    <!-- Top Boarding-Pass Header -->
    <div class="relative bg-salon-primary px-6 pb-7 pt-6 text-white">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-white/90">
          <span class="h-1.5 w-1.5 rounded-full bg-salon-accent" aria-hidden="true" />
          {{ t('queue.liveBadge') }}
        </span>
        <QueueStatus :status="entry.status" />
      </div>

      <div class="mt-5 flex items-end justify-between gap-4">
        <div>
          <p class="text-xs font-medium uppercase tracking-wider text-white/70">
            {{ t('queue.ticketLabel') }}
          </p>
          <p class="mt-1 text-5xl font-bold tracking-tight sm:text-6xl">
            Q{{ entry.queueNumber }}
          </p>
        </div>

        <div class="text-right">
          <p class="text-[11px] text-white/70">{{ t('queue.queueDateLabel') }}</p>
          <p class="mt-0.5 text-sm font-semibold text-white">
            {{ formatPhnomPenhDate(entry.queueDate, locale) }}
          </p>
        </div>
      </div>
    </div>

    <!-- Perforated Ticket Tear-Line Divider -->
    <div class="relative flex items-center bg-white">
      <span class="-ml-3 h-6 w-6 shrink-0 rounded-full border border-salon-border bg-salon-bg" aria-hidden="true" />
      <div class="h-px flex-1 border-t-2 border-dashed border-salon-border" aria-hidden="true" />
      <span class="-mr-3 h-6 w-6 shrink-0 rounded-full border border-salon-border bg-salon-bg" aria-hidden="true" />
    </div>

    <!-- Lower Ticket Details & Guidance -->
    <div class="space-y-4 px-6 pb-6 pt-4">
      <div
        class="rounded-xl border px-4 py-3.5 text-sm leading-relaxed"
        :class="
          entry.status === 'called'
            ? 'border-blue-200 bg-blue-50 text-blue-950'
            : entry.status === 'serving'
              ? 'border-purple-200 bg-purple-50 text-purple-950'
              : entry.status === 'completed'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-950'
                : entry.status === 'skipped'
                  ? 'border-red-200 bg-red-50 text-red-950'
                  : 'border-amber-200 bg-amber-50 text-amber-950'
        "
      >
        {{ t(`queue.guidance.${entry.status}`) }}
      </div>

      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-xl border border-salon-border/60 bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.serviceLabel') }}</dt>
          <dd class="mt-0.5 font-bold text-salon-primary">{{ serviceName(entry.appointment) }}</dd>
        </div>

        <div class="rounded-xl border border-salon-border/60 bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.scheduledSlot') }}</dt>
          <dd class="mt-0.5 font-bold text-salon-primary">
            {{ entry.appointment.start_time }} – {{ entry.appointment.end_time }} (UTC+7)
          </dd>
        </div>

        <div v-if="entry.appointment.checked_in_at" class="rounded-xl border border-salon-border/60 bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.checkedInAt') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">
            {{ formatPhnomPenhTimeFromIso(entry.appointment.checked_in_at, locale) }}
          </dd>
        </div>

        <div v-if="entry.appointment.started_at" class="rounded-xl border border-salon-border/60 bg-salon-bg px-4 py-3">
          <dt class="text-xs text-salon-muted">{{ t('queue.startedAt') }}</dt>
          <dd class="mt-0.5 font-semibold text-salon-primary">
            {{ formatPhnomPenhTimeFromIso(entry.appointment.started_at, locale) }}
          </dd>
        </div>
      </dl>

      <div class="pt-1">
        <NuxtLink
          :to="`/appointments/${entry.appointment.id}`"
          class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-salon-border bg-white px-4 py-2 text-xs font-semibold text-salon-primary transition hover:bg-salon-bg sm:w-auto"
        >
          {{ t('queue.viewAppointmentCta') }} →
        </NuxtLink>
      </div>
    </div>
  </section>
</template>
