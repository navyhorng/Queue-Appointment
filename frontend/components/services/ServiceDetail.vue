<script setup lang="ts">
import type { Service } from '~/types/service'
import { formatUsd } from '~/utils/date'

defineProps<{
  service: Service
}>()

const { t } = useLocale()
</script>

<template>
  <article class="overflow-hidden rounded-card border border-salon-border bg-white shadow-xs">
    <div class="flex h-44 flex-col justify-between bg-[#F3EDE4] p-6 sm:h-52">
      <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-salon-primary">
        {{ t('brand.salonName') }}
      </span>
      <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">
          {{ service.name }}
        </h1>
        <span class="rounded-full bg-salon-primary px-4 py-1.5 text-base font-bold text-white">
          {{ formatUsd(service.price_formatted) }}
        </span>
      </div>
    </div>

    <div class="space-y-6 p-6">
      <div class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-xl border border-salon-border bg-salon-bg px-4 py-3">
          <p class="text-xs font-medium text-salon-muted">{{ t('services.priceLabel') }}</p>
          <p class="mt-1 text-lg font-bold text-salon-primary">{{ formatUsd(service.price_formatted) }}</p>
        </div>
        <div class="rounded-xl border border-salon-border bg-salon-bg px-4 py-3">
          <p class="text-xs font-medium text-salon-muted">{{ t('services.durationLabel') }}</p>
          <p class="mt-1 text-lg font-bold text-salon-primary">
            {{ t('common.minutes', { count: service.duration_minutes }) }}
          </p>
        </div>
      </div>

      <div>
        <h2 class="text-sm font-semibold uppercase tracking-wide text-salon-muted">
          {{ t('services.aboutTitle') }}
        </h2>
        <p class="mt-2 text-sm text-salon-primary/90 sm:text-base">
          {{ service.description || t('services.defaultDescription') }}
        </p>
      </div>

      <p class="rounded-xl bg-salon-bg px-4 py-3 text-xs text-salon-muted">
        {{ t('services.priceNote') }}
      </p>

      <div class="flex flex-col gap-2 sm:flex-row">
        <NuxtLink
          :to="`/booking?service_id=${service.id}`"
          class="inline-flex min-h-[48px] flex-1 items-center justify-center rounded-xl bg-salon-accent px-6 py-3 text-sm font-semibold text-white transition hover:bg-salon-accent-hover"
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
