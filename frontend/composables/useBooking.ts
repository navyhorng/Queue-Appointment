import type { Appointment, AvailabilityResponse } from '~/types/appointment'
import { getPhnomPenhToday } from '~/utils/date'

export interface BookingDraft {
  step: 1 | 2 | 3 | 4
  serviceId: number | null
  date: string
  startTime: string
  endTime: string
  notes: string
}

export function useBooking() {
  const { request } = useApi()

  const draft = useState<BookingDraft>('queuekh_booking_draft', () => ({
    step: 1,
    serviceId: null,
    date: getPhnomPenhToday(),
    startTime: '',
    endTime: '',
    notes: '',
  }))

  const lastConfirmedAppointment = useState<Appointment | null>(
    'queuekh_last_confirmed_booking',
    () => null,
  )

  function selectService(serviceId: number) {
    if (draft.value.serviceId !== serviceId) {
      draft.value.serviceId = serviceId
      draft.value.startTime = ''
      draft.value.endTime = ''
    }
  }

  function setDate(date: string) {
    if (draft.value.date !== date) {
      draft.value.date = date
      draft.value.startTime = ''
      draft.value.endTime = ''
    }
  }

  function selectSlot(startTime: string, endTime: string) {
    draft.value.startTime = startTime
    draft.value.endTime = endTime
  }

  function setStep(step: 1 | 2 | 3 | 4) {
    draft.value.step = step
  }

  function resetDraft() {
    draft.value = {
      step: 1,
      serviceId: null,
      date: getPhnomPenhToday(),
      startTime: '',
      endTime: '',
      notes: '',
    }
  }

  async function fetchAvailability(serviceId: number, date: string): Promise<AvailabilityResponse> {
    const res = await request<AvailabilityResponse>('/availability', {
      query: {
        service_id: serviceId,
        date,
      },
    })
    return res.data
  }

  async function submitBooking(): Promise<Appointment> {
    if (!draft.value.serviceId || !draft.value.date || !draft.value.startTime) {
      throw new Error('Incomplete booking draft.')
    }

    const res = await request<Appointment>('/appointments', {
      method: 'POST',
      body: {
        service_id: draft.value.serviceId,
        appointment_date: draft.value.date,
        start_time: draft.value.startTime,
        notes: draft.value.notes.trim() || undefined,
      },
    })

    lastConfirmedAppointment.value = res.data
    resetDraft()

    return res.data
  }

  return {
    draft,
    lastConfirmedAppointment,
    selectService,
    setDate,
    selectSlot,
    setStep,
    resetDraft,
    fetchAvailability,
    submitBooking,
  }
}
