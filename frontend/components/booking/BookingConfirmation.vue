<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import { formatPhnomPenhDate, formatUsd } from '~/utils/date'

defineProps<{
  appointment: Appointment
}>()

const { t, locale, serviceName } = useLocale()
</script>

<template>
  <div class="rounded-card border border-salon-border bg-white p-6 shadow-xs sm:p-8">
    <div class="flex flex-col items-center text-center">
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-salon-success">
        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
      </div>

      <h1 class="mt-4 text-2xl font-bold text-salon-primary">
        {{ t('booking.confirmationTitle') }}
      </h1>
      <p class="mt-2 max-w-md text-sm text-salon-muted">
        {{ t('booking.confirmationSubtitle') }}
      </p>

      <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
        <span class="rounded-full bg-salon-bg px-3 py-1 font-mono text-xs font-bold text-salon-primary">
          {{ t('common.reference', { id: appointment.id }) }}
        </span>
        <AppointmentStatus :status="appointment.status" />
      </div>
    </div>

    <div class="mt-6 rounded-xl border border-salon-border bg-salon-bg p-4">
      <dl class="divide-y divide-salon-border/70 text-sm">
        <div class="flex items-start justify-between gap-4 py-2 first:pt-0">
          <dt class="text-salon-muted">{{ t('booking.reviewService') }}</dt>
          <dd class="text-right font-semibold text-salon-primary">{{ serviceName(appointment) }}</dd>
        </div>
        <div class="flex items-start justify-between gap-4 py-2">
          <dt class="text-salon-muted">{{ t('booking.reviewDate') }}</dt>
          <dd class="text-right font-semibold text-salon-primary">
            {{ formatPhnomPenhDate(appointment.appointment_date, locale) }}
          </dd>
        </div>
        <div class="flex items-start justify-between gap-4 py-2">
          <dt class="text-salon-muted">{{ t('booking.reviewTime') }}</dt>
          <dd class="text-right font-semibold text-salon-primary">
            {{ appointment.start_time }} – {{ appointment.end_time }} (UTC+7)
          </dd>
        </div>
        <div class="flex items-start justify-between gap-4 py-2 last:pb-0">
          <dt class="text-salon-muted">{{ t('booking.reviewPrice') }}</dt>
          <dd class="text-right font-bold text-salon-accent">
            {{ formatUsd(appointment.service_price_formatted) }}
          </dd>
        </div>
      </dl>
    </div>

    <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900">
      {{ t('booking.confirmationStatusNote') }}
    </p>

    <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
      <NuxtLink
        :to="`/appointments/${appointment.id}`"
        class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
      >
        {{ t('common.viewDetails') }}
      </NuxtLink>
      <NuxtLink
        to="/appointments"
        class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
      >
        {{ t('booking.confirmationNextAppointments') }}
      </NuxtLink>
    </div>
  </div>
</template>
