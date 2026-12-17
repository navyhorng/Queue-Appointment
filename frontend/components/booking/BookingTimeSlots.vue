<script setup lang="ts">
import type { AvailabilityResponse, AvailabilitySlot } from '~/types/appointment'

const props = defineProps<{
  availability: AvailabilityResponse | null
  selectedStartTime: string
  loading: boolean
  error?: string
  fieldError?: string
}>()

const emit = defineEmits<{
  select: [slot: AvailabilitySlot]
  refresh: []
}>()

const { t } = useLocale()

interface SlotPeriod {
  key: 'morning' | 'afternoon' | 'evening'
  label: string
  slots: AvailabilitySlot[]
  openCount: number
}

const groupedPeriods = computed<SlotPeriod[]>(() => {
  const all = props.availability?.slots ?? []
  const morning: AvailabilitySlot[] = []
  const afternoon: AvailabilitySlot[] = []
  const evening: AvailabilitySlot[] = []

  for (const slot of all) {
    const hour = Number.parseInt(slot.start_time.slice(0, 2), 10)
    if (hour < 12) morning.push(slot)
    else if (hour < 17) afternoon.push(slot)
    else evening.push(slot)
  }

  return [
    {
      key: 'morning' as const,
      label: t('booking.periodMorning'),
      slots: morning,
      openCount: morning.filter((s) => s.available).length,
    },
    {
      key: 'afternoon' as const,
      label: t('booking.periodAfternoon'),
      slots: afternoon,
      openCount: afternoon.filter((s) => s.available).length,
    },
    {
      key: 'evening' as const,
      label: t('booking.periodEvening'),
      slots: evening,
      openCount: evening.filter((s) => s.available).length,
    },
  ].filter((p) => p.slots.length > 0)
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <p class="text-sm font-bold text-salon-primary">{{ t('booking.timeSlotsLabel') }}</p>
        <p v-if="availability" class="text-xs text-salon-muted">
          {{
            t('booking.salonHours', {
              open: availability.open_time,
              close: availability.close_time,
              tz: availability.timezone,
            })
          }}
        </p>
      </div>

      <button
        type="button"
        :disabled="loading"
        class="inline-flex min-h-[36px] items-center gap-1.5 rounded-xl border border-salon-border bg-white px-3 py-1.5 text-xs font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
        @click="emit('refresh')"
      >
        <svg class="h-3.5 w-3.5" :class="{ 'animate-spin': loading }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" />
        </svg>
        <span>{{ t('common.refresh') }}</span>
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
      <div
        v-for="n in 8"
        :key="n"
        class="h-14 animate-pulse rounded-xl border border-salon-border bg-salon-bg"
      />
    </div>

    <div
      v-else-if="error"
      class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
    >
      <p>{{ error }}</p>
      <button
        type="button"
        class="mt-2 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900"
        @click="emit('refresh')"
      >
        {{ t('common.retry') }}
      </button>
    </div>

    <div
      v-else-if="availability && availability.slots.length === 0"
      class="rounded-xl border border-dashed border-salon-border bg-salon-bg p-6 text-center"
    >
      <p class="text-sm font-semibold text-salon-primary">{{ t('booking.noSlotsTitle') }}</p>
      <p class="mt-1 text-xs text-salon-muted">{{ t('booking.noSlotsBody') }}</p>
    </div>

    <div v-else-if="groupedPeriods.length > 0" class="space-y-4">
      <div v-for="period in groupedPeriods" :key="period.key" class="space-y-2">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-salon-muted">
            {{ period.label }}
          </p>
          <span
            class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
            :class="period.openCount > 0 ? 'bg-emerald-50 text-salon-success' : 'bg-stone-100 text-salon-muted'"
          >
            {{ t('booking.availableSlotsCount', { count: period.openCount }) }}
          </span>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
          <button
            v-for="slot in period.slots"
            :key="slot.start_time"
            type="button"
            :disabled="!slot.available"
            :aria-pressed="selectedStartTime === slot.start_time"
            class="flex min-h-[56px] flex-col items-center justify-center rounded-xl border px-2 py-2 text-center transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
            :class="[
              selectedStartTime === slot.start_time
                ? 'border-salon-accent bg-salon-accent text-white shadow-xs'
                : slot.available
                  ? 'border-salon-border bg-white text-salon-primary hover:border-salon-accent hover:bg-salon-accent/5'
                  : 'cursor-not-allowed border-salon-border/50 bg-stone-100/80 text-salon-muted/60',
            ]"
            @click="slot.available && emit('select', slot)"
          >
            <span class="text-sm font-bold leading-tight" :class="{ 'line-through': !slot.available }">
              {{ slot.start_time }}
            </span>
            <span class="mt-0.5 text-[10px] font-medium opacity-85">
              <template v-if="slot.available">{{ t('booking.slotAvailable', { end: slot.end_time }) }}</template>
              <template v-else-if="slot.reason === 'past'">{{ t('booking.slotPast') }}</template>
              <template v-else>{{ t('booking.slotFull') }}</template>
            </span>
          </button>
        </div>
      </div>
    </div>

    <p v-if="fieldError" class="text-xs font-medium text-salon-danger">{{ fieldError }}</p>
  </div>
</template>
