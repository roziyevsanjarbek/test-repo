import type { AxiosInstance } from 'axios'
import type { Pagination } from '@/types/service'
import type {
  AccountFilters,
  AccountStatistics,
  Carrier,
  CarrierAccess,
  CarrierAccessLog,
  CarrierEmployee,
  CarrierHistoryEvent,
  CarrierPackage,
  CarrierPackagePayload,
  CarrierVehicle,
} from '@/types/users'

interface Envelope<T> {
  success: boolean
  message: string
  data: T
}

/**
 * Carriers, their packages and page access. IziDriver's admin panel and
 * IziCarrier's own admin panel answer the same JSON (the same controllers), each
 * under its own prefix and token — so the screens are shared and only this
 * client differs: `carrierDesk(http.admin, '/admin')`, `carrierDesk(http.carrier_admin, '/carrier-admin')`.
 */
export function carrierDesk(client: AxiosInstance, prefix: string) {
  const carriers = `${prefix}/carriers`

  return {
    carriers: {
      async list(filters: AccountFilters): Promise<{ items: Carrier[]; pagination: Pagination }> {
        const { data } = await client.get<Envelope<Carrier[]> & { pagination: Pagination }>(carriers, { params: filters })
        return { items: data.data, pagination: data.pagination }
      },
      async statistics(search?: string): Promise<AccountStatistics> {
        const { data } = await client.get<Envelope<AccountStatistics>>(`${carriers}/statistics`, { params: { search } })
        return data.data
      },
      async show(id: number): Promise<Carrier> {
        const { data } = await client.get<Envelope<Carrier>>(`${carriers}/${id}`)
        return data.data
      },
      /* the carrier sheet's sections */
      async employees(id: number): Promise<CarrierEmployee[]> {
        const { data } = await client.get<Envelope<CarrierEmployee[]>>(`${carriers}/${id}/employees`)
        return data.data
      },
      async vehicles(id: number): Promise<CarrierVehicle[]> {
        const { data } = await client.get<Envelope<CarrierVehicle[]>>(`${carriers}/${id}/vehicles`)
        return data.data
      },
      async history(id: number): Promise<CarrierHistoryEvent[]> {
        const { data } = await client.get<Envelope<CarrierHistoryEvent[]>>(`${carriers}/${id}/history`)
        return data.data
      },
      async approve(id: number): Promise<void> {
        await client.post(`${carriers}/${id}/approve`)
      },
      async reject(id: number, reason: string): Promise<void> {
        await client.post(`${carriers}/${id}/reject`, { reason })
      },
    },

    /** Packages: named sets of carrier panel pages. */
    packages: {
      /** All packages plus every page that can be switched on or off. */
      async list(): Promise<{ packages: CarrierPackage[]; features: string[] }> {
        const { data } = await client.get<Envelope<{ packages: CarrierPackage[]; features: string[] }>>(`${prefix}/carrier-packages`)
        return data.data
      },
      async create(payload: CarrierPackagePayload): Promise<CarrierPackage> {
        const { data } = await client.post<Envelope<CarrierPackage>>(`${prefix}/carrier-packages`, payload)
        return data.data
      },
      async update(id: number, payload: CarrierPackagePayload): Promise<CarrierPackage> {
        const { data } = await client.patch<Envelope<CarrierPackage>>(`${prefix}/carrier-packages/${id}`, payload)
        return data.data
      },
      async remove(id: number): Promise<void> {
        await client.delete(`${prefix}/carrier-packages/${id}`)
      },
    },

    /** Which pages one carrier sees, and who changed that when. */
    access: {
      async show(carrierId: number): Promise<CarrierAccess> {
        const { data } = await client.get<Envelope<CarrierAccess>>(`${carriers}/${carrierId}/access`)
        return data.data
      },
      async update(carrierId: number, packageId: number | null, overrides: Record<string, boolean>): Promise<CarrierAccess> {
        const { data } = await client.put<Envelope<CarrierAccess>>(`${carriers}/${carrierId}/access`, {
          package_id: packageId,
          feature_overrides: overrides,
        })
        return data.data
      },
      async logs(carrierId: number, page = 1): Promise<{ items: CarrierAccessLog[]; pagination: Pagination }> {
        const { data } = await client.get<Envelope<CarrierAccessLog[]> & { pagination: Pagination }>(
          `${carriers}/${carrierId}/access/logs`,
          { params: { page } },
        )
        return { items: data.data, pagination: data.pagination }
      },
    },
  }
}

export type CarrierDesk = ReturnType<typeof carrierDesk>
