export type UserRole = 'customer' | 'staff' | 'owner'

export interface User {
  id: number
  name: string
  email: string | null
  has_web_credentials?: boolean
  phone: string | null
  role: UserRole
  is_active: boolean
  created_at: string | null
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface ApiResponse<T> {
  status: boolean
  message: string
  data: T
  meta?: PaginationMeta
  errors?: Record<string, string[]>
}

export interface AuthPayload {
  user: User
  token: string
}

export interface WebCredentials {
  email: string
  password: string
  password_confirmation: string
}
