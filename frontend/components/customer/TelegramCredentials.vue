<script setup lang="ts">
import type { WebCredentials } from '~/types/auth'

const props = defineProps<{
  setup: boolean
  busy: boolean
}>()
const emit = defineEmits<{ submit: [credentials: WebCredentials] }>()
const { t } = useLocale()
const form = reactive<WebCredentials>({ email: '', password: '', password_confirmation: '' })
const mismatch = ref(false)

function submit() {
  mismatch.value = props.setup && form.password !== form.password_confirmation
  if (!props.busy && !mismatch.value) emit('submit', { ...form })
}
</script>

<template>
  <form class="space-y-4" @submit.prevent="submit">
    <label class="block text-sm font-semibold">
      {{ t('auth.emailLabel') }}
      <input
        v-model.trim="form.email" type="email" required maxlength="255" autocomplete="email"
        class="mt-1.5 block min-h-[46px] w-full rounded-xl border border-salon-border px-3 text-base font-normal"
      >
    </label>
    <label class="block text-sm font-semibold">
      {{ t('auth.passwordLabel') }}
      <input
        v-model="form.password" type="password" required :minlength="setup ? 8 : undefined"
        :autocomplete="setup ? 'new-password' : 'current-password'"
        class="mt-1.5 block min-h-[46px] w-full rounded-xl border border-salon-border px-3 text-base font-normal"
      >
    </label>
    <label v-if="setup" class="block text-sm font-semibold">
      {{ t('auth.passwordConfirmLabel') }}
      <input
        v-model="form.password_confirmation" type="password" required minlength="8" autocomplete="new-password"
        class="mt-1.5 block min-h-[46px] w-full rounded-xl border border-salon-border px-3 text-base font-normal"
        @input="mismatch = false"
      >
    </label>
    <p v-if="mismatch" role="alert" class="text-sm text-red-800">{{ t('telegram.mismatch') }}</p>
    <button
      type="submit" :disabled="busy"
      class="min-h-[48px] w-full rounded-xl bg-salon-primary px-4 py-3 text-sm font-semibold text-white disabled:opacity-50"
    >
      {{ busy ? t('common.loading') : t(setup ? 'telegram.enable' : 'telegram.link') }}
    </button>
  </form>
</template>
