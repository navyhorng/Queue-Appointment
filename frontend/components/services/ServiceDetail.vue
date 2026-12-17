<script setup lang="ts">
import type { Service } from '~/types/service'
import { formatUsd } from '~/utils/date'

defineProps<{
  service: Service
}>()

const { t, serviceName, serviceDescription } = useLocale()
</script>

<template>
  <article class="overflow-hidden rounded-card border border-salon-border bg-white shadow-xs">
    <div class="border-b border-salon-border/70 bg-[#F4ECE2] p-6 sm:p-8">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-salon-primary">
          <span class="h-1.5 w-1.5 rounded-full bg-salon-accent" aria-hidden="true" />
          {{ t('brand.salonName') }}
        </span>
        <span class="rounded-full bg-salon-primary px-4 py-1.5 text-base font-bold text-white shadow-xs">
          {{ formatUsd(service.price_formatted) }}
        </span>
      </div>

      <h1 class="mt-4 text-2xl font-bold tracking-tight text-salon-primary sm:text-3xl">
        {{ serviceName(service) }}
      </h1>

      <p class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-salon-primary/75">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span>{{ t('common.minutes', { count: service.duration_minutes }) }}</span>
      </p>
    </div>

    <div class="space-y-6 p-6 sm:p-8">
      <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-salon-border bg-salon-bg px-4 py-3.5">
          <p class="text-xs font-medium text-salon-muted">{{ t('services.priceLabel') }}</p>
          <p class="mt-1 text-xl font-bold text-salon-primary">{{ formatUsd(service.price_formatted) }}</p>
        </div>
        <div class="rounded-xl border border-salon-border bg-salon-bg px-4 py-3.5">
          <p class="text-xs font-medium text-salon-muted">{{ t('services.durationLabel') }}</p>
          <p class="mt-1 text-xl font-bold text-salon-primary">
            {{ t('common.minutes', { count: service.duration_minutes }) }}
          </p>
        </div>
      </div>

      <div>
        <h2 class="text-xs font-semibold uppercase tracking-wider text-salon-muted">
          {{ t('services.aboutTitle') }}
        </h2>
        <p class="mt-2.5 text-sm leading-relaxed text-salon-primary/90 sm:text-base">
          {{ serviceDescription(service) }}
        </p>
      </div>

      <div class="flex items-start gap-2.5 rounded-xl border border-salon-border/80 bg-salon-bg px-4 py-3 text-xs text-salon-muted">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-salon-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span>{{ t('services.priceNote') }}</span>
      </div>

      <div class="flex flex-col gap-2.5 sm:flex-row">
        <NuxtLink
          :to="`/booking?service_id=${service.id}`"
          class="inline-flex min-h-[50px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-6 py-3 text-sm font-semibold text-white shadow-xs transition active:scale-[0.99] hover:bg-salon-accent-hover"
        >
          {{ t('services.selectService') }}
        </NuxtLink>
        <NuxtLink
          to="/services"
          class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-3 text-sm font-semibold text-salon-primary hover:bg-salon-bg"
        >
          {{ t('services.detailBack') }}
        </NuxtLink>
      </div>
    </div>
  </article>
</template>
