<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import { formatPhnomPenhDate, formatUsd } from '~/utils/date'

defineProps<{
  appointment: Appointment
  canCancel: boolean
}>()

const emit = defineEmits<{
  cancel: [appointment: Appointment]
}>()

const { t, locale } = useLocale()
</script>

<template>
  <article class="rounded-card border border-salon-border bg-white p-5 shadow-xs">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
          <span class="rounded-md bg-salon-bg px-2 py-0.5 font-mono text-xs font-semibold text-salon-muted">
            {{ t('common.reference', { id: appointment.id }) }}
          </span>
          <span
            v-if="appointment.queue_number !== null"
            class="rounded-md bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-800"
          >
            Q{{ appointment.queue_number }}
          </span>
          <AppointmentStatus :status="appointment.status" />
        </div>

        <h2 class="text-base font-bold text-salon-primary">
          {{ appointment.service_name }}
        </h2>

        <p class="text-sm text-salon-muted">
          {{ formatPhnomPenhDate(appointment.appointment_date, locale) }} •
          {{ appointment.start_time }} – {{ appointment.end_time }}
        </p>

        <p class="text-xs font-medium text-salon-primary/80">
          {{ formatUsd(appointment.service_price_formatted) }} •
          {{ t('common.minutes', { count: appointment.service_duration_minutes }) }}
        </p>
      </div>

      <div class="flex w-full flex-wrap items-center gap-2 pt-2 sm:w-auto sm:pt-0">
        <NuxtLink
          :to="`/appointments/${appointment.id}`"
          class="inline-flex min-h-[42px] flex-1 items-center justify-center rounded-xl border border-salon-border bg-white px-4 py-2 text-xs font-semibold text-salon-primary hover:bg-salon-bg sm:flex-initial"
        >
          {{ t('common.viewDetails') }}
        </NuxtLink>

        <button
          v-if="canCancel"
          type="button"
          class="inline-flex min-h-[42px] flex-1 items-center justify-center rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-salon-danger hover:bg-red-50 sm:flex-initial"
          @click="emit('cancel', appointment)"
        >
          {{ t('appointments.cancelAction') }}
        </button>
      </div>
    </div>

    <p v-if="appointment.rejection_reason" class="mt-3 rounded-xl bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
      <span class="font-semibold">{{ t('appointments.rejectionReasonLabel') }}:</span>
      {{ appointment.rejection_reason }}
    </p>

    <p v-if="appointment.cancellation_reason" class="mt-3 rounded-xl bg-salon-bg px-3.5 py-2.5 text-xs text-salon-muted">
      <span class="font-semibold text-salon-primary">{{ t('appointments.cancellationReasonLabel') }}:</span>
      {{ appointment.cancellation_reason }}
    </p>
  </article>
</template>
