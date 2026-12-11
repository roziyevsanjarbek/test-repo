import { http } from './http'
import type {
  CarrierContactPayload,
  CarrierDashboard,
  CarrierLocationPayload,
  CarrierProfile,
  CarrierProfilePayload,
  CheckpointDetail,
  CheckpointOverview,
  FuelMapPoint,
  FuelStationDetail,
  FuelStationFilters,
  FuelStationRow,
  FuelStationSummary,
  ParkingDetail,
  ParkingFilters,
  ParkingMapPoint,
  ParkingRow,
  ParkingSummary,
  ServiceAttention,
  ServicePayload,
  ServiceRecord,
  ServiceType,
  VehicleServiceSummary,
  DashboardPeriod,
  EgsLoad,
  ActiveEmployee,
  ReviewDirection,
  ReviewItem,
  ReviewReportReason,
  ReviewSummary,
  TransportOffer,
  TransportOfferPayload,
  TransportOfferStatus,
  TransportRequest,
  TransportRequestStatus,
  CargoAssignment,
  Tracking,
  City,
  Currency,
  TripApplication,
  TripApplicationStatus,
  TripJob,
  TripJobPayload,
  TripJobStatus,
  ApplicationBoard,
  ApplicationDocumentType,
  ApplicationEvent,
  ApplicationOfferPayload,
  ApplicationStatus,
  InterviewPayload,
  DriverHistory,
  Employee,
  EmployeePayload,
  EmployeeStatus,
  NewDriverPayload,
  RentalStatus,
  ReviewPayload,
  TransportType,
  TruckDocument,
  TruckDocumentType,
  TruckListing,
  TruckListingPayload,
  TruckListingStatus,
  TruckMarketFilters,
  TruckMedia,
  TruckMediaCategory,
  Vehicle,
  VehiclePayload,
  VehicleRental,
  VehicleStatus,
  HirePayload,
  Page,
  StateOption,
  Vacancy,
  VacancyApplication,
  VacancyPayload,
  VacancyStatus,
} from '@/types/carrier'

interface Envelope<T> {
  success: boolean
  message: string
  data: T
}
type Paginated<T> = Envelope<T[]> & { pagination: Page<T>['pagination'] }

const page = <T>(d: Paginated<T>): Page<T> => ({ items: d.data, pagination: d.pagination })

