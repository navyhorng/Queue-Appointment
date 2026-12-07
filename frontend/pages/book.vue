<script setup lang="ts">
import type { Appointment, AvailabilityResponse } from '~/types/appointment'
import type { Service } from '~/types/service'
import { formatUsd, getPhnomPenhToday } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const { request } = useApi()
const route = useRoute()
const router = useRouter()

const today = getPhnomPenhToday()
const services = ref<Service[]>([])
const loadingServices = ref(true)

const selectedServiceId = ref<number | null>(null)
const selectedDate = ref<string>(today)
const selectedStartTime = ref<string>('')
const notes = ref<string>('')

const availability = ref<AvailabilityResponse | null>(null)
const loadingSlots = ref(false)
const slotError = ref('')

const submitting = ref(false)
const submitError = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

const selectedService = computed(() =>
  services.value.find((s) => s.id === selectedServiceId.value) ?? null,
)

async function loadServices() {
  loadingServices.value = true
  try {
    const res = await request<Service[]>('/services')
    services.value = res.data

    const queryId = Number(route.query.service_id)
    if (queryId && services.value.some((s) => s.id === queryId)) {
      selectedServiceId.value = queryId
    } else if (services.value.length > 0) {
      selectedServiceId.value = services.value[0].id
    }
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    submitError.value = fetchErr.data?.message || 'Unable to load available services.'
  } finally {
    loadingServices.value = false
  }
}

async function loadAvailability() {
  if (!selectedServiceId.value || !selectedDate.value) {
    availability.value = null
    return
  }

  loadingSlots.value = true
  slotError.value = ''
  selectedStartTime.value = ''

  try {
    const res = await request<AvailabilityResponse>('/availability', {
      query: {
        service_id: selectedServiceId.value,
        date: selectedDate.value,
      },
    })
    availability.value = res.data
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    availability.value = null
    slotError.value = fetchErr.data?.message || 'Unable to check availability for the selected date.'
  } finally {
    loadingSlots.value = false
  }
}

watch([selectedServiceId, selectedDate], () => {
  loadAvailability()
})

async function handleSubmit() {
  if (!selectedServiceId.value || !selectedDate.value || !selectedStartTime.value) {
    submitError.value = 'Please select a service, date, and available time slot.'
    return
  }

  submitting.value = true
  submitError.value = ''
  fieldErrors.value = {}

  try {
    await request<Appointment>('/appointments', {
      method: 'POST',
      body: {
        service_id: selectedServiceId.value,
        appointment_date: selectedDate.value,
        start_time: selectedStartTime.value,
        notes: notes.value.trim() || undefined,
      },
    })

    await router.push('/appointments?booked=1')
  } catch (err: unknown) {
    const fetchErr = err as {
      statusCode?: number
      data?: { message?: string; errors?: Record<string, string[]> }
    }
    submitError.value = fetchErr.data?.message || 'Could not create appointment.'
    fieldErrors.value = fetchErr.data?.errors || {}

    // Re-check availability immediately on conflict so customer sees latest slot status
    if (fetchErr.statusCode === 409) {
      await loadAvailability()
    }
  } finally {
    submitting.value = false
  }
}

