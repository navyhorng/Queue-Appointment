export interface Service {
  id: number
  name: string
  name_km: string | null
  description: string | null
  description_km: string | null
  price: number
  price_formatted: string
  duration_minutes: number
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface ServiceFormInput {
  name: string
  name_km?: string | null
  description: string
  description_km?: string | null
  price: number
  duration_minutes: number
  is_active?: boolean
}
