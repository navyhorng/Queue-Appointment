<script setup lang="ts">
const auth = useAuthStore()
const router = useRouter()
const { t } = useLocale()

onMounted(() => {
  if (!auth.initialized) {
    auth.fetchUser()
  }
})

async function handleLogout() {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <NuxtLink to="/" class="flex items-center gap-2 text-lg font-bold text-rose-600">
          <SalonLogo />
          <span>{{ t('brand.salonName') }}</span>
          <span class="hidden text-xs font-normal text-slate-500 sm:inline">Phnom Penh Salon</span>
        </NuxtLink>

        <nav class="flex flex-wrap items-center gap-3 text-sm font-medium sm:gap-4">
          <NuxtLink
            v-if="!auth.isAuthenticated || auth.role === 'customer'"
            to="/services"
            class="text-slate-700 hover:text-rose-600"
          >
            Services
          </NuxtLink>

          <template v-if="auth.isAuthenticated && auth.user">
            <template v-if="auth.role === 'customer'">
              <NuxtLink to="/book" class="text-slate-700 hover:text-rose-600">
                Book
              </NuxtLink>
              <NuxtLink to="/appointments" class="text-slate-700 hover:text-rose-600">
                My Appointments
              </NuxtLink>
            </template>

            <template v-if="auth.role === 'staff' || auth.role === 'owner'">
              <NuxtLink to="/staff/appointments" class="text-slate-700 hover:text-rose-600">
                Appointments
              </NuxtLink>
              <NuxtLink to="/staff/queue" class="text-slate-700 hover:text-rose-600">
                Daily Queue
              </NuxtLink>
            </template>

            <template v-if="auth.role === 'owner'">
              <NuxtLink to="/admin/services" class="text-slate-700 hover:text-rose-600">
                Manage Services
              </NuxtLink>
              <NuxtLink to="/admin" class="text-slate-700 hover:text-rose-600">
                Dashboard
              </NuxtLink>
            </template>

            <span class="hidden rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600 md:inline">
              {{ auth.user.name }} ({{ auth.user.role }})
            </span>

            <button
              type="button"
              :disabled="auth.loading"
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100 disabled:opacity-50"
              @click="handleLogout"
            >
              Logout
            </button>
          </template>

          <template v-else>
            <NuxtLink to="/login" class="text-slate-700 hover:text-rose-600">
              Login
            </NuxtLink>
            <NuxtLink
              to="/register"
              class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-white hover:bg-rose-700"
            >
              Register
            </NuxtLink>
          </template>
        </nav>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
      <slot />
    </main>
  </div>
</template>
