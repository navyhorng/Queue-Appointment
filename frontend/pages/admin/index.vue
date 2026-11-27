<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['owner'],
})

const auth = useAuthStore()
</script>

<template>
  <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">Owner Dashboard</h1>
    <p class="mt-2 text-sm text-slate-600">
      Welcome, {{ auth.user?.name }}. Service management, staff management, and daily statistics will be implemented in Phases 3–5.
    </p>
  </div>
</template>
