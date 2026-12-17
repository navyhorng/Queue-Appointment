import type { Service } from '~/types/service'

export type AppointmentStatus =
  | 'pending'
  | 'confirmed'
  | 'checked_in'
  | 'serving'
  | 'completed'
  | 'cancelled'
  | 'rejected'
  | 'no_show'

export interface AppointmentCustomer {
  id: number
  name: string
  email: string | null
  phone: string | null
}

export interface AppointmentHandler {
  id: number
  name: string
  role: string
}

export interface Appointment {
  id: number
  customer_id: number
  service_id: number
  handled_by: number | null
  service_name: string
  service_name_km: string | null
  service_price: number
  service_price_formatted: string
  service_duration_minutes: number
  appointment_date: string
  start_time: string
  end_time: string
  status: AppointmentStatus
  status_label: string
  queue_number: number | null
  queue_position: number | null
  notes: string | null
  cancellation_reason: string | null
  rejection_reason: string | null
  checked_in_at: string | null
  called_at: string | null
  started_at: string | null
  completed_at: string | null
  cancelled_at: string | null
  created_at: string | null
  updated_at: string | null
  customer?: AppointmentCustomer
  handler?: AppointmentHandler | null
  service?: Service
}

export interface AvailabilitySlot {
  start_time: string
  end_time: string
  available: boolean
  remaining_capacity: number
  reason: 'available' | 'full' | 'past'
}

export interface AvailabilityResponse {
  date: string
  timezone: string
  service_id: number
  service_name: string
  service_name_km: string | null
  duration_minutes: number
  open_time: string
  close_time: string
  slot_interval_minutes: number
  max_concurrent_bookings: number
  slots: AvailabilitySlot[]
}

export interface DailyQueueSummary {
  serving: number
  waiting: number
  confirmed_remaining: number
  completed: number
  no_show: number
  cancelled: number
}

export interface DailyQueueResponse {
  date: string
  timezone: string
  summary: DailyQueueSummary
  serving: Appointment[]
  waiting: Appointment[]
}
