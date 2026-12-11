<script setup lang="ts">
import type { Service } from '~/types/service'
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const { t } = useLocale()
const { fetchServices } = useServices()

const services = ref<Service[]>([])
const loading = ref(true)
const errorMessage = ref('')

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
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">{{ t('services.title') }}</h1>
      <p class="mt-1.5 text-sm text-salon-muted">{{ t('services.subtitle') }}</p>
    </div>

    <ServiceList
      :services="services"
      :loading="loading"
      :error="errorMessage"
      @retry="loadServices"
    />
  </div>
</template>
