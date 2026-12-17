<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import { extractApiError, formatPhnomPenhDate } from '~/utils/date'

definePageMeta({
  layout: 'customer',
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const route = useRoute()
const { t, locale, serviceName } = useLocale()
const { fetchAppointmentById, cancelAppointment, canCustomerCancel } = useAppointments()

const appointment = ref<Appointment | null>(null)
const loading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')
const feedbackMessage = ref('')

const cancelOpen = ref(false)
const cancelReason = ref('')
const cancelLoading = ref(false)
const cancelError = ref('')

async function loadAppointment() {
  loading.value = true
  notFound.value = false
  errorMessage.value = ''

  const id = Number(route.params.id)
  if (!Number.isInteger(id) || id <= 0) {
    notFound.value = true
    loading.value = false
    return
  }

  try {
    appointment.value = await fetchAppointmentById(id)
  } catch (err: unknown) {
    const parsed = extractApiError(err, t('common.somethingWentWrong'))
    if (parsed.statusCode === 404 || parsed.statusCode === 403) {
      notFound.value = true
    } else {
      errorMessage.value = parsed.message
    }
  } finally {
    loading.value = false
  }
}

async function handleConfirmCancel() {
  if (!appointment.value || cancelLoading.value) return

  cancelLoading.value = true
  cancelError.value = ''

  try {
    appointment.value = await cancelAppointment(appointment.value.id, cancelReason.value)
    cancelOpen.value = false
    cancelReason.value = ''
    feedbackMessage.value = t('appointments.cancelSuccess')
  } catch (err: unknown) {
    cancelError.value = extractApiError(err, t('common.somethingWentWrong')).message
  } finally {
    cancelLoading.value = false
  }
}

onMounted(loadAppointment)
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-4">
    <NuxtLink
      to="/appointments"
      class="inline-flex items-center gap-1.5 text-sm font-medium text-salon-muted hover:text-salon-primary"
    >
      <span aria-hidden="true">←</span>
      <span>{{ t('appointments.detailBack') }}</span>
    </NuxtLink>

    <div
      v-if="feedbackMessage"
      role="status"
      class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
    >
      {{ feedbackMessage }}
    </div>

    <div v-if="loading" class="space-y-4">
      <div class="h-64 animate-pulse rounded-card border border-salon-border bg-white" />
      <div class="h-36 animate-pulse rounded-card border border-salon-border bg-white" />
    </div>

    <div
      v-else-if="notFound"
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
    >
      <h1 class="text-lg font-bold text-salon-primary">{{ t('appointments.notFoundTitle') }}</h1>
      <p class="mt-1 text-sm text-salon-muted">{{ t('appointments.notFoundBody') }}</p>
      <NuxtLink
        to="/appointments"
        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white"
      >
        {{ t('appointments.detailBack') }}
      </NuxtLink>
    </div>

    <div
      v-else-if="errorMessage"
      role="alert"
      class="rounded-card border border-red-200 bg-red-50 p-5 text-sm text-red-800"
    >
      <p>{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-3 rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-800"
        @click="loadAppointment"
      >
        {{ t('common.retry') }}
      </button>
    </div>

    <AppointmentDetail
      v-else-if="appointment"
      :appointment="appointment"
      :can-cancel="canCustomerCancel(appointment)"
      @cancel="cancelError = ''; cancelOpen = true"
    />

    <ConfirmDialog
      :open="cancelOpen"
      :title="t('appointments.cancelDialogTitle')"
      :description="
        appointment
          ? t('appointments.cancelDialogBody', {
              service: serviceName(appointment),
              date: formatPhnomPenhDate(appointment.appointment_date, locale),
              time: appointment.start_time,
            })
          : ''
      "
      :confirm-label="cancelLoading ? t('common.loading') : t('appointments.cancelConfirm')"
      :cancel-label="t('appointments.cancelKeeping')"
      :loading="cancelLoading"
      danger
      @confirm="handleConfirmCancel"
      @cancel="cancelOpen = false"
    >
      <div class="space-y-2">
        <p
          v-if="cancelError"
          role="alert"
          class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800"
        >
          {{ cancelError }}
        </p>

        <label for="cancel-reason-detail" class="block text-xs font-semibold text-salon-primary">
          {{ t('appointments.cancelReasonLabel') }}
          <span class="font-normal text-salon-muted">({{ t('common.optional') }})</span>
        </label>
        <input
          id="cancel-reason-detail"
          v-model="cancelReason"
          type="text"
          maxlength="500"
          :placeholder="t('appointments.cancelReasonPlaceholder')"
          class="min-h-[42px] w-full rounded-xl border border-salon-border bg-white px-3 py-2 text-sm text-salon-primary focus:border-salon-accent focus:outline-none"
        >
      </div>
    </ConfirmDialog>
  </div>
</template>
