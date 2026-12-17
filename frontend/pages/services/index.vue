<script setup lang="ts">
import type { Service } from '~/types/service'
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const { t } = useLocale()
const { fetchServices } = useServices()

type SortMode = 'recommended' | 'price_asc' | 'duration_asc'

const services = ref<Service[]>([])
const loading = ref(true)
const errorMessage = ref('')
const searchQuery = ref('')
const sortBy = ref<SortMode>('recommended')

const filteredServices = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  const list = q
    ? services.value.filter(
        (s) =>
          s.name.toLowerCase().includes(q) ||
          (s.description && s.description.toLowerCase().includes(q)),
      )
    : [...services.value]

  if (sortBy.value === 'price_asc') {
    list.sort((a, b) => a.price - b.price)
  } else if (sortBy.value === 'duration_asc') {
    list.sort((a, b) => a.duration_minutes - b.duration_minutes)
  }

  return list
})

async function loadServices() {
  loading.value = true
  errorMessage.value = ''

  try {
    services.value = await fetchServices()
  } catch (err: unknown) {
    errorMessage.value = extractApiError(err, t('services.errorTitle')).message
  } finally {
    loading.value = false
  }
}

onMounted(loadServices)
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-2">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-salon-primary sm:text-3xl">
          {{ t('services.title') }}
        </h1>
        <p class="mt-1 text-sm text-salon-muted">{{ t('services.subtitle') }}</p>
      </div>
      <span
        v-if="!loading && !errorMessage && services.length > 0"
        class="rounded-full bg-white border border-salon-border px-3 py-1 text-xs font-semibold text-salon-muted"
      >
        {{ t('services.countLabel', { count: filteredServices.length }) }}
      </span>
    </div>

    <!-- Search & Sort Controls -->
    <div
      v-if="!loading && !errorMessage && services.length > 0"
      class="flex flex-col gap-3 rounded-card border border-salon-border bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between"
    >
      <div class="relative flex-1">
        <svg
          class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-salon-muted"
          fill="none"
          viewBox="0 0 24 24"
          stroke="currentColor"
          stroke-width="2"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.04 6.04a7.5 7.5 0 0 0 10.61 10.61Z" />
        </svg>
        <input
          v-model="searchQuery"
          type="search"
          :placeholder="t('services.searchPlaceholder')"
          :aria-label="t('services.searchPlaceholder')"
          class="min-h-[42px] w-full rounded-xl border border-salon-border bg-salon-bg pl-10 pr-3.5 py-2 text-sm text-salon-primary placeholder:text-salon-muted focus:border-salon-accent focus:bg-white focus:outline-none"
        >
      </div>

      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="option in ([
            { id: 'recommended', label: t('services.sortRecommended') },
            { id: 'price_asc', label: t('services.sortPriceAsc') },
            { id: 'duration_asc', label: t('services.sortDurationAsc') },
          ] as const)"
          :key="option.id"
          type="button"
          :aria-pressed="sortBy === option.id"
          class="min-h-[38px] rounded-xl px-3 py-1.5 text-xs font-semibold transition"
          :class="
            sortBy === option.id
              ? 'bg-salon-primary text-white'
              : 'border border-salon-border bg-white text-salon-primary hover:bg-salon-bg'
          "
          @click="sortBy = option.id"
        >
          {{ option.label }}
        </button>
      </div>
    </div>

    <div
      v-if="!loading && !errorMessage && services.length > 0 && filteredServices.length === 0"
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
    >
      <p class="text-base font-bold text-salon-primary">{{ t('services.noMatchTitle') }}</p>
      <p class="mt-1 text-sm text-salon-muted">{{ t('services.noMatchBody') }}</p>
      <button
        type="button"
        class="mt-4 min-h-[42px] rounded-xl bg-salon-primary px-4 py-2 text-xs font-semibold text-white"
        @click="searchQuery = ''; sortBy = 'recommended'"
      >
        {{ t('services.clearFilters') }}
      </button>
    </div>

    <ServiceList
      v-else
      :services="filteredServices"
      :loading="loading"
      :error="errorMessage"
      @retry="loadServices"
    />
  </div>
</template>
