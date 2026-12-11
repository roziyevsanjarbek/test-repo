<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ArrowRight, MapLocation } from '@element-plus/icons-vue'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'

/**
 * Listings on a map: cargo as box pins, transport offers as truck pins
 * (ids in `mine` in green). The server answers only for the visible area
 * and pre-groups wide views; here points close together on screen are
 * merged again (~64 px) so pins never pile up. A side list shows the single
 * listings in view; a stack of listings at one spot opens as a list there.
 */
export type MapPoint =
  | { type: 'cluster'; lat: number; lng: number; count: number }
  | { type: 'pin'; id: number; lat: number; lng: number; title: string; subtitle?: string | null; price?: string | null }
export type MapPin = Extract<MapPoint, { type: 'pin' }>
export interface Bbox {
  min_lat: number
  max_lat: number
  min_lng: number
  max_lng: number
}

const props = defineProps<{
  kind: 'cargo' | 'truck'
  fetcher: (bbox: Bbox, zoom: number, signal: AbortSignal) => Promise<MapPoint[]>
  /** Changes when the filters change — the visible area is fetched again. */
  refreshKey: string
  selected: number | null
  /** Ids drawn as "yours". */
  mine?: Set<number>
  /** Legend text for the pins; defaults to the kind's name. */
  legend?: string
}>()
const emit = defineEmits<{ select: [id: number] }>()
const { t } = useI18n()

const el = ref<HTMLElement | null>(null)
const failed = ref(false)
const busy = ref(false)
let map: google.maps.Map | null = null
let markerLib: google.maps.MarkerLibrary | null = null
let markers: google.maps.marker.AdvancedMarkerElement[] = []
let controller: AbortController | null = null
let idleTimer: number | undefined
let lastPoints: MapPoint[] = []

const inView = ref<MapPin[]>([])
const total = ref(0)
/** Pins of a stack the user opened; null = everything in view. */
const stack = ref<number[] | null>(null)
const listed = computed(() => (stack.value ? inView.value.filter((p) => stack.value!.includes(p.id)) : inView.value))
/** Listings in view that are only known as a server group (no ids yet). */
const grouped = computed(() => Math.max(0, total.value - inView.value.length))

const ICON = {
  cargo:
    'M12 2.2 3.2 6.6v10.8L12 21.8l8.8-4.4V6.6L12 2.2zm0 2.1 6.3 3.2L12 10.6 5.7 7.5 12 4.3zM5 9.1l6 3v7.3l-6-3V9.1zm8 10.4v-7.3l6-3v7.3l-6 3z',
  truck:
    'M2 6.2C2 5.5 2.5 5 3.2 5h10.6c.7 0 1.2.5 1.2 1.2V8h3.3c.4 0 .7.2.9.5l2.6 3.4c.1.2.2.4.2.7V16.8c0 .7-.5 1.2-1.2 1.2h-1.1a2.8 2.8 0 0 1-5.5 0H9.6a2.8 2.8 0 0 1-5.5 0H3.2c-.7 0-1.2-.5-1.2-1.2V6.2zM15 10v3h4.7l-2.2-3H15zM6.9 19.3a1.3 1.3 0 1 0 0-2.6 1.3 1.3 0 0 0 0 2.6zm9.9 0a1.3 1.3 0 1 0 0-2.6 1.3 1.3 0 0 0 0 2.6z',
}
const svg = (size: number) =>
  `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="currentColor" aria-hidden="true"><path d="${ICON[props.kind]}"/></svg>`

/* ---------- client-side merge ---------- */
type Group = { lat: number; lng: number; count: number; pins: MapPin[]; partial: boolean; x: number; y: number }
const RADIUS = 64

