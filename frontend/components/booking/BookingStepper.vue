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
</script>

<template>
  <nav aria-label="Booking progress" class="rounded-card border border-salon-border bg-white p-3 sm:p-4">
    <ol class="grid grid-cols-4 gap-2">
      <li v-for="step in steps" :key="step.id" class="min-w-0">
        <button
          type="button"
          :disabled="!props.canVisitStep(step.id)"
          :aria-current="currentStep === step.id ? 'step' : undefined"
          class="flex w-full flex-col items-center gap-1.5 rounded-xl px-1 py-2 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent disabled:cursor-not-allowed"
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
            class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold"
            :class="[
              currentStep === step.id
                ? 'bg-salon-accent text-white'
                : step.id < currentStep
                  ? 'bg-salon-primary text-white'
                  : 'border border-salon-border bg-salon-bg text-salon-muted',
            ]"
          >
            {{ step.id }}
          </span>
          <span class="max-w-full truncate text-[11px] font-semibold sm:text-xs">
            {{ step.label }}
          </span>
        </button>
      </li>
    </ol>
  </nav>
</template>
