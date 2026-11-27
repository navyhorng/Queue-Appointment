<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const auth = useAuthStore()
</script>

<template>
  <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">My Appointments</h1>
    <p class="mt-2 text-sm text-slate-600">
      Welcome, {{ auth.user?.name }}. Service browsing and appointment booking will be implemented in Phase 3.
    </p>
  </div>
</template>
