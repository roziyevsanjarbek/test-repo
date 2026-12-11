import { i18n } from '@/i18n'
import type { TruckDetailBlock, TruckDetails, TruckListing } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'

export const truckPlace = (l: TruckListing) => [l.city?.name, l.country?.name].filter(Boolean).join(', ') || '—'

/** Single blocks first, then the lists — the order the detail view shows them in. */
export const DETAIL_BLOCKS = [
  'engine',
  'transmission',
  'axle',
  'brakes',
  'electronics',
  'fuel_system',
  'cabin',
  'accident_history',
] as const satisfies readonly (keyof TruckDetails)[]
export const DETAIL_LISTS = ['defects', 'maintenance_records', 'tires', 'suspension_components'] as const satisfies readonly (keyof TruckDetails)[]

const DATE_FIELD = /(_date)$/
const NUMBER_FIELD = /(_km|mileage.*)$/

/**
 * One field of a technical block as text: enum values and yes/no go through
 * `carrier.truck.values`, dates and kilometres are formatted, anything else is
 * shown as is. Returns null for an empty field so it can be skipped.
 */
export function detailValue(field: string, value: TruckDetailBlock[string]): string | null {
  const { t, te } = i18n.global
  if (value === null || value === '') return null
  if (typeof value === 'boolean') return t(value ? 'carrier.truck.values.yes' : 'carrier.truck.values.no')
  if (DATE_FIELD.test(field)) return formatDate(String(value))
  if (NUMBER_FIELD.test(field)) return `${formatMoney(value)} km`
  if (field === 'tread_percent') return `${value}%`
  if (field === 'volume_l') return `${Number(value)} L`
  if (field === 'tank_capacity_l') return `${value} L`
  if (field === 'horsepower') return `${value} ${t('carrier.truck.hp')}`
  const key = `carrier.truck.values.${value}`
  return typeof value === 'string' && te(key) ? t(key) : String(value)
}

/** The filled fields of a block, in API order, as label/value rows. */
export function detailRows(block: TruckDetailBlock | null): { label: string; value: string }[] {
  if (!block) return []
  const { t, te } = i18n.global
  return Object.entries(block)
    .filter(([k]) => k !== 'id')
    .map(([k, v]) => ({ k, value: detailValue(k, v) }))
    .filter((r): r is { k: string; value: string } => r.value !== null)
    .map(({ k, value }) => ({ label: te(`carrier.truck.fields.${k}`) ? t(`carrier.truck.fields.${k}`) : k, value }))
}
