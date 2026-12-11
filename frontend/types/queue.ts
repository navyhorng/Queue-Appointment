import type { Appointment } from '~/types/appointment'

export type CustomerQueueStatus = 'waiting' | 'called' | 'serving' | 'completed' | 'skipped'

export interface CustomerQueueEntry {
  appointment: Appointment
  queueNumber: number
  queueDate: string
  status: CustomerQueueStatus
  currentlyServingNumber: number | null
  peopleAhead: number | null
  estimatedWaitMinutes: number | null
}

export interface CustomerQueueSnapshot {
  today: string
  activeEntry: CustomerQueueEntry | null
  confirmedToday: Appointment | null
  pendingToday: Appointment | null
  lastUpdatedAt: string
}
