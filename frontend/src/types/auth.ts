/** carrier_admin: IziCarrier's own admin panel (its admins, not IziDriver's). */
export type Role = 'admin' | 'carrier' | 'carrier_admin'

export const ROLES: Role[] = ['admin', 'carrier', 'carrier_admin']

export interface AdminUser {
  id: number
  name: string
  email: string
  roles?: { id: number; name: string; permissions?: { id: number; name: string }[] }[]
  is_super_admin?: boolean
  avatar_url?: string | null
  created_at?: string
  stats?: { support_tickets: number; support_messages: number; unclaimed_support: number }
}

export interface AdminProfilePayload {
  name: string
  email: string
  password?: string
  password_confirmation?: string
  current_password?: string
}

export interface CarrierUser {
  id: number
  company_name: string
  email: string
  username: string
  tin: string
  status?: string
  logo?: { id: number; url: string } | null
  rating?: number | null
  rating_count?: number
  /** Panel pages: the package, the carrier's own exceptions, and the result. */
  package?: { id: number; name: string } | null
  feature_overrides?: Record<string, boolean>
  features?: string[]
}

/** An admin of IziCarrier itself; `permissions` already resolved (super admins get all). */
export interface CarrierAdminUser {
  id: number
  name: string
  email: string
  is_active: boolean
  is_super_admin: boolean
  roles: string[]
  permissions: string[]
  last_login_at?: string | null
  created_at?: string | null
  /** IziCarrier runs without IziDriver: approval, support chat and data sources are this panel's. */
  standalone?: boolean
}

export interface CarrierAdminProfilePayload {
  name?: string
  email?: string
  password?: string
  password_confirmation?: string
  current_password?: string
}

export interface UserByRole {
  admin: AdminUser
  carrier: CarrierUser
  carrier_admin: CarrierAdminUser
}

export interface Session<R extends Role = Role> {
  token: string
  user: UserByRole[R]
}

export interface CarrierRegisterPayload {
  company_name: string
  state_incorporated?: string
  website?: string
  business_started_at?: string
  email: string
  username: string
  tin: string
  password: string
  password_confirmation: string
  phone?: string
  location?: { name?: string; address_line1?: string; city?: string; region?: string }
  privacy_accepted: boolean
}
