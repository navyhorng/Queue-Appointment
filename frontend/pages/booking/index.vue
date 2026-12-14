<script setup lang="ts">
import type { AvailabilityResponse, AvailabilitySlot } from '~/types/appointment'
import type { Service } from '~/types/service'
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const telegram = auth.inTelegram ? useTelegram().app() : undefined
const { t } = useLocale()
const { fetchServices } = useServices()
const { draft, selectService, setDate, selectSlot, setStep, fetchAvailability, submitBooking } = useBooking()

const services = ref<Service[]>([])
const loadingServices = ref(true)
const servicesError = ref('')

const availability = ref<AvailabilityResponse | null>(null)
const loadingSlots = ref(false)
const slotError = ref('')

const stepError = ref('')
const fieldErrors = ref<Record<string, string[]>>({})
const submitting = ref(false)
let availabilityRequest = 0

const selectedService = computed(() =>
  services.value.find((svc) => svc.id === draft.value.serviceId) ?? null,
)

function canVisitStep(step: 1 | 2 | 3 | 4): boolean {
  if (step === 1) return true
  if (step === 2) return Boolean(draft.value.serviceId)
  if (step === 3) return Boolean(draft.value.serviceId && draft.value.date && draft.value.startTime)
  return Boolean(draft.value.serviceId && draft.value.date && draft.value.startTime && auth.isAuthenticated && auth.role === 'customer')
}

async function loadServices() {
  loadingServices.value = true
  servicesError.value = ''

  try {
    services.value = await fetchServices()

    const queryServiceId = Number(route.query.service_id)
    if (queryServiceId && services.value.some((s) => s.id === queryServiceId)) {
      selectService(queryServiceId)
      if (draft.value.step === 1) {
        setStep(2)
      }
    } else if (draft.value.serviceId && !services.value.some((s) => s.id === draft.value.serviceId)) {
      draft.value.serviceId = null
      setStep(1)
    }
  } catch (err: unknown) {
    servicesError.value = extractApiError(err, t('services.errorTitle')).message
  } finally {
    loadingServices.value = false
  }
}

async function loadAvailability() {
  const requestId = ++availabilityRequest
  if (!draft.value.serviceId || !draft.value.date) {
    availability.value = null
    loadingSlots.value = false
    return
  }

  loadingSlots.value = true
  slotError.value = ''

  try {
    const data = await fetchAvailability(draft.value.serviceId, draft.value.date)
    if (requestId !== availabilityRequest) return
    availability.value = data

    // Keep previously chosen slot only if still available on backend
    if (draft.value.startTime) {
      const stillValid = data.slots.find(
        (s) => s.start_time === draft.value.startTime && s.available,
      )
      if (!stillValid) {
        selectSlot('', '')
        if (draft.value.step > 2) {
          setStep(2)
          stepError.value = t('booking.slotUnavailableError')
        }
      }
    }
  } catch (err: unknown) {
    if (requestId !== availabilityRequest) return
    availability.value = null
    slotError.value = extractApiError(err, t('common.somethingWentWrong')).message
  } finally {
    if (requestId === availabilityRequest) loadingSlots.value = false
  }
}

watch(
  () => [draft.value.serviceId, draft.value.date],
  () => {
    loadAvailability()
  },
)

function handleSelectService(service: Service) {
  stepError.value = ''
  selectService(service.id)
  setStep(2)
}

function handleSelectSlot(slot: AvailabilitySlot) {
  stepError.value = ''
  selectSlot(slot.start_time, slot.end_time)
}

function goNext() {
  stepError.value = ''

  if (draft.value.step === 1) {
    if (!draft.value.serviceId) {
      stepError.value = t('booking.selectServiceRequired')
      return
    }
    setStep(2)
    return
  }

  if (draft.value.step === 2) {
    if (!draft.value.startTime) {
      stepError.value = t('booking.selectSlotRequired')
      return
    }
    setStep(3)
    return
  }

  if (draft.value.step === 3) {
    setStep(4)
  }
}

function goBack() {
  if (submitting.value) return
  stepError.value = ''
  if (draft.value.step > 1) {
    setStep((draft.value.step - 1) as 1 | 2 | 3 | 4)
  }
}

