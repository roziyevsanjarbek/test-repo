export type VacancyStatus = 'draft' | 'published' | 'closed'
export const VACANCY_STATUSES: VacancyStatus[] = ['published', 'draft', 'closed']

/** Driving licence categories a vacancy can require (backend LicenseCategory). */
export const LICENSE_CATEGORIES = ['B', 'BE', 'C', 'C1', 'CE', 'C1E', 'D', 'DE'] as const
export type LicenseCategory = (typeof LICENSE_CATEGORIES)[number]

/** Documents a vacancy can ask of an applicant (backend ApplicationDocumentType). */
export const APPLICATION_DOCUMENT_TYPES = [
  'passport',
  'driving_license',
  'medical_certificate',
  'criminal_record',
  'international_license',
  'adr_certificate',
] as const
export type ApplicationDocumentType = (typeof APPLICATION_DOCUMENT_TYPES)[number]

/** Provinces (`lookup/states`) of this country are offered as hiring areas. */
export const HIRING_COUNTRY_ID = 236

export interface StateOption {
  id: number
  name: string
}

/** Hiring funnel of one vacancy (carrier lists only). */
export interface VacancyFunnel {
  views: number
  applications: number
  interviewed: number
  hired: number
  new: number
  late: number
  documents_to_review: number
}

export interface Vacancy {
  id: number
  title: string
  description: string
  employment_type: string | null
  salary_from: number | null
  salary_to: number | null
  salary_currency: string | null
  requirements: string[] | null
  responsibilities: string[] | null
  license_categories: LicenseCategory[]
  min_experience_years: number
  required_documents: ApplicationDocumentType[]
  has_trial: boolean
  states?: StateOption[]
  status: VacancyStatus
  published_at: string | null
  expires_at: string | null
  view_count: number
  application_count: number
  funnel?: VacancyFunnel
  created_at: string
}

export interface VacancyPayload {
  title: string
  description: string
  employment_type?: string | null
  salary_from?: number | null
  salary_to?: number | null
  salary_currency?: string | null
  requirements?: string[]
  responsibilities?: string[]
  license_categories?: LicenseCategory[]
  min_experience_years?: number
  required_documents?: ApplicationDocumentType[]
  has_trial?: boolean
  state_ids?: number[]
  status?: VacancyStatus
  expires_at?: string | null
}

/** Hiring pipeline of a vacancy application (backend VacancyApplicationStatus). */
export type ApplicationStatus =
  | 'pending'
  | 'screening'
  | 'interview'
  | 'documents'
  | 'trial'
  | 'offer'
  | 'hired'
  | 'rejected'
  | 'withdrawn'
  | 'reserve'
/** The pipeline stages in order. */
export const PIPELINE_STATUSES: ApplicationStatus[] = ['pending', 'screening', 'interview', 'documents', 'trial', 'offer', 'hired']
/** Off the pipeline: put aside, or ended. */
export const CLOSED_STATUSES: ApplicationStatus[] = ['reserve', 'rejected', 'withdrawn']
export const APPLICATION_STATUSES: ApplicationStatus[] = [...PIPELINE_STATUSES, ...CLOSED_STATUSES]
export const FINAL_STATUSES: ApplicationStatus[] = ['hired', 'rejected', 'withdrawn']
/** Plain moves (PATCH …/move); interview, offer and rejection carry their own data. */
export const MOVE_STATUSES: ApplicationStatus[] = ['screening', 'documents', 'trial', 'reserve']

export type InterviewFormat = 'phone' | 'office' | 'online'
export type ApplicationDocumentStatus = 'requested' | 'uploaded' | 'approved' | 'returned'

export interface ApplicationInterview {
  at: string
  format: InterviewFormat | null
  address: string | null
  note: string | null
}

export interface ApplicationOffer {
  salary: number | null
  currency: string | null
  pay_period: PayPeriod | null
  start_date: string | null
  expires_at: string | null
  is_expired: boolean
  note: string | null
  responded_at: string | null
}

/** How well the applicant fits the vacancy; `score` is null when the driver has no licence categories. */
export interface ApplicationMatch {
  score: number | null
  license_match: boolean | null
  missing_licenses: string[]
  experience_years: number
  rating: number | null
}

export interface ApplicationDocument {
  id: number
  type: ApplicationDocumentType
  status: ApplicationDocumentStatus
  comment: string | null
  uploaded_at: string | null
  reviewed_at: string | null
  file?: { id: number; name: string; url: string; mime_type: string | null; extension: string | null } | null
}

export interface ApplicationEvent {
  id: number
  from_status: ApplicationStatus | null
  to_status: ApplicationStatus
  note: string | null
  actor: { type: string; id: number; name: string | null } | null
  created_at: string
}

export interface ApplicationWarning {
  code: 'employed_elsewhere'
  carrier_id: number
  carrier_name: string | null
  started_at: string | null
}

