import type { FuelGroup, FuelStationRow } from '@/types/carrier'

/** Dot colours for fuel badges; the label always sits next to them, so colour is never the only cue. */
/** Category colours from the CRM theme's tones (styles/crm-theme.css), old hexes as fallback. */
export const FUEL_COLOR: Record<FuelGroup, string> = {
  diesel: 'var(--tone-blue-ico-fg, #3a6ff8)',
  petrol: 'var(--tone-green-ico-fg, #1baf7a)',
  lpg: 'var(--tone-violet-ico-fg, #8b5cf6)',
  methane: 'var(--tone-cyan-ico-fg, #0ea5e9)',
  adblue: 'var(--tone-neutral-ico-fg, #64748b)',
  electric: 'var(--tone-amber-ico-fg, #e5a10e)',
}

/** Name to show: own name, else brand, else null (the caller prints "unnamed station"). */
export function stationTitle(row: Pick<FuelStationRow, 'name' | 'brand'>): string | null {
  return row.name || row.brand || null
}

export function formatKm(km: number | null | undefined): string {
  if (km === null || km === undefined) return '—'
  return km < 10 ? `${km.toFixed(1)} km` : `${Math.round(km).toLocaleString('ru-RU')} km`
}
