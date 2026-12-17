<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import type { PaginationMeta } from '~/types/auth'
import { extractApiError, formatPhnomPenhDate } from '~/utils/date'

definePageMeta({
  layout: 'customer',
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const { t, locale, serviceName } = useLocale()
const { fetchAppointments, cancelAppointment, canCustomerCancel } = useAppointments()

type TabType = 'upcoming' | 'past'

const activeTab = ref<TabType>('upcoming')
const page = ref(1)
const appointments = ref<Appointment[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(true)
const errorMessage = ref('')
const feedbackMessage = ref('')

const cancelTarget = ref<Appointment | null>(null)
const cancelReason = ref('')
const cancelLoading = ref(false)
const cancelError = ref('')

async function loadAppointments() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await fetchAppointments({
      scope: activeTab.value,
      page: page.value,
    })
    appointments.value = res.items
    meta.value = res.meta
  } catch (err: unknown) {
    errorMessage.value = extractApiError(err, t('common.somethingWentWrong')).message
  } finally {
    loading.value = false
  }
}

function selectTab(tab: TabType) {
  if (activeTab.value === tab) return
  activeTab.value = tab
  page.value = 1
  feedbackMessage.value = ''
  loadAppointments()
}

function openCancelDialog(appointment: Appointment) {
  cancelTarget.value = appointment
  cancelReason.value = ''
  cancelError.value = ''
}

function closeCancelDialog() {
  if (cancelLoading.value) return
  cancelTarget.value = null
  cancelReason.value = ''
  cancelError.value = ''
}

async function handleConfirmCancel() {
  if (!cancelTarget.value || cancelLoading.value) return

  cancelLoading.value = true
  cancelError.value = ''
  feedbackMessage.value = ''

  try {
    await cancelAppointment(cancelTarget.value.id, cancelReason.value)
    cancelTarget.value = null
    cancelReason.value = ''
    feedbackMessage.value = t('appointments.cancelSuccess')
    await loadAppointments()
  } catch (err: unknown) {
    cancelError.value = extractApiError(err, t('common.somethingWentWrong')).message
  } finally {
    cancelLoading.value = false
  }
}

function changePage(nextPage: number) {
  page.value = nextPage
  loadAppointments()
}

onMounted(loadAppointments)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">{{ t('appointments.title') }}</h1>
        <p class="mt-1 text-sm text-salon-muted">{{ t('appointments.subtitle') }}</p>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          :disabled="loading"
          class="min-h-[42px] rounded-xl border border-salon-border bg-white px-3.5 py-2 text-xs font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
          @click="loadAppointments"
        >
          {{ t('common.refresh') }}
        </button>
        <NuxtLink
          to="/booking"
          class="inline-flex min-h-[42px] items-center justify-center rounded-xl bg-salon-accent px-4 py-2 text-xs font-semibold text-white hover:bg-salon-accent-hover"
        >
          {{ t('home.bookCta') }}
        </NuxtLink>
      </div>
    </div>

    <div
      v-if="feedbackMessage"
      role="status"
      class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
    >
      {{ feedbackMessage }}
    </div>

    <!-- Upcoming / History Tabs -->
    <div role="tablist" class="inline-flex rounded-xl border border-salon-border bg-white p-1">
      <button
        role="tab"
        type="button"
        :aria-selected="activeTab === 'upcoming'"
        class="min-h-[40px] rounded-lg px-4 py-2 text-sm font-semibold transition"
        :class="
          activeTab === 'upcoming'
            ? 'bg-salon-primary text-white'
            : 'text-salon-muted hover:text-salon-primary'
        "
        @click="selectTab('upcoming')"
      >
        {{ t('appointments.tabUpcoming') }}
      </button>
      <button
        role="tab"
        type="button"
        :aria-selected="activeTab === 'past'"
        class="min-h-[40px] rounded-lg px-4 py-2 text-sm font-semibold transition"
        :class="
          activeTab === 'past'
            ? 'bg-salon-primary text-white'
            : 'text-salon-muted hover:text-salon-primary'
        "
        @click="selectTab('past')"
      >
        {{ t('appointments.tabHistory') }}
      </button>
    </div>

    <div
      v-if="errorMessage"
      role="alert"
      class="rounded-card border border-red-200 bg-red-50 p-5 text-sm text-red-800"
    >
      <p>{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-3 rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-800"
        @click="loadAppointments"
      >
        {{ t('common.retry') }}
      </button>
    </div>

    <div v-else-if="loading" class="space-y-3">
      <div
        v-for="n in 3"
        :key="n"
        class="h-32 animate-pulse rounded-card border border-salon-border bg-white"
      />
    </div>

    <div
      v-else-if="appointments.length === 0"
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
    >
      <p class="text-base font-bold text-salon-primary">
        {{ activeTab === 'upcoming' ? t('appointments.emptyUpcomingTitle') : t('appointments.emptyHistoryTitle') }}
      </p>
      <p class="mt-1 text-sm text-salon-muted">
        {{ activeTab === 'upcoming' ? t('appointments.emptyUpcomingBody') : t('appointments.emptyHistoryBody') }}
      </p>
      <NuxtLink
        v-if="activeTab === 'upcoming'"
        to="/booking"
        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
      >
        {{ t('home.bookCta') }}
      </NuxtLink>
    </div>

    <div v-else class="space-y-4">
      <AppointmentCard
        v-for="appt in appointments"
        :key="appt.id"
        :appointment="appt"
        :can-cancel="canCustomerCancel(appt)"
        @cancel="openCancelDialog"
      />

      <div
        v-if="meta && meta.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-salon-muted"
      >
        <span>
          {{
            t('common.pageSummary', {
              current: meta.current_page,
              total: meta.last_page,
              count: meta.total,
            })
          }}
        </span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="min-h-[38px] rounded-xl border border-salon-border bg-white px-3.5 py-1.5 font-semibold text-salon-primary disabled:opacity-50"
            @click="changePage(meta.current_page - 1)"
          >
            {{ t('common.previousPage') }}
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="min-h-[38px] rounded-xl border border-salon-border bg-white px-3.5 py-1.5 font-semibold text-salon-primary disabled:opacity-50"
            @click="changePage(meta.current_page + 1)"
          >
            {{ t('common.nextPage') }}
          </button>
        </div>
      </div>
    </div>

    <ConfirmDialog
      :open="Boolean(cancelTarget)"
      :title="t('appointments.cancelDialogTitle')"
      :description="
        cancelTarget
          ? t('appointments.cancelDialogBody', {
              service: serviceName(cancelTarget),
              date: formatPhnomPenhDate(cancelTarget.appointment_date, locale),
              time: cancelTarget.start_time,
            })
          : ''
      "
      :confirm-label="cancelLoading ? t('common.loading') : t('appointments.cancelConfirm')"
      :cancel-label="t('appointments.cancelKeeping')"
      :loading="cancelLoading"
      danger
      @confirm="handleConfirmCancel"
      @cancel="closeCancelDialog"
    >
      <div class="space-y-2">
        <p
          v-if="cancelError"
          role="alert"
          class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800"
        >
          {{ cancelError }}
        </p>

        <label for="cancel-reason-list" class="block text-xs font-semibold text-salon-primary">
          {{ t('appointments.cancelReasonLabel') }}
          <span class="font-normal text-salon-muted">({{ t('common.optional') }})</span>
        </label>
        <input
          id="cancel-reason-list"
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
