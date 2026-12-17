<script setup lang="ts">
import type { Appointment } from '~/types/appointment'
import type { Service } from '~/types/service'
import { extractApiError, formatPhnomPenhDate, formatUsd } from '~/utils/date'

definePageMeta({
  layout: 'customer',
})

const auth = useAuthStore()
const { t, locale, serviceName } = useLocale()
const { fetchServices } = useServices()
const { fetchAppointments } = useAppointments()

const featuredServices = ref<Service[]>([])
const loadingServices = ref(true)
const servicesError = ref('')

const upcomingAppointment = ref<Appointment | null>(null)
const loadingUpcoming = ref(false)

const hasActiveQueueTicket = computed(() =>
  Boolean(
    upcomingAppointment.value &&
    upcomingAppointment.value.queue_number !== null &&
    (upcomingAppointment.value.status === 'checked_in' || upcomingAppointment.value.status === 'serving'),
  ),
)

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
  <div class="space-y-6 sm:space-y-8">
    <!-- Warm Editorial Salon Hero -->
    <section class="overflow-hidden rounded-card border border-salon-border bg-[#F4ECE2] p-5 shadow-xs sm:p-8">
      <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
        <div class="max-w-xl">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-salon-primary">
              <span class="h-1.5 w-1.5 rounded-full bg-salon-accent" aria-hidden="true" />
              <span>{{ t('home.badge') }}</span>
            </span>
            <span class="text-xs font-medium text-salon-primary/70">
              {{ t('home.openDaily') }}
            </span>
          </div>

          <h1 class="mt-4 text-2xl font-bold tracking-tight text-salon-primary sm:text-4xl">
            {{
              auth.isAuthenticated && auth.user
                ? t('home.greetingUser', { name: auth.user.name })
                : t('home.greetingGuest')
            }}
          </h1>

          <p class="mt-2.5 text-sm leading-relaxed text-salon-primary/75 sm:text-base">
            {{ t('home.subtitle') }}
          </p>

          <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <NuxtLink
              to="/booking"
              class="inline-flex min-h-[50px] items-center justify-center gap-2 rounded-xl bg-salon-accent px-6 py-3 text-sm font-semibold text-white shadow-xs transition active:scale-[0.99] hover:bg-salon-accent-hover"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5A2.25 2.25 0 0 1 5.25 5.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75" />
              </svg>
              <span>{{ t('home.bookCta') }}</span>
            </NuxtLink>

            <NuxtLink
              to="/services"
              class="inline-flex min-h-[48px] items-center justify-center rounded-xl border border-salon-border bg-white/90 px-5 py-3 text-sm font-semibold text-salon-primary transition hover:bg-white"
            >
              {{ t('home.browseServicesCta') }}
            </NuxtLink>
          </div>
        </div>

        <!-- Compact Desktop Salon Steps Card -->
        <div class="hidden w-full max-w-xs shrink-0 rounded-2xl border border-salon-border/80 bg-white/90 p-5 lg:block">
          <p class="text-xs font-bold uppercase tracking-wider text-salon-muted">{{ t('home.howTitle') }}</p>
          <ol class="mt-3.5 space-y-3 text-xs">
            <li class="flex items-start gap-2.5">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 font-bold text-salon-accent">1</span>
              <div>
                <p class="font-semibold text-salon-primary">{{ t('home.howStep1Title') }}</p>
                <p class="text-salon-muted">{{ t('home.howStep1Body') }}</p>
              </div>
            </li>
            <li class="flex items-start gap-2.5">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 font-bold text-salon-accent">2</span>
              <div>
                <p class="font-semibold text-salon-primary">{{ t('home.howStep2Title') }}</p>
                <p class="text-salon-muted">{{ t('home.howStep2Body') }}</p>
              </div>
            </li>
            <li class="flex items-start gap-2.5">
              <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 font-bold text-salon-accent">3</span>
              <div>
                <p class="font-semibold text-salon-primary">{{ t('home.howStep3Title') }}</p>
                <p class="text-salon-muted">{{ t('home.howStep3Body') }}</p>
              </div>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- Mobile App Quick-Action Shortcuts -->
    <section aria-label="Quick actions" class="grid grid-cols-4 gap-2 sm:hidden">
      <NuxtLink
        to="/booking"
        class="flex flex-col items-center gap-1.5 rounded-card border border-salon-border bg-white p-3 text-center shadow-xs transition active:scale-95"
      >
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-salon-accent/12 text-salon-accent">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5A2.25 2.25 0 0 1 5.25 5.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25" />
          </svg>
        </span>
        <span class="max-w-full truncate text-[11px] font-semibold text-salon-primary">{{ t('home.quickBook') }}</span>
      </NuxtLink>

      <NuxtLink
        to="/services"
        class="flex flex-col items-center gap-1.5 rounded-card border border-salon-border bg-white p-3 text-center shadow-xs transition active:scale-95"
      >
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F3EDE4] text-salon-primary">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
          </svg>
        </span>
        <span class="max-w-full truncate text-[11px] font-semibold text-salon-primary">{{ t('home.quickServices') }}</span>
      </NuxtLink>

      <NuxtLink
        to="/queue"
        class="flex flex-col items-center gap-1.5 rounded-card border border-salon-border bg-white p-3 text-center shadow-xs transition active:scale-95"
      >
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
        </span>
        <span class="max-w-full truncate text-[11px] font-semibold text-salon-primary">{{ t('home.quickQueue') }}</span>
      </NuxtLink>

      <NuxtLink
        to="/appointments"
        class="flex flex-col items-center gap-1.5 rounded-card border border-salon-border bg-white p-3 text-center shadow-xs transition active:scale-95"
      >
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-salon-info">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
          </svg>
        </span>
        <span class="max-w-full truncate text-[11px] font-semibold text-salon-primary">{{ t('home.quickVisits') }}</span>
      </NuxtLink>
    </section>

    <!-- Live Queue Pass Banner (when customer is checked in or serving today) -->
    <section
      v-if="hasActiveQueueTicket && upcomingAppointment"
      class="overflow-hidden rounded-card bg-salon-primary p-5 text-white shadow-sm sm:p-6"
    >
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-salon-accent text-white">
            <span class="text-[10px] font-semibold uppercase opacity-85">Queue</span>
            <span class="text-2xl font-bold leading-none">Q{{ upcomingAppointment.queue_number }}</span>
          </div>
          <div>
            <p class="text-xs font-medium text-white/75">{{ t('home.liveQueueTitle') }}</p>
            <p class="mt-0.5 text-base font-bold">{{ serviceName(upcomingAppointment) }}</p>
            <div class="mt-1.5">
              <AppointmentStatus :status="upcomingAppointment.status" />
            </div>
          </div>
        </div>

        <NuxtLink
          to="/queue"
          class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-salon-primary transition hover:bg-white/90 sm:w-auto"
        >
          {{ t('home.trackQueueAction') }} →
        </NuxtLink>
      </div>
    </section>

    <!-- Upcoming Appointment Summary -->
    <section
      v-else
      class="rounded-card border border-salon-border bg-white p-5 shadow-xs sm:p-6"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-bold text-salon-primary sm:text-lg">{{ t('home.upcomingTitle') }}</h2>
        <NuxtLink
          v-if="auth.isAuthenticated && auth.role === 'customer'"
          to="/appointments"
          class="text-xs font-semibold text-salon-accent hover:underline sm:text-sm"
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
              <p class="text-base font-bold text-salon-primary">
                {{ serviceName(upcomingAppointment) }}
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

          <NuxtLink
            :to="`/appointments/${upcomingAppointment.id}`"
            class="inline-flex min-h-[42px] items-center justify-center rounded-xl border border-salon-border bg-white px-4 py-2 text-xs font-semibold text-salon-primary hover:bg-white/80"
          >
            {{ t('common.viewDetails') }}
          </NuxtLink>
        </div>
      </div>

      <div v-else class="mt-4 rounded-xl border border-dashed border-salon-border bg-salon-bg/60 p-5">
        <p class="text-sm font-semibold text-salon-primary">{{ t('home.noUpcomingTitle') }}</p>
        <p class="mt-1 text-sm text-salon-muted">{{ t('home.noUpcomingBody') }}</p>
        <NuxtLink
          to="/booking"
          class="mt-3 inline-flex min-h-[42px] items-center justify-center rounded-xl bg-salon-accent px-4 py-2 text-xs font-semibold text-white hover:bg-salon-accent-hover"
        >
          {{ t('home.bookCta') }}
        </NuxtLink>
      </div>
    </section>

    <!-- Featured Services -->
    <section class="space-y-4">
      <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 class="text-lg font-bold text-salon-primary sm:text-xl">{{ t('home.featuredTitle') }}</h2>
          <p class="mt-0.5 text-sm text-salon-muted">{{ t('home.featuredSubtitle') }}</p>
        </div>
        <NuxtLink to="/services" class="text-xs font-semibold text-salon-accent hover:underline sm:text-sm">
          {{ t('home.seeAllServices') }} →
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
