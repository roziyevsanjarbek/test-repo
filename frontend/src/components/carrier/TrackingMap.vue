<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'

interface Point {
  lat: number
  lng: number
}

/**
 * A trip on a map: pickup (A), delivery (B), the driver's live position and
 * the path through the points the driver reported at each step.
 */
const props = defineProps<{
  from: Point | null
  to: Point | null
  driver: Point | null
  /** Positions recorded with each status step, in order. */
  path: Point[]
  driverName?: string | null
}>()

const el = ref<HTMLElement | null>(null)
const failed = ref(false)
let map: google.maps.Map | null = null
let overlays: { setMap: (m: google.maps.Map | null) => void }[] = []
let markers: google.maps.marker.AdvancedMarkerElement[] = []
let fitted = false

function pin(label: string, color: string): HTMLElement {
  const node = document.createElement('div')
  node.className = 'tm-pin'
  node.style.setProperty('--c', color)
  const text = document.createElement('span')
  text.style.transform = 'rotate(45deg)'
  text.textContent = label
  node.appendChild(text)
  return node
}
function truck(name?: string | null): HTMLElement {
  const node = document.createElement('div')
  node.className = 'tm-truck'
  node.innerHTML =
    '<span class="tm-truck__pulse"></span><span class="tm-truck__icon">' +
    '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M3 5h11v9h1.5l2-4H20l2 3v4h-2a2.5 2.5 0 0 1-5 0H9a2.5 2.5 0 0 1-5 0H3V5zm3.5 13a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm11 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg></span>'
  if (name) {
    const tag = document.createElement('span')
    tag.className = 'tm-truck__name'
    tag.textContent = name
    node.appendChild(tag)
  }
  return node
}

async function draw(): Promise<void> {
  if (!hasMapsKey || !el.value) return
  try {
    const { maps, marker } = await loadGoogleMaps()
    if (!map) {
      map = new maps.Map(el.value, {
        center: props.driver ?? props.from ?? { lat: 41.3, lng: 69.24 },
        zoom: 6,
        mapId: MAP_ID,
        disableDefaultUI: true,
        zoomControl: true,
        fullscreenControl: true,
        gestureHandling: 'cooperative',
      })
    }
    for (const m of markers) m.map = null
    for (const o of overlays) o.setMap(null)
    markers = []
    overlays = []

    const bounds = new google.maps.LatLngBounds()
    const add = (position: Point, content: HTMLElement, z = 1) => {
      markers.push(new marker.AdvancedMarkerElement({ map, position, content, zIndex: z }))
      bounds.extend(position)
    }
    if (props.from) add(props.from, pin('A', 'var(--chart-1)'))
    if (props.to) add(props.to, pin('B', 'var(--chart-2)'))

    // Travelled: start → reported steps → driver now. Remaining: driver → destination (dashed).
    const travelled = [props.from, ...props.path, props.driver].filter(Boolean) as Point[]
    if (travelled.length > 1) {
      overlays.push(new maps.Polyline({ map, path: travelled, strokeColor: '#0284c7', strokeWeight: 4, strokeOpacity: 0.9 }))
    }
    const last = props.driver ?? props.path[props.path.length - 1] ?? props.from
    if (last && props.to) {
      overlays.push(
        new maps.Polyline({
          map,
          path: [last, props.to],
          strokeOpacity: 0,
          icons: [{ icon: { path: 'M 0,-1 0,1', strokeOpacity: 0.7, strokeColor: '#6b7280', scale: 3 }, offset: '0', repeat: '14px' }],
        }),
      )
    }
    for (const p of props.path) {
      overlays.push(new maps.Circle({ map, center: p, radius: 1500, strokeWeight: 0, fillColor: '#0284c7', fillOpacity: 0.5 }))
    }
    if (props.driver) add(props.driver, truck(props.driverName), 10)

    // Fit once; later refreshes keep whatever the user zoomed to.
    if (!fitted && !bounds.isEmpty()) {
      map.fitBounds(bounds, 60)
      fitted = true
    }
  } catch {
    failed.value = true
  }
}

function focusDriver(): void {
  if (map && props.driver) {
    map.panTo(props.driver)
    map.setZoom(12)
  }
}
defineExpose({ focusDriver })

onMounted(draw)
watch(() => [props.from, props.to, props.driver, props.path], draw, { deep: true })
onBeforeUnmount(() => {
  for (const m of markers) m.map = null
  for (const o of overlays) o.setMap(null)
  map = null
})
</script>

<template>
  <div class="tm">
    <div v-if="hasMapsKey && !failed" ref="el" class="tm__map" />
    <div v-else class="tm__none">Google Maps</div>
  </div>
</template>

<style scoped>
.tm {
  position: relative;
  overflow: hidden;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--nested-bg);
}
.tm__map {
  height: 340px;
}
.tm__none {
  display: grid;
  place-items: center;
  height: 160px;
  font-size: 13px;
  color: var(--text-soft);
}
</style>

<style>
/* Map markers live in the map's DOM: solid, fixed colours so they stay legible on any tiles. */
.tm-pin {
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 50% 50% 50% 0;
  transform: rotate(-45deg);
  background: var(--c);
  color: #fff;
  font: 600 13px var(--font-sans, system-ui, sans-serif);
  box-shadow: 0 4px 10px rgb(0 0 0 / 0.25);
}
.tm-truck {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.tm-truck__icon {
  position: relative;
  z-index: 1;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 3px solid #fff;
  border-radius: 50%;
  background: #dc2626;
  color: #fff;
  box-shadow: 0 4px 12px rgb(0 0 0 / 0.3);
}
.tm-truck__pulse {
  position: absolute;
  top: 0;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgb(220 38 38 / 0.35);
  animation: tm-pulse 1.8s ease-out infinite;
}
.tm-truck__name {
  margin-top: 4px;
  padding: 2px 8px;
  border-radius: 6px;
  background: #111827;
  color: #fff;
  font: 500 11px var(--font-sans, system-ui, sans-serif);
  white-space: nowrap;
}
@keyframes tm-pulse {
  from {
    transform: scale(1);
    opacity: 1;
  }
  to {
    transform: scale(2.6);
    opacity: 0;
  }
}
</style>
