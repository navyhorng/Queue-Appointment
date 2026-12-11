import type { Service } from '~/types/service'

export function useServices() {
  const { request } = useApi()

  async function fetchServices(): Promise<Service[]> {
    const res = await request<Service[]>('/services')
    return res.data
  }

  async function fetchServiceById(id: number): Promise<Service> {
    const res = await request<Service>(`/services/${id}`)
    return res.data
  }

  return {
    fetchServices,
    fetchServiceById,
  }
}
