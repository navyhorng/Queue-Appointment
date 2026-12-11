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
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
})

const errorMessage = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

const loginLink = computed(() => {
  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null
  return redirect ? `/login?redirect=${encodeURIComponent(redirect)}` : '/login'
})

async function handleSubmit() {
  errorMessage.value = ''
  fieldErrors.value = {}

  try {
    const user = await auth.register({
      name: form.name,
      email: form.email,
      phone: form.phone || undefined,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null
    await router.push(redirect || auth.homeRouteForRole(user.role))
  } catch (err: unknown) {
    const parsed = extractApiError(err, t('auth.registerError'))
    errorMessage.value = parsed.message
    fieldErrors.value = parsed.fieldErrors
  }
}
</script>

<template>
  <div class="mx-auto max-w-md rounded-card border border-salon-border bg-white p-6 shadow-xs sm:p-8">
    <h1 class="text-2xl font-bold text-salon-primary">{{ t('auth.registerTitle') }}</h1>
    <p class="mt-1.5 text-sm text-salon-muted">{{ t('auth.registerSubtitle') }}</p>

    <div
      v-if="errorMessage"
      role="alert"
      class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
    >
      {{ errorMessage }}
    </div>

    <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
      <div>
        <label for="reg-name" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.nameLabel') }}
        </label>
        <input
          id="reg-name"
          v-model="form.name"
          type="text"
          required
          autocomplete="name"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
        <p v-if="fieldErrors.name?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
          {{ fieldErrors.name[0] }}
        </p>
      </div>

      <div>
        <label for="reg-email" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.emailLabel') }}
        </label>
        <input
          id="reg-email"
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
        <label for="reg-phone" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.phoneLabel') }}
          <span class="font-normal text-salon-muted">({{ t('common.optional') }})</span>
        </label>
        <input
          id="reg-phone"
          v-model="form.phone"
          type="tel"
          autocomplete="tel"
          :placeholder="t('auth.phonePlaceholder')"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
        <p v-if="fieldErrors.phone?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
          {{ fieldErrors.phone[0] }}
        </p>
      </div>

      <div>
        <label for="reg-password" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.passwordLabel') }}
        </label>
        <input
          id="reg-password"
          v-model="form.password"
          type="password"
          required
          minlength="8"
          autocomplete="new-password"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
        <p v-if="fieldErrors.password?.[0]" class="mt-1 text-xs font-medium text-salon-danger">
          {{ fieldErrors.password[0] }}
        </p>
      </div>

      <div>
        <label for="reg-password-confirm" class="block text-sm font-semibold text-salon-primary">
          {{ t('auth.passwordConfirmLabel') }}
        </label>
        <input
          id="reg-password-confirm"
          v-model="form.password_confirmation"
          type="password"
          required
          minlength="8"
          autocomplete="new-password"
          class="mt-1.5 min-h-[46px] w-full rounded-xl border border-salon-border bg-white px-3.5 py-2.5 text-sm text-salon-primary focus:border-salon-accent focus:outline-none focus:ring-2 focus:ring-salon-accent/20"
        >
      </div>

      <button
        type="submit"
        :disabled="auth.loading"
        class="min-h-[48px] w-full rounded-xl bg-salon-accent px-5 py-3 text-sm font-semibold text-white transition hover:bg-salon-accent-hover disabled:opacity-50"
      >
        {{ auth.loading ? t('auth.registeringButton') : t('auth.registerButton') }}
      </button>
    </form>

    <p class="mt-5 text-center text-sm text-salon-muted">
      {{ t('auth.haveAccount') }}
      <NuxtLink :to="loginLink" class="font-semibold text-salon-accent hover:underline">
        {{ t('auth.signInLink') }}
      </NuxtLink>
    </p>
  </div>
</template>