export interface ApplicationBoard {
  statuses: { status: ApplicationStatus; count: number; late: number; sla_hours: number | null; is_final: boolean }[]
  active: number
  late: number
}

export interface InterviewPayload {
  at: string
  format: InterviewFormat
  address?: string | null
  note?: string | null
}

export interface ApplicationOfferPayload {
  salary: number
  currency: string
  pay_period: PayPeriod
  start_date?: string | null
  expires_at?: string | null
  note?: string | null
}

export interface Attachment {
  id?: number
  url: string
}

export interface Resume {
  birth_date: string | null
  experience_years: number | null
  desired_salary_from: number | null
  salary_currency: string | null
  description: string | null
  address: string | null
  license_categories?: LicenseCategory[]
  transport_types?: { id: number; name: string }[]
  work_formats?: { id: number; name_key: string }[]
}

export interface CandidateDriver {
  id: number
  fio: string | null
  phone_number: string
  number: string | null
  rating: number | null
  rating_count: number
  avatar?: Attachment | null
  is_online?: boolean
  created_at: string
  resume?: Resume | null
}

export interface VacancyApplication {
  id: number
  vacancy_id: number
  driver_id: number
  status: ApplicationStatus
  status_changed_at: string | null
  /** When the application counts as late in its stage; null when no one has to act. */
  stage_deadline_at: string | null
  is_late: boolean
  message: string | null
  rejection_reason: string | null
  interview: ApplicationInterview | null
  offer: ApplicationOffer | null
  applied_at: string | null
  created_at: string
  match?: ApplicationMatch
  documents_summary?: { total: number; approved: number; to_review: number }
  documents?: ApplicationDocument[]
  events?: ApplicationEvent[]
  warnings?: ApplicationWarning[]
  vacancy?: { id: number; title: string } | null
  driver?: CandidateDriver | null
  avatar?: Attachment | null
}

export type EmployeeStatus = 'active' | 'paused' | 'ended' | 'terminated'
export type TerminationType = 'resigned' | 'fired' | 'contract_expired' | 'mutual_agreement' | 'other'
export type PayPeriod = 'monthly' | 'weekly' | 'daily' | 'hourly'

export interface Employment {
  id: number
  carrier_id: number
  driver_id: number
  vacancy_id: number | null
  employee_number: string | null
  status: EmployeeStatus | null
  source: string | null
  position: string | null
  employment_type: string | null
  salary: string | number | null
  salary_currency: string | null
  pay_period: PayPeriod | null
  started_at: string | null
  ended_at: string | null
  termination_type: TerminationType | null
  termination_reason: string | null
  carrier?: { id: number; company_name: string; logo?: Attachment | null } | null
  created_at: string
}

export interface EmploymentReview {
  employee_id: number
  rating: number
  comment: string | null
  created_at: string
}

export interface DriverHistory {
  driver: CandidateDriver
  employment_history: Employment[]
  employment_reviews: EmploymentReview[]
  total_employments: number
}

export interface HirePayload {
  vacancy_application_id: number
  position: string
  employment_type: string
  salary?: number | null
  salary_currency?: string | null
  pay_period?: PayPeriod | null
  started_at?: string | null
  notes?: string | null
}

export interface Page<T> {
  items: T[]
  pagination: { current_page: number; last_page: number; per_page: number; total: number }
}

/* ---------- employees ---------- */
export const EMPLOYEE_STATUSES: EmployeeStatus[] = ['active', 'paused', 'ended', 'terminated']
export const TERMINATION_TYPES: TerminationType[] = ['resigned', 'fired', 'contract_expired', 'mutual_agreement', 'other']
export const PAY_PERIODS: PayPeriod[] = ['monthly', 'weekly', 'daily', 'hourly']
export const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'shift', 'temporary']

export interface Employee extends Employment {
  vacancy_application_id: number | null
  notes: string | null
  driver?: CandidateDriver | null
  vacancy?: { id: number; title: string } | null
  updated_at: string
}

export interface EmployeePayload {
  employee_number?: string | null
  position?: string
  employment_type?: string
  status?: EmployeeStatus
  salary?: number | null
  salary_currency?: string | null
  pay_period?: PayPeriod | null
  started_at?: string | null
  ended_at?: string | null
  termination_type?: TerminationType | null
  termination_reason?: string | null
  notes?: string | null
}

export interface NewDriverPayload extends EmployeePayload {
  phone_number: string
  fio: string
  position: string
  employment_type: string
}

export interface ReviewPayload {
  rating: number
  comment?: string | null
}

/* ---------- vehicles ---------- */
export type VehicleStatus = 'active' | 'repair' | 'inactive' | 'sold'
export const VEHICLE_STATUSES: VehicleStatus[] = ['active', 'repair', 'inactive', 'sold']
export type RentalStatus = 'active' | 'completed' | 'cancelled'

