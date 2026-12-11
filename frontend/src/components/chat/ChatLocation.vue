<script lang="ts">
/** Static Maps answered with an error once on this page (API not enabled for the key). */
let staticBroken = false
</script>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { Location } from '@element-plus/icons-vue'
import { hasMapsKey, loadGoogleMaps, MAP_ID } from '@/composables/useGoogleMaps'

/**
 * A shared location in a message, linking to Google Maps. Shows a Static Maps
 * snapshot; where that API is not enabled for the key it draws a small
 * still JS map instead (only once the message scrolls into view), and falls
 * back to a plain card when there is no map at all.
 */
const props = defineProps<{ lat: number; lng: number; mine?: boolean }>()

const KEY = import.meta.env.VITE_GOOGLE_MAPS_API_KEY
const mode = ref<'static' | 'live' | 'none'>(KEY ? 'static' : 'none')
const box = ref<HTMLElement | null>(null)
const link = computed(() => `https://www.google.com/maps?q=${props.lat},${props.lng}`)
const image = computed(
  () => `https://maps.googleapis.com/maps/api/staticmap?center=${props.lat},${props.lng}&zoom=15&size=520x300&markers=color:red%7C${props.lat},${props.lng}&key=${KEY}`,
)
const coords = computed(() => `${props.lat.toFixed(5)}, ${props.lng.toFixed(5)}`)

let observer: IntersectionObserver | null = null

async function drawLive(): Promise<void> {
  if (!box.value) return
  try {
    const { maps, marker } = await loadGoogleMaps()
    const center = { lat: props.lat, lng: props.lng }
    const map = new maps.Map(box.value, {
      center,
      zoom: 14,
      mapId: MAP_ID,
      disableDefaultUI: true,
      gestureHandling: 'none',
      keyboardShortcuts: false,
      clickableIcons: false,
    })
    new marker.AdvancedMarkerElement({ map, position: center })
  } catch {
    mode.value = 'none'
  }
}

function onStaticFailed(): void {
  staticBroken = true
  if (!hasMapsKey) {
    mode.value = 'none'
    return
  }
  mode.value = 'live'
  // Each JS map load is billed — only draw the ones actually looked at.
  requestAnimationFrame(() => {
    if (!box.value) return
    observer = new IntersectionObserver((entries) => {
      if (entries.some((e) => e.isIntersecting)) {
        observer?.disconnect()
        observer = null
        drawLive()
      }
    })
    observer.observe(box.value)
  })
}

// Once one snapshot has failed, the rest go straight to the JS map (no doomed request first).
if (mode.value === 'static' && staticBroken) onStaticFailed()
onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <a :href="link" target="_blank" rel="noopener" class="loc" :class="{ 'loc--mine': mine }">
    <img v-if="mode === 'static'" :src="image" alt="" loading="lazy" class="loc__map" @error="onStaticFailed" />
    <div v-else-if="mode === 'live'" ref="box" class="loc__map loc__map--live" />
    <div v-else class="loc__fallback"><el-icon :size="34"><Location /></el-icon></div>
    <div class="loc__foot">
      <el-icon><Location /></el-icon>
      <div>
        <b>{{ $t('carrier.chat.kinds.location') }}</b>
        <span>{{ coords }}</span>
      </div>
    </div>
  </a>
</template>

<style scoped>
.loc {
  display: flex;
  flex-direction: column;
  width: 260px;
  max-width: 100%;
  overflow: hidden;
  border-radius: 10px;
  background: var(--surface-muted);
  color: inherit;
  text-decoration: none;
}
.loc--mine {
  background: rgb(255 255 255 / 0.14);
}
.loc__map {
  display: block;
  width: 100%;
  height: 150px;
  object-fit: cover;
}
.loc__map--live {
  /* The map is only a picture here; the whole card is the link. */
  pointer-events: none;
  background: var(--surface-muted);
}
.loc__fallback {
  display: grid;
  place-items: center;
  height: 110px;
  background: repeating-linear-gradient(45deg, color-mix(in srgb, var(--el-color-primary) 8%, transparent) 0 10px, transparent 10px 20px);
  color: var(--el-color-danger);
}
.loc__foot {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  font-size: 12.5px;
}
.loc__foot div {
  display: flex;
  flex-direction: column;
}
.loc__foot span {
  opacity: 0.75;
  font-size: 11.5px;
}
</style>
