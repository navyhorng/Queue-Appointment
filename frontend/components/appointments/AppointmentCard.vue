<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import { formatUsd } from '~/utils/date'

const props = defineProps<{
  appointment: Appointment
  canCancel: boolean
}>()

const emit = defineEmits<{
  cancel: [appointment: Appointment]
}>()

const { t, locale, serviceName } = useLocale()

const dateBadge = computed(() => {
  const parsed = new Date(`${props.appointment.appointment_date}T12:00:00+07:00`)
  if (Number.isNaN(parsed.getTime())) {
    return { month: '', day: props.appointment.appointment_date, weekday: '' }
  }
  const tag = locale.value === 'km' ? 'km-KH' : 'en-US'
  return {
    month: new Intl.DateTimeFormat(tag, { timeZone: 'Asia/Phnom_Penh', month: 'short' }).format(parsed),
    day: new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Phnom_Penh', day: '2-digit' }).format(parsed),
    weekday: new Intl.DateTimeFormat(tag, { timeZone: 'Asia/Phnom_Penh', weekday: 'short' }).format(parsed),
  }
})
</script>

<template>
  <article class="rounded-card border border-salon-border bg-white p-4 shadow-xs transition hover:border-salon-primary/25 sm:p-5">
    <div class="flex items-start gap-3.5 sm:gap-4">
      <!-- Calendar Date Tile -->
      <div class="flex w-14 shrink-0 flex-col items-center justify-center rounded-2xl border border-salon-border bg-[#F4ECE2] px-2 py-2.5 text-center sm:w-16">
        <span class="text-[10px] font-bold uppercase tracking-wide text-salon-accent">
          {{ dateBadge.month }}
        </span>
        <span class="text-xl font-bold leading-tight text-salon-primary">
          {{ dateBadge.day }}
        </span>
        <span class="text-[10px] font-medium text-salon-muted">
          {{ dateBadge.weekday }}
        </span>
      </div>

      <div class="min-w-0 flex-1 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-1.5">
            <AppointmentStatus :status="appointment.status" />
            <span
              v-if="appointment.queue_number !== null"
              class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-800"
            >
              Q{{ appointment.queue_number }}
            </span>
          </div>

          <span class="font-mono text-xs font-semibold text-salon-muted">
            {{ t('common.reference', { id: appointment.id }) }}
          </span>
        </div>

        <div>
          <h2 class="text-base font-bold leading-snug text-salon-primary">
            {{ serviceName(appointment) }}
          </h2>
          <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-salon-muted sm:text-sm">
            <span class="font-semibold text-salon-primary/85">
              {{ appointment.start_time }} – {{ appointment.end_time }}
            </span>
            <span aria-hidden="true">•</span>
            <span>{{ formatUsd(appointment.service_price_formatted) }}</span>
            <span aria-hidden="true">•</span>
            <span>{{ t('common.minutes', { count: appointment.service_duration_minutes }) }}</span>
          </p>
        </div>

        <p v-if="appointment.rejection_reason" class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-800">
          <span class="font-semibold">{{ t('appointments.rejectionReasonLabel') }}:</span>
          {{ appointment.rejection_reason }}
        </p>

        <p v-if="appointment.cancellation_reason" class="rounded-xl bg-salon-bg px-3 py-2 text-xs text-salon-muted">
          <span class="font-semibold text-salon-primary">{{ t('appointments.cancellationReasonLabel') }}:</span>
          {{ appointment.cancellation_reason }}
        </p>

        <div class="flex flex-wrap items-center gap-2 pt-1">
          <NuxtLink
            :to="`/appointments/${appointment.id}`"
            class="inline-flex min-h-[40px] flex-1 items-center justify-center rounded-xl border border-salon-border bg-white px-3.5 py-2 text-xs font-semibold text-salon-primary transition hover:bg-salon-bg sm:flex-initial"
          >
            {{ t('common.viewDetails') }}
          </NuxtLink>

          <NuxtLink
            v-if="appointment.status === 'checked_in' || appointment.status === 'serving'"
            to="/queue"
            class="inline-flex min-h-[40px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-salon-accent-hover sm:flex-initial"
          >
            {{ t('home.trackQueueAction') }}
          </NuxtLink>

          <button
            v-if="canCancel"
            type="button"
            class="inline-flex min-h-[40px] flex-1 items-center justify-center rounded-xl border border-red-200 bg-white px-3.5 py-2 text-xs font-semibold text-salon-danger transition hover:bg-red-50 sm:flex-initial"
            @click="emit('cancel', appointment)"
          >
            {{ t('appointments.cancelAction') }}
          </button>
        </div>
      </div>
    </div>
  </article>
</template>
