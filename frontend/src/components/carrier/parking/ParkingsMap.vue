<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { parkingsApi } from '@/api/carrier'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'
import type { ParkingMapPoint, ParkingService } from '@/types/carrier'

/**
 * Same viewport loading as the fuel stations map: the server sends clusters
 * for the visible area when zoomed out and single parkings when close.
 */
const props = defineProps<{
  filters: { country?: string; services?: ParkingService[]; min_security?: number }
  selected: number | null
  /** The viewer's position once they asked for "near me". */
  me: { lat: number; lng: number } | null
}>()
const emit = defineEmits<{
  select: [id: number]
  /** Single parkings now in view (empty while anything is clustered) and the total in view. */
  points: [parkings: Extract<ParkingMapPoint, { type: 'parking' }>[], total: number]
  loading: [busy: boolean]
}>()

/** Where each country sits, so a country filter can jump there. */
const COUNTRY_VIEW: Record<string, [number, number, number]> = {
  RU: [56, 60, 3], CN: [35, 104, 4], TR: [39, 35, 6], KZ: [48, 67, 5], UZ: [41.4, 64.5, 6], BY: [53.7, 28, 6],
  KG: [41.4, 74.6, 7], TJ: [38.8, 71, 7], LT: [55.2, 23.9, 7], TM: [38.9, 59.5, 6],
}
const HOME: [number, number, number] = [48, 55, 4]

const el = ref<HTMLElement | null>(null)
const failed = ref(false)
let map: google.maps.Map | null = null
let markerLib: google.maps.MarkerLibrary | null = null
let markers: google.maps.marker.AdvancedMarkerElement[] = []
let meMarker: google.maps.marker.AdvancedMarkerElement | null = null
let controller: AbortController | null = null
let idleTimer: number | undefined
let lastPoints: ParkingMapPoint[] = []

function clusterNode(count: number): HTMLElement {
  const node = document.createElement('div')
  node.className = 'psm-cluster'
  const size = Math.round(28 + Math.min(20, Math.log10(count) * 7))
  node.style.setProperty('--s', `${size}px`)
  node.textContent = count >= 1000 ? `${(count / 1000).toFixed(count >= 10000 ? 0 : 1)}k` : String(count)
  return node
}
function parkingNode(id: number, title: string): HTMLElement {
  const node = document.createElement('div')
  node.className = `psm-pin${id === props.selected ? ' psm-pin--on' : ''}`
  node.textContent = 'P'
  const tip = document.createElement('span')
  tip.className = 'psm-tip'
  tip.textContent = title
  node.appendChild(tip)
  return node
}

async function fetchPoints(): Promise<void> {
  if (!map || !markerLib) return
  const bounds = map.getBounds()
  if (!bounds) return
  const ne = bounds.getNorthEast()
  const sw = bounds.getSouthWest()
  controller?.abort()
  controller = new AbortController()
  emit('loading', true)
  try {
    // A view that wraps the antimeridian is clamped to the whole width.
    const wraps = sw.lng() > ne.lng()
    const points = await parkingsApi.map(
      {
        ...props.filters,
        min_lat: Math.max(-90, sw.lat()),
        max_lat: Math.min(90, ne.lat()),
        min_lng: wraps ? -180 : sw.lng(),
        max_lng: wraps ? 180 : ne.lng(),
        zoom: Math.round(map.getZoom() ?? 4),
      },
      controller.signal,
    )
    draw(points)
    emit('loading', false)
  } catch (e) {
    if ((e as { name?: string }).name !== 'CanceledError') emit('loading', false)
  }
}

function draw(points: ParkingMapPoint[]): void {
  lastPoints = points
  for (const m of markers) m.map = null
  markers = []
  if (!map || !markerLib) return
  const parkings: Extract<ParkingMapPoint, { type: 'parking' }>[] = []
  let total = 0
  for (const p of points) {
    if (p.type === 'cluster') {
      total += p.count
      const m = new markerLib.AdvancedMarkerElement({ map, position: p, content: clusterNode(p.count), zIndex: p.count, gmpClickable: true })
      m.addListener('click', () => {
        map!.panTo(p)
        map!.setZoom(Math.min(18, (map!.getZoom() ?? 4) + 2))
      })
      markers.push(m)
    } else {
      total += 1
      parkings.push(p)
      const title = p.name
      const m = new markerLib.AdvancedMarkerElement({
        map,
        position: p,
        content: parkingNode(p.id, title),
        title,
        zIndex: p.id === props.selected ? 100000 : 50000,
        gmpClickable: true,
      })
      m.addListener('click', () => emit('select', p.id))
      markers.push(m)
    }
  }
  // While anything is still clustered the singles are scattered leftovers, not a useful list.
  emit('points', points.some((p) => p.type === 'cluster') ? [] : parkings, total)
}

function placeMe(): void {
  if (meMarker) meMarker.map = null
  meMarker = null
  if (!map || !markerLib || !props.me) return
  const node = document.createElement('div')
  node.className = 'psm-me'
  meMarker = new markerLib.AdvancedMarkerElement({ map, position: props.me, content: node, zIndex: 200000 })
}

