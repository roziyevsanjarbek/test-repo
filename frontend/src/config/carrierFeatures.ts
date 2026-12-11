import type { CarrierUser } from '@/types/auth'

/**
 * Carrier panel pages an admin can switch on or off (package + per-carrier
 * exceptions). Same keys as the backend's CarrierFeature enum and as the
 * carrier menu / route `meta.menu`. Anything not listed here (dashboard,
 * notifications, profile) is always available.
 */
export const CARRIER_FEATURES = [
  'vacancies',
  'applications',
  'employees',
  'vehicles',
  'trip_jobs',
  'checkpoints',
  'fuel_stations',
  'parkings',
  'cargos',
  'assignments',
  'transport_offers',
  'truck_market',
  'chat',
  'reviews',
] as const

export type CarrierFeature = (typeof CARRIER_FEATURES)[number]

export function isCarrierFeature(key: unknown): key is CarrierFeature {
  return typeof key === 'string' && (CARRIER_FEATURES as readonly string[]).includes(key)
}

/**
 * Whether the carrier may open a page. A session cached before features
 * existed has no list yet: let it through, the next `me` call fills it in
 * and the API refuses anything that is really off.
 */
export function carrierCan(user: CarrierUser | null | undefined, key: unknown): boolean {
  if (!isCarrierFeature(key)) return true
  if (!user?.features) return true
  return user.features.includes(key)
}
