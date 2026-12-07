<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['owner'],
})

const auth = useAuthStore()
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Owner Dashboard</h1>
      <p class="mt-1 text-sm text-slate-600">
        Welcome, {{ auth.user?.name }}. Manage your salon services and appointments below.
      </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
      <NuxtLink
        to="/admin/services"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Salon Services</h2>
        <p class="mt-1 text-sm text-slate-600">
          Create, edit, activate, and deactivate bookable services.
        </p>
      </NuxtLink>

      <NuxtLink
        to="/staff/appointments"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Appointments</h2>
        <p class="mt-1 text-sm text-slate-600">
          Review, confirm, reject, or cancel customer booking requests.
        </p>
      </NuxtLink>

      <NuxtLink
        to="/staff/queue"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-rose-300"
      >
        <h2 class="text-base font-semibold text-slate-900">Daily Queue</h2>
        <p class="mt-1 text-sm text-slate-600">
          Daily queue management (coming in Phase 4).
        </p>
      </NuxtLink>
    </div>

    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">
      Daily backend-aggregated statistics, staff account management, and salon settings UI will be completed in Phase 5.
    </div>
  </div>
</template>