export const vacanciesApi = {
  async list(params: { status?: VacancyStatus; search?: string; sort_by?: string; page?: number }): Promise<Page<Vacancy>> {
    const { data } = await http.carrier.get<Paginated<Vacancy>>('/carrier/vacancies', { params })
    return page(data)
  },
  async show(id: number): Promise<Vacancy> {
    const { data } = await http.carrier.get<Envelope<Vacancy>>(`/carrier/vacancies/${id}`)
    return data.data
  },
  async create(payload: VacancyPayload): Promise<Vacancy> {
    const { data } = await http.carrier.post<Envelope<Vacancy>>('/carrier/vacancies', payload)
    return data.data
  },
  async update(id: number, payload: Partial<VacancyPayload>): Promise<Vacancy> {
    const { data } = await http.carrier.patch<Envelope<Vacancy>>(`/carrier/vacancies/${id}`, payload)
    return data.data
  },
  async publish(id: number): Promise<Vacancy> {
    const { data } = await http.carrier.post<Envelope<Vacancy>>(`/carrier/vacancies/${id}/publish`)
    return data.data
  },
  async archive(id: number): Promise<Vacancy> {
    const { data } = await http.carrier.post<Envelope<Vacancy>>(`/carrier/vacancies/${id}/archive`)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/carrier/vacancies/${id}`),
}

export const applicationsApi = {
  async list(params: {
    vacancy_id?: number
    status?: ApplicationStatus
    group?: 'active' | 'closed'
    late?: 1
    search?: string
    page?: number
    per_page?: number
  }): Promise<Page<VacancyApplication>> {
    const { data } = await http.carrier.get<Paginated<VacancyApplication>>('/carrier/applications', { params })
    return page(data)
  },
  /** Only the total — for the status tab counters. */
  async count(params: { vacancy_id?: number; status?: ApplicationStatus; search?: string }): Promise<number> {
    const { data } = await http.carrier.get<Paginated<VacancyApplication>>('/carrier/applications', {
      params: { ...params, per_page: 1 },
    })
    return data.pagination.total
  },
  async show(id: number): Promise<VacancyApplication> {
    const { data } = await http.carrier.get<Envelope<VacancyApplication>>(`/carrier/applications/${id}`)
    return data.data
  },
  /** Counts per status (and how many are late) for the kanban header. */
  async board(vacancyId?: number): Promise<ApplicationBoard> {
    const { data } = await http.carrier.get<Envelope<ApplicationBoard>>('/carrier/applications/board', {
      params: { vacancy_id: vacancyId },
    })
    return data.data
  },
  async events(id: number): Promise<ApplicationEvent[]> {
    const { data } = await http.carrier.get<Envelope<ApplicationEvent[]>>(`/carrier/applications/${id}/events`)
    return data.data
  },
  /** screening, documents, trial or reserve. */
  async move(id: number, status: ApplicationStatus, note?: string): Promise<VacancyApplication> {
    const { data } = await http.carrier.patch<Envelope<VacancyApplication>>(`/carrier/applications/${id}/move`, {
      status,
      note: note || undefined,
    })
    return data.data
  },
  /** Schedules (or reschedules) the interview; earlier stages move to `interview`. */
  async interview(id: number, payload: InterviewPayload): Promise<VacancyApplication> {
    const { data } = await http.carrier.post<Envelope<VacancyApplication>>(`/carrier/applications/${id}/interview`, payload)
    return data.data
  },
  async requestDocuments(id: number, types: ApplicationDocumentType[]): Promise<VacancyApplication> {
    const { data } = await http.carrier.post<Envelope<VacancyApplication>>(`/carrier/applications/${id}/documents`, { types })
    return data.data
  },
  async reviewDocument(id: number, documentId: number, status: 'approved' | 'returned', comment?: string): Promise<VacancyApplication> {
    const { data } = await http.carrier.patch<Envelope<VacancyApplication>>(`/carrier/applications/${id}/documents/${documentId}`, {
      status,
      comment: comment || undefined,
    })
    return data.data
  },
  /** Sends the offer, or replaces one the driver has not answered yet. */
  async offer(id: number, payload: ApplicationOfferPayload): Promise<VacancyApplication> {
    const { data } = await http.carrier.post<Envelope<VacancyApplication>>(`/carrier/applications/${id}/offer`, payload)
    return data.data
  },
  /** The reason is shown to the driver. */
  async reject(id: number, reason: string): Promise<VacancyApplication> {
    const { data } = await http.carrier.post<Envelope<VacancyApplication>>(`/carrier/applications/${id}/reject`, { reason })
    return data.data
  },
}

export const driversApi = {
  async history(driverId: number): Promise<DriverHistory> {
    const { data } = await http.carrier.get<Envelope<DriverHistory>>(`/carrier/drivers/history/${driverId}`)
    return data.data
  },
}

export const employeesApi = {
  async list(params: { status?: EmployeeStatus; search?: string; sort?: string; direction?: 'asc' | 'desc'; page?: number; per_page?: number }): Promise<Page<Employee>> {
    const { data } = await http.carrier.get<Paginated<Employee>>('/carrier/employees', { params })
    return page(data)
  },
  async count(params: { status?: EmployeeStatus; search?: string }): Promise<number> {
    const { data } = await http.carrier.get<Paginated<Employee>>('/carrier/employees', { params: { ...params, per_page: 1 } })
    return data.pagination.total
  },
  async active(): Promise<ActiveEmployee[]> {
    const { data } = await http.carrier.get<Envelope<ActiveEmployee[]>>('/carrier/employees/active')
    return data.data
  },
  async show(id: number): Promise<Employee> {
    const { data } = await http.carrier.get<Envelope<Employee>>(`/carrier/employees/${id}`)
    return data.data
  },
  /** Hires an invited applicant; the application becomes "hired". */
  async hire(payload: HirePayload) {
    const { data } = await http.carrier.post<Envelope<Employee>>('/carrier/employees', payload)
    return data.data
  },
  /** Adds a driver by phone: an existing account is attached, otherwise one is created. */
  async addDriver(payload: NewDriverPayload): Promise<Employee> {
    const { data } = await http.carrier.post<Envelope<Employee>>('/carrier/employees/with-driver', payload)
    return data.data
  },
  async update(id: number, payload: EmployeePayload): Promise<Employee> {
    const { data } = await http.carrier.patch<Envelope<Employee>>(`/carrier/employees/${id}`, payload)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/carrier/employees/${id}`),
  review: (id: number, payload: ReviewPayload) => http.carrier.post(`/carrier/employees/${id}/review`, payload),
}

