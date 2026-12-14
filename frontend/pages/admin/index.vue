<script setup lang="ts">
import type { AdminDashboardSummary } from '~/types/queue'
import { extractApiError, getPhnomPenhToday } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['owner'],
})

const { request } = useApi()
const auth = useAuthStore()

const selectedDate = ref(getPhnomPenhToday())
const summary = ref<AdminDashboardSummary | null>(null)
const loading = ref(true)
const errorMessage = ref('')

async function loadDashboard() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await request<AdminDashboardSummary>('/admin/dashboard', {
      query: { date: selectedDate.value },
    })
    summary.value = res.data
  } catch (err: unknown) {
    errorMessage.value = extractApiError(err, 'Unable to load daily dashboard statistics.').message
  } finally {
    loading.value = false
  }
}

onMounted(loadDashboard)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Owner Dashboard</h1>
        <p class="mt-1 text-sm text-slate-600">
          Welcome, {{ auth.user?.name }}. Backend-aggregated salon metrics for Phnom Penh (UTC+7).
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <input
          v-model="selectedDate"
          type="date"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
          @change="loadDashboard"
        >
        <button
          type="button"
          :disabled="loading"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
          @click="loadDashboard"
        >
          {{ loading ? 'Loading...' : 'Refresh' }}
        </button>
      </div>
    </div>

    <div
      v-if="errorMessage"
      class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <div v-if="loading && !summary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-24 animate-pulse rounded-xl border border-slate-200 bg-white" />
    </div>

    <template v-else-if="summary">
      <!-- Daily Appointment Totals -->
      <section class="space-y-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
          Daily Appointments ({{ summary.date }})
        </h2>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
          <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Total</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ summary.appointments.total }}</div>
          </div>
          <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
            <div class="text-xs font-medium text-amber-800">Pending</div>
            <div class="mt-1 text-2xl font-bold text-amber-900">{{ summary.appointments.pending }}</div>
            <div class="mt-0.5 text-[11px] text-amber-700">
              {{ summary.appointments.all_pending_requests }} total pending
            </div>
          </div>
          <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
            <div class="text-xs font-medium text-sky-800">Confirmed</div>
            <div class="mt-1 text-2xl font-bold text-sky-900">{{ summary.appointments.confirmed }}</div>
          </div>
          <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
            <div class="text-xs font-medium text-emerald-800">Completed</div>
            <div class="mt-1 text-2xl font-bold text-emerald-900">{{ summary.appointments.completed }}</div>
          </div>
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-medium text-slate-600">Cancelled</div>
            <div class="mt-1 text-2xl font-bold text-slate-800">{{ summary.appointments.cancelled }}</div>
          </div>
          <div class="rounded-xl border border-orange-200 bg-orange-50/70 p-4">
            <div class="text-xs font-medium text-orange-800">No-Show</div>
            <div class="mt-1 text-2xl font-bold text-orange-900">{{ summary.appointments.no_show }}</div>
          </div>
        </div>
      </section>

      <!-- Daily Queue Activity -->
      <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-base font-semibold text-slate-900">Daily Queue Activity</h2>
          <NuxtLink to="/staff/queue" class="text-sm font-medium text-rose-600 hover:underline">
            Open Live Queue Console →
          </NuxtLink>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <div class="rounded-lg bg-purple-50 p-3.5">
            <div class="text-xs font-medium text-purple-700">Serving Now</div>
            <div class="mt-1 text-xl font-bold text-purple-900">
              {{ summary.queue_activity.currently_serving_count }}
            </div>
            <div v-if="summary.queue_activity.currently_serving_numbers.length" class="mt-0.5 text-xs text-purple-700">
              {{ summary.queue_activity.currently_serving_numbers.map((n) => `Q${n}`).join(', ') }}
            </div>
          </div>

          <div class="rounded-lg bg-indigo-50 p-3.5">
            <div class="text-xs font-medium text-indigo-700">Waiting in Queue</div>
            <div class="mt-1 text-xl font-bold text-indigo-900">
              {{ summary.queue_activity.waiting_count }}
            </div>
          </div>

          <div class="rounded-lg bg-slate-50 p-3.5">
            <div class="text-xs font-medium text-slate-600">Latest Ticket Issued</div>
            <div class="mt-1 text-xl font-bold text-slate-900">
              {{ summary.queue_activity.latest_queue_number ? `Q${summary.queue_activity.latest_queue_number}` : '—' }}
            </div>
          </div>

          <div class="rounded-lg bg-emerald-50 p-3.5">
            <div class="text-xs font-medium text-emerald-700">Served from Queue</div>
            <div class="mt-1 text-xl font-bold text-emerald-900">
              {{ summary.queue_activity.completed_from_queue_count }}
            </div>
          </div>
        </div>
      </section>
    </template>

    <!-- Quick Navigation -->
    <section class="grid gap-4 sm:grid-cols-3">
      <NuxtLink
        to="/admin/services"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Salon Services</h2>
        <p class="mt-1 text-sm text-slate-600">
          <template v-if="summary">
            {{ summary.services.active_count }} active • {{ summary.services.inactive_count }} inactive
          </template>
          <template v-else>
            Create, edit, activate, and deactivate bookable services.
          </template>
        </p>
      </NuxtLink>

      <NuxtLink
        to="/staff/appointments"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Appointments</h2>
        <p class="mt-1 text-sm text-slate-600">
          Review, confirm, reject, check in, or cancel customer bookings.
        </p>
      </NuxtLink>

      <NuxtLink
        to="/staff/queue"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Daily Queue</h2>
        <p class="mt-1 text-sm text-slate-600">
          <template v-if="summary">
            {{ summary.staff.active_count }} active staff accounts • Operate daily queue
          </template>
          <template v-else>
            Call next customer, start serving, and complete appointments.
          </template>
        </p>
      </NuxtLink>
    </section>
  </div>
</template>