function project(lat: number, lng: number, zoom: number): { x: number; y: number } {
  const scale = 256 * 2 ** zoom
  const s = Math.min(Math.max(Math.sin((lat * Math.PI) / 180), -0.9999), 0.9999)
  return { x: ((lng + 180) / 360) * scale, y: (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * scale }
}

function merge(points: MapPoint[], zoom: number): Group[] {
  const sorted = [...points].sort((a, b) => (b.type === 'cluster' ? b.count : 1) - (a.type === 'cluster' ? a.count : 1))
  const groups: Group[] = []
  for (const p of sorted) {
    const n = p.type === 'cluster' ? p.count : 1
    const { x, y } = project(p.lat, p.lng, zoom)
    const near = groups.find((g) => Math.hypot(g.x - x, g.y - y) < RADIUS)
    if (near) {
      near.lat = (near.lat * near.count + p.lat * n) / (near.count + n)
      near.lng = (near.lng * near.count + p.lng * n) / (near.count + n)
      near.count += n
      if (p.type === 'pin') near.pins.push(p)
      else near.partial = true
    } else {
      groups.push({ lat: p.lat, lng: p.lng, count: n, pins: p.type === 'pin' ? [p] : [], partial: p.type === 'cluster', x, y })
    }
  }
  return groups
}

/* ---------- markers ---------- */
function pinNode(p: MapPin): HTMLElement {
  const node = document.createElement('div')
  const mine = props.mine?.has(p.id)
  node.className = `mm-pin mm-pin--${props.kind}${mine ? ' mm-pin--mine' : ''}${p.id === props.selected ? ' mm-pin--on' : ''}`
  node.innerHTML = `<span class="mm-pin__head">${svg(20)}</span><span class="mm-pin__tail"></span>`
  const tip = document.createElement('span')
  tip.className = 'mm-pin__tip'
  const b = document.createElement('b')
  b.textContent = p.title
  tip.appendChild(b)
  const line = [p.subtitle, p.price].filter(Boolean).join(' · ')
  if (line) {
    const s = document.createElement('span')
    s.textContent = line
    tip.appendChild(s)
  }
  node.appendChild(tip)
  return node
}
function clusterNode(g: Group): HTMLElement {
  const node = document.createElement('div')
  const size = Math.round(40 + Math.min(18, Math.log10(g.count) * 10))
  node.className = `mm-cl mm-cl--${props.kind}`
  node.style.setProperty('--s', `${size}px`)
  node.innerHTML = `<span class="mm-cl__icon">${svg(13)}</span>`
  const b = document.createElement('b')
  b.textContent = g.count >= 1000 ? `${(g.count / 1000).toFixed(1)}k` : String(g.count)
  node.appendChild(b)
  return node
}

function draw(points: MapPoint[]): void {
  lastPoints = points
  for (const m of markers) m.map = null
  markers = []
  if (!map || !markerLib) return
  const zoom = Math.round(map.getZoom() ?? 4)
  const groups = merge(points, zoom)
  const pins: MapPin[] = []
  let count = 0

  for (const g of groups) {
    count += g.count
    if (g.count === 1 && g.pins.length === 1) {
      const p = g.pins[0]!
      pins.push(p)
      const m = new markerLib.AdvancedMarkerElement({
        map,
        position: { lat: p.lat, lng: p.lng },
        content: pinNode(p),
        title: p.title,
        zIndex: p.id === props.selected ? 100000 : props.mine?.has(p.id) ? 60000 : 50000,
        gmpClickable: true,
      })
      m.addListener('click', () => emit('select', p.id))
      markers.push(m)
      continue
    }
    pins.push(...g.pins)
    const m = new markerLib.AdvancedMarkerElement({ map, position: { lat: g.lat, lng: g.lng }, content: clusterNode(g), zIndex: g.count, gmpClickable: true })
    m.addListener('click', () => openGroup(g))
    markers.push(m)
  }
  inView.value = pins.sort((a, b) => a.title.localeCompare(b.title))
  total.value = count
  if (stack.value && !stack.value.some((id) => inView.value.some((p) => p.id === id))) stack.value = null
}

/** Zoom into a group; one that can't split any more (same spot) opens as a list. */
function openGroup(g: Group): void {
  if (!map) return
  const zoom = map.getZoom() ?? 4
  const spread = g.pins.length > 1 && g.pins.some((p) => Math.abs(p.lat - g.pins[0]!.lat) > 1e-5 || Math.abs(p.lng - g.pins[0]!.lng) > 1e-5)
  if (!g.partial && g.pins.length > 1 && (!spread || zoom >= 15)) {
    stack.value = g.pins.map((p) => p.id)
    return
  }
  if (!g.partial && spread) {
    const bounds = new google.maps.LatLngBounds()
    for (const p of g.pins) bounds.extend({ lat: p.lat, lng: p.lng })
    map.fitBounds(bounds, 80)
    return
  }
  map.panTo({ lat: g.lat, lng: g.lng })
  map.setZoom(Math.min(16, zoom + 2))
}

async function fetchPoints(): Promise<void> {
  if (!map) return
  const b = map.getBounds()
  if (!b) return
  const ne = b.getNorthEast()
  const sw = b.getSouthWest()
  const wraps = sw.lng() > ne.lng()
  controller?.abort()
  controller = new AbortController()
  busy.value = true
  try {
    const points = await props.fetcher(
      { min_lat: Math.max(-90, sw.lat()), max_lat: Math.min(90, ne.lat()), min_lng: wraps ? -180 : sw.lng(), max_lng: wraps ? 180 : ne.lng() },
      Math.round(map.getZoom() ?? 4),
      controller.signal,
    )
    draw(points)
    busy.value = false
  } catch (e) {
    if ((e as { name?: string }).name !== 'CanceledError') busy.value = false
  }
}

async function init(): Promise<void> {
  if (!hasMapsKey || !el.value) return
  try {
    const { maps, marker } = await loadGoogleMaps()
    if (!el.value) return
    markerLib = marker
    map = new maps.Map(el.value, {
      center: { lat: 44, lng: 64 },
      zoom: 4,
      mapId: MAP_ID,
      disableDefaultUI: true,
      zoomControl: true,
      fullscreenControl: true,
      gestureHandling: 'greedy',
      colorScheme: document.documentElement.classList.contains('dark') ? 'DARK' : 'LIGHT',
    })
    map.addListener('idle', () => {
      window.clearTimeout(idleTimer)
      idleTimer = window.setTimeout(fetchPoints, 150)
    })
  } catch {
    failed.value = true
  }
}

function pick(p: MapPin): void {
  emit('select', p.id)
  if (map && (map.getZoom() ?? 0) < 9) {
    map.panTo({ lat: p.lat, lng: p.lng })
  }
}

onMounted(init)
watch(() => props.refreshKey, () => {
  stack.value = null
  fetchPoints()
})
watch(() => [props.selected, props.mine], () => draw(lastPoints))
onBeforeUnmount(() => {
  controller?.abort()
  window.clearTimeout(idleTimer)
  for (const m of markers) m.map = null
  map = null
})
</script>

<template>
  <div class="mm">
    <div class="mm__map">
      <div v-if="hasMapsKey && !failed" ref="el" class="mm__canvas" />
      <div v-else class="mm__none">Google Maps</div>
      <div class="mm__legend">
        <span><i class="lg" :class="`lg--${kind}`" />{{ legend ?? t(`carrier.market_map.legend.${kind}`) }}</span>
        <span v-if="mine"><i class="lg lg--mine" />{{ t('carrier.market_map.legend.mine') }}</span>
      </div>
    </div>

    <aside class="mm__side">
      <p class="mm__head">
        <span v-if="stack">{{ t('carrier.market_map.stack', { n: listed.length }) }}</span>
        <span v-else>{{ t('carrier.market_map.in_view', { n: total }) }}</span>
        <button v-if="stack" type="button" class="link" @click="stack = null">{{ t('carrier.market_map.show_all') }}</button>
        <span v-else-if="busy" class="spin" />
      </p>
      <ol v-if="listed.length" class="mm__list">
        <li v-for="p in listed" :key="p.id">
          <button type="button" class="row" :class="{ 'row--on': selected === p.id }" @click="pick(p)">
            <span class="row__icon" :class="[`row__icon--${kind}`, { 'row__icon--mine': mine?.has(p.id) }]" v-html="svg(16)" />
            <span class="row__main">
              <b>{{ p.title }}</b>
              <small v-if="p.subtitle">{{ p.subtitle }}</small>
            </span>
            <span v-if="p.price" class="row__price">{{ p.price }}</span>
            <el-icon class="row__go"><ArrowRight /></el-icon>
          </button>
        </li>
      </ol>
      <p v-if="!stack && listed.length && grouped" class="mm__more">{{ t('carrier.market_map.grouped', { n: grouped }) }}</p>
      <div v-if="!listed.length" class="mm__hint">
        <el-icon :size="26"><MapLocation /></el-icon>
        <p>{{ total ? t('carrier.market_map.zoom_in') : t('carrier.market_map.empty') }}</p>
      </div>
    </aside>
  </div>
</template>

<style scoped>
.mm {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  height: 100%;
  min-height: 520px;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.mm__map {
  position: relative;
  min-height: 0;
  background: var(--surface-muted);
}
.mm__canvas {
  position: absolute;
  inset: 0;
}
.mm__none {
  display: grid;
  place-items: center;
  height: 100%;
  color: var(--text-soft);
}
.mm__legend {
  position: absolute;
  bottom: 24px;
  left: 10px;
  display: flex;
  gap: 12px;
  padding: 6px 10px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: color-mix(in srgb, var(--surface) 92%, transparent);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.mm__legend span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.lg {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}
/* The legend dots mirror the solid pins drawn on the map (fixed colours). */
.lg--cargo {
  background: #ea580c;
}
.lg--truck {
  background: #2563eb;
}
.lg--mine {
  background: #16a34a;
}
.mm__side {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-left: 1px solid var(--border);
}
.mm__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin: 0;
  padding: 12px 16px 8px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.link {
  border: 0;
  background: none;
  color: var(--accent-text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}
.spin {
  width: 14px;
  height: 14px;
  border: 2px solid var(--border);
  border-top-color: var(--el-color-primary);
  border-radius: 50%;
  animation: mm-spin 0.8s linear infinite;
}
@keyframes mm-spin {
  to {
    transform: rotate(360deg);
  }
}
.mm__list {
  flex: 1;
  margin: 0;
  padding: 0 8px 10px;
  overflow-y: auto;
  list-style: none;
}
.row {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 8px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.row:hover {
  background: var(--nested-hover);
}
.row--on {
  background: var(--brand-50);
}
.row__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  color: var(--tone-blue-ico-fg);
  background: var(--tone-blue-ico-bg);
}
.row__icon--cargo {
  color: var(--tone-orange-ico-fg);
  background: var(--tone-orange-ico-bg);
}
.row__icon--mine {
  color: var(--tone-green-ico-fg);
  background: var(--tone-green-ico-bg);
}
.row__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.row__main b,
.row__main small {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.row__main b {
  font-size: 13px;
  font-weight: 500;
}
.row__main small {
  font-size: 12px;
  color: var(--text-soft);
}
.row__price {
  flex: none;
  font-size: 12px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
.row__go {
  flex: none;
  color: var(--text-soft);
}
.mm__more {
  margin: 0;
  padding: 8px 16px 12px;
  border-top: 1px solid var(--border);
  font-size: 12px;
  color: var(--text-soft);
}
.mm__hint {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 24px;
  color: var(--text-soft);
  text-align: center;
  font-size: 13px;
}
.mm__hint .el-icon {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.mm__hint p {
  margin: 0;
  max-width: 220px;
}
@media (max-width: 900px) {
  .mm {
    grid-template-columns: 1fr;
    grid-template-rows: 440px auto;
    height: auto;
  }
  .mm__side {
    max-height: 360px;
    border-left: 0;
    border-top: 1px solid var(--border);
  }
}
</style>

<style>
/* Marker DOM lives inside Google's map, outside this component's scope. */
.mm-pin {
  --c2: #2563eb;
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  cursor: pointer;
  filter: drop-shadow(0 3px 6px rgb(15 23 42 / 0.3));
  transition: transform 0.15s ease;
  transform-origin: 50% 100%;
}
.mm-pin--cargo {
  --c2: #ea580c;
}
.mm-pin--mine {
  --c2: #16a34a;
}
.mm-pin__head {
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  border: 2.5px solid #fff;
  border-radius: 50%;
  background: var(--c2);
  color: #fff;
}
.mm-pin__tail {
  width: 10px;
  height: 10px;
  margin-top: -6px;
  border-right: 2.5px solid #fff;
  border-bottom: 2.5px solid #fff;
  background: var(--c2);
  transform: rotate(45deg);
}
.mm-pin:hover {
  transform: scale(1.12);
}
.mm-pin--on {
  transform: scale(1.18);
}
.mm-pin--on .mm-pin__head {
  box-shadow:
    0 0 0 4px #fff,
    0 0 0 7px var(--c2);
}
.mm-pin__tip {
  position: absolute;
  bottom: calc(100% + 8px);
  left: 50%;
  display: flex;
  flex-direction: column;
  gap: 1px;
  max-width: 260px;
  padding: 6px 10px;
  border-radius: 8px;
  background: #111827;
  color: #fff;
  font: 500 12px/1.35 var(--font-sans, system-ui, sans-serif);
  white-space: nowrap;
  transform: translateX(-50%);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.12s ease;
}
.mm-pin__tip b {
  overflow: hidden;
  font-weight: 500;
  text-overflow: ellipsis;
}
.mm-pin__tip span {
  color: #d1d5db;
}
.mm-pin:hover .mm-pin__tip,
.mm-pin--on .mm-pin__tip {
  opacity: 1;
}
.mm-cl {
  --c2: #2563eb;
  position: relative;
  display: grid;
  place-items: center;
  width: var(--s);
  height: var(--s);
  border: 3px solid #fff;
  border-radius: 50%;
  background: var(--c2);
  color: #fff;
  box-shadow:
    0 0 0 6px color-mix(in srgb, var(--c2) 22%, transparent),
    0 3px 10px rgb(15 23 42 / 0.3);
  transform: translateY(50%);
  cursor: pointer;
  transition: transform 0.15s ease;
}
.mm-cl--cargo {
  --c2: #ea580c;
}
.mm-cl:hover {
  transform: translateY(50%) scale(1.08);
}
.mm-cl b {
  font: 600 13px/1 var(--font-sans, system-ui, sans-serif);
  font-variant-numeric: tabular-nums;
}
.mm-cl__icon {
  position: absolute;
  top: -6px;
  right: -6px;
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #fff;
  color: var(--c2);
  box-shadow: 0 1px 4px rgb(15 23 42 / 0.25);
}
</style>