export const vehiclesApi = {
  async list(params: { status?: VehicleStatus; assigned?: 0 | 1; transport_type_id?: number; service_due?: 1; search?: string; page?: number; per_page?: number }): Promise<Page<Vehicle>> {
    const { data } = await http.carrier.get<Paginated<Vehicle>>('/carrier/vehicles', { params })
    return page(data)
  },
  async count(params: { status?: VehicleStatus; assigned?: 0 | 1 }): Promise<number> {
    const { data } = await http.carrier.get<Paginated<Vehicle>>('/carrier/vehicles', { params: { ...params, per_page: 1 } })
    return data.pagination.total
  },
  /** One vehicle with its driver and service state (the vehicle sheet). */
  async show(id: number): Promise<Vehicle> {
    const { data } = await http.carrier.get<Envelope<Vehicle>>(`/carrier/vehicles/${id}`)
    return data.data
  },
  async create(payload: VehiclePayload): Promise<Vehicle> {
    const { data } = await http.carrier.post<Envelope<Vehicle>>('/carrier/vehicles', payload)
    return data.data
  },
  async update(id: number, payload: VehiclePayload): Promise<Vehicle> {
    const { data } = await http.carrier.patch<Envelope<Vehicle>>(`/carrier/vehicles/${id}`, payload)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/carrier/vehicles/${id}`),
}

/** Builds multipart when files come along; the API takes JSON otherwise. */
function withFiles(payload: object, files: File[]): FormData {
  const form = new FormData()
  const put = (key: string, value: unknown): void => {
    if (value === null || value === undefined || value === '') return
    if (Array.isArray(value)) value.forEach((v, i) => put(`${key}[${i}]`, v))
    else if (typeof value === 'object') Object.entries(value as object).forEach(([k, v]) => put(`${key}[${k}]`, v))
    else form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value))
  }
  Object.entries(payload).forEach(([k, v]) => put(k, v))
  files.forEach((f) => form.append('files[]', f))
  return form
}

export const serviceApi = {
  async list(vehicleId: number, params: { type?: ServiceType; page?: number; per_page?: number }): Promise<Page<ServiceRecord>> {
    const { data } = await http.carrier.get<Paginated<ServiceRecord>>(`/carrier/vehicles/${vehicleId}/service-records`, { params })
    return page(data)
  },
  async summary(vehicleId: number): Promise<VehicleServiceSummary> {
    const { data } = await http.carrier.get<Envelope<VehicleServiceSummary>>(`/carrier/vehicles/${vehicleId}/service-summary`)
    return data.data
  },
  async create(vehicleId: number, payload: ServicePayload, files: File[] = []): Promise<ServiceRecord> {
    const body = files.length ? withFiles(payload, files) : payload
    const { data } = await http.carrier.post<Envelope<ServiceRecord>>(`/carrier/vehicles/${vehicleId}/service-records`, body)
    return data.data
  },
  async update(id: number, payload: ServicePayload): Promise<ServiceRecord> {
    const { data } = await http.carrier.patch<Envelope<ServiceRecord>>(`/carrier/service-records/${id}`, payload)
    return data.data
  },
  async get(id: number): Promise<ServiceRecord> {
    const { data } = await http.carrier.get<Envelope<ServiceRecord>>(`/carrier/service-records/${id}`)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/carrier/service-records/${id}`),
  async addFiles(id: number, files: File[]): Promise<ServiceRecord> {
    const { data } = await http.carrier.post<Envelope<ServiceRecord>>(`/carrier/service-records/${id}/files`, withFiles({}, files))
    return data.data
  },
  async removeFile(id: number, fileId: number): Promise<ServiceRecord> {
    const { data } = await http.carrier.delete<Envelope<ServiceRecord>>(`/carrier/service-records/${id}/files/${fileId}`)
    return data.data
  },
  async fleet(params: { type?: ServiceType; vehicle_id?: number; search?: string; page?: number; per_page?: number }): Promise<Page<ServiceRecord>> {
    const { data } = await http.carrier.get<Paginated<ServiceRecord>>('/carrier/service-records', { params })
    return page(data)
  },
  async attention(): Promise<ServiceAttention> {
    const { data } = await http.carrier.get<Envelope<ServiceAttention>>('/carrier/service-records/attention')
    return data.data
  },
}

