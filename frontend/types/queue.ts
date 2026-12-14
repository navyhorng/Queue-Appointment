import type { Appointment } from '~/types/appointment'

export type CustomerQueueStatus = 'waiting' | 'called' | 'serving' | 'completed' | 'skipped'

export interface CustomerQueueApiEntry {
  queue_number: number
  queue_date: string
  queue_status: CustomerQueueStatus
  queue_position: number | null
  people_ahead: number | null
  estimated_wait_minutes: number | null
  appointment: Appointment
}

export interface CustomerQueueApiResponse {
  date: string
  timezone: string
  last_updated_at: string
  currently_serving_number: number | null
  active_entry: CustomerQueueApiEntry | null
  confirmed_today: Appointment | null
  pending_today: Appointment | null
}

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

export interface AdminDashboardSummary {
  date: string
  timezone: string
  appointments: {
    total: number
    pending: number
    confirmed: number
    checked_in: number
    serving: number
    completed: number
    cancelled: number
    rejected: number
    no_show: number
    all_pending_requests: number
  }
  queue_activity: {
    currently_serving_count: number
    waiting_count: number
    currently_serving_numbers: number[]
    latest_queue_number: number | null
    completed_from_queue_count: number
  }
  services: {
    active_count: number
    inactive_count: number
  }
  staff: {
    active_count: number
    inactive_count: number
  }
}
