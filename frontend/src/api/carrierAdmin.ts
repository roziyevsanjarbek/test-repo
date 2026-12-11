import { http } from './http'
import { carrierDesk } from './carrierDesk'
import type { AccountStatus } from '@/types/users'
import type { TruckDocument, TruckListing, TruckListingStatus } from '@/types/carrier'

interface Envelope<T> {
  success: boolean
  message: string
  data: T
}

export interface CarrierAdminDashboard {
  standalone: boolean
  carriers: { pending: number; approved: number; rejected: number; total: number }
  moderation: { truck_listings: number; review_reports: number }
  /** Only standalone; connected, IziDriver's admins answer support. */
  unanswered_support: number | null
  latest_carriers: { id: number; company_name: string; status: string; created_at: string | null }[]
}

/** IziCarrier's own admin panel API (/api/carrier-admin). */
export const carrierAdminApi = {
  async dashboard(): Promise<CarrierAdminDashboard> {
    const { data } = await http.carrier_admin.get<Envelope<CarrierAdminDashboard>>('/carrier-admin/dashboard')
    return data.data
  },
}

/** Section 2: carriers, packages and page access — the same screens as IziDriver's admin panel. */
export const carrierAdminDesk = carrierDesk(http.carrier_admin, '/carrier-admin')

/* ---------- paginated lists ---------- */

export interface Page<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}

interface PaginatedEnvelope<T> extends Envelope<T[]> {
  pagination: { current_page: number; last_page: number; per_page: number; total: number }
}

function page<T>(body: PaginatedEnvelope<T>): Page<T> {
  return { data: body.data, ...body.pagination }
}

/* ---------- section 11: admins and roles ---------- */

export interface PanelAdmin {
  id: number
  name: string
  email: string
  is_active: boolean
  is_super_admin: boolean
  roles: string[]
  permissions: string[]
  last_login_at: string | null
  created_at: string | null
}

export interface PanelAdminPayload {
  name?: string
  email?: string
  password?: string
  is_active?: boolean
  roles?: string[]
}

export interface PanelRole {
  id: number
  name: string
  permissions: string[]
  admins_count: number | null
}

export const carrierAdminAccessApi = {
  async admins(params: { search?: string; page?: number; per_page?: number }): Promise<Page<PanelAdmin>> {
    const { data } = await http.carrier_admin.get<PaginatedEnvelope<PanelAdmin>>('/carrier-admin/admins', { params })
    return page(data)
  },
  async createAdmin(payload: PanelAdminPayload): Promise<PanelAdmin> {
    const { data } = await http.carrier_admin.post<Envelope<PanelAdmin>>('/carrier-admin/admins', payload)
    return data.data
  },
  async updateAdmin(id: number, payload: PanelAdminPayload): Promise<PanelAdmin> {
    const { data } = await http.carrier_admin.patch<Envelope<PanelAdmin>>(`/carrier-admin/admins/${id}`, payload)
    return data.data
  },
  deleteAdmin: (id: number) => http.carrier_admin.delete(`/carrier-admin/admins/${id}`),

  async permissions(): Promise<string[]> {
    const { data } = await http.carrier_admin.get<Envelope<string[]>>('/carrier-admin/permissions')
    return data.data
  },
  async roles(): Promise<PanelRole[]> {
    const { data } = await http.carrier_admin.get<Envelope<PanelRole[]>>('/carrier-admin/roles')
    return data.data
  },
  async createRole(payload: { name: string; permissions: string[] }): Promise<PanelRole> {
    const { data } = await http.carrier_admin.post<Envelope<PanelRole>>('/carrier-admin/roles', payload)
    return data.data
  },
  async updateRole(id: number, payload: { name?: string; permissions?: string[] }): Promise<PanelRole> {
    const { data } = await http.carrier_admin.patch<Envelope<PanelRole>>(`/carrier-admin/roles/${id}`, payload)
    return data.data
  },
  deleteRole: (id: number) => http.carrier_admin.delete(`/carrier-admin/roles/${id}`),
}

