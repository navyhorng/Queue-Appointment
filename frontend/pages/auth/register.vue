<script setup lang="ts">
const route = useRoute()
const redirect = typeof route.query.redirect === 'string' ? `?redirect=${encodeURIComponent(route.query.redirect)}` : ''
await navigateTo(`/register${redirect}`, { replace: true })
</script>

<template>
  <div />
</template>