export const rentalsApi = {
  async list(params: { vehicle_id?: number; driver_id?: number; status?: RentalStatus; page?: number; per_page?: number }): Promise<Page<VehicleRental>> {
    const { data } = await http.carrier.get<Paginated<VehicleRental>>('/carrier/vehicle-rentals', { params })
    return page(data)
  },
  async assign(payload: { vehicle_id: number; driver_id: number; started_at?: string | null; notes?: string | null }): Promise<VehicleRental> {
    const { data } = await http.carrier.post<Envelope<VehicleRental>>('/carrier/vehicle-rentals', payload)
    return data.data
  },
  /** Ends (completed) or cancels an active rental. */
  async finish(id: number, status: 'completed' | 'cancelled', notes?: string | null): Promise<VehicleRental> {
    const { data } = await http.carrier.post<Envelope<VehicleRental>>(`/carrier/vehicle-rentals/${id}`, { status, notes: notes || undefined })
    return data.data
  },
}

export const tripJobsApi = {
  async list(params: { status?: TripJobStatus; page?: number; per_page?: number }): Promise<Page<TripJob>> {
    const { data } = await http.carrier.get<Paginated<TripJob>>('/carrier/trip-jobs', { params })
    return page(data)
  },
  async count(status?: TripJobStatus): Promise<number> {
    const { data } = await http.carrier.get<Paginated<TripJob>>('/carrier/trip-jobs', { params: { status, per_page: 1 } })
    return data.pagination.total
  },
  async show(id: number): Promise<TripJob> {
    const { data } = await http.carrier.get<Envelope<TripJob>>(`/carrier/trip-jobs/${id}`)
    return data.data
  },
  async create(payload: TripJobPayload): Promise<TripJob> {
    const { data } = await http.carrier.post<Envelope<TripJob>>('/carrier/trip-jobs', payload)
    return data.data
  },
  /** Only the terms can change: vehicle, pay, advance, payment terms, requirements, expiry. */
  async update(id: number, payload: Partial<TripJobPayload>): Promise<TripJob> {
    const { data } = await http.carrier.put<Envelope<TripJob>>(`/carrier/trip-jobs/${id}`, payload)
    return data.data
  },
  async publish(id: number): Promise<TripJob> {
    const { data } = await http.carrier.post<Envelope<TripJob>>(`/carrier/trip-jobs/${id}/publish`)
    return data.data
  },
  async cancel(id: number, reason?: string | null): Promise<TripJob> {
    const { data } = await http.carrier.post<Envelope<TripJob>>(`/carrier/trip-jobs/${id}/cancel`, { reason: reason || undefined })
    return data.data
  },
  async applications(id: number, params: { status?: TripApplicationStatus; per_page?: number } = {}): Promise<Page<TripApplication>> {
    const { data } = await http.carrier.get<Paginated<TripApplication>>(`/carrier/trip-jobs/${id}/applications`, { params: { per_page: 50, ...params } })
    return page(data)
  },
  async accept(jobId: number, applicationId: number): Promise<TripApplication> {
    const { data } = await http.carrier.post<Envelope<TripApplication>>(`/carrier/trip-jobs/${jobId}/applications/${applicationId}/accept`)
    return data.data
  },
  async reject(jobId: number, applicationId: number, reason?: string | null): Promise<TripApplication> {
    const { data } = await http.carrier.post<Envelope<TripApplication>>(`/carrier/trip-jobs/${jobId}/applications/${applicationId}/reject`, {
      reason: reason || undefined,
    })
    return data.data
  },
}


