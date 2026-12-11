<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import type { Service } from '~/types/service'
import { extractApiError, formatPhnomPenhDate, formatUsd } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const auth = useAuthStore()
const { t, locale } = useLocale()
const { fetchServices } = useServices()
const { fetchAppointments } = useAppointments()

const featuredServices = ref<Service[]>([])
const loadingServices = ref(true)
const servicesError = ref('')

const upcomingAppointment = ref<Appointment | null>(null)
const loadingUpcoming = ref(false)

async function loadServices() {
  loadingServices.value = true
  servicesError.value = ''

  try {
    const all = await fetchServices()
    featuredServices.value = all.slice(0, 3)
  } catch (err: unknown) {
    servicesError.value = extractApiError(err, t('home.servicesError')).message
  } finally {
    loadingServices.value = false
  }
}

async function loadUpcoming() {
  if (!auth.isAuthenticated || auth.role !== 'customer') {
    upcomingAppointment.value = null
    return
  }

  loadingUpcoming.value = true
  try {
    const res = await fetchAppointments({ scope: 'upcoming', page: 1, perPage: 1 })
    upcomingAppointment.value = res.items[0] ?? null
  } catch {
    upcomingAppointment.value = null
  } finally {
    loadingUpcoming.value = false
  }
}

watch(
  () => [auth.isAuthenticated, auth.role],
  () => {
    loadUpcoming()
  },
)

onMounted(async () => {
  if (!auth.initialized) {
    await auth.fetchUser()
  }
  await Promise.all([loadServices(), loadUpcoming()])
})
</script>

<template>
  <div class="space-y-8">
    <!-- Hero / Welcome -->
    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs sm:p-8">
      <div class="max-w-2xl">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F3EDE4] px-3 py-1 text-xs font-semibold text-salon-primary">
          <span>{{ t('home.badge') }}</span>
          <span aria-hidden="true">•</span>
          <span>{{ t('brand.location') }}</span>
        </span>

        <h1 class="mt-4 text-2xl font-bold tracking-tight text-salon-primary sm:text-4xl">
          {{
            auth.isAuthenticated && auth.user
              ? t('home.greetingUser', { name: auth.user.name })
              : t('home.greetingGuest')
          }}
        </h1>

        <p class="mt-3 text-sm text-salon-muted sm:text-base">
          {{ t('home.subtitle') }}
        </p>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
          <NuxtLink
            to="/booking"
            class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-salon-accent px-6 py-3 text-sm font-semibold text-white transition hover:bg-salon-accent-hover"
          >
            {{ t('home.bookCta') }}
          </NuxtLink>

          <NuxtLink
            to="/services"
            class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-salon-border bg-white px-5 py-3 text-sm font-semibold text-salon-primary transition hover:bg-salon-bg"
          >
            {{ t('home.browseServicesCta') }}
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Upcoming Appointment Summary -->
    <section class="rounded-card border border-salon-border bg-white p-5 shadow-xs sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-salon-primary">{{ t('home.upcomingTitle') }}</h2>
        <NuxtLink
          v-if="auth.isAuthenticated && auth.role === 'customer'"
          to="/appointments"
          class="text-sm font-semibold text-salon-accent hover:underline"
        >
          {{ t('home.viewAllAppointments') }}
        </NuxtLink>
      </div>

      <div v-if="!auth.isAuthenticated" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-salon-muted">{{ t('home.signInToTrack') }}</p>
        <NuxtLink
          to="/login"
          class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-salon-primary px-4 py-2 text-sm font-semibold text-white hover:bg-salon-primary/90"
        >
          {{ t('nav.signIn') }}
        </NuxtLink>
      </div>

      <div v-else-if="auth.role !== 'customer'" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-salon-muted">{{ t('brand.tagline') }}</p>
        <NuxtLink
          :to="auth.user ? auth.homeRouteForRole(auth.user.role) : '/'"
          class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-salon-primary px-4 py-2 text-sm font-semibold text-white"
        >
          {{ t('nav.staffWorkspace') }}
        </NuxtLink>
      </div>

      <div v-else-if="loadingUpcoming" class="mt-4 h-20 animate-pulse rounded-xl bg-salon-bg" />

      <div
        v-else-if="upcomingAppointment"
        class="mt-4 rounded-xl border border-salon-border bg-salon-bg p-4"
      >
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <p class="text-base font-semibold text-salon-primary">
                {{ upcomingAppointment.service_name }}
              </p>
              <AppointmentStatus :status="upcomingAppointment.status" />
            </div>
            <p class="text-sm text-salon-muted">
              {{ formatPhnomPenhDate(upcomingAppointment.appointment_date, locale) }} •
              {{ upcomingAppointment.start_time }} – {{ upcomingAppointment.end_time }}
            </p>
            <p class="text-xs text-salon-muted">
              {{ t('common.reference', { id: upcomingAppointment.id }) }} •
              {{ formatUsd(upcomingAppointment.service_price_formatted) }}
            </p>
          </div>

          <div class="flex flex-wrap gap-2">
            <NuxtLink
              v-if="upcomingAppointment.status === 'checked_in' || upcomingAppointment.status === 'serving'"
              to="/queue"
              class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-salon-accent px-3.5 py-2 text-xs font-semibold text-white hover:bg-salon-accent-hover"
            >
              {{ t('home.trackQueueAction') }}
            </NuxtLink>
            <NuxtLink
              :to="`/appointments/${upcomingAppointment.id}`"
              class="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-salon-border bg-white px-3.5 py-2 text-xs font-semibold text-salon-primary hover:bg-white/80"
            >
              {{ t('common.viewDetails') }}
            </NuxtLink>
          </div>
        </div>
      </div>

      <div v-else class="mt-4 rounded-xl border border-dashed border-salon-border bg-salon-bg/60 p-5">
        <p class="text-sm font-semibold text-salon-primary">{{ t('home.noUpcomingTitle') }}</p>
        <p class="mt-1 text-sm text-salon-muted">{{ t('home.noUpcomingBody') }}</p>
        <NuxtLink
          to="/booking"
          class="mt-3 inline-flex min-h-[40px] items-center justify-center rounded-xl bg-salon-accent px-4 py-2 text-xs font-semibold text-white hover:bg-salon-accent-hover"
        >
          {{ t('home.bookCta') }}
        </NuxtLink>
      </div>
    </section>

    <!-- Featured Services -->
    <section class="space-y-4">
      <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 class="text-xl font-bold text-salon-primary">{{ t('home.featuredTitle') }}</h2>
          <p class="mt-1 text-sm text-salon-muted">{{ t('home.featuredSubtitle') }}</p>
        </div>
        <NuxtLink to="/services" class="text-sm font-semibold text-salon-accent hover:underline">
          {{ t('home.seeAllServices') }}
        </NuxtLink>
      </div>

      <ServiceList
        :services="featuredServices"
        :loading="loadingServices"
        :error="servicesError"
        @retry="loadServices"
      />
    </section>
  </div>
</template>
