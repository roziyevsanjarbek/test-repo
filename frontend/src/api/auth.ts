import { http } from './http'
import type {
  AdminProfilePayload,
  AdminUser,
  CarrierAdminProfilePayload,
  CarrierAdminUser,
  CarrierRegisterPayload,
  CarrierUser,
  Session,
} from '@/types/auth'

interface Envelope<T> {
  success: boolean
  message: string
  data: T
}

/** Drops empty strings so optional fields are not sent as "" (the backend treats "" as a value). */
function compact<T extends object>(payload: T): T {
  const out: Record<string, unknown> = {}
  for (const [key, value] of Object.entries(payload)) {
    if (value === '' || value === null || value === undefined) continue
    if (typeof value === 'object' && !Array.isArray(value)) {
      const nested = compact(value as object)
      if (Object.keys(nested).length) out[key] = nested
    } else {
      out[key] = value
    }
  }
  return out as T
}

export const adminAuth = {
  // The admin endpoint answers without the usual { success, data } envelope.
  async login(email: string, password: string): Promise<Session<'admin'>> {
    const { data } = await http.admin.post<{ token: string; admin: AdminUser }>('/admin/login', { email, password })
    return { token: data.token, user: data.admin }
  },
  logout: () => http.admin.post('/admin/logout'),

  /** The signed-in admin with current roles and permissions. */
  async profile(): Promise<AdminUser> {
    const { data } = await http.admin.get<{ admin: AdminUser }>('/admin/profile')
    return data.admin
  },
  async updateProfile(payload: AdminProfilePayload): Promise<AdminUser> {
    const { data } = await http.admin.put<{ data: AdminUser }>('/admin/profile', payload)
    return data.data
  },
  async uploadAvatar(file: File): Promise<AdminUser> {
    const body = new FormData()
    body.append('avatar', file)
    const { data } = await http.admin.post<{ data: AdminUser }>('/admin/profile/avatar', body)
    return data.data
  },
  async removeAvatar(): Promise<AdminUser> {
    const { data } = await http.admin.delete<{ data: AdminUser }>('/admin/profile/avatar')
    return data.data
  },
}

export const carrierAuth = {
  async login(email: string, password: string): Promise<Session<'carrier'>> {
    const { data } = await http.carrier.post<Envelope<{ token: string; carrier: CarrierUser }>>('/auth/login', {
      email,
      password,
    })
    return { token: data.data.token, user: data.data.carrier }
  },
  /** No token here: a new carrier stays `pending` until an admin approves it. */
  async register(payload: CarrierRegisterPayload): Promise<CarrierUser> {
    const { data } = await http.carrier.post<Envelope<{ message: string; carrier: CarrierUser }>>(
      '/auth/register',
      compact(payload),
    )
    return data.data.carrier
  },
  /** The signed-in carrier (fresh copy of what login returned). */
  async me(): Promise<CarrierUser> {
    const { data } = await http.carrier.get<Envelope<CarrierUser>>('/auth/me')
    return data.data
  },
  logout: () => http.carrier.post('/auth/carrier-logout'),
}

/** IziCarrier's own admin panel (/api/carrier-admin). */
export const carrierAdminAuth = {
  async login(email: string, password: string): Promise<Session<'carrier_admin'>> {
    const { data } = await http.carrier_admin.post<Envelope<{ token: string; admin: CarrierAdminUser }>>('/carrier-admin/login', {
      email,
      password,
    })
    return { token: data.data.token, user: data.data.admin }
  },
  logout: () => http.carrier_admin.post('/carrier-admin/logout'),
  async me(): Promise<CarrierAdminUser> {
    const { data } = await http.carrier_admin.get<Envelope<CarrierAdminUser>>('/carrier-admin/me')
    return data.data
  },
  async update(payload: CarrierAdminProfilePayload): Promise<CarrierAdminUser> {
    const { data } = await http.carrier_admin.patch<Envelope<CarrierAdminUser>>('/carrier-admin/me', compact(payload))
    return data.data
  },
}
