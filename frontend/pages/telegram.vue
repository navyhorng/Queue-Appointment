<script setup lang="ts">
import type { WebCredentials } from '~/types/auth'
import { extractApiError } from '~/utils/date'

definePageMeta({ layout: false })

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { app } = useTelegram()
const { t, locale, isKhmer, setLocale } = useLocale()
const state = ref<'loading' | 'outside' | 'ready' | 'expired' | 'signedOut'>('loading')
const linking = ref(false)
const errorKey = ref('')

const destination = computed(() => {
  if (route.query.view === 'appointments') return '/appointments'
  if (route.query.view === 'queue') return '/queue'
  return '/booking'
})
const title = computed(() => {
  if (linking.value) return t('telegram.linkTitle')
  if (destination.value === '/appointments') return t('profile.myAppointments')
  if (destination.value === '/queue') return t('queue.title')
  return t('home.bookCta')
})

useHead(() => ({
  htmlAttrs: { lang: locale.value },
  script: [{ src: 'https://telegram.org/js/telegram-web-app.js?65', tagPriority: 'critical' }],
}))

function back() {
  linking.value = false
  errorKey.value = ''
}

watch(linking, (show) => {
  const button = app()?.BackButton
  if (show) button?.show()
  else button?.hide()
})

onMounted(() => {
  const telegram = app()
  if (route.query.expired) state.value = 'expired'
  else if (route.query.signedOut) state.value = 'signedOut'
  else if (telegram?.initData) state.value = 'ready'
  else state.value = new URLSearchParams(location.hash.slice(1)).has('tgWebAppData') ? 'expired' : 'outside'

  if (telegram?.initData) {
    const language = route.query.lang
    if (language === 'en' || language === 'km') setLocale(language)
    telegram.ready()
    telegram.expand()
    telegram.BackButton?.onClick(back)
  }
})

onBeforeUnmount(() => {
  app()?.BackButton?.offClick(back)
  app()?.BackButton?.hide()
})

async function enter(form?: WebCredentials) {
  const data = app()?.initData
  if (!data || auth.loading) return
  errorKey.value = ''
  try {
    await auth.signInTelegram(data, form ? { email: form.email, password: form.password } : undefined)
    await router.replace(destination.value)
  } catch (err: unknown) {
    const { statusCode, fieldErrors } = extractApiError(err, '')
    if (statusCode === 401 && !fieldErrors.email) {
      back()
      state.value = 'expired'
      return
    }
    const errors: Record<number, string> = {
      401: 'auth.loginError', 403: 'telegram.forbidden', 409: 'telegram.conflict',
      422: 'telegram.invalid', 429: 'telegram.limit', 503: 'telegram.unavailable',
    }
    errorKey.value = errors[statusCode ?? 0] ?? 'common.somethingWentWrong'
  }
}
</script>

