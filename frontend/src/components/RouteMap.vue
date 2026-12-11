<script setup lang="ts">
/**
 * Decorative map of CIS freight lanes: cities are placed by a simple
 * equirectangular projection of their real coordinates, lanes are curved
 * paths with a travelling dash so the panel feels alive.
 */
interface City {
  key: string
  lon: number
  lat: number
  label?: 'left' | 'right' | 'top' | 'bottom'
  hub?: boolean
}

const CITIES: City[] = [
  { key: 'minsk', lon: 27.56, lat: 53.9, label: 'left' },
  { key: 'moscow', lon: 37.62, lat: 55.75, label: 'top' },
  { key: 'kazan', lon: 49.11, lat: 55.79, label: 'top' },
  { key: 'novosibirsk', lon: 82.92, lat: 55.03, label: 'top' },
  { key: 'astana', lon: 71.43, lat: 51.13, label: 'right' },
  { key: 'almaty', lon: 76.89, lat: 43.24, label: 'right' },
  { key: 'bishkek', lon: 74.59, lat: 42.87, label: 'bottom' },
  { key: 'tashkent', lon: 69.24, lat: 41.3, label: 'left', hub: true },
  { key: 'dushanbe', lon: 68.79, lat: 38.56, label: 'bottom' },
  { key: 'ashgabat', lon: 58.38, lat: 37.95, label: 'bottom' },
  { key: 'baku', lon: 49.87, lat: 40.41, label: 'bottom' },
  { key: 'yerevan', lon: 44.51, lat: 40.18, label: 'left' },
]

const ROUTES: [string, string][] = [
  ['tashkent', 'moscow'],
  ['tashkent', 'almaty'],
  ['tashkent', 'astana'],
  ['tashkent', 'dushanbe'],
  ['tashkent', 'ashgabat'],
  ['tashkent', 'baku'],
  ['tashkent', 'kazan'],
  ['tashkent', 'novosibirsk'],
  ['moscow', 'minsk'],
  ['moscow', 'kazan'],
  ['almaty', 'novosibirsk'],
  ['almaty', 'bishkek'],
  ['baku', 'yerevan'],
  ['astana', 'moscow'],
]

const W = 420
const H = 280
const project = (c: City) => ({ x: (c.lon - 24) * 6.4 + 14, y: (57.5 - c.lat) * 11.4 + 18 })

const points = Object.fromEntries(CITIES.map((c) => [c.key, project(c)]))

const lanes = ROUTES.map(([from, to], i) => {
  const a = points[from]!
  const b = points[to]!
  const mx = (a.x + b.x) / 2
  const my = (a.y + b.y) / 2
  const dx = b.x - a.x
  const dy = b.y - a.y
  const len = Math.hypot(dx, dy)
  const bend = Math.min(40, len * 0.18) * (i % 2 ? 1 : -1)
  const cx = mx - (dy / len) * bend
  const cy = my + (dx / len) * bend
  return { id: `${from}-${to}`, d: `M${a.x},${a.y} Q${cx},${cy} ${b.x},${b.y}`, delay: (i * 0.37) % 3 }
})

function labelPos(c: City) {
  const p = points[c.key]!
  switch (c.label) {
    case 'left':
      return { x: p.x - 9, y: p.y + 4, anchor: 'end' }
    case 'right':
      return { x: p.x + 9, y: p.y + 4, anchor: 'start' }
    case 'bottom':
      return { x: p.x, y: p.y + 17, anchor: 'middle' }
    default:
      return { x: p.x, y: p.y - 10, anchor: 'middle' }
  }
}
</script>

<template>
  <svg class="map" :viewBox="`0 0 ${W} ${H}`" role="img" :aria-label="$t('brand.map_label')">
    <defs>
      <pattern id="map-dots" width="12" height="12" patternUnits="userSpaceOnUse">
        <circle cx="1.2" cy="1.2" r="1.2" fill="rgba(255,255,255,0.07)" />
      </pattern>
      <linearGradient id="lane-g" x1="0" x2="1">
        <stop offset="0" stop-color="#5b8cff" stop-opacity="0.15" />
        <stop offset="0.5" stop-color="#7da0fa" stop-opacity="0.55" />
        <stop offset="1" stop-color="#5b8cff" stop-opacity="0.15" />
      </linearGradient>
      <radialGradient id="hub-glow">
        <stop offset="0" stop-color="#f5a524" stop-opacity="0.55" />
        <stop offset="1" stop-color="#f5a524" stop-opacity="0" />
      </radialGradient>
    </defs>

    <rect :width="W" :height="H" fill="url(#map-dots)" />

    <g fill="none">
      <path v-for="lane in lanes" :key="lane.id" :d="lane.d" stroke="url(#lane-g)" stroke-width="1.2" />
      <path
        v-for="lane in lanes"
        :key="`${lane.id}-flow`"
        :d="lane.d"
        class="flow"
        :style="{ animationDelay: `-${lane.delay}s` }"
        stroke="#9fb9fb"
        stroke-width="1.6"
        stroke-linecap="round"
        pathLength="100"
        stroke-dasharray="6 94"
      />
    </g>

    <g v-for="c in CITIES" :key="c.key">
      <template v-if="c.hub">
        <circle :cx="points[c.key]!.x" :cy="points[c.key]!.y" r="22" fill="url(#hub-glow)" class="pulse" />
        <circle :cx="points[c.key]!.x" :cy="points[c.key]!.y" r="5" fill="#f5a524" stroke="#0b1430" stroke-width="2" />
      </template>
      <circle v-else :cx="points[c.key]!.x" :cy="points[c.key]!.y" r="3.2" fill="#c3d3fd" stroke="#0b1430" stroke-width="1.5" />
      <text
        :x="labelPos(c).x"
        :y="labelPos(c).y"
        :text-anchor="labelPos(c).anchor"
        class="label"
        :class="{ 'label--hub': c.hub }"
      >
        {{ $t(`cities.${c.key}`) }}
      </text>
    </g>
  </svg>
</template>

<style scoped>
.map {
  width: 100%;
  height: auto;
  display: block;
}
.flow {
  animation: flow 3.2s linear infinite;
}
.pulse {
  transform-box: fill-box;
  transform-origin: center;
  animation: pulse 2.6s ease-in-out infinite;
}
.label {
  font: 500 9.5px var(--font-sans);
  fill: rgba(226, 232, 255, 0.62);
  letter-spacing: 0.01em;
}
.label--hub {
  font-weight: 700;
  font-size: 10.5px;
  fill: #ffd28a;
}
@keyframes flow {
  from {
    stroke-dashoffset: 100;
  }
  to {
    stroke-dashoffset: 0;
  }
}
@keyframes pulse {
  0%,
  100% {
    transform: scale(0.75);
    opacity: 0.9;
  }
  50% {
    transform: scale(1.15);
    opacity: 0.4;
  }
}
@media (prefers-reduced-motion: reduce) {
  .flow,
  .pulse {
    animation: none;
  }
}
</style>
