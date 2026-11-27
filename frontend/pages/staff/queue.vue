<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  roles: ['staff', 'owner'],
})

const auth = useAuthStore()
</script>

<template>
  <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">Staff Daily Queue</h1>
    <p class="mt-2 text-sm text-slate-600">
      Signed in as {{ auth.user?.name }} ({{ auth.user?.role }}). Daily queue operations will be implemented in Phase 4.
    </p>
  </div>
</template>
