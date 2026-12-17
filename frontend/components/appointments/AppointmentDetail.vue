<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import { formatPhnomPenhDate, formatPhnomPenhTimeFromIso, formatUsd } from '~/utils/date'

const props = defineProps<{
  appointment: Appointment
  canCancel: boolean
}>()

const emit = defineEmits<{
  cancel: [appointment: Appointment]
}>()

const { t, locale, serviceName } = useLocale()

interface TimelineItem {
  label: string
  time: string | null
  done: boolean
}

const timeline = computed<TimelineItem[]>(() => {
  const appt = props.appointment
  const items: TimelineItem[] = [
    {
      label: t('appointments.timelineBooked'),
      time: formatPhnomPenhTimeFromIso(appt.created_at, locale.value),
      done: true,
    },
  ]

  if (appt.checked_in_at) {
    items.push({
      label: t('appointments.timelineCheckedIn'),
      time: formatPhnomPenhTimeFromIso(appt.checked_in_at, locale.value),
      done: true,
    })
  }
  if (appt.called_at) {
    items.push({
      label: t('appointments.timelineCalled'),
      time: formatPhnomPenhTimeFromIso(appt.called_at, locale.value),
      done: true,
    })
  }
  if (appt.started_at) {
    items.push({
      label: t('appointments.timelineStarted'),
      time: formatPhnomPenhTimeFromIso(appt.started_at, locale.value),
      done: true,
    })
  }
  if (appt.completed_at) {
    items.push({
      label: t('appointments.timelineCompleted'),
      time: formatPhnomPenhTimeFromIso(appt.completed_at, locale.value),
      done: true,
    })
  }
  if (appt.cancelled_at) {
    items.push({
      label: t('appointments.timelineCancelled'),
      time: formatPhnomPenhTimeFromIso(appt.cancelled_at, locale.value),
      done: true,
    })
  }

  return items
})
</script>

<template>
  <div class="space-y-5">
    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs space-y-5">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1.5">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-salon-bg px-2.5 py-1 font-mono text-xs font-bold text-salon-muted">
              {{ t('common.reference', { id: appointment.id }) }}
            </span>
            <span
              v-if="appointment.queue_number !== null"
              class="rounded-md bg-teal-50 px-2.5 py-1 text-xs font-bold text-teal-800"
            >
              Q{{ appointment.queue_number }}
            </span>
            <AppointmentStatus :status="appointment.status" />
          </div>
          <h1 class="text-2xl font-bold text-salon-primary">{{ serviceName(appointment) }}</h1>
        </div>

        <span class="text-xl font-bold text-salon-accent">
          {{ formatUsd(appointment.service_price_formatted) }}
        </span>
      </div>

      <div class="rounded-xl border border-salon-border bg-salon-bg p-4">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-salon-muted">
          {{ t('appointments.bookingInfo') }}
        </h2>
        <dl class="mt-3 divide-y divide-salon-border/70 text-sm">
          <div class="flex justify-between gap-4 py-2 first:pt-0">
            <dt class="text-salon-muted">{{ t('booking.reviewDate') }}</dt>
            <dd class="text-right font-semibold text-salon-primary">
              {{ formatPhnomPenhDate(appointment.appointment_date, locale) }}
            </dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-salon-muted">{{ t('booking.reviewTime') }}</dt>
            <dd class="text-right font-semibold text-salon-primary">
              {{ appointment.start_time }} – {{ appointment.end_time }} (UTC+7)
            </dd>
          </div>
          <div class="flex justify-between gap-4 py-2 last:pb-0">
            <dt class="text-salon-muted">{{ t('booking.reviewDuration') }}</dt>
            <dd class="text-right font-semibold text-salon-primary">
              {{ t('common.minutes', { count: appointment.service_duration_minutes }) }}
            </dd>
          </div>
        </dl>
      </div>

      <p
        v-if="appointment.status === 'confirmed'"
        class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-900"
      >
        {{ t('appointments.checkInHint') }}
      </p>

      <div v-if="appointment.notes" class="rounded-xl bg-salon-bg px-4 py-3 text-sm text-salon-primary">
        <p class="text-xs font-semibold text-salon-muted">{{ t('appointments.notesLabel') }}</p>
        <p class="mt-1">{{ appointment.notes }}</p>
      </div>

      <div v-if="appointment.rejection_reason" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="text-xs font-semibold">{{ t('appointments.rejectionReasonLabel') }}</p>
        <p class="mt-1">{{ appointment.rejection_reason }}</p>
      </div>

      <div v-if="appointment.cancellation_reason" class="rounded-xl bg-salon-bg px-4 py-3 text-sm text-salon-muted">
        <p class="text-xs font-semibold text-salon-primary">{{ t('appointments.cancellationReasonLabel') }}</p>
        <p class="mt-1">{{ appointment.cancellation_reason }}</p>
      </div>

      <div class="flex flex-col gap-2.5 pt-1 sm:flex-row">
        <NuxtLink
          v-if="appointment.status === 'checked_in' || appointment.status === 'serving'"
          to="/queue"
          class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
        >
          {{ t('appointments.trackInQueue') }}
        </NuxtLink>

        <button
          v-if="canCancel"
          type="button"
          class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-xl border border-red-200 bg-white px-5 py-2.5 text-sm font-semibold text-salon-danger hover:bg-red-50"
          @click="emit('cancel', appointment)"
        >
          {{ t('appointments.cancelAction') }}
        </button>
      </div>
    </section>

    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs">
      <h2 class="text-base font-bold text-salon-primary">{{ t('appointments.timelineTitle') }}</h2>
      <ol class="mt-4 space-y-3">
        <li
          v-for="(item, index) in timeline"
          :key="index"
          class="flex items-center justify-between gap-3 rounded-xl bg-salon-bg px-4 py-3 text-sm"
        >
          <div class="flex items-center gap-2.5">
            <span class="h-2.5 w-2.5 rounded-full bg-salon-accent" aria-hidden="true" />
            <span class="font-medium text-salon-primary">{{ item.label }}</span>
          </div>
          <span class="text-xs font-medium text-salon-muted">{{ item.time || '—' }}</span>
        </li>
      </ol>
    </section>
  </div>
</template>