export interface RentalDriver {
  id: number
  fio: string | null
  phone_number: string
  avatar: Attachment | null
}

export interface TransportType {
  id: number
  name: string
  name_ru: string | null
  slug: string
  image_url: string | null
  translations?: unknown
}

export interface Vehicle {
  id: number
  carrier_id: number
  transport_type_id: number
  transport_type?: TransportType | null
  plate_number: string
  vin: string | null
  brand: string | null
  model: string | null
  year: number | null
  mileage: string | number | null
  status: VehicleStatus
  is_available: boolean
  notes: string | null
  active_rental: {
    id: number
    driver_id: number
    started_at: string | null
    status: RentalStatus
    notes: string | null
    driver: RentalDriver | null
  } | null
  /** Service log summary (list and detail only). */
  service?: VehicleServiceState
  created_at: string
}

export interface VehiclePayload {
  transport_type_id: number | null
  plate_number: string
  vin?: string | null
  brand?: string | null
  model?: string | null
  year?: number | null
  mileage?: number | null
  status: VehicleStatus
  is_available?: boolean
  notes?: string | null
}

export interface VehicleRental {
  id: number
  vehicle_id: number
  driver_id: number
  status: RentalStatus
  started_at: string | null
  ended_at: string | null
  notes: string | null
  vehicle: { id: number; plate_number: string; brand: string | null; model: string | null } | null
  driver: RentalDriver | null
  created_at: string
}

export interface ActiveEmployee {
  employee_id: number
  driver_id: number
  name: string | null
  avatar: Attachment | null
}

/** What the assign dialog starts from: a vehicle (pick the driver) or a driver (pick the vehicle). */
export type AssignTarget = { vehicle: Vehicle } | { driver: { id: number; fio: string | null } }

/* ---------- one-trip jobs ---------- */
export type TripJobStatus = 'draft' | 'published' | 'closed' | 'cancelled'
export const TRIP_JOB_STATUSES: TripJobStatus[] = ['published', 'draft', 'closed', 'cancelled']
export type TripApplicationStatus = 'pending' | 'accepted' | 'rejected' | 'withdrawn'

export interface TripLocation {
  id: number
  address: string | null
  latitude: number | null
  longitude: number | null
  country_id: number | null
  state_id: number | null
  city_id: number | null
  country?: { id: number; name: string } | null
  state?: { id: number; name: string } | null
  city?: { id: number; name: string } | null
}

export interface TripJob {
  id: number
  route: {
    cargo_name: string | null
    from?: TripLocation | null
    to?: TripLocation | null
    weight: number | null
    transport_type?: { id: number; name: string } | null
    loading_at: string | null
    unloading_at: string | null
  } | null
  pay_amount: number
  pay_currency: { id: number; code: string; symbol: string | null } | null
  advance_amount: number | null
  payment_terms: string | null
  requirements: string | null
  status: TripJobStatus
  published_at: string | null
  expires_at: string | null
  cancelled_at: string | null
  cancel_reason: string | null
  applications_count?: number
  pending_applications_count?: number
  vehicle: { id: number; plate_number: string; brand: string | null; model: string | null } | null
  created_at: string
}

export interface TripLocationPayload {
  country_id: number
  state_id?: number | null
  city_id: number
  address?: string | null
  latitude: number
  longitude: number
}

export interface TripJobPayload {
  cargo_name?: string
  from?: TripLocationPayload
  to?: TripLocationPayload
  weight?: number | null
  transport_type_id?: number | null
  loading_at?: string
  unloading_at?: string | null
  vehicle_id?: number | null
  pay_amount: number
  pay_currency_id: number
  advance_amount?: number | null
  payment_terms?: string | null
  requirements?: string | null
  expires_at?: string | null
  status?: 'draft' | 'published'
}

export interface TripApplication {
  id: number
  cargo_trip_job_id: number
  driver: {
    id: number
    name: string | null
    phone_number: string
    avatar: Attachment | null
    rating: number | null
    rating_count: number
    experience_years: number | null
  } | null
  message: string | null
  /** The driver's work history in one line (list endpoint only). */
  history_summary?: HistorySummaryLine | null
  /** How the applicant fits this trip (list endpoint only); null fields are unknown. */
  fit?: TripApplicantFit | null
  status: TripApplicationStatus
  rejection_reason: string | null
  responded_at: string | null
  created_at: string
}

export interface Currency {
  id: number
  code: string
  symbol: string | null
  name: string | null
}

export interface City {
  id: number
  name: string
  state_id: number | null
  country_id: number
  latitude: string | number | null
  longitude: string | number | null
}

