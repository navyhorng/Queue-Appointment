<script setup lang="ts">
const auth = useAuthStore()
</script>

<template>
  <div class="mx-auto max-w-3xl py-10 text-center">
    <span class="inline-block rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
      Phnom Penh Beauty Salon
    </span>
    <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
      Book your beauty appointment &amp; track your queue easily
    </h1>
    <p class="mt-4 text-base text-slate-600">
      Browse salon services, pick an available Phnom Penh time slot, and follow your appointment status from confirmation to service completion.
    </p>

    <div class="mt-8 flex flex-wrap justify-center gap-3">
      <NuxtLink
        to="/services"
        class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700"
      >
        Browse Services
      </NuxtLink>

      <template v-if="auth.isAuthenticated && auth.user">
        <NuxtLink
          :to="auth.homeRouteForRole(auth.user.role)"
          class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
          Go to Workspace
        </NuxtLink>
      </template>
      <template v-else>
        <NuxtLink
          to="/register"
          class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
          Create Customer Account
        </NuxtLink>
        <NuxtLink
          to="/login"
          class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
          Sign In
        </NuxtLink>
      </template>
    </div>
  </div>
</template>
