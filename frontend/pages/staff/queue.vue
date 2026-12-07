<script setup lang="ts">
import type { Appointment, DailyQueueResponse } from '~/types/appointment'
import { formatUsd } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['staff', 'owner'],
})

const { request } = useApi()

const queue = ref<DailyQueueResponse | null>(null)
const loading = ref(true)
const errorMessage = ref('')
const feedback = ref('')

const callingNext = ref(false)
const actionBusyId = ref<number | null>(null)
const cancellingId = ref<number | null>(null)
const cancelReason = ref('')

function formatTimeFromIso(iso: string | null): string {
  if (!iso) return '—'
  return new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Phnom_Penh',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(iso))
}

async function loadQueue() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await request<DailyQueueResponse>('/staff/queue')
    queue.value = res.data
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to load the daily queue.'
  } finally {
    loading.value = false
  }
}

async function handleCallNext() {
  callingNext.value = true
  errorMessage.value = ''
  feedback.value = ''

  try {
    const res = await request<Appointment>('/staff/queue/call-next', { method: 'POST' })
    feedback.value = `Called Queue Q${res.data.queue_number} — ${res.data.customer?.name || 'Customer'} (${res.data.service_name}).`
    await loadQueue()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to call the next customer.'
  } finally {
    callingNext.value = false
  }
}

async function runQueueAction(id: number, action: 'start' | 'complete' | 'no-show', successText: string) {
  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Appointment>(`/staff/queue/${id}/${action}`, { method: 'PATCH' })
    feedback.value = successText
    await loadQueue()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to update queue status.'
  } finally {
    actionBusyId.value = null
  }
}

function openCancelPrompt(id: number) {
  cancellingId.value = id
  cancelReason.value = ''
}

async function confirmCancel(id: number) {
  actionBusyId.value = id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Appointment>(`/staff/appointments/${id}/cancel`, {
      method: 'PATCH',
      body: { reason: cancelReason.value.trim() || undefined },
    })
    cancellingId.value = null
    cancelReason.value = ''
    feedback.value = `Appointment #${id} cancelled and removed from queue.`
    await loadQueue()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to cancel appointment.'
  } finally {
    actionBusyId.value = null
  }
}

