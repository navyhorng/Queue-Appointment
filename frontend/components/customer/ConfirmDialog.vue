<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    open: boolean
    title: string
    description: string
    confirmLabel: string
    cancelLabel: string
    loading?: boolean
    danger?: boolean
  }>(),
  {
    loading: false,
    danger: false,
  },
)

const emit = defineEmits<{
  confirm: []
  cancel: []
}>()

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && props.open && !props.loading) {
    emit('cancel')
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      role="dialog"
      aria-modal="true"
      :aria-label="title"
      class="fixed inset-0 z-50 flex items-end justify-center bg-salon-primary/45 p-4 backdrop-blur-xs sm:items-center"
      @click.self="!loading && emit('cancel')"
    >
      <div class="w-full max-w-md rounded-card border border-salon-border bg-white p-6 shadow-xl">
        <h2 class="text-lg font-bold text-salon-primary">{{ title }}</h2>
        <p class="mt-2 text-sm text-salon-muted">{{ description }}</p>

        <div v-if="$slots.default" class="mt-4">
          <slot />
        </div>

        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <button
            type="button"
            :disabled="loading"
            class="min-h-[44px] rounded-xl border border-salon-border bg-white px-4 py-2.5 text-sm font-semibold text-salon-primary hover:bg-salon-bg disabled:opacity-50"
            @click="emit('cancel')"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            :disabled="loading"
            class="min-h-[44px] rounded-xl px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50"
            :class="danger ? 'bg-salon-danger hover:bg-red-700' : 'bg-salon-accent hover:bg-salon-accent-hover'"
            @click="emit('confirm')"
          >
            {{ confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
