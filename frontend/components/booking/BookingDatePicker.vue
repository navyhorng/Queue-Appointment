<script setup lang="ts">
import { formatPhnomPenhDate, getPhnomPenhToday } from '~/utils/date'

const props = defineProps<{
  modelValue: string
  error?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const { t, locale } = useLocale()
const today = getPhnomPenhToday()

function addDays(baseDate: string, days: number): string {
  const date = new Date(`${baseDate}T12:00:00+07:00`)
  date.setUTCDate(date.getUTCDate() + days)
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Phnom_Penh',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(date)
}

const quickDates = computed(() => [
  { value: today, label: formatPhnomPenhDate(today, locale.value) },
  { value: addDays(today, 1), label: formatPhnomPenhDate(addDays(today, 1), locale.value) },
  { value: addDays(today, 2), label: formatPhnomPenhDate(addDays(today, 2), locale.value) },
])

function onInput(event: Event) {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
}
</script>

<template>
  <div class="space-y-3">
    <label for="booking-date" class="block text-sm font-semibold text-salon-primary">
      {{ t('booking.dateLabel') }}
    </label>

    <div class="flex flex-wrap gap-2">
      <button
        v-for="item in quickDates"
        :key="item.value"
        type="button"
        class="min-h-[40px] rounded-xl border px-3 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
        :class="
          props.modelValue === item.value
            ? 'border-salon-primary bg-salon-primary text-white'
            : 'border-salon-border bg-white text-salon-primary hover:bg-salon-bg'
        "
        @click="emit('update:modelValue', item.value)"
      >
        {{ item.label }}
      </button>
    </div>

    <input
      id="booking-date"
      :value="props.modelValue"
      type="date"
      :min="today"
      required
      class="min-h-[46px] w-full max-w-xs rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
      @input="onInput"
    >

    <p v-if="error" class="text-xs font-medium text-salon-danger">{{ error }}</p>
  </div>
</template>