onMounted(loadQueue)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Daily Queue Console</h1>
        <p class="mt-1 text-sm text-slate-600">
          {{ queue ? `${queue.date} (${queue.timezone})` : 'Today (Asia/Phnom_Penh)' }} — Queue ordering is managed strictly by the backend.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <NuxtLink
          to="/staff/appointments"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
          Check-In from Appointments
        </NuxtLink>

        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          :disabled="loading"
          @click="loadQueue"
        >
          Refresh
        </button>

        <button
          type="button"
          :disabled="callingNext || !queue || queue.waiting.length === 0"
          class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
          @click="handleCallNext"
        >
          {{ callingNext ? 'Calling...' : 'Call Next Customer' }}
        </button>
      </div>
    </div>

    <div
      v-if="feedback"
      class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
      {{ feedback }}
    </div>

    <div
      v-if="errorMessage"
      class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <div v-if="queue" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-4">
        <div class="text-xs font-medium text-purple-700">Now Serving</div>
        <div class="mt-1 text-2xl font-bold text-purple-900">{{ queue.summary.serving }}</div>
      </div>
      <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4">
        <div class="text-xs font-medium text-indigo-700">Waiting in Queue</div>
        <div class="mt-1 text-2xl font-bold text-indigo-900">{{ queue.summary.waiting }}</div>
      </div>
      <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
        <div class="text-xs font-medium text-sky-700">Confirmed (Not Checked In)</div>
        <div class="mt-1 text-2xl font-bold text-sky-900">{{ queue.summary.confirmed_remaining }}</div>
      </div>
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
        <div class="text-xs font-medium text-emerald-700">Completed Today</div>
        <div class="mt-1 text-2xl font-bold text-emerald-900">{{ queue.summary.completed }}</div>
      </div>
    </div>

    <div v-if="loading && !queue" class="space-y-3">
      <div v-for="n in 3" :key="n" class="h-24 animate-pulse rounded-xl border border-slate-200 bg-white" />
    </div>

    <template v-else-if="queue">
      <!-- Now Serving Section -->
      <section class="space-y-3">
        <h2 class="text-lg font-semibold text-slate-900">Now Serving</h2>

        <div
          v-if="queue.serving.length === 0"
          class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500"
        >
          No customer is currently being served. Click "Call Next Customer" when ready.
        </div>

        <div v-else class="grid gap-4 md:grid-cols-2">
          <article
            v-for="item in queue.serving"
            :key="item.id"
            class="rounded-xl border-2 border-purple-200 bg-white p-5 shadow-sm"
          >
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="flex items-center gap-2">
                  <span class="rounded-lg bg-purple-600 px-2.5 py-0.5 text-sm font-bold text-white">
                    Q{{ item.queue_number }}
                  </span>
                  <h3 class="text-base font-semibold text-slate-900">
                    {{ item.customer?.name || 'Customer' }}
                  </h3>
                  <StatusBadge :status="item.status" :label="item.status_label" />
                </div>

                <p class="mt-2 text-sm text-slate-700">
                  {{ item.service_name }} ({{ formatUsd(item.service_price_formatted) }} • {{ item.service_duration_minutes }} min)
                </p>

                <p class="mt-1 text-xs text-slate-500">
                  Scheduled: {{ item.start_time }} – {{ item.end_time }} • Started: {{ formatTimeFromIso(item.started_at) }}
                  <template v-if="item.customer?.phone"> • {{ item.customer.phone }}</template>
                </p>
              </div>

              <button
                type="button"
                :disabled="actionBusyId === item.id"
                class="shrink-0 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                @click="runQueueAction(item.id, 'complete', `Completed Q${item.queue_number} — ${item.customer?.name || 'Customer'}.`)"
              >
                {{ actionBusyId === item.id ? 'Completing...' : 'Complete Service' }}
              </button>
            </div>
          </article>
        </div>
      </section>

      <!-- Waiting Queue Section -->
      <section class="space-y-3">
        <h2 class="text-lg font-semibold text-slate-900">Waiting Queue (Checked In)</h2>

        <div
          v-if="queue.waiting.length === 0"
          class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500"
        >
          The waiting queue is empty. Check in confirmed customers from
          <NuxtLink to="/staff/appointments" class="font-medium text-rose-600 hover:underline">
            Salon Appointments
          </NuxtLink>.
        </div>

        <div v-else class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
          <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Pos</th>
                <th class="px-4 py-3">Ticket</th>
                <th class="px-4 py-3">Customer</th>
                <th class="px-4 py-3">Service</th>
                <th class="px-4 py-3">Scheduled / Checked In</th>
                <th class="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-for="item in queue.waiting" :key="item.id">
                <tr>
                  <td class="px-4 py-3 font-bold text-slate-900">
                    #{{ item.queue_position }}
                  </td>
                  <td class="px-4 py-3">
                    <span class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-800">
                      Q{{ item.queue_number }}
                    </span>
                  </td>
                  <td class="px-4 py-3">
                    <div class="font-medium text-slate-900">{{ item.customer?.name || 'Customer' }}</div>
                    <div v-if="item.customer?.phone" class="text-xs text-slate-500">{{ item.customer.phone }}</div>
                  </td>
                  <td class="px-4 py-3">
                    <div class="text-slate-800">{{ item.service_name }}</div>
                    <div class="text-xs text-slate-500">
                      {{ formatUsd(item.service_price_formatted) }} • {{ item.service_duration_minutes }} min
                    </div>
                  </td>
                  <td class="px-4 py-3 text-xs text-slate-600">
                    <div>Slot: {{ item.start_time }} – {{ item.end_time }}</div>
                    <div>In: {{ formatTimeFromIso(item.checked_in_at) }}</div>
                  </td>
                  <td class="px-4 py-3 text-right">
                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                      <button
                        type="button"
                        :disabled="actionBusyId === item.id"
                        class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                        @click="runQueueAction(item.id, 'start', `Started serving Q${item.queue_number}.`)"
                      >
                        Start
                      </button>
                      <button
                        type="button"
                        :disabled="actionBusyId === item.id"
                        class="rounded-lg border border-orange-200 px-2.5 py-1.5 text-xs font-medium text-orange-700 hover:bg-orange-50 disabled:opacity-50"
                        @click="runQueueAction(item.id, 'no-show', `Marked Q${item.queue_number} as no-show.`)"
                      >
                        No-Show
                      </button>
                      <button
                        type="button"
                        :disabled="actionBusyId === item.id"
                        class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                        @click="openCancelPrompt(item.id)"
                      >
                        Cancel
                      </button>
                    </div>
                  </td>
                </tr>

                <tr v-if="cancellingId === item.id" class="bg-slate-50">
                  <td colspan="6" class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                      <input
                        v-model="cancelReason"
                        type="text"
                        maxlength="500"
                        placeholder="Cancellation reason (optional)"
                        class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-rose-500 focus:outline-none"
                      >
                      <button
                        type="button"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700"
                        @click="cancellingId = null"
                      >
                        Back
                      </button>
                      <button
                        type="button"
                        :disabled="actionBusyId === item.id"
                        class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                        @click="confirmCancel(item.id)"
                      >
                        Confirm Cancel
                      </button>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
