import { http } from './http'

/** What IziCarrier's admins set for the landing (GET /api/landing/settings, public). */
export interface LandingSettings {
  contacts: {
    phone?: string | null
    email?: string | null
    telegram?: string | null
    address?: Partial<Record<'uz' | 'ru' | 'en', string | null>> | null
  }
  store_links: { app_store?: string | null; google_play?: string | null }
  privacy_policy_url: string | null
}

/** An unset setting comes back as [] (an empty PHP array). */
const asObject = <T>(value: T | unknown[]): T => (Array.isArray(value) ? ({} as T) : value)

export const landingApi = {
  /** Public: no token is needed (the carrier client just carries the language). */
  async settings(): Promise<LandingSettings> {
    const { data } = await http.carrier.get<{ data: LandingSettings }>('/landing/settings')
    return {
      contacts: asObject(data.data.contacts),
      store_links: asObject(data.data.store_links),
      privacy_policy_url: data.data.privacy_policy_url,
    }
  },
}