function jump(): void {
  if (!map) return
  if (props.me) {
    map.setCenter(props.me)
    map.setZoom(11)
    return
  }
  const [lat, lng, zoom] = (props.filters.country && COUNTRY_VIEW[props.filters.country]) || HOME
  map.setCenter({ lat, lng })
  map.setZoom(zoom)
}

async function init(): Promise<void> {
  if (!hasMapsKey || !el.value) return
  try {
    const { maps, marker } = await loadGoogleMaps()
    if (!el.value) return
    markerLib = marker
    const [lat, lng, zoom] = (props.filters.country && COUNTRY_VIEW[props.filters.country]) || HOME
    map = new maps.Map(el.value, {
      center: props.me ?? { lat, lng },
      zoom: props.me ? 11 : zoom,
      mapId: MAP_ID,
      disableDefaultUI: true,
      zoomControl: true,
      fullscreenControl: true,
      gestureHandling: 'greedy',
      colorScheme: document.documentElement.classList.contains('dark') ? 'DARK' : 'LIGHT',
    })
    // Debounced: a drag fires many idles in a row on slow machines.
    map.addListener('idle', () => {
      window.clearTimeout(idleTimer)
      idleTimer = window.setTimeout(fetchPoints, 150)
    })
    placeMe()
  } catch {
    failed.value = true
  }
}

/** Center on one parking close enough to see it as a pin. */
function focus(lat: number, lng: number): void {
  if (!map) return
  map.panTo({ lat, lng })
  if ((map.getZoom() ?? 0) < 13) map.setZoom(13)
}
defineExpose({ focus })

onMounted(init)
watch(() => props.filters.country, jump)
watch(() => [props.filters.services?.join(','), props.filters.min_security], fetchPoints)
watch(() => props.me, () => {
  placeMe()
  jump()
})
watch(() => props.selected, () => draw(lastPoints))
onBeforeUnmount(() => {
  controller?.abort()
  window.clearTimeout(idleTimer)
  for (const m of markers) m.map = null
  if (meMarker) meMarker.map = null
  map = null
})
</script>

<template>
  <div class="psm">
    <div v-if="hasMapsKey && !failed" ref="el" class="psm__map" />
    <div v-else class="psm__none">Google Maps</div>
  </div>
</template>

<style scoped>
.psm {
  position: relative;
  height: 100%;
  min-height: 420px;
  overflow: hidden;
  background: var(--nested-bg);
}
.psm__map {
  position: absolute;
  inset: 0;
}
.psm__none {
  display: grid;
  place-items: center;
  height: 100%;
  min-height: 420px;
  color: var(--text-soft);
}
</style>

<style>
/* Marker DOM lives inside Google's map, outside this component's scope; the
   theme tokens still reach it through <html>. Solid fills, white rings. */
.psm-cluster {
  display: grid;
  place-items: center;
  width: var(--s);
  height: var(--s);
  border-radius: 50%;
  background: var(--chart-1);
  color: #fff;
  font: 700 12px/1 var(--font-sans, system-ui), sans-serif;
  font-variant-numeric: tabular-nums;
  box-shadow:
    0 0 0 2px #fff,
    0 0 0 6px color-mix(in srgb, var(--chart-1) 25%, transparent),
    0 2px 8px rgb(17 24 39 / 0.3);
  transform: translateY(50%);
  cursor: pointer;
  transition: transform 0.12s ease;
}
.psm-cluster:hover {
  transform: translateY(50%) scale(1.08);
}
.psm-pin {
  position: relative;
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border: 2px solid #fff;
  border-radius: 50%;
  background: var(--chart-2);
  color: #fff;
  font: 800 12px/1 var(--font-sans, system-ui), sans-serif;
  box-shadow: 0 2px 6px rgb(17 24 39 / 0.3);
  transform: translateY(50%);
  cursor: pointer;
  transition: transform 0.12s ease;
}
.psm-pin:hover {
  transform: translateY(50%) scale(1.12);
}
.psm-pin--on {
  background: var(--chart-1);
  box-shadow:
    0 0 0 3px #fff,
    0 0 0 6px var(--chart-1),
    0 4px 12px rgb(17 24 39 / 0.35);
}
.psm-tip {
  position: absolute;
  bottom: calc(100% + 8px);
  left: 50%;
  padding: 4px 8px;
  border-radius: 6px;
  background: #111827;
  color: #fff;
  font: 500 12px/1.3 var(--font-sans, system-ui), sans-serif;
  white-space: nowrap;
  transform: translateX(-50%);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.12s ease;
}
.psm-pin:hover .psm-tip,
.psm-pin--on .psm-tip {
  opacity: 1;
}
.psm-me {
  width: 18px;
  height: 18px;
  border: 3px solid #fff;
  border-radius: 50%;
  background: var(--neg);
  box-shadow:
    0 0 0 6px color-mix(in srgb, var(--neg) 25%, transparent),
    0 2px 8px rgb(17 24 39 / 0.35);
  transform: translateY(50%);
}
</style>