/** Truck type, dates and distance of one applicant against one trip. */
export interface TripApplicantFit {
  /** Their resume lists this transport type; null when the trip or the resume doesn't say. */
  transport: boolean | null
  /** Another active trip on overlapping dates. */
  busy: { own: boolean; loading_at: string | null; unloading_at: string | null } | null
  /** From their last position (≤ 3 days old) to the loading point. */
  distance_km: number | null
  position_at: string | null
}

export interface HistorySummaryLine {
  workplaces: number
  months: number
  fired: number
  employer_rating: number | null
  employer_reviews: number
  employed_now: boolean
}

/* ---------- EGS loads, trips ---------- */
/** A load from the EGS chain (Zanjeer CRM): read-only, taken by calling its operator. */
export interface EgsLoad {
  id: number
  title: string | null
  from_address: string | null
  to_address: string | null
  from_lat: number | null
  from_lng: number | null
  transport_type_name: string | null
  count_of_cars: number | null
  loading_at: string | null
  /** Every stop, loading ones first. */
  addresses: { address: string; is_from: boolean }[]
  operator: { name: string | null; phone: string | null; email: string | null }
}





export type AssignmentStatus = 'assigned' | 'accepted' | 'started' | 'completed' | 'cancelled'

export interface CargoAssignment {
  id: number
  cargo_trip_job_id: number
  status: AssignmentStatus
  assigned_at: string | null
  accepted_at: string | null
  started_at: string | null
  completed_at: string | null
  cancelled_at: string | null
  cancel_reason: string | null
  driver: { id: number; name: string | null; phone_number?: string } | null
  vehicle: { id: number; plate_number: string; brand: string | null; model: string | null } | null
  price: { amount: number; advance_amount: number | null; currency: string | null } | null
  trip_job?: TripJob | null
}

export interface TrackingStep {
  id: number
  status: string
  label: string
  occurred_at: string | null
  latitude: number | null
  longitude: number | null
  notes: string | null
}

export interface Tracking {
  assignment_id: number
  route: { from: TripLocation | null; to: TripLocation | null }
  status_history: TrackingStep[]
  driver_location: { latitude: number; longitude: number; recorded_at: string | null } | null
}

/* ---------- transport offers ("my truck is free on this route") ---------- */
export type TransportOfferStatus = 'active' | 'matched' | 'expired'
export type TransportRequestStatus = 'pending' | 'accepted' | 'completed' | 'rejected' | 'withdrawn' | 'expired'
export const TRANSPORT_REQUEST_STATUSES: TransportRequestStatus[] = ['pending', 'accepted', 'completed', 'rejected', 'withdrawn']
export type PaymentType = 'cash' | 'card' | 'transfer'

interface OfferPlace {
  country_id: number
  state_id: number | null
  city?: { id: number; name: string; latitude: number; longitude: number }
}

export interface TransportOffer {
  id: number
  from: OfferPlace
  to: OfferPlace
  capacity_weight: string | number | null
  capacity_volume: string | number | null
  transport_type?: { id: number; name: string }
  available_date: string | null
  has_partial_cargo: boolean
  additional_info: string | null
  price: string | number | null
  currency?: { id: number; code: string } | null
  advance_amount: string | number | null
  payment_type: PaymentType | null
  status: TransportOfferStatus
  requests_count?: number
  pending_requests_count?: number
  created_at: string
}

export interface TransportOfferPayload {
  from_country_id: number
  from_state_id?: number | null
  from_city_id: number
  to_country_id: number
  to_state_id?: number | null
  to_city_id: number
  capacity_weight?: number | null
  capacity_volume?: number | null
  transport_type_id: number
  available_date: string
  has_partial_cargo?: boolean
  additional_info?: string | null
  price?: number | null
  currency_id?: number | null
  advance_amount?: number | null
  payment_type?: PaymentType | null
}

export interface TransportRequest {
  id: number
  status: TransportRequestStatus
  cargo_weight: string | number | null
  cargo_volume: string | number | null
  message: string | null
  rejection_reason: string | null
  responded_at: string | null
  completed_at: string | null
  requester?: { type: string; id: number; name: string | null; rating: number | null; rating_count: number }
  transport_offer?: TransportOffer
  created_at: string
}


export interface ReviewItem {
  id: number
  rating: number
  categories?: Record<string, number> | null
  comment: string | null
  is_anonymous: boolean
  reply: string | null
  replied_at?: string | null
  reviewer?: { type: string; id: number; name: string | null }
  reviewee?: { type: string; id: number; name: string | null }
  /** The deal the review is about; `title` is the trip route when there is one. */
  context?: { type: string; id: number; title: string | null } | null
  /** Only on our own list: our complaint about it. */
  my_report?: { status: ReviewReportStatus } | null
  is_visible?: boolean
  created_at: string
}