async function handleSubmit() {
  if (submitting.value) return
  if (!auth.isAuthenticated || auth.role !== 'customer') return

  submitting.value = true
  stepError.value = ''
  fieldErrors.value = {}

  try {
    const created = await submitBooking()
    await router.push(`/booking/confirmation?id=${created.id}`)
  } catch (err: unknown) {
    const parsed = extractApiError(err, t('common.somethingWentWrong'))
    fieldErrors.value = parsed.fieldErrors

    if (parsed.statusCode === 409) {
      stepError.value = parsed.message || t('booking.slotUnavailableError')
      setStep(2)
      await loadAvailability()
    } else {
      stepError.value = parsed.message
    }
  } finally {
    submitting.value = false
  }
}

function refreshOnResume() {
  if (!document.hidden && !submitting.value && !loadingSlots.value && draft.value.serviceId) {
    loadAvailability()
  }
}

watch(() => draft.value.step, (step) => {
  if (step > 1) telegram?.BackButton?.show()
  else telegram?.BackButton?.hide()
})

onBeforeUnmount(() => {
  ++availabilityRequest
  if (!telegram) return
  telegram.BackButton?.offClick(goBack)
  telegram.BackButton?.hide()
  telegram.offEvent('activated', refreshOnResume)
  document.removeEventListener('visibilitychange', refreshOnResume)
})

