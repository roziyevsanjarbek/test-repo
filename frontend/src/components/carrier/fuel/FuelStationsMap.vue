<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { fuelStationsApi } from '@/api/carrier'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'
import type { FuelGroup, FuelMapPoint } from '@/types/carrier'

/**
 * ~47k stations can't all be drawn, so the map asks the server for the
 * visible area only (clusters when zoomed out, single pins when close) and
 * asks again after every pan or zoom.
 */
const props = defineProps<{
  filters: { country?: string; fuel?: FuelGroup; brand?: string }
  selected: number | null
  /** The viewer's position once they asked for "near me". */
  me: { lat: number; lng: number } | null
}>()
const emit = defineEmits<{
  select: [id: number]
  /** Single stations now in view (empty while anything is clustered) and the total in view. */
  points: [stations: Extract<FuelMapPoint, { type: 'station' }>[], total: number]
  loading: [busy: boolean]
}>()

/** Where each country sits, so a country filter can jump there. */
const COUNTRY_VIEW: Record<string, [number, number, number]> = {
  RU: [56, 60, 3], CN: [35, 104, 4], TR: [39, 35, 6], KZ: [48, 67, 5], UZ: [41.4, 64.5, 6], BY: [53.7, 28, 6],
  KG: [41.4, 74.6, 7], TJ: [38.8, 71, 7], LT: [55.2, 23.9, 7], TM: [38.9, 59.5, 6], SG: [1.35, 103.82, 11],
}
const HOME: [number, number, number] = [44, 66, 4]

const el = ref<HTMLElement | null>(null)
const failed = ref(false)
let map: google.maps.Map | null = null
let markerLib: google.maps.MarkerLibrary | null = null
let markers: google.maps.marker.AdvancedMarkerElement[] = []
let meMarker: google.maps.marker.AdvancedMarkerElement | null = null
let controller: AbortController | null = null
let idleTimer: number | undefined
let lastPoints: FuelMapPoint[] = []

function clusterNode(count: number): HTMLElement {
  const node = document.createElement('div')
  node.className = 'fsm-cluster'
  const size = Math.round(28 + Math.min(20, Math.log10(count) * 7))
  node.style.setProperty('--s', `${size}px`)
  node.textContent = count >= 1000 ? `${(count / 1000).toFixed(count >= 10000 ? 0 : 1)}k` : String(count)
  return node
}
function stationNode(id: number, title: string): HTMLElement {
  const node = document.createElement('div')
  node.className = `fsm-pin${id === props.selected ? ' fsm-pin--on' : ''}`
  node.innerHTML =
    '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M5 3h8a1 1 0 0 1 1 1v7h1a2 2 0 0 1 2 2v4a1 1 0 0 0 2 0V9.4l-2.3-2.3 1.4-1.4L21 8.6V17a3 3 0 0 1-6 0v-4h-1v7H4V4a1 1 0 0 1 1-1zm1 2v5h6V5H6z"/></svg>'
  const tip = document.createElement('span')
  tip.className = 'fsm-tip'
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
    const points = await fuelStationsApi.map(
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

function draw(points: FuelMapPoint[]): void {
  lastPoints = points
  for (const m of markers) m.map = null
  markers = []
  if (!map || !markerLib) return
  const stations: Extract<FuelMapPoint, { type: 'station' }>[] = []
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
      stations.push(p)
      const title = p.name || p.brand || '—'
      const m = new markerLib.AdvancedMarkerElement({
        map,
        position: p,
        content: stationNode(p.id, title),
        title,
        zIndex: p.id === props.selected ? 100000 : 50000,
        gmpClickable: true,
      })
      m.addListener('click', () => emit('select', p.id))
      markers.push(m)
    }
  }
  // While anything is still clustered the singles are scattered leftovers, not a useful list.
  emit('points', points.some((p) => p.type === 'cluster') ? [] : stations, total)
}

function placeMe(): void {
  if (meMarker) meMarker.map = null
  meMarker = null
  if (!map || !markerLib || !props.me) return
  const node = document.createElement('div')
  node.className = 'fsm-me'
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

/** Center on one station close enough to see it as a pin. */
function focus(lat: number, lng: number): void {
  if (!map) return
  map.panTo({ lat, lng })
  if ((map.getZoom() ?? 0) < 14) map.setZoom(14)
}
defineExpose({ focus })

onMounted(init)
watch(() => props.filters.country, jump)
watch(() => [props.filters.fuel, props.filters.brand], fetchPoints)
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
  <div class="fsm">
    <div v-if="hasMapsKey && !failed" ref="el" class="fsm__map" />
    <div v-else class="fsm__none">Google Maps</div>
  </div>
</template>

<style scoped>
.fsm {
  position: relative;
  height: 100%;
  min-height: 420px;
  overflow: hidden;
  background: var(--nested-bg);
}
.fsm__map {
  position: absolute;
  inset: 0;
}
.fsm__none {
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
.fsm-cluster {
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
.fsm-cluster:hover {
  transform: translateY(50%) scale(1.08);
}
.fsm-pin {
  position: relative;
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border: 2px solid #fff;
  border-radius: 50%;
  background: var(--chart-2);
  color: #fff;
  box-shadow: 0 2px 6px rgb(17 24 39 / 0.3);
  transform: translateY(50%);
  cursor: pointer;
  transition: transform 0.12s ease;
}
.fsm-pin:hover {
  transform: translateY(50%) scale(1.12);
}
.fsm-pin--on {
  background: var(--chart-1);
  box-shadow:
    0 0 0 3px #fff,
    0 0 0 6px var(--chart-1),
    0 4px 12px rgb(17 24 39 / 0.35);
}
.fsm-tip {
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
.fsm-pin:hover .fsm-tip,
.fsm-pin--on .fsm-tip {
  opacity: 1;
}
.fsm-me {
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
