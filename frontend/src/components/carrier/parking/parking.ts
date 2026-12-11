import type { Component } from 'vue'
import {
  Brush,
  CoffeeCup,
  Drizzling,
  FirstAidKit,
  Grid,
  House,
  Lightning,
  Lock,
  Odometer,
  Sunny,
  Tools,
  VideoCamera,
  WarningFilled,
} from '@element-plus/icons-vue'
import { PARKING_SERVICES, type ParkingService } from '@/types/carrier'

/** One icon per service; the label always sits next to it, the icon alone is never the only cue. */
export const SERVICE_ICON: Record<ParkingService, Component> = {
  guard: Lock,
  fences: Grid,
  video: VideoCamera,
  lighting: Sunny,
  fuel: Odometer,
  electricity: Lightning,
  dangerous_goods: WarningFilled,
  cafe: CoffeeCup,
  hotel: House,
  sanitary: Drizzling,
  wash: Brush,
  repair: Tools,
  medical: FirstAidKit,
}

/** Security services first — that is what a driver leaving a loaded truck looks for. */
export const SECURITY_SERVICES: ParkingService[] = ['guard', 'fences', 'video', 'lighting']

/** `?services=guard,video` ⇄ list, unknown values dropped. */
export function parseServices(raw: string | undefined): ParkingService[] {
  if (!raw) return []
  return raw.split(',').filter((s): s is ParkingService => PARKING_SERVICES.includes(s as ParkingService))
}

export function toggleService(list: ParkingService[], service: ParkingService): string | undefined {
  const next = list.includes(service) ? list.filter((s) => s !== service) : [...list, service]
  return next.length ? PARKING_SERVICES.filter((s) => next.includes(s)).join(',') : undefined
}

/** "15" + "EUR" → "15 EUR"; text that already names its currency ("36h - 10 €") stays as typed. */
export function tariffText(text: string | null, currency: string | null): string | null {
  if (!text) return null
  return currency && /\d/.test(text) && !/[€$₽₸£₺]/.test(text) && !text.includes(currency) ? `${text} ${currency}` : text
}

export function websiteUrl(site: string): string {
  return /^https?:\/\//i.test(site) ? site : `https://${site}`
}
