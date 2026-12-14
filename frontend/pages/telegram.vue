<script setup lang="ts">
import type { WebCredentials } from '~/types/auth'
import { extractApiError } from '~/utils/date'

definePageMeta({ layout: false })

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { app } = useTelegram()
const { t, locale } = useLocale()
const state = ref<'loading' | 'outside' | 'ready' | 'expired' | 'signedOut'>('loading')
const linking = ref(false)
const errorKey = ref('')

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
    await router.replace('/booking')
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
    class="min-h-dvh bg-salon-bg px-4 font-sans text-salon-primary"
    style="padding-top: calc(1.5rem + var(--tg-content-safe-area-inset-top, 0px) + var(--tg-safe-area-inset-top, 0px)); padding-bottom: calc(2rem + var(--tg-safe-area-inset-bottom, 0px))"
  >
    <div class="mx-auto max-w-md space-y-6">
      <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-lg font-bold">
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-salon-accent text-white" aria-hidden="true">Q</span>
          {{ t('brand.name') }}
        </div>
        <LanguageSwitcher />
      </div>
      <section class="space-y-5 rounded-card border border-salon-border bg-white p-6 shadow-sm">
        <div class="space-y-2">
          <p class="text-xs font-semibold text-salon-muted">{{ t('brand.location') }}</p>
          <h1 class="text-2xl font-bold">{{ t(linking ? 'telegram.linkTitle' : 'home.bookCta') }}</h1>
        </div>
        <p v-if="state === 'loading'" role="status">{{ t('common.loading') }}</p>
        <template v-else-if="state === 'outside'">
          <p class="text-sm text-salon-muted">{{ t('telegram.outside') }}</p>
          <a href="/booking" class="block rounded-xl bg-salon-primary p-3 text-center font-semibold text-white">{{ t('telegram.browser') }}</a>
        </template>
        <template v-else-if="state !== 'ready'">
          <p role="status" class="text-sm">{{ t(state === 'signedOut' ? 'telegram.signedOut' : 'telegram.expired') }}</p>
          <button v-if="app()?.initData" class="w-full rounded-xl bg-salon-primary p-3 text-white" @click="app()?.close()">
            {{ t('common.close') }}
          </button>
        </template>
        <template v-else>
          <p class="text-sm leading-relaxed text-salon-muted">{{ t(linking ? 'telegram.linkBody' : 'telegram.welcome') }}</p>
          <p v-if="errorKey" role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ t(errorKey) }}</p>
          <template v-if="linking">
            <TelegramCredentials :setup="false" :busy="auth.loading" @submit="enter" />
            <button class="min-h-[44px] w-full text-sm font-semibold" :disabled="auth.loading" @click="back">{{ t('common.back') }}</button>
          </template>
          <template v-else>
            <button
              :disabled="auth.loading"
              class="min-h-[48px] w-full rounded-xl bg-salon-primary px-4 py-3 text-sm font-semibold text-white disabled:opacity-50"
              @click="enter()"
            >
              {{ auth.loading ? t('auth.signingInButton') : t('telegram.continue') }}
            </button>
            <button
              :disabled="auth.loading"
              class="min-h-[46px] w-full rounded-xl border border-salon-border px-3 py-2.5 text-sm font-semibold"
              @click="errorKey = ''; linking = true"
            >
              {{ t('telegram.existing') }}
            </button>
          </template>
        </template>
      </section>
    </div>
  </main>
</template>
