<script setup lang="ts">
const route = useRoute()
const query = route.query.service_id ? `?service_id=${encodeURIComponent(String(route.query.service_id))}` : ''
await navigateTo(`/booking${query}`, { replace: true })
</script>

<template>
  <div />
</template>
