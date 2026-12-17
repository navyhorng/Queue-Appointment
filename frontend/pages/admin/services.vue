<script setup lang="ts">
import type { Service } from '~/types/service'
import { formatUsd } from '~/utils/date'

definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['owner'],
})

const { request } = useApi()

const services = ref<Service[]>([])
const loading = ref(true)
const errorMessage = ref('')
const feedback = ref('')

const showForm = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)
const togglingId = ref<number | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

const form = reactive({
  name: '',
  name_km: '',
  description: '',
  description_km: '',
  price: 10,
  duration_minutes: 30,
  is_active: true,
})

async function loadServices() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await request<Service[]>('/services', {
      query: { include_inactive: 1 },
    })
    services.value = res.data
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to load services.'
  } finally {
    loading.value = false
  }
}

function openCreateForm() {
  editingId.value = null
  form.name = ''
  form.name_km = ''
  form.description = ''
  form.description_km = ''
  form.price = 10
  form.duration_minutes = 30
  form.is_active = true
  fieldErrors.value = {}
  showForm.value = true
}

function openEditForm(service: Service) {
  editingId.value = service.id
  form.name = service.name
  form.name_km = service.name_km || ''
  form.description = service.description || ''
  form.description_km = service.description_km || ''
  form.price = service.price
  form.duration_minutes = service.duration_minutes
  form.is_active = service.is_active
  fieldErrors.value = {}
  showForm.value = true
}

async function handleSave() {
  saving.value = true
  errorMessage.value = ''
  feedback.value = ''
  fieldErrors.value = {}

  const payload = {
    name: form.name.trim(),
    name_km: form.name_km.trim() || null,
    description: form.description.trim() || null,
    description_km: form.description_km.trim() || null,
    price: Number(form.price),
    duration_minutes: Number(form.duration_minutes),
    is_active: form.is_active,
  }

  try {
    if (editingId.value) {
      await request<Service>(`/services/${editingId.value}`, {
        method: 'PUT',
        body: payload,
      })
      feedback.value = 'Service updated successfully.'
    } else {
      await request<Service>('/services', {
        method: 'POST',
        body: payload,
      })
      feedback.value = 'Service created successfully.'
    }

    showForm.value = false
    await loadServices()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string; errors?: Record<string, string[]> } }
    errorMessage.value = fetchErr.data?.message || 'Unable to save service.'
    fieldErrors.value = fetchErr.data?.errors || {}
  } finally {
    saving.value = false
  }
}

async function toggleStatus(service: Service) {
  togglingId.value = service.id
  errorMessage.value = ''
  feedback.value = ''

  try {
    await request<Service>(`/services/${service.id}/status`, {
      method: 'PATCH',
      body: { is_active: !service.is_active },
    })
    feedback.value = service.is_active
      ? `"${service.name}" deactivated.`
      : `"${service.name}" activated.`
    await loadServices()
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } }
    errorMessage.value = fetchErr.data?.message || 'Unable to update service status.'
  } finally {
    togglingId.value = null
  }
}

