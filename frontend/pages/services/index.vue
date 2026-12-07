<script setup lang="ts">
import type { Service } from '~/types/service'
import { formatUsd } from '~/utils/date'

const { request } = useApi()
const auth = useAuthStore()

const services = ref<Service[]>([])
const loading = ref(true)
const errorMessage = ref('')

async function loadServices() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await request<Service[]>('/services')
    services.value = res.data
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to load salon services.'
  } finally {
    loading.value = false
  }
}

onMounted(loadServices)
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Salon Services</h1>
        <p class="mt-1 text-sm text-slate-600">
          Choose a beauty service to book your appointment in Phnom Penh (UTC+7).
        </p>
      </div>

      <NuxtLink
        v-if="auth.role === 'owner'"
        to="/admin/services"
        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
      >
        Manage Services
      </NuxtLink>
    </div>

    <div
      v-if="errorMessage"
      class="mt-6 flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      <span>{{ errorMessage }}</span>
      <button type="button" class="font-semibold underline" @click="loadServices">
        Retry
      </button>
    </div>

    <div v-else-if="loading" class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="n in 3"
        :key="n"
        class="h-48 animate-pulse rounded-xl border border-slate-200 bg-white p-5"
      >
        <div class="h-5 w-2/3 rounded bg-slate-200" />
        <div class="mt-3 h-4 w-full rounded bg-slate-100" />
        <div class="mt-2 h-4 w-4/5 rounded bg-slate-100" />
        <div class="mt-8 h-9 w-28 rounded bg-slate-200" />
      </div>
    </div>

    <div
      v-else-if="services.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
    >
      <p class="text-base font-medium text-slate-700">No salon services are currently available.</p>
      <p class="mt-1 text-sm text-slate-500">Please check back soon.</p>
    </div>

    <div v-else class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="service in services"
        :key="service.id"
        class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
      >
        <div>
          <div class="flex items-start justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ service.name }}</h2>
            <span class="shrink-0 rounded-full bg-rose-50 px-2.5 py-0.5 text-sm font-bold text-rose-700">
              {{ formatUsd(service.price_formatted) }}
            </span>
          </div>

          <p class="mt-2 text-xs font-medium text-slate-500">
            Estimated duration: {{ service.duration_minutes }} minutes
          </p>

          <p class="mt-3 text-sm text-slate-600">
            {{ service.description || 'Professional salon care tailored for you.' }}
          </p>
        </div>

        <div class="mt-5 pt-4 border-t border-slate-100">
          <NuxtLink
            v-if="!auth.isAuthenticated || auth.role === 'customer'"
            :to="`/book?service_id=${service.id}`"
            class="inline-flex w-full items-center justify-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
          >
            Book Now
          </NuxtLink>
          <span v-else class="block text-center text-xs text-slate-500">
            Customer account required to book
          </span>
        </div>
      </article>
    </div>
  </div>
</template>
