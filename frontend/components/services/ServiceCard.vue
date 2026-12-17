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

const { t, serviceName, serviceDescription } = useLocale()

const categoryVisual = computed(() => {
  const lower = props.service.name.toLowerCase()
  if (lower.includes('hair') || lower.includes('cut') || lower.includes('blow') || lower.includes('keratin')) {
    return { bg: 'bg-[#F3EAE0]', tint: 'text-[#B85D3B]', icon: 'scissors' as const }
  }
  if (lower.includes('nail') || lower.includes('manicure') || lower.includes('pedicure') || lower.includes('gel')) {
    return { bg: 'bg-[#F4E8E5]', tint: 'text-[#C25C52]', icon: 'hand' as const }
  }
  if (lower.includes('facial') || lower.includes('skin') || lower.includes('spa') || lower.includes('massage')) {
    return { bg: 'bg-[#E9EFEA]', tint: 'text-[#3D7A5E]', icon: 'leaf' as const }
  }
  return { bg: 'bg-[#F3EDE4]', tint: 'text-salon-accent', icon: 'sparkle' as const }
})
</script>

<template>
  <article
    class="group flex flex-col justify-between rounded-card border bg-white p-4 transition sm:p-5"
    :class="[
      selected
        ? 'border-salon-accent bg-[#FFFBF8] ring-2 ring-salon-accent/25 shadow-sm'
        : 'border-salon-border hover:border-salon-primary/30 hover:shadow-sm shadow-xs',
      selectable ? 'cursor-pointer active:scale-[0.99]' : '',
    ]"
    @click="selectable ? emit('select', props.service) : undefined"
  >
    <div>
      <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-3">
          <div
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition"
            :class="[categoryVisual.bg, categoryVisual.tint]"
            aria-hidden="true"
          >
            <!-- Hair / Scissors -->
            <svg v-if="categoryVisual.icon === 'scissors'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="m7.848 8.25 1.536.887M7.848 8.25a3 3 0 1 1-5.196-3 3 3 0 0 1 5.196 3Zm1.536.887a2.165 2.165 0 0 1 1.083 1.839c.005.351.054.695.14 1.024M9.384 9.137l2.077 1.199M7.848 15.75l1.536-.887m-1.536.887a3 3 0 1 1-5.196 3 3 3 0 0 1 5.196-3Zm1.536-.887a2.165 2.165 0 0 0 1.083-1.838c.005-.352.054-.695.14-1.025m-1.223 2.863 2.077-1.199m0-3.328a4.323 4.323 0 0 1 2.068-1.379l5.325-1.628a4.5 4.5 0 0 1 2.48-.044l.803.215-7.794 4.5m-2.882-1.664A4.33 4.33 0 0 0 10.607 12m3.736 0 7.794 4.5-.802.215a4.5 4.5 0 0 1-2.48-.043l-5.326-1.629a4.324 4.324 0 0 1-2.068-1.379M14.343 12l-2.882 1.664" />
            </svg>
            <!-- Facial / Botanical Leaf -->
            <svg v-else-if="categoryVisual.icon === 'leaf'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c4.5-2.5 8-6.5 8-12 0-2.5-1-4.5-2-6-3.5 0-7 1.5-9.5 4.5C6.5 10 5 13 5 16c0 2 .5 3.5 1.5 5 1.5 0 3.5 0 5.5 0Zm0 0V11m0 4 3-3" />
            </svg>
            <!-- Nails / Gem -->
            <svg v-else-if="categoryVisual.icon === 'hand'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 9.75 12 21l7.5-11.25L12 3Zm-7.5 6.75h15M9 9.75 12 21l3-11.25" />
            </svg>
            <!-- Default Sparkle -->
            <svg v-else class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
            </svg>
          </div>

          <div class="min-w-0">
            <h3 class="break-words text-base font-bold leading-relaxed text-salon-primary">
              {{ serviceName(service) }}
            </h3>
            <p class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-salon-muted">
              <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>{{ t('common.minutes', { count: service.duration_minutes }) }}</span>
            </p>
          </div>
        </div>

        <div class="flex shrink-0 flex-col items-end gap-1">
          <span class="rounded-full bg-salon-bg px-3 py-1 text-sm font-bold text-salon-primary">
            {{ formatUsd(service.price_formatted) }}
          </span>
          <span
            v-if="selectable && selected"
            class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-salon-accent text-white"
            aria-hidden="true"
          >
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
          </span>
        </div>
      </div>

      <p class="mt-3 line-clamp-2 text-sm text-salon-muted">
        {{ serviceDescription(service) }}
      </p>
    </div>

    <div class="mt-4 flex items-center gap-2 border-t border-salon-border/60 pt-3.5">
      <template v-if="selectable">
        <button
          type="button"
          class="min-h-[44px] w-full rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-salon-accent"
          :class="
            selected
              ? 'bg-salon-primary text-white'
              : 'bg-salon-accent text-white hover:bg-salon-accent-hover'
          "
          @click.stop="emit('select', props.service)"
        >
          {{ selected ? t('common.confirm') : t('services.selectService') }}
        </button>
      </template>

      <template v-else>
        <NuxtLink
          :to="`/services/${service.id}`"
          class="inline-flex min-h-[42px] flex-1 items-center justify-center rounded-xl border border-salon-border bg-white px-3 py-2 text-xs font-semibold text-salon-primary transition hover:bg-salon-bg sm:text-sm"
        >
          {{ t('services.viewService') }}
        </NuxtLink>
        <NuxtLink
          :to="`/booking?service_id=${service.id}`"
          class="inline-flex min-h-[42px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-3 py-2 text-xs font-semibold text-white transition hover:bg-salon-accent-hover sm:text-sm"
        >
          {{ t('common.bookNow') }}
        </NuxtLink>
      </template>
    </div>
  </article>
</template>