onMounted(loadServices)
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Manage Salon Services</h1>
        <p class="mt-1 text-sm text-slate-600">
          Add, edit, activate, or deactivate services. Existing bookings retain their agreed price and duration.
        </p>
      </div>

      <button
        type="button"
        class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
        @click="openCreateForm"
      >
        + Add Service
      </button>
    </div>

    <div
      v-if="feedback"
      class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
      {{ feedback }}
    </div>

    <div
      v-if="errorMessage"
      class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <form
      v-if="showForm"
      class="mt-6 space-y-4 rounded-xl border border-rose-200 bg-white p-6 shadow-sm"
      @submit.prevent="handleSave"
    >
      <h2 class="text-lg font-semibold text-slate-900">
        {{ editingId ? 'Edit Service' : 'New Salon Service' }}
      </h2>

      <p class="text-sm text-slate-600">Leave a Khmer field blank to display the English text instead.</p>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="svc_name" class="block text-sm font-medium text-slate-700">Service Name (English)</label>
          <input
            id="svc_name"
            v-model="form.name"
            type="text"
            maxlength="255"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
          <p v-if="fieldErrors.name?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.name[0] }}</p>
        </div>

        <div>
          <label for="svc_name_km" class="block text-sm font-medium text-slate-700">ឈ្មោះសេវាកម្ម (Khmer)</label>
          <input
            id="svc_name_km"
            v-model="form.name_km"
            type="text"
            lang="km"
            maxlength="255"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
          <p v-if="fieldErrors.name_km?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.name_km[0] }}</p>
        </div>

        <div>
          <label for="svc_price" class="block text-sm font-medium text-slate-700">Price (USD)</label>
          <input
            id="svc_price"
            v-model.number="form.price"
            type="number"
            min="0"
            step="0.01"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
          <p v-if="fieldErrors.price?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.price[0] }}</p>
        </div>

        <div>
          <label for="svc_duration" class="block text-sm font-medium text-slate-700">
            Estimated Duration (minutes)
          </label>
          <input
            id="svc_duration"
            v-model.number="form.duration_minutes"
            type="number"
            min="5"
            max="480"
            step="5"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          >
          <p v-if="fieldErrors.duration_minutes?.[0]" class="mt-1 text-xs text-red-600">
            {{ fieldErrors.duration_minutes[0] }}
          </p>
        </div>

        <div>
          <label for="svc_desc" class="block text-sm font-medium text-slate-700">Description (English)</label>
          <textarea
            id="svc_desc"
            v-model="form.description"
            maxlength="2000"
            rows="3"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          />
          <p v-if="fieldErrors.description?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.description[0] }}</p>
        </div>

        <div>
          <label for="svc_desc_km" class="block text-sm font-medium text-slate-700">ការពិពណ៌នា (Khmer)</label>
          <textarea
            id="svc_desc_km"
            v-model="form.description_km"
            lang="km"
            maxlength="2000"
            rows="3"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
          />
          <p v-if="fieldErrors.description_km?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.description_km[0] }}</p>
        </div>
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button
          type="button"
          class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          @click="showForm = false"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
        >
          {{ saving ? 'Saving...' : editingId ? 'Save Changes' : 'Create Service' }}
        </button>
      </div>
    </form>

    <div v-if="loading" class="mt-6 space-y-3">
      <div
        v-for="n in 4"
        :key="n"
        class="h-16 animate-pulse rounded-xl border border-slate-200 bg-white"
      />
    </div>

    <div
      v-else-if="services.length === 0"
      class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
    >
      <p class="text-sm font-medium text-slate-700">No services created yet.</p>
    </div>

    <div v-else class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
      <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3">Service</th>
            <th class="px-4 py-3">Price</th>
            <th class="px-4 py-3">Duration</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="svc in services" :key="svc.id">
            <td class="px-4 py-3">
              <div class="font-medium text-slate-900">{{ svc.name }}</div>
              <div v-if="svc.name_km" lang="km" class="text-sm font-medium text-slate-800">{{ svc.name_km }}</div>
              <div v-if="svc.description" class="text-xs text-slate-500">{{ svc.description }}</div>
              <div v-if="svc.description_km" lang="km" class="text-xs leading-relaxed text-slate-500">{{ svc.description_km }}</div>
            </td>
            <td class="px-4 py-3 font-medium text-slate-800">
              {{ formatUsd(svc.price_formatted) }}
            </td>
            <td class="px-4 py-3 text-slate-600">
              {{ svc.duration_minutes }} min
            </td>
            <td class="px-4 py-3">
              <span
                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                :class="svc.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
              >
                {{ svc.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex items-center gap-2">
                <button
                  type="button"
                  class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                  @click="openEditForm(svc)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  :disabled="togglingId === svc.id"
                  class="rounded-lg border px-2.5 py-1 text-xs font-medium disabled:opacity-50"
                  :class="
                    svc.is_active
                      ? 'border-amber-200 text-amber-800 hover:bg-amber-50'
                      : 'border-emerald-200 text-emerald-800 hover:bg-emerald-50'
                  "
                  @click="toggleStatus(svc)"
                >
                  {{ svc.is_active ? 'Deactivate' : 'Activate' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
