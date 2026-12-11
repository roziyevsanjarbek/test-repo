export const SERVICE_TYPES = [
  'queue',
  'kazepi',
  'uzepi',
  'russia_queue',
  'insurance',
  'guarantee',
  'bakat',
  'kazavtajuli',
] as const
export type ServiceType = (typeof SERVICE_TYPES)[number]

export const SERVICE_STATUSES = [
  'pending_review',
  'waiting_payment',
  'payment_approved',
  'approved',
  'rejected',
  'cancelled',
] as const
export type ServiceStatus = (typeof SERVICE_STATUSES)[number]

export const FINAL_STATUSES: ServiceStatus[] = ['approved', 'rejected', 'cancelled']
/** These skip `waiting_payment`: the driver pays right after submitting. */
export const PAYS_RIGHT_AWAY: ServiceType[] = ['russia_queue', 'insurance']

export type ServiceStatistics = Partial<Record<ServiceStatus, number>>

export interface ServiceDocument {
  id: number
  document_type: string
  uploaded_by_type: 'driver' | 'admin'
  file_name: string
  status: string
  /** Only the admin-uploaded final document has one. */
  url: string | null
  created_at: string
}

export interface ServiceStatusChange {
  id: number
  from_status: ServiceStatus | null
  to_status: ServiceStatus
  to_status_label: string
  comment: string | null
  changed_by: number | null
  created_at: string
}

/** The requesting driver's own verification files (admin detail only). */
export interface DriverDocument {
  id: number
  /** passport | driving_license | tex_passport | company_license */
  type: string
  file_name: string
  status: 'pending' | 'approved' | 'rejected' | string
  comment: string | null
  mime_type: string | null
  created_at: string
}

/** Anything the document viewer can show: a request file or a driver file. */
export interface ViewerItem {
  key: string
  source: 'service' | 'driver'
  id: number
  /** Human document type, e.g. "CMR" or "Pasport". */
  label: string
  file_name: string
  /** Extra chip next to the label (final document, verification status). */
  badge?: { text: string; tone: 'green' | 'amber' | 'red' | 'blue' }
}

export interface Service {
  id: number
  driver_id: number
  /** Present on the admin list and detail, absent on action responses. */
  driver?: { id: number; fio: string | null; phone_number: string } | null
  type: ServiceType
  type_label: string
  status: ServiceStatus
  status_label: string
  border_name: string | null
  service_date: string | null
  time_from: string | null
  time_to: string | null
  price: string | null
  currency: string | null
  details: { variant?: string; has_cmr?: boolean | string; country?: string } | null
  rejection_reason: string | null
  reviewed_at: string | null
  paid_at: string | null
  completed_at: string | null
  documents?: ServiceDocument[]
  driver_documents?: DriverDocument[]
  status_history?: ServiceStatusChange[]
  created_at: string
}

export interface Pagination {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export const ACTIVE_STATUSES: ServiceStatus[] = ['pending_review', 'waiting_payment', 'payment_approved']

export interface ServiceFilters {
  /** `active` = still being worked on, `finished` = approved/rejected/cancelled. */
  scope?: 'active' | 'finished'
  /** One status or a comma-separated list. */
  status?: string
  /** Driver name, phone number or `#id`. */
  search?: string
  driver_id?: number
  date_from?: string
  date_to?: string
  page?: number
  per_page?: number
}

/** What the backend lets an admin do in each status (docs §5.2). */
export const serviceActions = (s: Service) => ({
  waitingPayment: s.status === 'pending_review' && !PAYS_RIGHT_AWAY.includes(s.type),
  approve: s.status === 'payment_approved',
  reject: s.status === 'pending_review' || s.status === 'waiting_payment',
  cancel: !FINAL_STATUSES.includes(s.status),
})

export const TITLE_LOCALES = ['uz', 'uz_cyrillic', 'ru', 'en'] as const
export type TitleLocale = (typeof TITLE_LOCALES)[number]

/** A row of `service_prices` as the admin API returns it. */
export interface ServicePrice {
  id: number
  service_type: ServiceType
  variant: string
  /** In the admin's language. */
  title: string
  titles: Partial<Record<TitleLocale, string>>
  price: string
  currency: string | null
  currency_id: number | null
  is_active: boolean
  sort_order: number
  updated_at: string
}

export interface ServicePricePayload {
  service_type?: ServiceType
  variant?: string
  title?: Partial<Record<TitleLocale, string>>
  price?: number
  currency_id?: number
  is_active?: boolean
  sort_order?: number
}

export interface Currency {
  id: number
  code: string
  symbol: string | null
  name: string | null
}
