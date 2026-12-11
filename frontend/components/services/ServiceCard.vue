<script setup lang="ts">
import type { Service } from '~/types/service'
import { formatUsd } from '~/utils/date'

const props = withDefaults(
  defineProps<{
    service: Service
    selectable?: boolean
    selected?: boolean
  }>(),
  {
    selectable: false,
    selected: false,
  },
)

const emit = defineEmits<{
  select: [service: Service]
}>()

const { t } = useLocale()
</script>

<template>
  <article
    class="flex flex-col overflow-hidden rounded-card border bg-white transition"
    :class="[
      selected
        ? 'border-salon-accent ring-2 ring-salon-accent/25 shadow-sm'
        : 'border-salon-border hover:border-salon-primary/25 shadow-xs',
    ]"
  >
    <!-- Graceful placeholder visual (backend does not yet provide service images) -->
    <div class="flex h-28 items-center justify-between bg-[#F3EDE4] px-5">
      <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/80 text-salon-accent">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
        </svg>
      </div>

      <span class="rounded-full bg-white px-3 py-1 text-sm font-bold text-salon-primary shadow-xs">
        {{ formatUsd(service.price_formatted) }}
      </span>
    </div>

    <div class="flex flex-1 flex-col justify-between p-5">
      <div>
        <div class="flex items-start justify-between gap-2">
          <h3 class="text-base font-semibold text-salon-primary">
            {{ service.name }}
          </h3>
        </div>

        <p class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-medium text-salon-muted">
          <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
          <span>{{ t('common.minutes', { count: service.duration_minutes }) }}</span>
        </p>

        <p class="mt-3 line-clamp-2 text-sm text-salon-muted">
          {{ service.description || t('services.defaultDescription') }}
        </p>
      </div>

      <div class="mt-5 flex items-center gap-2 pt-4 border-t border-salon-border/60">
        <template v-if="selectable">
          <button
            type="button"
            class="min-h-[44px] w-full rounded-xl px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
            :class="
              selected
                ? 'bg-salon-primary text-white'
                : 'bg-salon-accent text-white hover:bg-salon-accent-hover'
            "
            @click="emit('select', props.service)"
          >
            {{ selected ? t('common.confirm') : t('services.selectService') }}
          </button>
        </template>

        <template v-else>
          <NuxtLink
            :to="`/services/${service.id}`"
            class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl border border-salon-border bg-white px-3 py-2 text-sm font-medium text-salon-primary hover:bg-salon-bg"
          >
            {{ t('services.viewService') }}
          </NuxtLink>
          <NuxtLink
            :to="`/booking?service_id=${service.id}`"
            class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-3 py-2 text-sm font-semibold text-white hover:bg-salon-accent-hover"
          >
            {{ t('common.bookNow') }}
          </NuxtLink>
        </template>
      </div>
    </div>
  </article>
</template>