onMounted(loadServices)
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Book an Appointment</h1>
        <p class="mt-1 text-sm text-slate-600">
          All times are in Phnom Penh local time (Asia/Phnom_Penh, UTC+7).
        </p>
      </div>
      <NuxtLink to="/services" class="text-sm font-medium text-rose-600 hover:underline">
        Back to Services
      </NuxtLink>
    </div>

    <div v-if="loadingServices" class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
      <p class="text-sm text-slate-500">Loading services...</p>
    </div>

    <div
      v-else-if="services.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center"
    >
      <p class="text-sm text-slate-600">No active services are available for booking right now.</p>
    </div>

    <form v-else class="mt-6 space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
      <div
        v-if="submitError"
        class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
      >
        {{ submitError }}
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="service" class="block text-sm font-medium text-slate-700">1. Select Service</label>
          <select
            id="service"
            v-model.number="selectedServiceId"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
            <option v-for="svc in services" :key="svc.id" :value="svc.id">
              {{ svc.name }} ({{ formatUsd(svc.price_formatted) }} • {{ svc.duration_minutes }} min)
            </option>
          </select>
          <p v-if="fieldErrors.service_id?.[0]" class="mt-1 text-xs text-red-600">
            {{ fieldErrors.service_id[0] }}
          </p>
        </div>

        <div>
          <label for="appointment_date" class="block text-sm font-medium text-slate-700">
            2. Select Date
          </label>
          <input
            id="appointment_date"
            v-model="selectedDate"
            type="date"
            :min="today"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
          <p v-if="fieldErrors.appointment_date?.[0]" class="mt-1 text-xs text-red-600">
            {{ fieldErrors.appointment_date[0] }}
          </p>
        </div>
      </div>

      <div
        v-if="selectedService"
        class="rounded-lg border border-rose-100 bg-rose-50/60 px-4 py-3 text-sm text-slate-700"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="font-semibold text-slate-900">{{ selectedService.name }}</span>
          <span class="font-semibold text-rose-700">
            {{ formatUsd(selectedService.price_formatted) }} • {{ selectedService.duration_minutes }} min
          </span>
        </div>
        <p v-if="selectedService.description" class="mt-1 text-xs text-slate-600">
          {{ selectedService.description }}
        </p>
      </div>

      <div>
        <div class="flex items-center justify-between">
          <label class="block text-sm font-medium text-slate-700">3. Choose Available Time Slot</label>
          <button
            type="button"
            class="text-xs font-medium text-rose-600 hover:underline"
            :disabled="loadingSlots"
            @click="loadAvailability"
          >
            Refresh slots
          </button>
        </div>

        <p v-if="loadingSlots" class="mt-3 text-sm text-slate-500">
          Checking available slots...
        </p>

        <div
          v-else-if="slotError"
          class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800"
        >
          {{ slotError }}
        </div>

        <div
          v-else-if="availability && availability.slots.length === 0"
          class="mt-3 rounded-lg border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500"
        >
          No slots available for this service on {{ selectedDate }}.
        </div>

        <div v-else-if="availability" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
          <button
            v-for="slot in availability.slots"
            :key="slot.start_time"
            type="button"
            :disabled="!slot.available"
            class="rounded-lg border px-3 py-2 text-center text-sm font-medium transition"
            :class="[
              selectedStartTime === slot.start_time
                ? 'border-rose-600 bg-rose-600 text-white'
                : slot.available
                  ? 'border-slate-300 bg-white text-slate-800 hover:border-rose-400 hover:bg-rose-50'
                  : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 line-through',
            ]"
            @click="selectedStartTime = slot.start_time"
          >
            <div>{{ slot.start_time }}</div>
            <div class="text-[11px] font-normal opacity-80">
              <template v-if="slot.available">to {{ slot.end_time }}</template>
              <template v-else-if="slot.reason === 'past'">Past</template>
              <template v-else>Full</template>
            </div>
          </button>
        </div>

        <p v-if="fieldErrors.start_time?.[0]" class="mt-1 text-xs text-red-600">
          {{ fieldErrors.start_time[0] }}
        </p>
      </div>

      <div>
        <label for="notes" class="block text-sm font-medium text-slate-700">
          4. Notes for Salon Staff (Optional)
        </label>
        <textarea
          id="notes"
          v-model="notes"
          rows="3"
          maxlength="1000"
          placeholder="Any preferences or special requests..."
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        />
        <p v-if="fieldErrors.notes?.[0]" class="mt-1 text-xs text-red-600">
          {{ fieldErrors.notes[0] }}
        </p>
      </div>

      <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <NuxtLink
          to="/services"
          class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
          Cancel
        </NuxtLink>
        <button
          type="submit"
          :disabled="submitting || !selectedStartTime"
          class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
        >
          {{ submitting ? 'Submitting Request...' : 'Request Appointment' }}
        </button>
      </div>
    </form>
  </div>
</template>
