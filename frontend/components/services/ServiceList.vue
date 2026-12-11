<script setup lang="ts">
import type { Service } from '~/types/service'

withDefaults(
  defineProps<{
    services: Service[]
    loading?: boolean
    error?: string
    selectable?: boolean
    selectedId?: number | null
  }>(),
  {
    loading: false,
    error: '',
    selectable: false,
    selectedId: null,
  },
)

const emit = defineEmits<{
  retry: []
  select: [service: Service]
}>()

const { t } = useLocale()
</script>

<template>
  <div
    v-if="error"
    class="rounded-card border border-red-200 bg-red-50 p-5 text-sm text-red-800"
  >
    <p class="font-semibold">{{ t('services.errorTitle') }}</p>
    <p class="mt-1 text-red-700">{{ error }}</p>
    <button
      type="button"
      class="mt-3 min-h-[40px] rounded-xl bg-white px-4 py-2 text-xs font-semibold text-red-800 border border-red-200 hover:bg-red-100"
      @click="emit('retry')"
    >
      {{ t('common.retry') }}
    </button>
  </div>

  <div v-else-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div
      v-for="n in 3"
      :key="n"
      class="overflow-hidden rounded-card border border-salon-border bg-white"
    >
      <div class="h-28 animate-pulse bg-[#EFE8DE]" />
      <div class="space-y-3 p-5">
        <div class="h-5 w-2/3 animate-pulse rounded bg-stone-200" />
        <div class="h-4 w-1/3 animate-pulse rounded bg-stone-100" />
        <div class="h-4 w-full animate-pulse rounded bg-stone-100" />
        <div class="h-11 w-full animate-pulse rounded-xl bg-stone-200" />
      </div>
    </div>
  </div>

  <div
    v-else-if="services.length === 0"
    class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
  >
    <p class="text-base font-semibold text-salon-primary">{{ t('services.emptyTitle') }}</p>
    <p class="mt-1 text-sm text-salon-muted">{{ t('services.emptyBody') }}</p>
  </div>

  <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <ServiceCard
      v-for="service in services"
      :key="service.id"
      :service="service"
      :selectable="selectable"
      :selected="selectedId === service.id"
      @select="emit('select', $event)"
    />
  </div>
</template>
