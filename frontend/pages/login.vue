<script setup lang="ts">
import { extractApiError } from '~/utils/date'

definePageMeta({
  layout: 'customer',
  middleware: ['guest'],
})

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const { t } = useLocale()

const form = reactive({
  email: '',
  password: '',
})

const errorMessage = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

const registerLink = computed(() => {
  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null
  return redirect ? `/register?redirect=${encodeURIComponent(redirect)}` : '/register'
})

async function handleSubmit() {
  errorMessage.value = ''
  fieldErrors.value = {}

  try {
    const user = await auth.login({
      email: form.email,
      password: form.password,
    })

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null
    await router.push(redirect || auth.homeRouteForRole(user.role))
  } catch (err: unknown) {
    const parsed = extractApiError(err, t('auth.loginError'))
    errorMessage.value = parsed.message
    fieldErrors.value = parsed.fieldErrors
  }
}
</script>

<template>
  <div class="mx-auto max-w-md rounded-card border border-salon-border bg-white p-6 shadow-xs sm:p-8">
    <h1 class="text-2xl font-bold text-salon-primary">{{ t('auth.loginTitle') }}</h1>
    <p class="mt-1.5 text-sm text-salon-muted">{{ t('auth.loginSubtitle') }}</p>

    <div
      v-if="errorMessage"
      role="alert"
      class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
    >
      {{ errorMessage }}
    </div>

    <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
      <div>
        <label for="login-email" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.emailLabel') }}
        </label>
        <input
          id="login-email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
        <p v-if="fieldErrors.email?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
          {{ fieldErrors.email[0] }}
        </p>
      </div>

      <div>
        <label for="login-password" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.passwordLabel') }}
        </label>
        <input
          id="login-password"
          v-model="form.password"
          type="password"
          required
          autocomplete="current-password"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
        <p v-if="fieldErrors.password?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
          {{ fieldErrors.password[0] }}
        </p>
      </div>

      <button
        type="submit"
        :disabled="auth.loading"
        class="min-h-[48px] w-full rounded-xl bg-salon-accent px-5 py-3 text-sm font-semibold text-white transition hover:bg-salon-accent-hover disabled:opacity-50"
      >
        {{ auth.loading ? t('auth.signingInButton') : t('auth.signInButton') }}
      </button>
    </form>

    <p class="mt-5 text-center text-sm text-salon-muted">
      {{ t('auth.noAccount') }}
      <NuxtLink :to="registerLink" class="font-semibold text-salon-accent hover:underline">
        {{ t('auth.createAccountLink') }}
      </NuxtLink>
    </p>
  </div>
</template>
