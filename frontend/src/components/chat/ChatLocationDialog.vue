<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { Aim, Location } from '@element-plus/icons-vue'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'

/**
 * Picks a point to send: starts at the browser's position (when allowed),
 * then a click or a drag of the pin moves it.
 */
const props = defineProps<{ open: boolean; sending?: boolean }>()
const emit = defineEmits<{ close: []; send: [point: { lat: number; lng: number }] }>()

const TASHKENT = { lat: 41.3111, lng: 69.2797 }
const el = ref<HTMLElement | null>(null)
const point = ref<{ lat: number; lng: number } | null>(null)
const locating = ref(false)
const geoError = ref('')
const mapFailed = ref(false)
let map: google.maps.Map | null = null
let pin: google.maps.marker.AdvancedMarkerElement | null = null

function place(p: { lat: number; lng: number }, pan = true): void {
  point.value = p
  if (pin) pin.position = p
  if (map && pan) map.panTo(p)
}

function locate(): void {
  geoError.value = ''
  if (!navigator.geolocation) {
    geoError.value = 'carrier.chat.loc.no_geo'
    return
  }
  locating.value = true
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      locating.value = false
      place({ lat: pos.coords.latitude, lng: pos.coords.longitude })
      map?.setZoom(16)
    },
    () => {
      locating.value = false
      geoError.value = 'carrier.chat.loc.denied'
    },
    { enableHighAccuracy: true, timeout: 10000 },
  )
}

async function init(): Promise<void> {
  await nextTick()
  if (!hasMapsKey || !el.value) {
    mapFailed.value = true
    return
  }
  try {
    const { maps, marker } = await loadGoogleMaps()
    const start = point.value ?? TASHKENT
    map = new maps.Map(el.value, { center: start, zoom: 13, mapId: MAP_ID, disableDefaultUI: true, zoomControl: true, gestureHandling: 'greedy' })
    pin = new marker.AdvancedMarkerElement({ map, position: start, gmpDraggable: true })
    pin.addListener('dragend', () => {
      const p = pin?.position as google.maps.LatLngLiteral | google.maps.LatLng | null
      if (p) place({ lat: typeof p.lat === 'function' ? p.lat() : p.lat, lng: typeof p.lng === 'function' ? p.lng() : p.lng }, false)
    })
    map.addListener('click', (e: google.maps.MapMouseEvent) => e.latLng && place({ lat: e.latLng.lat(), lng: e.latLng.lng() }))
    point.value ??= start
  } catch {
    mapFailed.value = true
  }
}

watch(
  () => props.open,
  (open) => {
    if (!open) return
    if (!map) init()
    locate()
  },
)
</script>

<template>
  <el-dialog :model-value="open" :title="$t('carrier.chat.loc.title')" width="620px" align-center append-to-body class="chat-loc" @close="emit('close')">
    <div class="picker">
      <div v-show="!mapFailed" ref="el" class="picker__map" />
      <div v-if="mapFailed" class="picker__nomap">
        <el-icon :size="34"><Location /></el-icon>
        <span>{{ $t('carrier.chat.loc.no_map') }}</span>
      </div>
      <el-button class="picker__me" :icon="Aim" :loading="locating" @click="locate">{{ $t('carrier.chat.loc.my_location') }}</el-button>
    </div>
    <p class="hint">
      <template v-if="geoError">{{ $t(geoError) }}</template>
      <template v-else>{{ $t('carrier.chat.loc.hint') }}</template>
    </p>
    <p v-if="point" class="coords">{{ point.lat.toFixed(5) }}, {{ point.lng.toFixed(5) }}</p>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :icon="Location" :disabled="!point" :loading="sending" @click="point && emit('send', point)">{{ $t('carrier.chat.loc.send') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.picker {
  position: relative;
}
.picker__map,
.picker__nomap {
  height: 360px;
  border-radius: 12px;
  overflow: hidden;
  background: var(--surface-muted);
}
.picker__nomap {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 20px;
  text-align: center;
  color: var(--text-muted);
}
.picker__me {
  position: absolute;
  left: 12px;
  bottom: 12px;
  box-shadow: var(--shadow-md);
}
.hint {
  margin: 10px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.coords {
  margin: 4px 0 0;
  font: 600 13px var(--font-mono, monospace);
}
</style>

<style>
@media (max-width: 660px) {
  .chat-loc {
    width: calc(100% - 24px) !important;
  }
}
</style>
