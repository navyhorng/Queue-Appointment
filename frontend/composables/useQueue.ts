import type { Appointment } from '~/types/appointment'
import type { CustomerQueueEntry, CustomerQueueSnapshot, CustomerQueueStatus } from '~/types/queue'
import { getPhnomPenhToday } from '~/utils/date'

function mapAppointmentToQueueStatus(appointment: Appointment): CustomerQueueStatus | null {
  if (appointment.status === 'serving') return 'serving'
  if (appointment.status === 'checked_in') {
    return appointment.called_at ? 'called' : 'waiting'
  }
  if (appointment.status === 'completed' && appointment.queue_number !== null) return 'completed'
  if (appointment.status === 'no_show' && appointment.queue_number !== null) return 'skipped'
  return null
}

function buildQueueEntry(appointment: Appointment): CustomerQueueEntry | null {
  const status = mapAppointmentToQueueStatus(appointment)
  if (!status || appointment.queue_number === null) {
    return null
  }

  const peopleAhead =
    status === 'waiting' && typeof appointment.queue_position === 'number'
      ? Math.max(0, appointment.queue_position - 1)
      : null

  return {
    appointment,
    queueNumber: appointment.queue_number,
    queueDate: appointment.appointment_date,
    status,
    // Never fabricated on client; populated only when provided by backend.
    currentlyServingNumber: null,
    peopleAhead,
    estimatedWaitMinutes: null,
  }
}

export function useQueue() {
  const { fetchAppointments } = useAppointments()

  async function fetchMyQueueSnapshot(): Promise<CustomerQueueSnapshot> {
    const today = getPhnomPenhToday()
    const { items } = await fetchAppointments({ scope: 'all', page: 1, perPage: 30 })

    const todaysAppointments = items.filter((appt) => appt.appointment_date === today)

    const priorityOrder: CustomerQueueStatus[] = ['serving', 'called', 'waiting', 'completed', 'skipped']
    const queueEntries = todaysAppointments
      .map(buildQueueEntry)
      .filter((entry): entry is CustomerQueueEntry => entry !== null)
      .sort((a, b) => priorityOrder.indexOf(a.status) - priorityOrder.indexOf(b.status))

    const activeEntry = queueEntries[0] ?? null
    const confirmedToday =
      todaysAppointments.find((appt) => appt.status === 'confirmed') ?? null
    const pendingToday =
      todaysAppointments.find((appt) => appt.status === 'pending') ?? null

    return {
      today,
      activeEntry,
      confirmedToday,
      pendingToday,
      lastUpdatedAt: new Date().toISOString(),
    }
  }

  return {
    fetchMyQueueSnapshot,
  }
}