onMounted(async () => {
  if (telegram) {
    telegram.BackButton?.onClick(goBack)
    if (draft.value.step > 1) telegram.BackButton?.show()
    telegram.onEvent('activated', refreshOnResume)
    document.addEventListener('visibilitychange', refreshOnResume)
  }
  if (!auth.initialized) {
    await auth.fetchUser()
  }
  await loadServices()
  if (draft.value.serviceId && draft.value.date && !loadingSlots.value) {
    await loadAvailability()
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">{{ t('booking.title') }}</h1>
      <p class="mt-1 text-sm text-salon-muted">{{ t('booking.subtitle') }}</p>
    </div>

    <BookingStepper
      :current-step="draft.step"
      :can-visit-step="canVisitStep"
      @select="(s) => { stepError = ''; setStep(s) }"
    />

    <div
      v-if="stepError"
      role="alert"
      class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
    >
      {{ stepError }}
    </div>

    <!-- Step 1: Select Service -->
    <section v-if="draft.step === 1" class="space-y-4">
      <div>
        <h2 class="text-lg font-bold text-salon-primary">{{ t('booking.stepServiceTitle') }}</h2>
        <p class="mt-0.5 text-sm text-salon-muted">{{ t('booking.stepServiceHint') }}</p>
      </div>

      <ServiceList
        :services="services"
        :loading="loadingServices"
        :error="servicesError"
        selectable
        :selected-id="draft.serviceId"
        @retry="loadServices"
        @select="handleSelectService"
      />
    </section>

    <!-- Step 2: Select Date & Time -->
    <section
      v-else-if="draft.step === 2"
      class="space-y-6 rounded-card border border-salon-border bg-white p-5 shadow-xs sm:p-6"
    >
      <div>
        <h2 class="text-lg font-bold text-salon-primary">{{ t('booking.stepDatetimeTitle') }}</h2>
        <p class="mt-0.5 text-sm text-salon-muted">{{ t('booking.stepDatetimeHint') }}</p>
      </div>

      <div
        v-if="selectedService"
        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-salon-border bg-salon-bg px-4 py-3 text-sm"
      >
        <span class="font-semibold text-salon-primary">{{ selectedService.name }}</span>
        <span class="text-xs font-semibold text-salon-accent">
          {{ t('common.minutes', { count: selectedService.duration_minutes }) }}
        </span>
      </div>

      <BookingDatePicker
        :model-value="draft.date"
        :error="fieldErrors.appointment_date?.[0]"
        @update:model-value="setDate"
      />

      <BookingTimeSlots
        :availability="availability"
        :selected-start-time="draft.startTime"
        :loading="loadingSlots"
        :error="slotError"
        :field-error="fieldErrors.start_time?.[0]"
        @select="handleSelectSlot"
        @refresh="loadAvailability"
      />

      <div class="flex flex-col-reverse gap-2.5 border-t border-salon-border pt-4 sm:flex-row sm:justify-between">
        <button
          type="button"
          class="min-h-[46px] rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
          @click="goBack"
        >
          {{ t('common.back') }}
        </button>
        <button
          type="button"
          :disabled="!draft.startTime"
          class="min-h-[46px] rounded-xl bg-salon-accent px-6 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
          @click="goNext"
        >
          {{ t('common.next') }}
        </button>
      </div>
    </section>

    <!-- Step 3: Details & Optional Note -->
    <section
      v-else-if="draft.step === 3"
      class="space-y-6 rounded-card border border-salon-border bg-white p-5 shadow-xs sm:p-6"
    >
      <div>
        <h2 class="text-lg font-bold text-salon-primary">{{ t('booking.stepDetailsTitle') }}</h2>
        <p class="mt-0.5 text-sm text-salon-muted">{{ t('booking.stepDetailsHint') }}</p>
      </div>

      <div
        v-if="!auth.isAuthenticated"
        class="rounded-xl border border-salon-border bg-salon-bg p-5 space-y-3"
      >
        <h3 class="text-base font-bold text-salon-primary">{{ t('booking.signInPromptTitle') }}</h3>
        <p class="text-sm text-salon-muted">{{ t('booking.signInPromptBody') }}</p>
        <div class="flex flex-wrap gap-2.5 pt-1">
          <NuxtLink
            to="/login?redirect=/booking"
            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
          >
            {{ t('nav.signIn') }}
          </NuxtLink>
          <NuxtLink
            to="/register?redirect=/booking"
            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-white/80"
          >
            {{ t('nav.register') }}
          </NuxtLink>
        </div>
      </div>

      <div
        v-else-if="auth.role !== 'customer'"
        class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
      >
        {{ t('booking.signInPromptBody') }}
      </div>

      <template v-else-if="auth.user">
        <div class="grid gap-3 rounded-xl border border-salon-border bg-salon-bg p-4 sm:grid-cols-3 text-sm">
          <div>
            <p class="text-xs text-salon-muted">{{ t('booking.customerName') }}</p>
            <p class="mt-0.5 font-semibold text-salon-primary">{{ auth.user.name }}</p>
          </div>
          <div>
            <p class="text-xs text-salon-muted">{{ t('booking.customerEmail') }}</p>
            <p class="mt-0.5 truncate font-medium text-salon-primary">{{ auth.user.email || t('common.notProvided') }}</p>
          </div>
          <div>
            <p class="text-xs text-salon-muted">{{ t('booking.customerPhone') }}</p>
            <p class="mt-0.5 font-medium text-salon-primary">{{ auth.user.phone || t('common.notProvided') }}</p>
          </div>
        </div>

        <div>
          <label for="booking-notes" class="block text-sm font-semibold text-salon-primary">
            {{ t('booking.notesLabel') }}
            <span class="font-normal text-salon-muted">({{ t('common.optional') }})</span>
          </label>
          <textarea
            id="booking-notes"
            v-model="draft.notes"
            rows="3"
            maxlength="1000"
            :placeholder="t('booking.notesPlaceholder')"
            class="mt-1.5 w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
          />
          <p v-if="fieldErrors.notes?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
            {{ fieldErrors.notes[0] }}
          </p>
        </div>
      </template>

      <div class="flex flex-col-reverse gap-2.5 border-t border-salon-border pt-4 sm:flex-row sm:justify-between">
        <button
          type="button"
          class="min-h-[46px] rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
          @click="goBack"
        >
          {{ t('common.back') }}
        </button>
        <button
          type="button"
          :disabled="!auth.isAuthenticated || auth.role !== 'customer'"
          class="min-h-[46px] rounded-xl bg-salon-accent px-6 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
          @click="goNext"
        >
          {{ t('common.next') }}
        </button>
      </div>
    </section>

    <!-- Step 4: Review & Submit -->
    <section
      v-else-if="draft.step === 4 && selectedService"
      class="space-y-6 rounded-card border border-salon-border bg-white p-5 shadow-xs sm:p-6"
    >
      <div>
        <h2 class="text-lg font-bold text-salon-primary">{{ t('booking.stepReviewTitle') }}</h2>
        <p class="mt-0.5 text-sm text-salon-muted">{{ t('booking.stepReviewHint') }}</p>
      </div>

      <BookingSummary
        :service="selectedService"
        :date="draft.date"
        :start-time="draft.startTime"
        :end-time="draft.endTime"
        :notes="draft.notes"
        :user="auth.user"
      />

      <div class="flex flex-col-reverse gap-2.5 border-t border-salon-border pt-4 sm:flex-row sm:justify-between">
        <button
          type="button"
          :disabled="submitting"
          class="min-h-[46px] rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
          @click="goBack"
        >
          {{ t('common.back') }}
        </button>
        <button
          type="button"
          :disabled="submitting"
          class="min-h-[48px] rounded-xl bg-salon-accent px-6 py-3 text-sm font-semibold text-white hover:bg-salon-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
          @click="handleSubmit"
        >
          {{ submitting ? t('booking.submittingButton') : t('booking.submitButton') }}
        </button>
      </div>
    </section>
  </div>
</template>