export type ReviewDirection = 'received' | 'given'
export type ReviewReportStatus = 'pending' | 'upheld' | 'dismissed'
export const REVIEW_REPORT_REASONS = ['false_information', 'abusive', 'spam', 'wrong_person', 'other'] as const
export type ReviewReportReason = (typeof REVIEW_REPORT_REASONS)[number]

export interface ReviewSummary {
  average: number | null
  count: number
  distribution: Record<'1' | '2' | '3' | '4' | '5', number>
  categories: Record<string, number | null>
  unanswered: number
  given: number
}

/* ---------- truck market ---------- */
export type TruckListingStatus = 'qoralama' | 'faol' | 'sotilgan' | 'arxivlangan' | 'moderatsiyada'
export const TRUCK_LISTING_STATUSES: TruckListingStatus[] = ['faol', 'qoralama', 'moderatsiyada', 'sotilgan', 'arxivlangan']
export type TruckPriceType = 'qatiy' | 'kelishiladi'
export type TruckCondition = 'juda_yaxshi' | 'yaxshi' | 'ortacha' | 'tamir_kerak'
export const TRUCK_CONDITIONS: TruckCondition[] = ['juda_yaxshi', 'yaxshi', 'ortacha', 'tamir_kerak']
export type MileageStatus = 'original' | 'aniqlanmagan' | 'ozgartirilgan' | 'hujjat_bilan_tasdiqlangan'
export const MILEAGE_STATUSES: MileageStatus[] = ['original', 'hujjat_bilan_tasdiqlangan', 'aniqlanmagan', 'ozgartirilgan']
export type YesNoUnknown = 'ha' | 'yoq' | 'bilmayman'
export type TruckSellerType = 'carrier' | 'driver'
export type TruckSort = 'newest' | 'price_asc' | 'price_desc' | 'year_desc' | 'mileage_asc'
export const TRUCK_SORTS: TruckSort[] = ['newest', 'price_asc', 'price_desc', 'year_desc', 'mileage_asc']
export const TRUCK_MEDIA_CATEGORIES = [
  'old', 'orqa', 'chap', 'ong', 'kabina', 'salon', 'panel', 'motor', 'motor_raqami', 'vin', 'shina', 'rama', 'tirkama', 'nuqson',
  'video_sovuq_ishga_tushirish', 'video_motor_ishlayotgan', 'video_kabina_paneli', 'video_harakatlanayotgan',
] as const
export type TruckMediaCategory = (typeof TRUCK_MEDIA_CATEGORIES)[number]
export const TRUCK_DOCUMENT_TYPES = ['tex_pasport', 'vin_hujjat', 'servis_hujjatlari', 'texnik_korik', 'bojxona_hujjatlari', 'servis_fakturalari'] as const
export type TruckDocumentType = (typeof TRUCK_DOCUMENT_TYPES)[number]

export interface TruckMedia {
  id: number
  media_type: 'photo' | 'video'
  category: TruckMediaCategory
  sort_order: number
  url: string | null
  mime_type: string | null
}

export interface TruckDocument {
  id: number
  doc_type: TruckDocumentType
  is_redacted: boolean
  /** The admin-redacted copy buyers may see. */
  file_url: string | null
  /** Owner only: a short-lived signed link to the original. */
  original_file_url: string | null
  created_at: string
}

/** One technical block; fields vary per block, shown as a generic key/value list. */
export type TruckDetailBlock = Record<string, string | number | boolean | null>

export interface TruckDetails {
  engine: TruckDetailBlock | null
  transmission: TruckDetailBlock | null
  axle: TruckDetailBlock | null
  brakes: TruckDetailBlock | null
  electronics: TruckDetailBlock | null
  fuel_system: TruckDetailBlock | null
  cabin: TruckDetailBlock | null
  accident_history: TruckDetailBlock | null
  suspension_components: TruckDetailBlock[]
  tires: TruckDetailBlock[]
  maintenance_records: TruckDetailBlock[]
  defects: TruckDetailBlock[]
}

export interface TruckListing {
  id: number
  seller: { type: string; id: number; name?: string; rating?: number | null; rating_count?: number }
  transport_type_id: number
  transport_type?: { id: number; name: string; image_url: string | null } | null
  brand: string
  model: string
  year_manufactured: number
  year_commissioned: number | null
  vin: string | null
  vin_verified: boolean
  plate_number: string | null
  plate_hidden: boolean
  country_id: number
  state_id: number | null
  city_id: number
  country?: { id: number; name: string } | null
  state?: { id: number; name: string } | null
  city?: { id: number; name: string; latitude: number; longitude: number } | null
  price: string
  currency_id: number
  currency?: { id: number; code: string; symbol: string | null } | null
  price_type: TruckPriceType | null
  barter_allowed: boolean | null
  credit_allowed: boolean | null
  installment_allowed: boolean | null
  contact_phone: string | null
  mileage_km: number
  mileage_status: MileageStatus | null
  mileage_at_last_service: number | null
  service_history_exists: YesNoUnknown | null
  engine_condition_quick: TruckCondition | null
  transmission_condition_quick: TruckCondition | null
  tires_condition_quick: TruckCondition | null
  had_accident_quick: YesNoUnknown | null
  status: TruckListingStatus
  rejection_reason: string | null
  completeness_percent: number
  trust_score: number | null
  published_at: string | null
  created_at: string
  cover_url?: string | null
  media_count?: number
  media?: TruckMedia[]
  documents?: TruckDocument[]
  details?: TruckDetails
}