/* ---------- section 4: moderation ---------- */

export type ReviewReportStatus = 'pending' | 'upheld' | 'dismissed'

export interface ReviewReport {
  id: number
  review_id: number
  reason: string | null
  reason_label: string | null
  details: string | null
  status: ReviewReportStatus
  status_label: string | null
  reporter: { type: string; id: number }
  resolved_at: string | null
  resolution_note: string | null
  review?: {
    id: number
    rating: number
    comment: string | null
    is_anonymous: boolean
    reply: string | null
    reviewer?: { type: string; id: number; name: string | null }
    reviewee?: { type: string; id: number; name: string | null }
    created_at?: string | null
  } | null
  created_at: string | null
}

export const carrierAdminModerationApi = {
  async listings(params: { status?: TruckListingStatus; page?: number; per_page?: number }): Promise<Page<TruckListing>> {
    const { data } = await http.carrier_admin.get<PaginatedEnvelope<TruckListing>>('/carrier-admin/truck-listings', { params })
    return page(data)
  },
  async listing(id: number): Promise<TruckListing> {
    const { data } = await http.carrier_admin.get<Envelope<TruckListing>>(`/carrier-admin/truck-listings/${id}`)
    return data.data
  },
  async approveListing(id: number): Promise<TruckListing> {
    const { data } = await http.carrier_admin.post<Envelope<TruckListing>>(`/carrier-admin/truck-listings/${id}/approve`)
    return data.data
  },
  async rejectListing(id: number, reason: string): Promise<TruckListing> {
    const { data } = await http.carrier_admin.post<Envelope<TruckListing>>(`/carrier-admin/truck-listings/${id}/reject`, { reason })
    return data.data
  },
  /** The copy buyers may see, with private details covered by hand. */
  async uploadRedacted(documentId: number, file: File): Promise<TruckDocument> {
    const body = new FormData()
    body.append('file', file)
    const { data } = await http.carrier_admin.post<Envelope<TruckDocument>>(`/carrier-admin/truck-listings/documents/${documentId}/redacted-file`, body)
    return data.data
  },

  async reports(params: { status?: ReviewReportStatus; page?: number; per_page?: number }): Promise<Page<ReviewReport>> {
    const { data } = await http.carrier_admin.get<PaginatedEnvelope<ReviewReport>>('/carrier-admin/review-reports', { params })
    return page(data)
  },
  async resolveReport(id: number, status: Exclude<ReviewReportStatus, 'pending'>, note: string | null): Promise<ReviewReport> {
    const { data } = await http.carrier_admin.post<Envelope<ReviewReport>>(`/carrier-admin/review-reports/${id}/resolve`, {
      status,
      resolution_note: note,
    })
    return data.data
  },
}

/* ---------- section 6: messages to carriers ---------- */

export interface AnnouncementPayload {
  title: string
  message: string
  audience: 'all' | 'status' | 'carriers'
  status?: AccountStatus | null
  carrier_ids?: number[] | null
}

export const carrierAdminAnnouncementsApi = {
  /** Queued; answers how many carriers will get it. */
  async send(payload: AnnouncementPayload): Promise<{ recipients: number }> {
    const { data } = await http.carrier_admin.post<Envelope<{ recipients: number }>>('/carrier-admin/announcements', payload)
    return data.data
  },
}

/* ---------- section 7: carrier wallets ---------- */

export interface WalletTransaction {
  id: number
  type: 'credit' | 'debit'
  amount: string
  source: string | null
  status: string | null
  reason: string | null
  created_by: number | null
  created_by_type: string | null
  created_at: string | null
}

export interface CarrierWallet {
  balance: string | number
  /** The newest 50. */
  transactions: WalletTransaction[]
}

