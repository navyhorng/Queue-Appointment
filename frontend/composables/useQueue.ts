import type { CustomerQueueApiResponse, CustomerQueueEntry, CustomerQueueSnapshot } from '~/types/queue'

export function useQueue() {
  const { request } = useApi()

  async function fetchMyQueueSnapshot(): Promise<CustomerQueueSnapshot> {
    const res = await request<CustomerQueueApiResponse>('/queue/my-status')
    const data = res.data

    let activeEntry: CustomerQueueEntry | null = null
    if (data.active_entry) {
      activeEntry = {
        appointment: data.active_entry.appointment,
        queueNumber: data.active_entry.queue_number,
        queueDate: data.active_entry.queue_date,
        status: data.active_entry.queue_status,
        currentlyServingNumber: data.currently_serving_number,
        peopleAhead: data.active_entry.people_ahead,
        estimatedWaitMinutes: data.active_entry.estimated_wait_minutes,
      }
    }

    return {
      today: data.date,
      activeEntry,
      confirmedToday: data.confirmed_today,
      pendingToday: data.pending_today,
      lastUpdatedAt: data.last_updated_at,
    }
  }

  return {
    fetchMyQueueSnapshot,
  }
}
