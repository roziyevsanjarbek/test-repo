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

export type PinflStatus = 'ocr_found' | 'ocr_failed' | 'duplicate' | 'confirmed'

/**
 * The driver's PINFL as the admin may see it: whole with driver.pinfl.view,
 * else 3**********567 (`masked`). Null until a passport was read or one typed.
 */
export interface DriverPinfl {
  value: string | null
  masked: boolean
  status: PinflStatus | null
  source: 'ocr' | 'admin' | null
  confidence: 'high' | 'medium' | 'low' | null
  /** Only reported: false is worth a second look at the passport. */
  check_digit_ok: boolean | null
  /** The driver_files row OCR read it from. */
  file_id: number | null
  /** The active account that already holds it (status duplicate). */
  duplicate_of: { id: number; fio: string | null } | null
  confirmed_at: string | null
}

/** An admin's passport scan: every MRZ field as OCR read it; nothing is saved. */
export interface PassportScan {
  found: boolean
  format: 'TD3' | 'TD1' | null
  page: number | null
  /** Degrees the picture was turned to read it. */
  rotation: number | null
  seconds: number
  fields: {
    document_type: string | null
    issuing_country: string | null
    document_number: string | null
    surname: string | null
    given_names: string | null
    nationality: string | null
    birth_date: string | null
    sex: 'M' | 'F' | null
    expiry_date: string | null
    personal_number: string | null
  } | null
  expired: boolean | null
  /** Check digits; null = this layout has none. */
  checks: Record<string, boolean | null>
  mrz_lines: string[]
  pinfl: {
    value: string
    masked: boolean
    source: 'mrz' | 'text'
    confidence: 'high' | 'medium' | 'low'
    birth_date: string | null
    sex: 'M' | 'F'
    /** null when the driver has no PINFL yet. */
    matches_driver: boolean | null
  } | null
}

export interface AdminDriver {
  id: number
  fio: string | null
  phone_number: string | null
  /** Vehicle plate. */
  number: string | null
  pinfl: DriverPinfl | null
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

/** One fix of a driver's day route. */
export interface RoutePoint {
  lat: number
  lng: number
  at: string
}

/** Standing still ≥ 15 min within 200 m. */
export interface RouteStop {
  lat: number
  lng: number
  from: string
  to: string
  minutes: number
}

/** Where a driver was on one day (GET /admin/drivers/{id}/route). */
export interface DriverDayRoute {
  driver: { id: number; fio: string | null; number: string | null; phone_number: string | null }
  date: string
  points: RoutePoint[]
  stops: RouteStop[]
  summary: {
    distance_km: number
    points_total: number
    first_at: string | null
    last_at: string | null
    stops_count: number
    stopped_minutes: number
  }
}

export interface DriverRouteDay {
  date: string
  points: number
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

/* ---------- the driver sheet's sections (GET /admin/drivers/{id}/…) ---------- */

export interface SheetCarrierRef {
  id: number
  name: string
}

/** One carrier the driver worked for. */
export interface DriverEmployment {
  id: number
  carrier: SheetCarrierRef | null
  position: string | null
  employment_type: string | null
  status: 'active' | 'paused' | 'ended' | 'terminated'
  source: string | null
  started_at: string | null
  ended_at: string | null
  termination_type: 'resigned' | 'fired' | 'contract_expired' | 'mutual_agreement' | 'other' | null
  termination_reason: string | null
}

/** One of the driver's trips (a cargo assignment). */
export interface DriverTrip {
  id: number
  status: 'assigned' | 'accepted' | 'started' | 'completed' | 'cancelled'
  carrier: SheetCarrierRef | null
  plate: string | null
  cargo: string | null
  from: string | null
  to: string | null
  loading_at: string | null
  pay: { amount: number; currency: string | null } | null
  assigned_at: string | null
  started_at: string | null
  completed_at: string | null
  cancelled_at: string | null
  cancel_reason: string | null
}

/** A vacancy or a trip application, in one list. */
export interface DriverApplication {
  key: string
  kind: 'vacancy' | 'trip'
  id: number
  title: string | null
  carrier: SheetCarrierRef | null
  status: string
  reason: string | null
  at: string | null
  changed_at: string | null
}

export type DriverHistoryType =
  | 'registered'
  | 'document_uploaded'
  | 'document_reviewed'
  | 'pinfl_confirmed'
  | 'employment_started'
  | 'employment_ended'
  | 'application_step'
  | 'trip_assigned'
  | 'trip_completed'
  | 'trip_cancelled'

/** One line of the driver's timeline. */
export interface DriverHistoryEvent {
  at: string
  type: DriverHistoryType
  document?: string
  status?: string
  note?: string | null
  by?: string | null
  carrier?: string | null
  title?: string | null
  position?: string | null
  termination_type?: string | null
}

/* ---------- the carrier sheet's sections (GET /admin/carriers/{id}/…) ---------- */

/** Someone the carrier employs or employed. */
export interface CarrierEmployee {
  id: number
  driver: { id: number; name: string; phone: string | null } | null
  employee_number: string | null
  position: string | null
  employment_type: string | null
  status: DriverEmployment['status']
  source: string | null
  started_at: string | null
  ended_at: string | null
  termination_type: DriverEmployment['termination_type']
  termination_reason: string | null
}

/** One of the carrier's trucks and who drives it now. */
export interface CarrierVehicle {
  id: number
  plate_number: string
  brand: string | null
  model: string | null
  year: number | null
  type: string | null
  status: 'active' | 'inactive' | 'repair' | 'sold'
  is_available: boolean
  driver: { id: number; name: string } | null
  created_at: string | null
}

export type CarrierHistoryType = 'registered' | 'approved' | 'access_changed' | 'employee_hired' | 'employee_left' | 'vehicle_added'

/** One line of the carrier's timeline. */
export interface CarrierHistoryEvent {
  at: string
  type: CarrierHistoryType
  by?: string | null
  package?: string | null
  added?: string[]
  removed?: string[]
  driver?: string | null
  position?: string | null
  termination_type?: string | null
  note?: string | null
  plate?: string | null
  title?: string | null
}