export const carrierAdminWalletsApi = {
  async show(carrierId: number): Promise<CarrierWallet> {
    const { data } = await http.carrier_admin.get<Envelope<CarrierWallet>>(`/carrier-admin/wallets/carrier/${carrierId}`)
    return data.data
  },
  async topUp(carrierId: number, amount: number, reason: string | null): Promise<void> {
    await http.carrier_admin.post(`/carrier-admin/wallets/carrier/${carrierId}/top-up`, { amount, reason })
  },
  async debit(carrierId: number, amount: number, reason: string): Promise<void> {
    await http.carrier_admin.post(`/carrier-admin/wallets/carrier/${carrierId}/debit`, { amount, reason })
  },
}

/* ---------- section 8: references ---------- */

export type ReferenceLocale = 'uz' | 'ru' | 'en'

export interface TransportTypeRow {
  id: number
  name: string
  name_ru: string | null
  slug: string
  is_active: boolean
  sort_order: number | null
  tonnage: string | number | null
  volume: string | number | null
  length: string | number | null
  width: string | number | null
  height: string | number | null
  image_url: string | null
  translations: Partial<Record<ReferenceLocale, string | null>> | null
}
export type TransportTypePayload = Partial<Omit<TransportTypeRow, 'id'>>

export interface WorkFormatRow {
  id: number
  name_key: string
  sort_order: number | null
  is_active: boolean
  meta: Record<string, unknown> | null
}
export type WorkFormatPayload = Partial<Omit<WorkFormatRow, 'id'>>

/** Shown in both modes; changing them answers 403 managed_by_izidriver unless IziCarrier runs standalone. */
export const carrierAdminReferencesApi = {
  async transportTypes(): Promise<TransportTypeRow[]> {
    const { data } = await http.carrier_admin.get<Envelope<TransportTypeRow[]>>('/carrier-admin/references/transport-types')
    return data.data
  },
  async createTransportType(payload: TransportTypePayload): Promise<TransportTypeRow> {
    const { data } = await http.carrier_admin.post<Envelope<TransportTypeRow>>('/carrier-admin/references/transport-types', payload)
    return data.data
  },
  async updateTransportType(id: number, payload: TransportTypePayload): Promise<TransportTypeRow> {
    const { data } = await http.carrier_admin.patch<Envelope<TransportTypeRow>>(`/carrier-admin/references/transport-types/${id}`, payload)
    return data.data
  },
  async deleteTransportType(id: number): Promise<void> {
    await http.carrier_admin.delete(`/carrier-admin/references/transport-types/${id}`)
  },
  async workFormats(): Promise<WorkFormatRow[]> {
    const { data } = await http.carrier_admin.get<Envelope<WorkFormatRow[]>>('/carrier-admin/references/work-formats')
    return data.data
  },
  async createWorkFormat(payload: WorkFormatPayload): Promise<WorkFormatRow> {
    const { data } = await http.carrier_admin.post<Envelope<WorkFormatRow>>('/carrier-admin/references/work-formats', payload)
    return data.data
  },
  async updateWorkFormat(id: number, payload: WorkFormatPayload): Promise<WorkFormatRow> {
    const { data } = await http.carrier_admin.patch<Envelope<WorkFormatRow>>(`/carrier-admin/references/work-formats/${id}`, payload)
    return data.data
  },
  async deleteWorkFormat(id: number): Promise<void> {
    await http.carrier_admin.delete(`/carrier-admin/references/work-formats/${id}`)
  },
}

/* ---------- section 9: data sources (standalone only) ---------- */

export type DataSourceKey = 'border_queues' | 'transpark' | 'fuel_stations' | 'egs_loads'

export interface DataSourceRun {
  id: number
  status: 'running' | 'succeeded' | 'failed'
  admin: { id: number; name: string | null } | null
  message: string | null
  stats: Record<string, unknown> | null
  started_at: string | null
  finished_at: string | null
}

export interface DataSourceState {
  key: DataSourceKey
  /** Its scraper / site is configured here. */
  available: boolean
  /** The newest row of its data, whoever brought it. */
  last_data_at: string | null
  running: boolean
  last_run: DataSourceRun | null
  last_success_at: string | null
}

