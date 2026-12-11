<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'
import type { CheckpointOverviewRow } from '@/types/carrier'
import { loadLevel } from './load'

/**
 * Checkpoints as round pins: the number is the queue, the size grows with
 * it and the colour is the load step. Clicking a pin selects it.
 */
const props = defineProps<{
  checkpoints: CheckpointOverviewRow[]
  selected: number | null
  /** Changes when the filter changes — the map then re-fits to what is shown. */
  fitKey: string
  label: (row: CheckpointOverviewRow) => string
}>()
const emit = defineEmits<{ select: [id: number] }>()

const el = ref<HTMLElement | null>(null)
const failed = ref(false)
let map: google.maps.Map | null = null
let markers = new Map<number, google.maps.marker.AdvancedMarkerElement>()
let fittedFor: string | null = null

const placed = () => props.checkpoints.filter((c) => c.latitude !== null && c.longitude !== null)

function pin(row: CheckpointOverviewRow, max: number): HTMLElement {
  const node = document.createElement('div')
  // Phones show the whole region at a lower zoom, so the pins shrink to keep neighbours apart.
  const k = (el.value?.clientWidth ?? 800) < 600 ? 0.72 : 1
  const size = row.in_queue > 0 ? Math.round((26 + 22 * Math.sqrt(row.in_queue / Math.max(1, max))) * k) : 12
  node.className = `cpm cpm--${loadLevel(row.in_queue)}${row.id === props.selected ? ' cpm--on' : ''}`
  node.style.setProperty('--s', `${size}px`)

  const dot = document.createElement('span')
  dot.className = 'cpm__dot'
  if (row.in_queue > 0) dot.textContent = String(row.in_queue)
  node.appendChild(dot)

  const tip = document.createElement('span')
  tip.className = 'cpm__tip'
  tip.textContent = props.label(row)
  node.appendChild(tip)
  return node
}

async function draw(): Promise<void> {
  if (!hasMapsKey || !el.value) return
  try {
    const { maps, marker } = await loadGoogleMaps()
    if (!el.value) return
    if (!map) {
      map = new maps.Map(el.value, {
        center: { lat: 46, lng: 68 },
        zoom: 4,
        mapId: MAP_ID,
        disableDefaultUI: true,
        zoomControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
        colorScheme: document.documentElement.classList.contains('dark') ? 'DARK' : 'LIGHT',
      })
    }
    for (const m of markers.values()) m.map = null
    markers = new Map()

    const rows = placed()
    const max = Math.max(1, ...rows.map((r) => r.in_queue))
    const bounds = new google.maps.LatLngBounds()
    for (const row of rows) {
      const position = { lat: row.latitude!, lng: row.longitude! }
      const m = new marker.AdvancedMarkerElement({
        map,
        position,
        content: pin(row, max),
        title: props.label(row),
        // Small pins on top so a big neighbour never hides them; the selected one above all.
        zIndex: row.id === props.selected ? 100000 : 10000 - row.in_queue,
        gmpClickable: true,
      })
      m.addListener('click', () => emit('select', row.id))
      markers.set(row.id, m)
      bounds.extend(position)
    }

    if (fittedFor !== props.fitKey && rows.length) {
      // One pin would make fitBounds zoom to street level.
      if (rows.length === 1) {
        map.setCenter({ lat: rows[0]!.latitude!, lng: rows[0]!.longitude! })
        map.setZoom(9)
      } else {
        map.fitBounds(bounds, (el.value?.clientWidth ?? 800) < 600 ? 16 : 48)
      }
      fittedFor = props.fitKey
    }
  } catch {
    failed.value = true
  }
}

/** Bring one checkpoint into view without losing the overview zoom. */
function focus(id: number): void {
  const row = props.checkpoints.find((c) => c.id === id)
  if (!map || row?.latitude == null || row.longitude == null) return
  map.panTo({ lat: row.latitude, lng: row.longitude })
  if ((map.getZoom() ?? 0) < 7) map.setZoom(7)
}
defineExpose({ focus })

onMounted(draw)
watch(() => [props.checkpoints, props.selected, props.fitKey], draw)
onBeforeUnmount(() => {
  for (const m of markers.values()) m.map = null
  map = null
})
</script>

<template>
  <div class="cpmap">
    <div v-if="hasMapsKey && !failed" ref="el" class="cpmap__map" />
    <div v-else class="cpmap__none">Google Maps</div>
    <slot />
  </div>
</template>

<style scoped>
.cpmap {
  position: relative;
  height: 100%;
  min-height: 420px;
  overflow: hidden;
  background: var(--nested-bg);
}
.cpmap__map {
  position: absolute;
  inset: 0;
}
.cpmap__none {
  display: grid;
  place-items: center;
  height: 100%;
  min-height: 420px;
  color: var(--text-soft);
}
</style>

<style>
/* Marker DOM lives inside Google's map, outside this component's scope; the
   tone tokens still reach it through <html>. Pins stay solid with a white ring. */
.cpm {
  --c: var(--tone-neutral-ico-fg);
  --ink: #fff;
  position: relative;
  display: grid;
  place-items: center;
  transform: translateY(50%);
}
.cpm--low {
  --c: var(--tone-green-ico-fg);
}
.cpm--mid {
  --c: var(--tone-amber-ico-fg);
  --ink: #111827;
}
.cpm--high {
  --c: var(--tone-red-ico-fg);
}
/* Dark tones are the light 400 steps: dark numbers read better on them. */
html.dark .cpm {
  --ink: #111827;
}
.cpm__dot {
  display: grid;
  place-items: center;
  width: var(--s);
  height: var(--s);
  border: 2px solid #fff;
  border-radius: 50%;
  background: var(--c);
  color: var(--ink);
  font: 700 11.5px/1 var(--font-sans, system-ui), sans-serif;
  font-variant-numeric: tabular-nums;
  box-shadow: 0 2px 8px rgb(17 24 39 / 0.28);
  transition: transform 0.12s ease;
}
.cpm:hover .cpm__dot {
  transform: scale(1.12);
}
.cpm--on .cpm__dot {
  box-shadow:
    0 0 0 3px #fff,
    0 0 0 6px var(--chart-1),
    0 4px 14px rgb(17 24 39 / 0.35);
}
.cpm__tip {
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
.cpm:hover .cpm__tip,
.cpm--on .cpm__tip {
  opacity: 1;
}
</style>