export interface TruckListingPayload {
  transport_type_id: number
  brand: string
  model: string
  year_manufactured: number
  year_commissioned?: number | null
  vin?: string | null
  plate_number?: string | null
  plate_hidden?: boolean
  country_id: number
  state_id?: number | null
  city_id: number
  price: number
  currency_id: number
  price_type?: TruckPriceType | null
  barter_allowed?: boolean
  credit_allowed?: boolean
  installment_allowed?: boolean
  contact_phone: string
  mileage_km: number
  mileage_status?: MileageStatus | null
  service_history_exists?: YesNoUnknown | null
  engine_condition_quick?: TruckCondition | null
  transmission_condition_quick?: TruckCondition | null
  tires_condition_quick?: TruckCondition | null
  had_accident_quick?: YesNoUnknown | null
}

export interface TruckMarketFilters {
  search?: string
  transport_type_id?: number
  country_id?: number
  city_id?: number
  currency_id?: number
  price_min?: number
  price_max?: number
  year_min?: number
  year_max?: number
  mileage_max?: number
  seller_type?: TruckSellerType
  sort?: Exclude<TruckSort, 'newest'>
  page?: number
  per_page?: number
}

/** GET carrier/dashboard — see POSTMAN_CHANGELOG 2026-10-12. */
export type DashboardPeriod = 7 | 30 | 90

export interface DashboardPlace {
  city: string | null
  country: string | null
}

export interface DashboardActiveTrip {
  id: number
  status: string
  /** Latest tracking step (carrier.steps.*). */
  step: string
  /** 0 pickup · 1 loaded · 2 on the road / border · 3 arrived · 4 delivered */
  stage: number
  step_at: string | null
  from: DashboardPlace | null
  to: DashboardPlace | null
  loading_at: string | null
  unloading_at: string | null
  driver: { id: number; name: string | null } | null
  plate_number: string | null
  price: { amount: number; currency: string | null } | null
}

export interface CarrierDashboard {
  period: { days: DashboardPeriod; from: string; to: string }
  trips: {
    active: number
    in_transit: number
    awaiting_confirmation: number
    needs_driver: number
    finished: number
    finished_prev: number
  }
  rating: { average: number | null; count: number; unanswered: number }
  trend: {
    weeks: { week: string; trips: number }[]
  }
  active_trips: DashboardActiveTrip[]
  fleet: {
    vehicles: { active: number; inactive: number; repair: number; sold: number; total: number; on_trip: number }
    drivers: { active: number; paused: number; ended: number; terminated: number; on_trip: number }
  }
  hiring: {
    vacancies_published: number
    new: number
    late: number
    received: number
    hired: number
    funnel: { status: string; count: number }[]
  }
  market: {
    transport_offers_active: number
    transport_requests_pending: number
    truck_listings_active: number
    trip_jobs_published: number
    trip_applications_pending: number
  }
  attention: {
    trips_to_confirm: number
    trips_without_driver: number
    new_applications: number
    late_applications: number
    trip_applications: number
    transport_requests: number
    reviews_unanswered: number
    service_overdue: number
    service_soon: number
    vehicles_in_repair: number
  }
}

/* ---------- border checkpoints ---------- */

export interface CheckpointRow {
  id: number
  /** Official name, "Kazakh side – neighbour side", in Cyrillic. */
  name: string
  /** The neighbour country on the far side. */
  country: { code: string; name: string | null; flag: string | null } | null
  latitude: number | null
  longitude: number | null
  in_queue: number
  passed: number
  canceled: number
  updated_at: string | null
}

export interface CheckpointOverviewRow extends CheckpointRow {
  /** Trucks in queue for the 7 days ending on the shown date, oldest first. */
  week: number[]
}

export interface CheckpointMyVehicle {
  vehicle_id: number
  plate_number: string
  checkpoint: { id: number; name: string | null }
  status: 'in_queue' | 'passed' | 'canceled'
  time_slot_start: string
  time_slot_end: string | null
}

export interface CheckpointOverview {
  date: string
  /** Days that have records, newest first. */
  dates: string[]
  updated_at: string | null
  summary: {
    checkpoints: number
    with_queue: number
    in_queue: number
    passed: number
    canceled: number
    busiest: { id: number; name: string; in_queue: number } | null
  }
  checkpoints: CheckpointOverviewRow[]
  my_vehicles: CheckpointMyVehicle[]
}

