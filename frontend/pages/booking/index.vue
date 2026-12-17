<script setup lang="ts">
import type { AvailabilityResponse, AvailabilitySlot } from '~/types/appointment'
import type { Service } from '~/types/service'
import { extractApiError, formatPhnomPenhDate, formatUsd } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const telegram = auth.inTelegram ? useTelegram().app() : undefined
const { t, locale, serviceName } = useLocale()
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

const canProceedMobileCta = computed(() => {
  if (draft.value.step === 2) return Boolean(draft.value.startTime)
  if (draft.value.step === 3) return Boolean(auth.isAuthenticated && auth.role === 'customer')
  if (draft.value.step === 4) return Boolean(!submitting.value && selectedService.value)
  return false
})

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

function handlePrimaryCta() {
  if (draft.value.step === 4) {
    handleSubmit()
  } else {
    goNext()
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
  <div class="space-y-5" :class="draft.step >= 2 ? 'pb-20 md:pb-0' : ''">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-salon-primary sm:text-3xl">{{ t('booking.title') }}</h1>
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

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
      <!-- Main Booking Step Column -->
      <div class="lg:col-span-8">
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
            class="flex items-center justify-between gap-3 rounded-xl border border-salon-border bg-salon-bg px-4 py-3 text-sm lg:hidden"
          >
            <div class="min-w-0">
              <p class="truncate font-bold text-salon-primary">{{ serviceName(selectedService) }}</p>
              <p class="text-xs text-salon-muted">
                {{ formatUsd(selectedService.price_formatted) }} •
                {{ t('common.minutes', { count: selectedService.duration_minutes }) }}
              </p>
            </div>
            <button
              type="button"
              class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-semibold text-salon-accent hover:bg-salon-accent/10"
              @click="setStep(1)"
            >
              {{ t('booking.changeService') }}
            </button>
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

          <div class="hidden border-t border-salon-border pt-4 md:flex md:justify-between">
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
            class="space-y-3 rounded-xl border border-salon-border bg-salon-bg p-5"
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
            <div class="grid gap-3 rounded-xl border border-salon-border bg-salon-bg p-4 text-sm sm:grid-cols-3">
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

          <div class="hidden border-t border-salon-border pt-4 md:flex md:justify-between">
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

          <div class="hidden border-t border-salon-border pt-4 md:flex md:justify-between">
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

      <!-- Desktop Live Booking Summary Sidebar -->
      <aside class="hidden lg:sticky lg:top-24 lg:col-span-4 lg:block">
        <div class="rounded-card border border-salon-border bg-white p-5 shadow-xs space-y-4">
          <div class="flex items-center justify-between border-b border-salon-border pb-3">
            <h2 class="text-sm font-bold text-salon-primary">{{ t('booking.summaryTitle') }}</h2>
            <span class="text-[11px] font-medium text-salon-muted">{{ t('brand.salonName') }}</span>
          </div>

          <dl class="space-y-3 text-sm">
            <div>
              <div class="flex items-center justify-between">
                <dt class="text-xs text-salon-muted">{{ t('booking.reviewService') }}</dt>
                <button
                  v-if="selectedService && draft.step > 1"
                  type="button"
                  class="text-xs font-semibold text-salon-accent hover:underline"
                  @click="setStep(1)"
                >
                  {{ t('booking.changeService') }}
                </button>
              </div>
              <dd class="mt-0.5 font-semibold text-salon-primary">
                {{ selectedService ? serviceName(selectedService) : t('booking.notSelected') }}
              </dd>
              <p v-if="selectedService" class="text-xs text-salon-muted">
                {{ t('common.minutes', { count: selectedService.duration_minutes }) }}
              </p>
            </div>

            <div>
              <dt class="text-xs text-salon-muted">{{ t('booking.reviewDate') }}</dt>
              <dd class="mt-0.5 font-semibold text-salon-primary">
                {{ draft.date ? formatPhnomPenhDate(draft.date, locale) : t('booking.notSelected') }}
              </dd>
            </div>

            <div>
              <dt class="text-xs text-salon-muted">{{ t('booking.selectedSlotLabel') }}</dt>
              <dd class="mt-0.5 font-semibold text-salon-primary">
                {{ draft.startTime ? `${draft.startTime} – ${draft.endTime} (UTC+7)` : t('booking.notSelected') }}
              </dd>
            </div>
          </dl>

          <div
            v-if="selectedService"
            class="flex items-center justify-between border-t border-salon-border pt-3.5"
          >
            <span class="text-xs font-semibold text-salon-muted">{{ t('booking.reviewPrice') }}</span>
            <span class="text-lg font-bold text-salon-accent">
              {{ formatUsd(selectedService.price_formatted) }}
            </span>
          </div>
        </div>
      </aside>
    </div>

    <!-- Mobile & Mini-App Sticky Bottom Action Bar (Steps 2–4, aligned right above mobile bottom nav) -->
    <div
      v-if="draft.step >= 2"
      class="fixed inset-x-0 z-30 border-t border-salon-border bg-white/95 px-4 py-3 shadow-[0_-4px_16px_rgba(41,37,36,0.08)] backdrop-blur-md md:hidden"
      :style="{
        bottom: auth.inTelegram
          ? 'calc(64px + var(--tg-safe-area-inset-bottom, env(safe-area-inset-bottom)) + var(--tg-content-safe-area-inset-bottom, 0px))'
          : 'calc(64px + env(safe-area-inset-bottom))',
      }"
    >
      <div class="mx-auto flex max-w-3xl items-center gap-2.5">
        <button
          type="button"
          :disabled="submitting"
          class="flex min-h-[46px] shrink-0 items-center justify-center rounded-xl border border-salon-border bg-white px-4 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
          @click="goBack"
        >
          {{ t('common.back') }}
        </button>

        <div v-if="selectedService" class="hidden min-w-0 flex-1 sm:block">
          <p class="truncate text-xs font-bold text-salon-primary">{{ serviceName(selectedService) }}</p>
          <p class="text-[11px] text-salon-muted">
            {{ formatUsd(selectedService.price_formatted) }}
            <template v-if="draft.startTime"> • {{ draft.startTime }}</template>
          </p>
        </div>

        <button
          type="button"
          :disabled="!canProceedMobileCta || submitting"
          class="min-h-[46px] flex-1 rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition active:scale-[0.99] hover:bg-salon-accent-hover disabled:cursor-not-allowed disabled:opacity-50 sm:flex-initial"
          @click="handlePrimaryCta"
        >
          <template v-if="draft.step === 4">
            {{ submitting ? t('booking.submittingButton') : t('booking.submitButton') }}
          </template>
          <template v-else>
            {{ t('common.next') }}
          </template>
        </button>
      </div>
    </div>
  </div>
</template>
