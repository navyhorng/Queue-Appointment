<script setup lang="ts">
import type { Appointment, AppointmentStatus } from '~/types/appointment'
import type { PaginationMeta } from '~/types/auth'
import { formatUsd, getPhnomPenhToday } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['staff', 'owner'],
})

const { request } = useApi()
const today = getPhnomPenhToday()

type StaffScope = 'pending' | 'today' | 'all'

const scope = ref<StaffScope>('pending')
const dateFilter = ref('')
const statusFilter = ref<AppointmentStatus | ''>('')
const page = ref(1)

const appointments = ref<Appointment[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(true)
const errorMessage = ref('')
const feedback = ref('')

const activePrompt = ref<{ id: number; type: 'reject' | 'cancel' } | null>(null)
const reasonInput = ref('')
const actionBusyId = ref<number | null>(null)

async function loadAppointments() {
  loading.value = true
  errorMessage.value = ''

  try {
    const query: Record<string, string | number> = { page: page.value }
    if (scope.value !== 'all') {
      query.scope = scope.value
    }
    if (dateFilter.value) {
      query.date = dateFilter.value
    }
    if (statusFilter.value) {
      query.status = statusFilter.value
    }

    const res = await request<Appointment[]>('/staff/appointments', { query })
    appointments.value = res.data
    meta.value = res.meta ?? null
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to load salon appointments.'
  } finally {
    loading.value = false
  }
}

function setScope(nextScope: StaffScope) {
  scope.value = nextScope
  if (nextScope !== 'all') {
    dateFilter.value = ''
    statusFilter.value = ''
  }
  page.value = 1
  loadAppointments()
}

function applyFilters() {
  scope.value = 'all'
  page.value = 1
  loadAppointments()
}

async function handleConfirm(id: number) {
  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Appointment>(`/staff/appointments/${id}/confirm`, { method: 'PATCH' })
    feedback.value = `Appointment #${id} confirmed.`
    await loadAppointments()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Failed to confirm appointment.'
  } finally {
    actionBusyId.value = null
  }
}

async function handleCheckIn(id: number) {
  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    const res = await request<Appointment>(`/staff/appointments/${id}/check-in`, { method: 'PATCH' })
    feedback.value = `Appointment #${id} checked in — assigned Queue Q${res.data.queue_number}.`
    await loadAppointments()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Failed to check in customer.'
  } finally {
    actionBusyId.value = null
  }
}

async function handleNoShow(id: number) {
  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Appointment>(`/staff/queue/${id}/no-show`, { method: 'PATCH' })
    feedback.value = `Appointment #${id} marked as no-show.`
    await loadAppointments()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Failed to mark appointment as no-show.'
  } finally {
    actionBusyId.value = null
  }
}

function openReasonPrompt(id: number, type: 'reject' | 'cancel') {
  activePrompt.value = { id, type }
  reasonInput.value = ''
}

async function submitReasonAction() {
  if (!activePrompt.value) return
  const { id, type } = activePrompt.value

  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Appointment>(`/staff/appointments/${id}/${type}`, {
      method: 'PATCH',
      body: { reason: reasonInput.value.trim() || undefined },
    })
    activePrompt.value = null
    reasonInput.value = ''
    feedback.value = type === 'reject' ? `Appointment #${id} rejected.` : `Appointment #${id} cancelled.`
    await loadAppointments()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || `Failed to ${type} appointment.`
  } finally {
    actionBusyId.value = null
  }
}