export const dashboardApi = {
  async get(days: DashboardPeriod): Promise<CarrierDashboard> {
    const { data } = await http.carrier.get<Envelope<CarrierDashboard>>('/carrier/dashboard', { params: { days } })
    return data.data
  },
}

export const checkpointsApi = {
  async overview(date?: string): Promise<CheckpointOverview> {
    const { data } = await http.carrier.get<Envelope<CheckpointOverview>>('/carrier/checkpoints', { params: { date } })
    return data.data
  },
  async detail(id: number, date?: string): Promise<CheckpointDetail> {
    const { data } = await http.carrier.get<Envelope<CheckpointDetail>>(`/carrier/checkpoints/${id}`, { params: { date } })
    return data.data
  },
}

export const fuelStationsApi = {
  async summary(): Promise<FuelStationSummary> {
    const { data } = await http.carrier.get<Envelope<FuelStationSummary>>('/carrier/fuel-stations/summary')
    return data.data
  },
  async list(params: FuelStationFilters): Promise<Page<FuelStationRow>> {
    const { data } = await http.carrier.get<Paginated<FuelStationRow>>('/carrier/fuel-stations', { params })
    return page(data)
  },
  async map(params: Pick<FuelStationFilters, 'country' | 'fuel' | 'brand'> & { min_lat: number; max_lat: number; min_lng: number; max_lng: number; zoom: number }, signal?: AbortSignal): Promise<FuelMapPoint[]> {
    const { data } = await http.carrier.get<Envelope<FuelMapPoint[]>>('/carrier/fuel-stations/map', { params, signal })
    return data.data
  },
  async get(id: number): Promise<FuelStationDetail> {
    const { data } = await http.carrier.get<Envelope<FuelStationDetail>>(`/carrier/fuel-stations/${id}`)
    return data.data
  },
}

export const parkingsApi = {
  async summary(): Promise<ParkingSummary> {
    const { data } = await http.carrier.get<Envelope<ParkingSummary>>('/carrier/parkings/summary')
    return data.data
  },
  async list(params: ParkingFilters): Promise<Page<ParkingRow>> {
    const { data } = await http.carrier.get<Paginated<ParkingRow>>('/carrier/parkings', { params })
    return page(data)
  },
  async map(params: Pick<ParkingFilters, 'country' | 'services' | 'min_security'> & { min_lat: number; max_lat: number; min_lng: number; max_lng: number; zoom: number }, signal?: AbortSignal): Promise<ParkingMapPoint[]> {
    const { data } = await http.carrier.get<Envelope<ParkingMapPoint[]>>('/carrier/parkings/map', { params, signal })
    return data.data
  },
  async get(id: number): Promise<ParkingDetail> {
    const { data } = await http.carrier.get<Envelope<ParkingDetail>>(`/carrier/parkings/${id}`)
    return data.data
  },
}

