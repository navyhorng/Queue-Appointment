<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import type { PaginationMeta } from '~/types/auth'
import { formatUsd } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const { request } = useApi()
const route = useRoute()

type ScopeFilter = 'upcoming' | 'past' | 'all'

const scope = ref<ScopeFilter>('upcoming')
const page = ref(1)
const appointments = ref<Appointment[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref(route.query.booked === '1' ? 'Appointment request submitted! Waiting for staff confirmation.' : '')

const cancellingId = ref<number | null>(null)
const cancelReason = ref('')
const actionLoading = ref(false)
const actionError = ref('')

async function loadAppointments() {
  loading.value = true
  errorMessage.value = ''

  try {
    const query: Record<string, string | number> = { page: page.value }
    if (scope.value !== 'all') {
      query.scope = scope.value
    }

    const res = await request<Appointment[]>('/appointments', { query })
    appointments.value = res.data
    meta.value = res.meta ?? null
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to load your appointments.'
  } finally {
    loading.value = false
  }
}

function setScope(nextScope: ScopeFilter) {
  scope.value = nextScope
  page.value = 1
  loadAppointments()
}

function canCancel(appt: Appointment): boolean {
  return appt.status === 'pending' || appt.status === 'confirmed'
}

function openCancelPrompt(id: number) {
  cancellingId.value = id
  cancelReason.value = ''
  actionError.value = ''
}

async function confirmCancel(id: number) {
  actionLoading.value = true
  actionError.value = ''
  successMessage.value = ''

  try {
    await request<Appointment>(`/appointments/${id}/cancel`, {
      method: 'PATCH',
      body: {
        reason: cancelReason.value.trim() || undefined,
      },
    })
    cancellingId.value = null
    cancelReason.value = ''
    successMessage.value = 'Appointment cancelled successfully.'
    await loadAppointments()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    actionError.value = fetchErr.data?.message || 'Could not cancel this appointment.'
  } finally {
    actionLoading.value = false
  }
}

function changePage(nextPage: number) {
  page.value = nextPage
  loadAppointments()
}

onMounted(loadAppointments)
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">My Appointments</h1>
        <p class="mt-1 text-sm text-slate-600">
          View your booking requests, confirmed appointments, and appointment history.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          @click="loadAppointments"
        >
          Refresh
        </button>
        <NuxtLink
          to="/book"
          class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
        >
          Book Appointment
        </NuxtLink>
      </div>
    </div>

    <div
      v-if="successMessage"
      class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
      {{ successMessage }}
    </div>

    <div
      v-if="actionError"
      class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ actionError }}
    </div>

    <div class="mt-6 flex gap-2 border-b border-slate-200 pb-3">
      <button
        v-for="tab in (['upcoming', 'past', 'all'] as const)"
        :key="tab"
        type="button"
        class="rounded-lg px-3.5 py-1.5 text-sm font-medium capitalize"
        :class="scope === tab ? 'bg-rose-600 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
        @click="setScope(tab)"
      >
        {{ tab }}
      </button>
    </div>

    <div
      v-if="errorMessage"
      class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <div v-else-if="loading" class="mt-6 space-y-3">
      <div
        v-for="n in 3"
        :key="n"
        class="h-28 animate-pulse rounded-xl border border-slate-200 bg-white p-5"
      />
    </div>

    <div
      v-else-if="appointments.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
    >
      <p class="text-base font-medium text-slate-700">No {{ scope === 'all' ? '' : scope }} appointments found.</p>
      <NuxtLink
        to="/services"
        class="mt-3 inline-block rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
      >
        Browse Services
      </NuxtLink>
    </div>

    <div v-else class="mt-6 space-y-4">
      <article
        v-for="appt in appointments"
        :key="appt.id"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
      >
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-base font-semibold text-slate-900">{{ appt.service_name }}</h2>
              <StatusBadge :status="appt.status" :label="appt.status_label" />
            </div>
            <p class="mt-1 text-sm text-slate-600">
              {{ appt.appointment_date }} • {{ appt.start_time }} – {{ appt.end_time }} (UTC+7)
            </p>
            <p class="mt-1 text-xs text-slate-500">
              Price: {{ formatUsd(appt.service_price_formatted) }} • Duration: {{ appt.service_duration_minutes }} min
            </p>
          </div>

          <div v-if="canCancel(appt) && cancellingId !== appt.id">
            <button
              type="button"
              class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50"
              @click="openCancelPrompt(appt.id)"
            >
              Cancel Appointment
            </button>
          </div>
        </div>

        <p v-if="appt.notes" class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
          <span class="font-medium text-slate-700">Your notes:</span> {{ appt.notes }}
        </p>

        <p v-if="appt.rejection_reason" class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">
          <span class="font-medium">Rejection reason:</span> {{ appt.rejection_reason }}
        </p>

        <p v-if="appt.cancellation_reason" class="mt-2 rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-600">
          <span class="font-medium">Cancellation reason:</span> {{ appt.cancellation_reason }}
        </p>

        <div
          v-if="cancellingId === appt.id"
          class="mt-4 rounded-lg border border-red-200 bg-red-50/50 p-3"
        >
          <label class="block text-xs font-medium text-slate-700">
            Cancellation reason (optional)
          </label>
          <input
            v-model="cancelReason"
            type="text"
            maxlength="500"
            placeholder="e.g., Schedule conflict"
            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-rose-500 focus:outline-none"
          >
          <div class="mt-3 flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="cancellingId = null"
            >
              Keep Booking
            </button>
            <button
              type="button"
              :disabled="actionLoading"
              class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
              @click="confirmCancel(appt.id)"
            >
              {{ actionLoading ? 'Cancelling...' : 'Confirm Cancel' }}
            </button>
          </div>
        </div>
      </article>

      <div
        v-if="meta && meta.last_page > 1"
        class="flex items-center justify-between pt-2 text-sm text-slate-600"
      >
        <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} total)</span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 disabled:opacity-50"
            @click="changePage(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 disabled:opacity-50"
            @click="changePage(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
