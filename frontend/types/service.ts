export interface Service {
  id: number
  name: string
  description: string | null
  price: number
  price_formatted: string
  duration_minutes: number
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface ServiceFormInput {
  name: string
  description: string
  price: number
  duration_minutes: number
  is_active?: boolean
}