export const profileApi = {
  async get(): Promise<CarrierProfile> {
    const { data } = await http.carrier.get<Envelope<CarrierProfile>>('/carrier/profile')
    return data.data
  },
  /** JSON, or multipart when a new logo comes along (PHP reads files only from POST). */
  async update(payload: CarrierProfilePayload, logo?: File | null): Promise<CarrierProfile> {
    if (logo) {
      const form = new FormData()
      for (const [k, v] of Object.entries(payload)) if (v !== undefined && v !== null) form.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : String(v))
      form.append('logo', logo)
      const { data } = await http.carrier.post<Envelope<CarrierProfile>>('/carrier/profile', form)
      return data.data
    }
    const { data } = await http.carrier.patch<Envelope<CarrierProfile>>('/carrier/profile', payload)
    return data.data
  },
  async addLocation(payload: CarrierLocationPayload): Promise<CarrierProfile> {
    const { data } = await http.carrier.post<Envelope<CarrierProfile>>('/carrier/profile/locations', payload)
    return data.data
  },
  async updateLocation(id: number, payload: Partial<CarrierLocationPayload>): Promise<CarrierProfile> {
    const { data } = await http.carrier.patch<Envelope<CarrierProfile>>(`/carrier/profile/locations/${id}`, payload)
    return data.data
  },
  async removeLocation(id: number): Promise<CarrierProfile> {
    const { data } = await http.carrier.delete<Envelope<CarrierProfile>>(`/carrier/profile/locations/${id}`)
    return data.data
  },
  async addContact(locationId: number, payload: CarrierContactPayload): Promise<CarrierProfile> {
    const { data } = await http.carrier.post<Envelope<CarrierProfile>>(`/carrier/profile/locations/${locationId}/contacts`, payload)
    return data.data
  },
  async updateContact(id: number, payload: Partial<CarrierContactPayload>): Promise<CarrierProfile> {
    const { data } = await http.carrier.patch<Envelope<CarrierProfile>>(`/carrier/profile/contacts/${id}`, payload)
    return data.data
  },
  async removeContact(id: number): Promise<CarrierProfile> {
    const { data } = await http.carrier.delete<Envelope<CarrierProfile>>(`/carrier/profile/contacts/${id}`)
    return data.data
  },
}

export const egsLoadsApi = {
  async list(params: { search?: string; page?: number }): Promise<Page<EgsLoad>> {
    const { data } = await http.carrier.get<Paginated<EgsLoad>>('/carrier/egs-loads', { params })
    return page(data)
  },
  /** The newest CRM loads that have a loading point (same rows as the list). */
  async map(search?: string): Promise<{ loads: EgsLoad[]; scanned: number }> {
    const { data } = await http.carrier.get<Envelope<{ loads: EgsLoad[]; scanned: number }>>('/carrier/egs-loads/map', { params: { search } })
    return data.data
  },
}



export const assignmentsApi = {
  async list(params: { active?: 0 | 1; page?: number; per_page?: number }): Promise<Page<CargoAssignment>> {
    const { data } = await http.carrier.get<Paginated<CargoAssignment>>('/carrier/assignments', { params })
    return page(data)
  },
  async count(active?: 0 | 1): Promise<number> {
    const { data } = await http.carrier.get<Paginated<CargoAssignment>>('/carrier/assignments', { params: { active, per_page: 1 } })
    return data.pagination.total
  },
  async show(id: number): Promise<CargoAssignment> {
    const { data } = await http.carrier.get<Envelope<CargoAssignment>>(`/carrier/assignments/${id}`)
    return data.data
  },
  async confirm(id: number): Promise<CargoAssignment> {
    const { data } = await http.carrier.post<Envelope<CargoAssignment>>(`/carrier/assignments/${id}/confirm`)
    return data.data
  },
  async assignDriver(id: number, driverId: number, vehicleId?: number | null): Promise<CargoAssignment> {
    const { data } = await http.carrier.post<Envelope<CargoAssignment>>(`/carrier/assignments/${id}/assign-driver`, {
      driver_id: driverId,
      vehicle_id: vehicleId ?? null,
    })
    return data.data
  },
  async tracking(id: number): Promise<Tracking> {
    const { data } = await http.carrier.get<Envelope<Tracking>>(`/carrier/assignments/${id}/tracking`)
    return data.data
  },
  /** Rate the driver of a finished trip. */
  reviewDriver: (id: number, payload: ReviewPayload) => http.carrier.post(`/carrier/assignments/${id}/review-driver`, payload),
}

/** Laravel resource collection: these endpoints answer without our usual envelope. */
interface ResourcePage<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}
const resourcePage = <T>(d: ResourcePage<T>): Page<T> => ({ items: d.data, pagination: d.meta })