<template>
  <main
    class="flex min-h-dvh flex-col bg-salon-bg px-4 font-sans text-salon-primary antialiased"
    :class="isKhmer ? 'leading-relaxed' : 'leading-normal'"
    style="padding-top: calc(1.25rem + var(--tg-content-safe-area-inset-top, 0px) + var(--tg-safe-area-inset-top, 0px)); padding-bottom: calc(2rem + var(--tg-safe-area-inset-bottom, 0px))"
  >
    <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-between gap-6">
      <div class="space-y-5">
        <header class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <SalonLogo />
            <div>
              <p class="text-sm font-bold leading-tight text-salon-primary">{{ t('brand.salonName') }}</p>
              <p class="text-[11px] leading-tight text-salon-muted">{{ t('brand.location') }}</p>
            </div>
          </div>
          <LanguageSwitcher />
        </header>

        <section class="overflow-hidden rounded-card border border-salon-border bg-white shadow-sm">
          <!-- Warm Boutique Header Strip -->
          <div class="border-b border-salon-border/70 bg-[#F4ECE2] px-6 py-5">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-[11px] font-semibold text-salon-primary">
              <span class="h-1.5 w-1.5 rounded-full bg-salon-accent" aria-hidden="true" />
              {{ t('telegram.badge') }}
            </span>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-salon-primary">
              {{ title }}
            </h1>
            <p class="mt-1.5 text-sm text-salon-primary/75">
              {{ t(linking ? 'telegram.linkBody' : 'telegram.welcome') }}
            </p>
          </div>

          <div class="space-y-5 p-6">
            <div v-if="state === 'loading'" role="status" class="space-y-3 py-4">
              <div class="h-12 animate-pulse rounded-xl bg-salon-bg" />
              <div class="h-11 animate-pulse rounded-xl bg-salon-bg" />
            </div>

            <template v-else-if="state === 'outside'">
              <p class="text-sm text-salon-muted">{{ t('telegram.outside') }}</p>
              <NuxtLink
                :to="destination"
                class="flex min-h-[48px] w-full items-center justify-center rounded-xl bg-salon-accent px-4 py-3 text-sm font-semibold text-white transition hover:bg-salon-accent-hover"
              >
                {{ destination === '/booking' ? t('telegram.browser') : title }}
              </NuxtLink>
            </template>

            <template v-else-if="state !== 'ready'">
              <p role="status" class="rounded-xl bg-salon-bg p-4 text-sm text-salon-primary">
                {{ t(state === 'signedOut' ? 'telegram.signedOut' : 'telegram.expired') }}
              </p>
              <button
                v-if="app()?.initData"
                type="button"
                class="min-h-[48px] w-full rounded-xl bg-salon-primary px-4 py-3 text-sm font-semibold text-white"
                @click="app()?.close()"
              >
                {{ t('common.close') }}
              </button>
            </template>

            <template v-else>
              <p v-if="errorKey" role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800">
                {{ t(errorKey) }}
              </p>

              <template v-if="linking">
                <TelegramCredentials :setup="false" :busy="auth.loading" @submit="enter" />
                <button
                  type="button"
                  class="min-h-[44px] w-full rounded-xl border border-salon-border bg-white text-sm font-semibold text-salon-primary hover:bg-salon-bg"
                  :disabled="auth.loading"
                  @click="back"
                >
                  {{ t('common.back') }}
                </button>
              </template>

              <template v-else>
                <ul class="space-y-2.5 rounded-xl bg-salon-bg p-4 text-xs text-salon-primary/90">
                  <li class="flex items-center gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 text-[11px] font-bold text-salon-accent">1</span>
                    <span>{{ t('telegram.benefit1') }}</span>
                  </li>
                  <li class="flex items-center gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 text-[11px] font-bold text-salon-accent">2</span>
                    <span>{{ t('telegram.benefit2') }}</span>
                  </li>
                  <li class="flex items-center gap-2.5">
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-salon-accent/15 text-[11px] font-bold text-salon-accent">3</span>
                    <span>{{ t('telegram.benefit3') }}</span>
                  </li>
                </ul>

                <div class="space-y-2.5">
                  <button
                    type="button"
                    :disabled="auth.loading"
                    class="min-h-[50px] w-full rounded-xl bg-salon-accent px-4 py-3 text-sm font-semibold text-white shadow-xs transition active:scale-[0.99] hover:bg-salon-accent-hover disabled:opacity-50"
                    @click="enter()"
                  >
                    {{ auth.loading ? t('auth.signingInButton') : t('telegram.continue') }}
                  </button>
                  <button
                    type="button"
                    :disabled="auth.loading"
                    class="min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3 py-2.5 text-sm font-semibold text-salon-primary transition hover:bg-salon-bg"
                    @click="errorKey = ''; linking = true"
                  >
                    {{ t('telegram.existing') }}
                  </button>
                </div>
              </template>
            </template>
          </div>
        </section>
      </div>

      <p class="text-center text-[11px] text-salon-muted">
        {{ t('footer.hours') }}
      </p>
    </div>
  </main>
</template>