export const carrierAdminDataSourcesApi = {
  async list(): Promise<DataSourceState[]> {
    const { data } = await http.carrier_admin.get<Envelope<DataSourceState[]>>('/carrier-admin/data-sources')
    return data.data
  },
  async runs(key: DataSourceKey, pageNo = 1): Promise<Page<DataSourceRun>> {
    const { data } = await http.carrier_admin.get<PaginatedEnvelope<DataSourceRun>>(`/carrier-admin/data-sources/${key}/runs`, { params: { page: pageNo } })
    return page(data)
  },
  async refresh(key: DataSourceKey): Promise<DataSourceRun> {
    const { data } = await http.carrier_admin.post<Envelope<DataSourceRun>>(`/carrier-admin/data-sources/${key}/refresh`)
    return data.data
  },
}

/* ---------- section 10: settings ---------- */

export interface LandingContacts {
  phone?: string | null
  email?: string | null
  telegram?: string | null
  address?: Partial<Record<ReferenceLocale, string | null>> | null
}

export interface StoreLinks {
  app_store?: string | null
  google_play?: string | null
}

export interface CarrierPolicySettings {
  /** Empty until the panel publishes its own text (the shared policy applies then). */
  version?: string | null
  published_at?: string | null
  text?: Partial<Record<ReferenceLocale, string | null>> | null
  current_version: string
  url: string
}

export interface CarrierAdminSettings {
  contacts: LandingContacts
  store_links: StoreLinks
  privacy_policy: CarrierPolicySettings
}

/** An unset setting comes back as [] (an empty PHP array). */
const asObject = <T>(value: T | unknown[]): T => (Array.isArray(value) ? ({} as T) : value)

function settings(body: CarrierAdminSettings): CarrierAdminSettings {
  return { contacts: asObject(body.contacts), store_links: asObject(body.store_links), privacy_policy: body.privacy_policy }
}

export const carrierAdminSettingsApi = {
  async show(): Promise<CarrierAdminSettings> {
    const { data } = await http.carrier_admin.get<Envelope<CarrierAdminSettings>>('/carrier-admin/settings')
    return settings(data.data)
  },
  async updateContacts(payload: LandingContacts): Promise<CarrierAdminSettings> {
    const { data } = await http.carrier_admin.put<Envelope<CarrierAdminSettings>>('/carrier-admin/settings/contacts', payload)
    return settings(data.data)
  },
  async updateStoreLinks(payload: StoreLinks): Promise<CarrierAdminSettings> {
    const { data } = await http.carrier_admin.put<Envelope<CarrierAdminSettings>>('/carrier-admin/settings/store-links', payload)
    return settings(data.data)
  },
  /** `newVersion` asks every carrier to accept the policy again; without it the text is a correction. */
  async updatePrivacyPolicy(text: Partial<Record<ReferenceLocale, string | null>>, newVersion: boolean): Promise<CarrierAdminSettings> {
    const { data } = await http.carrier_admin.put<Envelope<CarrierAdminSettings>>('/carrier-admin/settings/privacy-policy', { text, new_version: newVersion })
    return settings(data.data)
  },
}

/* ---------- section 12: audit log ---------- */

export interface AuditEntry {
  id: number
  admin: { id: number | null; name: string | null }
  action: string
  subject: { type: string; id: number } | null
  changes: Record<string, unknown> | null
  ip: string | null
  created_at: string | null
}

export interface AuditFilters {
  admin_id?: number
  action?: string
  subject_type?: string
  subject_id?: number
  from?: string
  to?: string
  page?: number
  per_page?: number
}

export const carrierAdminAuditApi = {
  async list(params: AuditFilters): Promise<Page<AuditEntry>> {
    const { data } = await http.carrier_admin.get<PaginatedEnvelope<AuditEntry>>('/carrier-admin/audit-logs', { params })
    return page(data)
  },
}