export interface CheckpointCounts {
  in_queue: number
  passed: number
  canceled: number
}

export interface CheckpointDetail {
  date: string
  checkpoint: CheckpointRow
  hours: (CheckpointCounts & { hour: number })[]
  days: (CheckpointCounts & { date: string })[]
}

/* ---------- fuel stations ---------- */

export type FuelGroup = 'diesel' | 'petrol' | 'lpg' | 'methane' | 'adblue' | 'electric'
export const FUEL_GROUPS: FuelGroup[] = ['diesel', 'petrol', 'lpg', 'methane', 'adblue', 'electric']

export interface FuelCountry {
  code: string
  name: string | null
  flag: string | null
}

export interface FuelStationRow {
  id: number
  name: string | null
  brand: string | null
  country: FuelCountry | null
  latitude: number
  longitude: number
  address: string | null
  /** Groups folded from the raw OSM values, in a fixed order. */
  fuels: FuelGroup[]
  fuel_types: string[]
  distance_km: number | null
  synced_at: string | null
}

export interface FuelStationDetail extends FuelStationRow {
  /** Up to 6 stations within 30 km, nearest first. */
  nearby: FuelStationRow[]
}

export interface FuelStationSummary {
  total: number
  named: number
  with_fuels: number
  synced_at: string | null
  fuels: { key: FuelGroup; count: number }[]
  countries: (FuelCountry & { total: number; fuels: Record<FuelGroup, number> })[]
  brands: { brand: string; count: number }[]
}

export interface FuelStationFilters {
  search?: string
  country?: string
  fuel?: FuelGroup
  brand?: string
  lat?: number
  lng?: number
  radius_km?: number
  page?: number
  per_page?: number
}

export type FuelMapPoint =
  | { type: 'cluster'; lat: number; lng: number; count: number }
  | { type: 'station'; id: number; lat: number; lng: number; name: string | null; brand: string | null }

/* ---------- truck parkings (IRU TRANSPark) ---------- */

export type ParkingService =
  | 'guard'
  | 'fences'
  | 'video'
  | 'lighting'
  | 'fuel'
  | 'electricity'
  | 'dangerous_goods'
  | 'cafe'
  | 'hotel'
  | 'sanitary'
  | 'wash'
  | 'repair'
  | 'medical'
export const PARKING_SERVICES: ParkingService[] = [
  'guard', 'fences', 'video', 'lighting', 'fuel', 'electricity', 'dangerous_goods',
  'cafe', 'hotel', 'sanitary', 'wash', 'repair', 'medical',
]

export interface ParkingRow {
  id: number
  name: string
  company: string | null
  country: FuelCountry | null
  latitude: number
  longitude: number
  address: string | null
  nearest_town: string | null
  zip: string | null
  road: string | null
  /** TRANSPark "locks" and "stars", 0-5; null = not rated. */
  security_level: number | null
  comfort_level: number | null
  assessment: 'self_assessed' | 'certified' | null
  services: ParkingService[]
  slots: number | null
  /** Free text typed by the owner. */
  tariff: { hour: string | null; day: string | null; currency: string | null }
  contacts: { phone: string | null; email: string | null; website: string | null }
  distance_km: number | null
  source: string
  synced_at: string | null
}

export interface ParkingDetail extends ParkingRow {
  /** Up to 6 parkings within 50 km, nearest first. */
  nearby: ParkingRow[]
}

export interface ParkingSummary {
  total: number
  with_details: number
  synced_at: string | null
  source: string
  countries: (FuelCountry & { total: number })[]
  services: { key: ParkingService; count: number }[]
  /** Level → parkings with exactly that level; only levels that occur. */
  security_levels: Record<string, number>
}

export interface ParkingFilters {
  search?: string
  country?: string
  services?: ParkingService[]
  min_security?: number
  min_comfort?: number
  lat?: number
  lng?: number
  radius_km?: number
  page?: number
  per_page?: number
}

export type ParkingMapPoint =
  | { type: 'cluster'; lat: number; lng: number; count: number }
  | { type: 'parking'; id: number; lat: number; lng: number; name: string; security_level: number | null; comfort_level: number | null }

/* ---------- vehicle service log ---------- */

export type ServiceType = 'oil_change' | 'tire_change' | 'repair' | 'inspection' | 'other'
export const SERVICE_TYPES: ServiceType[] = ['oil_change', 'tire_change', 'repair', 'inspection', 'other']
export const RECURRING_SERVICES = ['oil_change', 'tire_change', 'inspection'] as const
export type RecurringService = (typeof RECURRING_SERVICES)[number]

