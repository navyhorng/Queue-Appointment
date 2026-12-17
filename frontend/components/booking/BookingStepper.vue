<script setup lang="ts">
const props = defineProps<{
  currentStep: 1 | 2 | 3 | 4
  canVisitStep: (step: 1 | 2 | 3 | 4) => boolean
}>()

const emit = defineEmits<{
  select: [step: 1 | 2 | 3 | 4]
}>()

const { t } = useLocale()

const steps = computed(() => [
  { id: 1 as const, label: t('booking.steps.service') },
  { id: 2 as const, label: t('booking.steps.datetime') },
  { id: 3 as const, label: t('booking.steps.details') },
  { id: 4 as const, label: t('booking.steps.review') },
])

const progressPercent = computed(() => `${((props.currentStep - 1) / 3) * 100}%`)
</script>

<template>
  <nav aria-label="Booking progress" class="rounded-card border border-salon-border bg-white p-3.5 shadow-xs sm:p-4">
    <!-- Subtle Progress Track -->
    <div class="mb-3 h-1.5 w-full overflow-hidden rounded-full bg-salon-bg">
      <div
        class="h-full rounded-full bg-salon-accent transition-all duration-300"
        :style="{ width: progressPercent }"
      />
    </div>

    <ol class="grid grid-cols-4 gap-1.5 sm:gap-2">
      <li v-for="step in steps" :key="step.id" class="min-w-0">
        <button
          type="button"
          :disabled="!props.canVisitStep(step.id)"
          :aria-current="currentStep === step.id ? 'step' : undefined"
          class="flex w-full flex-col items-center gap-1.5 rounded-xl px-1 py-1.5 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent disabled:cursor-not-allowed"
          :class="[
            currentStep === step.id
              ? 'bg-salon-accent/10 text-salon-accent'
              : step.id < currentStep
                ? 'text-salon-primary hover:bg-salon-bg'
                : 'text-salon-muted opacity-70',
          ]"
          @click="emit('select', step.id)"
        >
          <span
            class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold transition"
            :class="[
              currentStep === step.id
                ? 'bg-salon-accent text-white shadow-xs'
                : step.id < currentStep
                  ? 'bg-salon-primary text-white'
                  : 'border border-salon-border bg-salon-bg text-salon-muted',
            ]"
          >
            <svg
              v-if="step.id < currentStep"
              class="h-3.5 w-3.5"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="2.5"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <template v-else>{{ step.id }}</template>
          </span>
          <span class="max-w-full truncate text-[11px] font-semibold sm:text-xs">
            {{ step.label }}
          </span>
        </button>
      </li>
    </ol>
  </nav>
</template>
