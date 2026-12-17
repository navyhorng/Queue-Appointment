<script setup lang="ts">
import { getPhnomPenhToday } from '~/utils/date'

const props = defineProps<{
  modelValue: string
  error?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const { t, locale } = useLocale()
const today = getPhnomPenhToday()
const showCustomPicker = ref(false)

interface CalendarDay {
  value: string
  topLabel: string
  dayNumber: string
  monthShort: string
}

function buildDay(offset: number): CalendarDay {
  const base = new Date(`${today}T12:00:00+07:00`)
  base.setUTCDate(base.getUTCDate() + offset)

  const iso = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Phnom_Penh',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(base)

  const langTag = locale.value === 'km' ? 'km-KH' : 'en-US'
  const weekday = new Intl.DateTimeFormat(langTag, {
    timeZone: 'Asia/Phnom_Penh',
    weekday: 'short',
  }).format(base)
  const dayNumber = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Phnom_Penh',
    day: 'numeric',
  }).format(base)
  const monthShort = new Intl.DateTimeFormat(langTag, {
    timeZone: 'Asia/Phnom_Penh',
    month: 'short',
  }).format(base)

  let topLabel = weekday
  if (offset === 0) topLabel = t('booking.todayShort')
  else if (offset === 1) topLabel = t('booking.tomorrowShort')

  return {
    value: iso,
    topLabel,
    dayNumber,
    monthShort,
  }
}

const nextSevenDays = computed<CalendarDay[]>(() =>
  Array.from({ length: 7 }, (_, i) => buildDay(i)),
)

const isCustomDateSelected = computed(() =>
  Boolean(props.modelValue) && !nextSevenDays.value.some((d) => d.value === props.modelValue),
)

function onInput(event: Event) {
  const target = event.target as HTMLInputElement
  if (target.value) {
    emit('update:modelValue', target.value)
  }
}
</script>

<template>
  <div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <label for="booking-date" class="text-sm font-bold text-salon-primary">
        {{ t('booking.dateLabel') }}
      </label>

      <button
        type="button"
        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-salon-accent hover:bg-salon-accent/10"
        @click="showCustomPicker = !showCustomPicker"
      >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5A2.25 2.25 0 0 1 5.25 5.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25" />
        </svg>
        <span>{{ t('booking.moreDates') }}</span>
      </button>
    </div>

    <!-- 7-Day Horizontal Calendar Strip (Swipeable on Mobile / Grid on Desktop) -->
    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:grid sm:grid-cols-7 sm:overflow-visible">
      <button
        v-for="day in nextSevenDays"
        :key="day.value"
        type="button"
        :aria-pressed="props.modelValue === day.value"
        class="flex min-h-[76px] min-w-[70px] shrink-0 flex-col items-center justify-center rounded-2xl border px-2 py-2 text-center transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent sm:min-w-0"
        :class="
          props.modelValue === day.value
            ? 'border-salon-primary bg-salon-primary text-white shadow-xs'
            : 'border-salon-border bg-white text-salon-primary hover:border-salon-accent/60 hover:bg-salon-bg'
        "
        @click="emit('update:modelValue', day.value)"
      >
        <span
          class="max-w-full truncate text-[10px] font-semibold"
          :class="props.modelValue === day.value ? 'text-white/80' : 'text-salon-muted'"
        >
          {{ day.topLabel }}
        </span>
        <span class="mt-0.5 text-lg font-bold leading-tight">
          {{ day.dayNumber }}
        </span>
        <span
          class="text-[10px] font-medium"
          :class="props.modelValue === day.value ? 'text-white/80' : 'text-salon-muted'"
        >
          {{ day.monthShort }}
        </span>
      </button>
    </div>

    <div v-if="showCustomPicker || isCustomDateSelected" class="pt-1">
      <input
        id="booking-date"
        :value="props.modelValue"
        type="date"
        :min="today"
        required
        class="min-h-[46px] w-full max-w-xs rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        @input="onInput"
      >
    </div>

    <p v-if="error" class="text-xs font-medium text-salon-danger">{{ error }}</p>
  </div>
</template>
