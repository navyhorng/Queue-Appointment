import type { Appointment } from '~/types/appointment'
import type { PaginationMeta } from '~/types/auth'
import { isAppointmentInFuture } from '~/utils/date'

export type AppointmentScope = 'upcoming' | 'past' | 'all'

export interface AppointmentListResult {
  items: Appointment[]
  meta: PaginationMeta | null
}

export function useAppointments() {
  const { request } = useApi()

  async function fetchAppointments(options: {
    scope?: AppointmentScope
    page?: number
    perPage?: number
  } = {}): Promise<AppointmentListResult> {
    const query: Record<string, string | number> = {
      page: options.page ?? 1,
    }

    if (options.scope && options.scope !== 'all') {
      query.scope = options.scope
    }

    if (options.perPage) {
      query.per_page = options.perPage
    }

    const res = await request<Appointment[]>('/appointments', { query })

    return {
      items: res.data,
      meta: res.meta ?? null,
    }
  }

  async function fetchAppointmentById(id: number): Promise<Appointment> {
    const res = await request<Appointment>(`/appointments/${id}`)
    return res.data
  }

  async function cancelAppointment(id: number, reason?: string): Promise<Appointment> {
    const res = await request<Appointment>(`/appointments/${id}/cancel`, {
      method: 'PATCH',
      body: {
        reason: reason?.trim() || undefined,
      },
    })
    return res.data
  }

  function canCustomerCancel(appointment: Appointment): boolean {
    if (appointment.status !== 'pending' && appointment.status !== 'confirmed') {
      return false
    }

    return isAppointmentInFuture(appointment.appointment_date, appointment.start_time)
  }

  return {
    fetchAppointments,
    fetchAppointmentById,
    cancelAppointment,
    canCustomerCancel,
  }
}
