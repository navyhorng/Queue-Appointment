export type UserRole = 'customer' | 'staff' | 'owner'

export interface User {
  id: number
  name: string
  email: string
  phone: string | null
  role: UserRole
  is_active: boolean
  created_at: string | null
}

export interface ApiResponse<T> {
  status: boolean
  message: string
  data: T
  errors?: Record<string, string[]>
}

export interface AuthPayload {
  user: User
  token: string
}
