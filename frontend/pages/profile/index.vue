<script setup lang="ts">
import type { WebCredentials } from '~/types/auth'
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
  middleware: ['auth', 'role'],
  roles: ['customer'],
})

const auth = useAuthStore()
const router = useRouter()
const { t } = useLocale()
const addingCredentials = ref(false)
const credentialsSaved = ref(false)
const setupError = ref('')

async function enableBrowser(credentials: WebCredentials) {
  setupError.value = ''
  try {
    await auth.setWebCredentials(credentials)
    credentialsSaved.value = true
  } catch (error: unknown) {
    const { statusCode } = extractApiError(error, '')
    const messages: Record<number, string> = {
      409: 'telegram.emailConflict', 422: 'telegram.invalid', 429: 'telegram.limit',
    }
    setupError.value = messages[statusCode ?? 0] ?? 'common.somethingWentWrong'
  }
}

async function handleSignOut() {
  const mini = auth.inTelegram
  await auth.logout()
  await router.replace(mini ? '/telegram?signedOut=1' : '/login')
}
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-salon-primary sm:text-3xl">{{ t('profile.title') }}</h1>
      <p class="mt-1 text-sm text-salon-muted">{{ t('profile.subtitle') }}</p>
    </div>

    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs space-y-4">
      <h2 class="text-base font-bold text-salon-primary">{{ t('profile.accountSection') }}</h2>

      <dl v-if="auth.user" class="divide-y divide-salon-border/70 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0">
          <dt class="text-salon-muted">{{ t('profile.nameLabel') }}</dt>
          <dd class="font-semibold text-salon-primary">{{ auth.user.name }}</dd>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 py-3">
          <dt class="text-salon-muted">{{ t('profile.emailLabel') }}</dt>
          <dd class="min-w-0 break-all font-medium text-salon-primary">{{ auth.user.email || t('common.notProvided') }}</dd>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 py-3">
          <dt class="text-salon-muted">{{ t('profile.phoneLabel') }}</dt>
          <dd class="font-medium text-salon-primary">{{ auth.user.phone || t('common.notProvided') }}</dd>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 py-3 last:pb-0">
          <dt class="text-salon-muted">{{ t('profile.roleLabel') }}</dt>
          <dd class="rounded-full bg-salon-bg px-3 py-1 text-xs font-semibold text-salon-primary">
            {{ t('profile.roleCustomer') }}
          </dd>
        </div>
      </dl>

      <p v-if="auth.user?.has_web_credentials" class="rounded-xl bg-salon-bg px-4 py-3 text-xs text-salon-muted">
        {{ t('profile.editNote') }}
      </p>
      <p v-if="credentialsSaved" role="status" class="rounded-xl bg-green-50 p-4 text-sm text-green-900">
        {{ t('telegram.saved') }}
      </p>
    </section>

    <section v-if="auth.inTelegram && auth.user?.has_web_credentials === false" class="space-y-4 rounded-card border border-salon-border bg-white p-6">
      <h2 class="font-bold">{{ t('telegram.setupTitle') }}</h2>
      <p class="text-sm text-salon-muted">{{ t('telegram.setupBody') }}</p>
      <button
        v-if="!addingCredentials" class="min-h-[46px] w-full rounded-xl bg-salon-primary p-3 text-sm font-semibold text-white"
        @click="addingCredentials = true"
      >
        {{ t('telegram.enable') }}
      </button>
      <template v-else>
        <p v-if="setupError" role="alert" class="text-sm text-red-800">{{ t(setupError) }}</p>
        <TelegramCredentials :setup="true" :busy="auth.loading" @submit="enableBrowser" />
        <button class="min-h-[44px] w-full text-sm font-semibold" :disabled="auth.loading" @click="addingCredentials = false; setupError = ''">
          {{ t('common.cancel') }}
        </button>
      </template>
    </section>

    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs space-y-4">
      <h2 class="text-base font-bold text-salon-primary">{{ t('profile.preferencesSection') }}</h2>

      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-sm font-semibold text-salon-primary">{{ t('profile.languageLabel') }}</p>
          <p class="text-xs text-salon-muted">{{ t('profile.languageHint') }}</p>
        </div>
        <LanguageSwitcher />
      </div>
    </section>

    <section class="rounded-card border border-salon-border bg-white p-6 shadow-xs space-y-3">
      <h2 class="text-base font-bold text-salon-primary">{{ t('profile.quickLinks') }}</h2>
      <div class="grid gap-2.5 sm:grid-cols-2">
        <NuxtLink
          to="/appointments"
          class="flex min-h-[48px] items-center justify-between rounded-xl border border-salon-border bg-salon-bg px-4 py-3 text-sm font-semibold text-salon-primary hover:border-salon-accent"
        >
          <span>{{ t('profile.myAppointments') }}</span>
          <span aria-hidden="true">→</span>
        </NuxtLink>
        <NuxtLink
          to="/queue"
          class="flex min-h-[48px] items-center justify-between rounded-xl border border-salon-border bg-salon-bg px-4 py-3 text-sm font-semibold text-salon-primary hover:border-salon-accent"
        >
          <span>{{ t('profile.myQueue') }}</span>
          <span aria-hidden="true">→</span>
        </NuxtLink>
      </div>
    </section>

    <button
      type="button"
      :disabled="auth.loading"
      class="min-h-[48px] w-full rounded-xl border border-red-200 bg-white px-5 py-3 text-sm font-semibold text-salon-danger hover:bg-red-50 disabled:opacity-50"
      @click="handleSignOut"
    >
      {{ auth.loading ? t('profile.signingOut') : t('profile.signOut') }}
    </button>
  </div>
</template>