export const transportOffersApi = {
  async mine(params: { status?: TransportOfferStatus; page?: number; per_page?: number }): Promise<Page<TransportOffer>> {
    const { data } = await http.carrier.get<ResourcePage<TransportOffer>>('/transport-offers', { params })
    return resourcePage(data)
  },
  async show(id: number): Promise<TransportOffer> {
    const { data } = await http.carrier.get<{ data: TransportOffer }>(`/transport-offers/${id}`)
    return data.data
  },
  async create(payload: TransportOfferPayload): Promise<TransportOffer> {
    const { data } = await http.carrier.post<{ data: TransportOffer }>('/transport-offers', payload)
    return data.data
  },
  async update(id: number, payload: Partial<TransportOfferPayload>): Promise<TransportOffer> {
    const { data } = await http.carrier.put<{ data: TransportOffer }>(`/transport-offers/${id}`, payload)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/transport-offers/${id}`),
  async received(params: { status?: TransportRequestStatus; transport_offer_id?: number; page?: number; per_page?: number }): Promise<Page<TransportRequest>> {
    const { data } = await http.carrier.get<ResourcePage<TransportRequest>>('/transport-offer-requests', { params })
    return resourcePage(data)
  },
  async countReceived(status?: TransportRequestStatus): Promise<number> {
    const { data } = await http.carrier.get<ResourcePage<TransportRequest>>('/transport-offer-requests', { params: { status, per_page: 1 } })
    return data.meta.total
  },
  accept: (id: number) => http.carrier.post(`/transport-offer-requests/${id}/accept`),
  reject: (id: number, reason?: string | null) => http.carrier.post(`/transport-offer-requests/${id}/reject`, { rejection_reason: reason || undefined }),
  complete: (id: number) => http.carrier.post(`/transport-offer-requests/${id}/complete`),
  review: (id: number, payload: ReviewPayload) => http.carrier.post(`/transport-offer-requests/${id}/reviews`, payload),
}

/** Truck market: the public browse (no auth needed) and the carrier's own listings. */
export const truckMarketApi = {
  async browse(params: TruckMarketFilters): Promise<Page<TruckListing>> {
    const { data } = await http.carrier.get<Paginated<TruckListing>>('/truck-listings', { params })
    return page(data)
  },
  /** Public detail — the only place the seller's phone is given out. */
  async publicShow(id: number): Promise<TruckListing> {
    const { data } = await http.carrier.get<Envelope<TruckListing>>(`/truck-listings/${id}`)
    return data.data
  },
  async similar(id: number): Promise<TruckListing[]> {
    const { data } = await http.carrier.get<Envelope<TruckListing[]>>(`/truck-listings/${id}/similar`, { params: { limit: 6 } })
    return data.data
  },
  async mine(params: { status?: TruckListingStatus; page?: number; per_page?: number }): Promise<Page<TruckListing>> {
    const { data } = await http.carrier.get<Paginated<TruckListing>>('/carrier/truck-listings', { params })
    return page(data)
  },
  async countMine(status?: TruckListingStatus): Promise<number> {
    const { data } = await http.carrier.get<Paginated<TruckListing>>('/carrier/truck-listings', { params: { status, per_page: 1 } })
    return data.pagination.total
  },
  async show(id: number): Promise<TruckListing> {
    const { data } = await http.carrier.get<Envelope<TruckListing>>(`/carrier/truck-listings/${id}`)
    return data.data
  },
  async create(payload: TruckListingPayload): Promise<TruckListing> {
    const { data } = await http.carrier.post<Envelope<TruckListing>>('/carrier/truck-listings', payload)
    return data.data
  },
  async update(id: number, payload: Partial<TruckListingPayload>): Promise<TruckListing> {
    const { data } = await http.carrier.patch<Envelope<TruckListing>>(`/carrier/truck-listings/${id}`, payload)
    return data.data
  },
  remove: (id: number) => http.carrier.delete(`/carrier/truck-listings/${id}`),
  publish: (id: number) => http.carrier.post(`/carrier/truck-listings/${id}/publish`),
  markSold: (id: number) => http.carrier.post(`/carrier/truck-listings/${id}/sold`),
  archive: (id: number) => http.carrier.post(`/carrier/truck-listings/${id}/archive`),
  async addMedia(id: number, file: File, category: TruckMediaCategory, onProgress?: (percent: number) => void): Promise<TruckMedia> {
    const body = new FormData()
    body.append('file', file)
    body.append('category', category)
    const { data } = await http.carrier.post<Envelope<TruckMedia>>(`/carrier/truck-listings/${id}/media`, body, {
      onUploadProgress: (e) => e.total && onProgress?.(Math.round((e.loaded / e.total) * 100)),
    })
    return data.data
  },
  removeMedia: (id: number, mediaId: number) => http.carrier.delete(`/carrier/truck-listings/${id}/media/${mediaId}`),
  async addDocument(id: number, file: File, docType: TruckDocumentType): Promise<TruckDocument> {
    const body = new FormData()
    body.append('file', file)
    body.append('doc_type', docType)
    const { data } = await http.carrier.post<Envelope<TruckDocument>>(`/carrier/truck-listings/${id}/documents`, body)
    return data.data
  },
  removeDocument: (id: number, documentId: number) => http.carrier.delete(`/carrier/truck-listings/${id}/documents/${documentId}`),
}

export const reviewsApi = {
  /** Anyone's public reviews, newest first, with the average. */
  async list(revieweeType: string, revieweeId: number, page = 1): Promise<Page<ReviewItem> & { summary: { average: number | null; count: number } }> {
    const { data } = await http.carrier.get<ResourcePage<ReviewItem> & { summary: { average: number | null; count: number } }>('/reviews', {
      params: { reviewee_type: revieweeType, reviewee_id: revieweeId, page, per_page: 10 },
    })
    return { ...resourcePage(data), summary: data.summary }
  },
  /** Our own reviews: about us (received) or written by us (given). */
  async mine(params: { direction?: ReviewDirection; rating?: number; replied?: 0 | 1; page?: number; per_page?: number }): Promise<Page<ReviewItem>> {
    const { data } = await http.carrier.get<ResourcePage<ReviewItem>>('/reviews/mine', { params })
    return resourcePage(data)
  },
  async summary(): Promise<ReviewSummary> {
    const { data } = await http.carrier.get<Envelope<ReviewSummary>>('/reviews/mine/summary')
    return data.data
  },
  /** Our one public answer to a review about us (sending again replaces it). */
  async reply(id: number, reply: string): Promise<ReviewItem> {
    const { data } = await http.carrier.post<Envelope<ReviewItem>>(`/reviews/${id}/reply`, { reply })
    return data.data
  },
  report: (id: number, reason: ReviewReportReason, details?: string | null) =>
    http.carrier.post(`/reviews/${id}/report`, { reason, details: details || undefined }),
}

export const lookupApi = {
  async currencyList(): Promise<Currency[]> {
    const { data } = await http.carrier.get<Currency[]>('/lookup/currencies')
    return data
  },
  async countries(): Promise<{ id: number; name: string }[]> {
    const { data } = await http.carrier.get<{ id: number; name: string }[]>('/lookup/countries')
    return data
  },
  /** Provinces of a country — vacancy hiring areas. */
  async states(countryId: number): Promise<StateOption[]> {
    const { data } = await http.carrier.get<StateOption[]>('/lookup/states', { params: { country_id: countryId } })
    return data
  },
  async cities(countryId: number, search?: string): Promise<City[]> {
    const { data } = await http.carrier.get<City[]>('/lookup/cities', { params: { country_id: countryId, search: search || undefined } })
    return data
  },
  async transportTypes(): Promise<TransportType[]> {
    const { data } = await http.carrier.get<TransportType[]>('/lookup/transport-types')
    return data
  },
  /** Public lookup, answered without the usual envelope. */
  async currencies(): Promise<{ id: number; code: string; name: string | null }[]> {
    const { data } = await http.carrier.get<{ id: number; code: string; name: string | null }[]>('/lookup/currencies')
    return data
  },
}
