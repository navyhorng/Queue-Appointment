<script setup lang="ts">
import type { Service } from '~/types/service'
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const route = useRoute()
const { t } = useLocale()
const { fetchServiceById } = useServices()

const service = ref<Service | null>(null)
const loading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')

async function loadService() {
  loading.value = true
  notFound.value = false
  errorMessage.value = ''

  const id = Number(route.params.id)
  if (!Number.isInteger(id) || id <= 0) {
    notFound.value = true
    loading.value = false
    return
  }

  try {
    service.value = await fetchServiceById(id)
  } catch (err: unknown) {
    const parsed = extractApiError(err, t('services.errorTitle'))
    if (parsed.statusCode === 404) {
      notFound.value = true
    } else {
      errorMessage.value = parsed.message
    }
  } finally {
    loading.value = false
  }
}

onMounted(loadService)
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-4">
    <NuxtLink
      to="/services"
      class="inline-flex items-center gap-1.5 text-sm font-medium text-salon-muted hover:text-salon-primary"
    >
      <span aria-hidden="true">←</span>
      <span>{{ t('services.detailBack') }}</span>
    </NuxtLink>

    <div v-if="loading" class="overflow-hidden rounded-card border border-salon-border bg-white">
      <div class="h-44 animate-pulse bg-[#EFE8DE]" />
      <div class="space-y-4 p-6">
        <div class="h-6 w-1/2 animate-pulse rounded bg-stone-200" />
        <div class="h-4 w-full animate-pulse rounded bg-stone-100" />
        <div class="h-12 w-full animate-pulse rounded-xl bg-stone-200" />
      </div>
    </div>

    <div
      v-else-if="notFound"
      class="rounded-card border border-dashed border-salon-border bg-white p-10 text-center"
    >
      <h1 class="text-lg font-bold text-salon-primary">{{ t('services.notFoundTitle') }}</h1>
      <p class="mt-1 text-sm text-salon-muted">{{ t('services.notFoundBody') }}</p>
      <NuxtLink
        to="/services"
        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-salon-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-salon-accent-hover"
      >
        {{ t('services.detailBack') }}
      </NuxtLink>
    </div>

    <div
      v-else-if="errorMessage"
      class="rounded-card border border-red-200 bg-red-50 p-5 text-sm text-red-800"
    >
      <p class="font-semibold">{{ t('services.errorTitle') }}</p>
      <p class="mt-1">{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-3 rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-800"
        @click="loadService"
      >
        {{ t('common.retry') }}
      </button>
    </div>

    <ServiceDetail v-else-if="service" :service="service" />
  </div>
</template>
