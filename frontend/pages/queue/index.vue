<script setup lang="ts">
import type { CustomerQueueSnapshot } from '~/types/queue'
import { extractApiError, formatPhnomPenhTimeFromIso } from '~/utils/date'

definePageMeta({
  layout: 'customer',
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const { t, locale, serviceName } = useLocale()
const { fetchMyQueueSnapshot } = useQueue()

const snapshot = ref<CustomerQueueSnapshot | null>(null)
const loading = ref(true)
const refreshing = ref(false)
const errorMessage = ref('')

async function loadQueue(isManual = false) {
  if (isManual) {
    refreshing.value = true
  } else {
    loading.value = true
  }
  errorMessage.value = ''

  try {
    snapshot.value = await fetchMyQueueSnapshot()
  } catch (err: unknown) {
    errorMessage.value = extractApiError(err, t('queue.errorBody')).message
  } finally {
    loading.value = false
    refreshing.value = false
  }
}

const lastUpdatedFormatted = computed(() =>
  snapshot.value ? formatPhnomPenhTimeFromIso(snapshot.value.lastUpdatedAt, locale.value) : null,
)

onMounted(() => loadQueue(false))
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">{{ t('queue.title') }}</h1>
        <p class="mt-1 text-sm text-salon-muted">{{ t('queue.subtitle') }}</p>
      </div>

      <button
        type="button"
        :disabled="loading || refreshing"
        class="min-h-[42px] rounded-xl border border-salon-border bg-white px-4 py-2 text-xs font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
        @click="loadQueue(true)"
      >
        {{ refreshing ? t('common.loading') : t('common.refresh') }}
      </button>
    </div>

    <div
      v-if="lastUpdatedFormatted && !errorMessage"
      class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-salon-border bg-white px-4 py-2.5 text-xs text-salon-muted"
    >
      <span>{{ t('queue.lastUpdated', { time: lastUpdatedFormatted }) }}</span>
      <span>{{ t('queue.manualRefreshNote') }}</span>
    </div>

    <div v-if="loading" class="space-y-4">
      <div class="h-60 animate-pulse rounded-card border border-salon-border bg-white" />
      <div class="h-28 animate-pulse rounded-card border border-salon-border bg-white" />
    </div>

    <div
      v-else-if="errorMessage"
      role="alert"
      class="rounded-card border border-red-200 bg-red-50 p-6 text-sm text-red-900"
    >
      <h2 class="font-bold">{{ t('queue.errorTitle') }}</h2>
      <p class="mt-1 text-red-800">{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-4 min-h-[42px] rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-900"
        @click="loadQueue(true)"
      >
        {{ t('common.retry') }}
      </button>
    </div>

    <template v-else-if="snapshot?.activeEntry">
      <QueueTicket :entry="snapshot.activeEntry" />
      <QueueProgress :status="snapshot.activeEntry.status" />
      <QueueWaitingInfo :entry="snapshot.activeEntry" />
    </template>

    <section
      v-else-if="snapshot?.confirmedToday"
      class="rounded-card border border-blue-200 bg-white p-6 shadow-xs space-y-4"
    >
      <AppointmentStatus :status="snapshot.confirmedToday.status" />
      <h2 class="text-lg font-bold text-salon-primary">{{ t('queue.confirmedTodayTitle') }}</h2>
      <p class="text-sm text-salon-muted">
        {{
          t('queue.confirmedTodayBody', {
            service: serviceName(snapshot.confirmedToday),
            time: snapshot.confirmedToday.start_time,
          })
        }}
      </p>
      <NuxtLink
        :to="`/appointments/${snapshot.confirmedToday.id}`"
        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-primary px-5 py-2.5 text-sm font-semibold text-white"
      >
        {{ t('queue.viewAppointmentCta') }}
      </NuxtLink>
    </section>

    <section
      v-else-if="snapshot?.pendingToday"
      class="rounded-card border border-amber-200 bg-white p-6 shadow-xs space-y-4"
    >
      <AppointmentStatus :status="snapshot.pendingToday.status" />
      <h2 class="text-lg font-bold text-salon-primary">{{ t('queue.pendingTodayTitle') }}</h2>
      <p class="text-sm text-salon-muted">
        {{
          t('queue.pendingTodayBody', {
            service: serviceName(snapshot.pendingToday),
            time: snapshot.pendingToday.start_time,
          })
        }}
      </p>
      <NuxtLink
        :to="`/appointments/${snapshot.pendingToday.id}`"
        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
      >
        {{ t('queue.viewAppointmentCta') }}
      </NuxtLink>
    </section>

    <section
      v-else
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center space-y-3"
    >
      <h2 class="text-lg font-bold text-salon-primary">{{ t('queue.noActiveTitle') }}</h2>
      <p class="mx-auto max-w-md text-sm text-salon-muted">{{ t('queue.noActiveBody') }}</p>
      <div class="flex flex-wrap justify-center gap-2.5 pt-2">
        <NuxtLink
          to="/booking"
          class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
        >
          {{ t('queue.bookCta') }}
        </NuxtLink>
        <NuxtLink
          to="/appointments"
          class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
        >
          {{ t('appointments.title') }}
        </NuxtLink>
      </div>
    </section>
  </div>
</template>
