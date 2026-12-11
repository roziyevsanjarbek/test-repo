/** Drivers and carriers as the admin panel's "Users" section sees them. */

export type DriverStatus = 'incomplete' | 'pending' | 'inprogress' | 'completed' | 'rejected'
export const DRIVER_STATUSES: DriverStatus[] = ['inprogress', 'pending', 'incomplete', 'rejected', 'completed']

export type DriverDocumentType = 'passport' | 'driving_license' | 'tex_passport' | 'company_license'
/** A driver can't be approved without these (company_license is optional). */
export const REQUIRED_DRIVER_DOCUMENTS: DriverDocumentType[] = ['passport', 'driving_license', 'tex_passport']

export interface DriverDocument {
  id: number
  type: DriverDocumentType
  file_name: string
  status: 'pending' | 'approved' | 'rejected'
  /** The rejection reason, when rejected. */
  comment: string | null
  mime_type: string | null
  reviewed_at: string | null
  created_at: string | null
}

export interface DriverLocationPoint {
  lat: number
  lng: number
  tracked_at: string | null
}

export interface AdminDriver {
  id: number
  fio: string | null
  phone_number: string | null
  /** Vehicle plate. */
  number: string | null
  is_verified: DriverStatus
  is_online: boolean
  language: string | null
  rating: number | null
  rating_count: number
  documents_count?: number
  pending_documents_count?: number
  documents?: DriverDocument[]
  latest_location?: DriverLocationPoint | null
  last_login_at: string | null
  created_at: string | null
  updated_at: string | null
}

/** One driver's last known position on the admin map. */
export interface DriverMapPoint {
  id: number
  fio: string | null
  phone_number: string | null
  number: string | null
  is_verified: DriverStatus
  is_online: boolean
  lat: number
  lng: number
  tracked_at: string | null
}

export interface DriverMapFilters {
  status?: DriverStatus
  search?: string
  /** Only drivers seen in the last N hours. */
  since_hours?: number
}

export type DriverStatistics = Record<DriverStatus | 'total', number>

export interface DriverFilters {
  status?: DriverStatus
  search?: string
  has_documents?: 1
  page?: number
  per_page?: number
}

/** The carriers' verification life cycle. */
export type AccountStatus = 'pending' | 'approved' | 'rejected'
export const ACCOUNT_STATUSES: AccountStatus[] = ['pending', 'approved', 'rejected']

export type AccountStatistics = Record<AccountStatus | 'total', number>

export interface AccountFilters {
  status?: AccountStatus
  search?: string
  page?: number
  per_page?: number
}

export interface CarrierContact {
  id: number
  first_name: string | null
  last_name: string | null
  title: string | null
  phone: string | null
  email: string | null
  is_primary: boolean
}

export interface CarrierLocation {
  id: number
  name: string | null
  address_line1: string | null
  city: string | null
  region: string | null
  phone: string | null
  is_primary: boolean
  contacts: CarrierContact[]
}

export interface Carrier {
  id: number
  rating: number | null
  rating_count: number
  company_name: string | null
  logo: { id: number; url: string } | null
  vehicles_count: number
  employees_count: number
  state_incorporated: string | null
  website: string | null
  business_started_at: string | null
  years_in_business: string | null
  tin: string | null
  email: string | null
  username: string | null
  status: AccountStatus
  verified_at: string | null
  verified_by: number | null
  rejection_reason: string | null
  locations?: CarrierLocation[]
  created_at: string | null
  updated_at: string | null
}

/* ---------- carrier panel pages: packages and per-carrier exceptions ---------- */

export interface CarrierPackage {
  id: number
  name: string
  description: string | null
  /** CarrierFeature keys, in menu order. */
  features: string[]
  /** Given on approval; carriers without a package follow it. Exactly one package has it. */
  is_default: boolean
  carriers_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface CarrierPackagePayload {
  name: string
  description: string | null
  features: string[]
  is_default: boolean
}

export interface CarrierAccess {
  /** The carrier's own package; null = follows the default one. */
  package: { id: number; name: string } | null
  /** The package actually used (own or default); null only when no packages exist. */
  effective_package: { id: number; name: string; features: string[] } | null
  /** Differences from the package: feature => on/off. */
  feature_overrides: Record<string, boolean>
  /** What the carrier ends up seeing. */
  features: string[]
}

export interface CarrierAccessSnapshot {
  package_id: number | null
  package_name: string | null
  feature_overrides: Record<string, boolean>
  features: string[]
}

export interface CarrierAccessLog {
  id: number
  admin: { id: number; name: string } | null
  before: CarrierAccessSnapshot
  after: CarrierAccessSnapshot
  package_changed: boolean
  added: string[]
  removed: string[]
  created_at: string | null
}


/** Rejection reasons are stored in a string(255) column. */
export const REASON_MAX = 255
