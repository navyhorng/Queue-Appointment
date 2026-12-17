<script setup lang="ts">
import type { Service } from '~/types/service'
import type { User } from '~/types/auth'
import { formatPhnomPenhDate, formatUsd } from '~/utils/date'

defineProps<{
  service: Service
  date: string
  startTime: string
  endTime: string
  notes: string
  user: User | null
}>()

const { t, locale, serviceName } = useLocale()
</script>

<template>
  <div class="rounded-card border border-salon-border bg-salon-bg p-5 space-y-4">
    <dl class="divide-y divide-salon-border/70 text-sm">
      <div class="flex items-start justify-between gap-4 py-2.5 first:pt-0">
        <dt class="text-salon-muted">{{ t('booking.reviewService') }}</dt>
        <dd class="text-right font-semibold text-salon-primary">{{ serviceName(service) }}</dd>
      </div>
      <div class="flex items-start justify-between gap-4 py-2.5">
        <dt class="text-salon-muted">{{ t('booking.reviewDate') }}</dt>
        <dd class="text-right font-semibold text-salon-primary">{{ formatPhnomPenhDate(date, locale) }}</dd>
      </div>
      <div class="flex items-start justify-between gap-4 py-2.5">
        <dt class="text-salon-muted">{{ t('booking.reviewTime') }}</dt>
        <dd class="text-right font-semibold text-salon-primary">{{ startTime }} – {{ endTime }} (UTC+7)</dd>
      </div>
      <div class="flex items-start justify-between gap-4 py-2.5">
        <dt class="text-salon-muted">{{ t('booking.reviewDuration') }}</dt>
        <dd class="text-right font-semibold text-salon-primary">
          {{ t('common.minutes', { count: service.duration_minutes }) }}
        </dd>
      </div>
      <div class="flex items-start justify-between gap-4 py-2.5">
        <dt class="text-salon-muted">{{ t('booking.reviewPrice') }}</dt>
        <dd class="text-right text-base font-bold text-salon-accent">
          {{ formatUsd(service.price_formatted) }}
        </dd>
      </div>
      <div v-if="user" class="flex items-start justify-between gap-4 py-2.5">
        <dt class="text-salon-muted">{{ t('booking.customerName') }}</dt>
        <dd class="text-right font-medium text-salon-primary">
          {{ user.name }}
          <span v-if="user.phone" class="block text-xs text-salon-muted">{{ user.phone }}</span>
        </dd>
      </div>
      <div v-if="notes.trim()" class="flex items-start justify-between gap-4 py-2.5 last:pb-0">
        <dt class="text-salon-muted">{{ t('booking.reviewNotes') }}</dt>
        <dd class="max-w-xs text-right text-salon-primary">{{ notes }}</dd>
      </div>
    </dl>
  </div>
</template>
