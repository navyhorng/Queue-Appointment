<script setup lang="ts">
definePageMeta({
  middleware: ['guest'],
})

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
})

const errorMessage = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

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

    await router.push(auth.homeRouteForRole(user.role))
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string; errors?: Record<string, string[]> } }
    errorMessage.value = fetchErr.data?.message || 'Registration failed. Please review your input.'
    fieldErrors.value = fetchErr.data?.errors || {}
  }
}
</script>

<template>
  <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">Create Customer Account</h1>
    <p class="mt-1 text-sm text-slate-500">Register to book appointments at QueueKH.</p>

    <div
      v-if="errorMessage"
      class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
    >
      {{ errorMessage }}
    </div>

    <form class="mt-5 space-y-4" @submit.prevent="handleSubmit">
      <div>
        <label for="name" class="block text-sm font-medium text-slate-700">Full Name</label>
        <input
          id="name"
          v-model="form.name"
          type="text"
          required
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        >
        <p v-if="fieldErrors.name?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.name[0] }}</p>
      </div>

      <div>
        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          required
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        >
        <p v-if="fieldErrors.email?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.email[0] }}</p>
      </div>

      <div>
        <label for="phone" class="block text-sm font-medium text-slate-700">Phone (Optional)</label>
        <input
          id="phone"
          v-model="form.phone"
          type="tel"
          placeholder="012 345 678"
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        >
        <p v-if="fieldErrors.phone?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.phone[0] }}</p>
      </div>

      <div>
        <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          required
          minlength="8"
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        >
        <p v-if="fieldErrors.password?.[0]" class="mt-1 text-xs text-red-600">{{ fieldErrors.password[0] }}</p>
      </div>

      <div>
        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
          Confirm Password
        </label>
        <input
          id="password_confirmation"
          v-model="form.password_confirmation"
          type="password"
          required
          minlength="8"
          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
        >
      </div>

      <button
        type="submit"
        :disabled="auth.loading"
        class="w-full rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
      >
        {{ auth.loading ? 'Creating account...' : 'Register' }}
      </button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-600">
      Already have an account?
      <NuxtLink to="/login" class="font-medium text-rose-600 hover:underline">
        Sign in
      </NuxtLink>
    </p>
  </div>
</template>