function canCheckIn(appt: Appointment): boolean {
  return appt.status === 'confirmed' && appt.appointment_date === today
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
        <h1 class="text-2xl font-bold text-slate-900">Salon Appointments</h1>
        <p class="mt-1 text-sm text-slate-600">
          Review pending booking requests, confirm appointments, and check in arriving customers.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <NuxtLink
          to="/staff/queue"
          class="rounded-lg bg-rose-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-rose-700"
        >
          Open Daily Queue
        </NuxtLink>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          @click="loadAppointments"
        >
          Refresh
        </button>
      </div>
    </div>

    <div
      v-if="feedback"
      class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
      {{ feedback }}
    </div>

    <div
      v-if="errorMessage"
      class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
      <div class="flex gap-2">
        <button
          v-for="tab in ([
            { id: 'pending', label: 'Pending Requests' },
            { id: 'today', label: 'Today' },
            { id: 'all', label: 'All' },
          ] as const)"
          :key="tab.id"
          type="button"
          class="rounded-lg px-3.5 py-1.5 text-sm font-medium"
          :class="scope === tab.id ? 'bg-rose-600 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
          @click="setScope(tab.id)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <input
          v-model="dateFilter"
          type="date"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
          @change="applyFilters"
        >
        <select
          v-model="statusFilter"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
          @change="applyFilters"
        >
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed</option>
          <option value="checked_in">Checked-in</option>
          <option value="serving">Serving</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
          <option value="rejected">Rejected</option>
          <option value="no_show">No-show</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="mt-6 space-y-3">
      <div
        v-for="n in 3"
        :key="n"
        class="h-24 animate-pulse rounded-xl border border-slate-200 bg-white p-5"
      />
    </div>

    <div
      v-else-if="appointments.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
    >
      <p class="text-sm font-medium text-slate-700">No appointments match the selected filter.</p>
    </div>

    <div v-else class="mt-6 space-y-3">
      <article
        v-for="appt in appointments"
        :key="appt.id"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
      >
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs text-slate-400">#{{ appt.id }}</span>
              <span
                v-if="appt.queue_number"
                class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-800"
              >
                Q{{ appt.queue_number }}
              </span>
              <h2 class="text-base font-semibold text-slate-900">
                {{ appt.customer?.name || 'Customer' }}
              </h2>
              <StatusBadge :status="appt.status" :label="appt.status_label" />
            </div>

            <p class="text-sm text-slate-700">
              <span class="font-medium">{{ appt.service_name }}</span>
              ({{ formatUsd(appt.service_price_formatted) }} • {{ appt.service_duration_minutes }} min)
            </p>

            <p class="text-xs text-slate-500">
              {{ appt.appointment_date }} • {{ appt.start_time }} – {{ appt.end_time }}
              <template v-if="appt.customer?.phone"> • Phone: {{ appt.customer.phone }}</template>
            </p>

            <p v-if="appt.notes" class="text-xs text-slate-600">
              <span class="font-medium">Customer note:</span> {{ appt.notes }}
            </p>
            <p v-if="appt.rejection_reason" class="text-xs text-rose-700">
              <span class="font-medium">Rejected:</span> {{ appt.rejection_reason }}
            </p>
            <p v-if="appt.cancellation_reason" class="text-xs text-slate-600">
              <span class="font-medium">Cancelled:</span> {{ appt.cancellation_reason }}
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <template v-if="appt.status === 'pending'">
              <button
                type="button"
                :disabled="actionBusyId === appt.id"
                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                @click="handleConfirm(appt.id)"
              >
                Confirm
              </button>
              <button
                type="button"
                :disabled="actionBusyId === appt.id"
                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 disabled:opacity-50"
                @click="openReasonPrompt(appt.id, 'reject')"
              >
                Reject
              </button>
            </template>

            <button
              v-if="canCheckIn(appt)"
              type="button"
              :disabled="actionBusyId === appt.id"
              class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
              @click="handleCheckIn(appt.id)"
            >
              Check In
            </button>

            <button
              v-if="appt.status === 'confirmed' || appt.status === 'checked_in'"
              type="button"
              :disabled="actionBusyId === appt.id"
              class="rounded-lg border border-orange-200 px-3 py-1.5 text-xs font-medium text-orange-700 hover:bg-orange-50 disabled:opacity-50"
              @click="handleNoShow(appt.id)"
            >
              No-Show
            </button>

            <button
              v-if="appt.status === 'pending' || appt.status === 'confirmed' || appt.status === 'checked_in'"
              type="button"
              :disabled="actionBusyId === appt.id"
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
              @click="openReasonPrompt(appt.id, 'cancel')"
            >
              Cancel
            </button>
          </div>
        </div>

        <div
          v-if="activePrompt && activePrompt.id === appt.id"
          class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3"
        >
          <label class="block text-xs font-medium capitalize text-slate-700">
            {{ activePrompt.type }} reason (optional)
          </label>
          <input
            v-model="reasonInput"
            type="text"
            maxlength="500"
            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-rose-500 focus:outline-none"
          >
          <div class="mt-3 flex justify-end gap-2">
            <button
              type="button"
              class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700"
              @click="activePrompt = null"
            >
              Back
            </button>
            <button
              type="button"
              :disabled="actionBusyId === appt.id"
              class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
              @click="submitReasonAction"
            >
              Confirm {{ activePrompt.type }}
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