export type ServiceComponent =
  | 'engine' | 'gearbox' | 'clutch' | 'brakes' | 'suspension' | 'steering' | 'electrics'
  | 'cooling' | 'fuel_system' | 'exhaust' | 'cabin' | 'body' | 'trailer' | 'other'
export const SERVICE_COMPONENTS: ServiceComponent[] = [
  'engine', 'gearbox', 'clutch', 'brakes', 'suspension', 'steering', 'electrics',
  'cooling', 'fuel_system', 'exhaust', 'cabin', 'body', 'trailer', 'other',
]
export type ServiceAction = 'replaced' | 'repaired' | 'adjusted' | 'checked'
export const SERVICE_ACTIONS: ServiceAction[] = ['replaced', 'repaired', 'adjusted', 'checked']
export type OilFilter = 'oil' | 'air' | 'fuel' | 'cabin'
export const OIL_FILTERS: OilFilter[] = ['oil', 'air', 'fuel', 'cabin']
export type TireSide = 'left' | 'right' | 'spare'
export type TirePlace = 'outer' | 'inner'
export type ServiceDue = 'overdue' | 'soon' | 'ok'

export interface ServiceItem {
  id?: number
  component?: ServiceComponent | null
  action?: ServiceAction | null
  part_name?: string | null
  cost?: number | null
  quantity?: number | null
  axle?: number | null
  side?: TireSide | null
  place?: TirePlace | null
  tire_brand?: string | null
  tire_size?: string | null
  is_new?: boolean | null
}

export interface OilDetails {
  oil_brand?: string | null
  viscosity?: string | null
  liters?: number | null
  filters?: OilFilter[]
}

export interface ServiceRecord {
  id: number
  vehicle_id: number
  vehicle?: { id: number; plate_number: string; brand: string | null; model: string | null }
  type: ServiceType
  performed_at: string
  completed_at: string | null
  in_repair: boolean
  repair_days: number | null
  mileage_km: number | null
  service_place: string | null
  cost: number | null
  currency: { id: number; code: string } | null
  next_due_km: number | null
  next_due_date: string | null
  details: OilDetails | null
  notes: string | null
  items: ServiceItem[]
  files: { id: number; name: string; url: string; mime_type: string | null; size: number | null }[]
  created_at: string
}

export interface ServicePayload {
  type: ServiceType
  performed_at: string
  completed_at?: string | null
  mileage_km?: number | null
  service_place?: string | null
  cost?: number | null
  currency_id?: number | null
  next_due_km?: number | null
  next_due_date?: string | null
  details?: OilDetails | null
  notes?: string | null
  items?: ServiceItem[]
}

/** Latest oil change / tire change / inspection and what is left until the next. */
export interface ServiceEntry {
  id: number
  performed_at: string
  days_ago: number
  mileage_km: number | null
  km_since: number | null
  next_due_km: number | null
  next_due_date: string | null
  km_left: number | null
  days_left: number | null
  due: ServiceDue | null
}

export interface VehicleServiceState {
  oil_change: ServiceEntry | null
  tire_change: ServiceEntry | null
  inspection: ServiceEntry | null
  repair: {
    open: { id: number; performed_at: string; days: number; service_place: string | null } | null
    last: { id: number; performed_at: string; completed_at: string } | null
  }
  attention: 'overdue' | 'soon' | null
}

export interface VehicleServiceSummary extends VehicleServiceState {
  vehicle: { id: number; plate_number: string; mileage: number | null; status: VehicleStatus }
  counts: Record<ServiceType, number>
  costs: { currency: string; amount: number }[]
}

export interface ServiceAttention {
  due: (ServiceEntry & { vehicle: { id: number; plate_number: string; brand: string | null; model: string | null }; type: RecurringService })[]
  in_repair: { vehicle: { id: number; plate_number: string; brand: string | null; model: string | null }; id: number; performed_at: string; days: number; service_place: string | null }[]
}

/* ---------- profile ---------- */

export interface CarrierProfileStats {
  vehicles: number
  drivers: number
  trips_finished: number
  vacancies_published: number
  rating: number | null
  reviews: number
  member_since: string | null
}

export type CarrierProfile = import('./users').Carrier & {
  agreed_terms_at?: string | null
  stats?: CarrierProfileStats
}

export interface CarrierProfilePayload {
  company_name?: string
  state_incorporated?: string | null
  website?: string | null
  business_started_at?: string | null
  email?: string
  username?: string
  password?: string
  password_confirmation?: string
  current_password?: string
  remove_logo?: boolean
}

export interface CarrierLocationPayload {
  name: string
  address_line1: string
  city: string
  region: string
  phone?: string | null
  is_primary?: boolean
}

export interface CarrierContactPayload {
  first_name: string
  last_name: string
  title?: string | null
  phone?: string | null
  email?: string | null
  is_primary?: boolean
}

