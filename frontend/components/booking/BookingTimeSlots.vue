<script setup lang="ts">
import type { AvailabilityResponse, AvailabilitySlot } from '~/types/appointment'

defineProps<{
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
</script>

<template>
  <div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <p class="text-sm font-semibold text-salon-primary">{{ t('booking.timeSlotsLabel') }}</p>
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
        class="min-h-[36px] rounded-lg border border-salon-border bg-white px-3 py-1.5 text-xs font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
        @click="emit('refresh')"
      >
        {{ t('common.refresh') }}
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
      <div
        v-for="n in 8"
        :key="n"
        class="h-16 animate-pulse rounded-xl border border-salon-border bg-salon-bg"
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

    <div v-else-if="availability" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
      <button
        v-for="slot in availability.slots"
        :key="slot.start_time"
        type="button"
        :disabled="!slot.available"
        :aria-pressed="selectedStartTime === slot.start_time"
        class="flex min-h-[60px] flex-col items-center justify-center rounded-xl border px-3 py-2 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
        :class="[
          selectedStartTime === slot.start_time
            ? 'border-salon-accent bg-salon-accent text-white shadow-xs'
            : slot.available
              ? 'border-salon-border bg-white text-salon-primary hover:border-salon-accent hover:bg-salon-accent/5'
              : 'cursor-not-allowed border-salon-border/60 bg-stone-100 text-salon-muted/70',
        ]"
        @click="slot.available && emit('select', slot)"
      >
        <span class="text-sm font-bold" :class="{ 'line-through': !slot.available }">
          {{ slot.start_time }}
        </span>
        <span class="text-[11px] font-medium opacity-85">
          <template v-if="slot.available">{{ t('booking.slotAvailable', { end: slot.end_time }) }}</template>
          <template v-else-if="slot.reason === 'past'">{{ t('booking.slotPast') }}</template>
          <template v-else>{{ t('booking.slotFull') }}</template>
        </span>
      </button>
    </div>

    <p v-if="fieldError" class="text-xs font-medium text-salon-danger">{{ fieldError }}</p>
  </div>
</template>
