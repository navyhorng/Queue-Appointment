<script setup lang="ts">
import type { Appointment } from '~/types/appointment'

definePageMeta({
  layout: 'customer',
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const route = useRoute()
const { t } = useLocale()
const { lastConfirmedAppointment } = useBooking()
const { fetchAppointmentById } = useAppointments()

const appointment = ref<Appointment | null>(lastConfirmedAppointment.value)
const loading = ref(false)

onMounted(async () => {
  const queryId = Number(route.query.id)
  if (!appointment.value && Number.isInteger(queryId) && queryId > 0) {
    loading.value = true
    try {
      appointment.value = await fetchAppointmentById(queryId)
    } catch {
      appointment.value = null
    } finally {
      loading.value = false
    }
  }
})
</script>

<template>
  <div class="mx-auto max-w-2xl">
    <div v-if="loading" class="h-64 animate-pulse rounded-card border border-salon-border bg-white" />

    <BookingConfirmation v-else-if="appointment" :appointment="appointment" />

    <div
      v-else
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
    >
      <h1 class="text-lg font-bold text-salon-primary">{{ t('booking.confirmationMissingTitle') }}</h1>
      <p class="mt-2 text-sm text-salon-muted">{{ t('booking.confirmationMissingBody') }}</p>
      <NuxtLink
        to="/appointments"
        class="mt-5 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
      >
        {{ t('booking.confirmationNextAppointments') }}
      </NuxtLink>
    </div>
  </div>
</template>
