import { importLibrary, setOptions } from '@googlemaps/js-api-loader'
import { i18n } from '@/i18n'

const KEY = import.meta.env.VITE_GOOGLE_MAPS_API_KEY
/** Advanced markers need a Map ID; Google's demo one works until a real one is set. */
export const MAP_ID = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || 'DEMO_MAP_ID'
export const hasMapsKey = !!KEY

let configured = false
let loading: Promise<{ maps: google.maps.MapsLibrary; marker: google.maps.MarkerLibrary }> | null = null

/** Loads the Maps JavaScript API once per page (each map load is billed, the script itself isn't reloaded). */
export function loadGoogleMaps() {
  if (!KEY) return Promise.reject(new Error('VITE_GOOGLE_MAPS_API_KEY is not set'))
  if (!configured) {
    const locale = i18n.global.locale.value
    setOptions({ key: KEY, v: 'weekly', language: locale === 'uz_cyrillic' ? 'uz' : locale, region: 'UZ' })
    configured = true
  }
  loading ??= Promise.all([importLibrary('maps'), importLibrary('marker')]).then(([maps, marker]) => ({ maps, marker }))
  loading.catch(() => (loading = null))
  return loading
}
