<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * Weekly columns, one or two series side by side, one y-axis. Hovering a
 * week shows every series' value for it. Colors come in as CSS variables so
 * dark mode picks its own steps.
 */
const props = defineProps<{
  weeks: string[]
  series: { key: string; label: string; color: string; values: number[] }[]
  format: (n: number) => string
  weekLabel: (week: string) => string
  /** Longer label for the hover card; falls back to weekLabel. */
  tooltipLabel?: (week: string) => string
  height?: number
}>()

const box = ref<HTMLElement>()
const width = ref(600)
let observer: ResizeObserver | undefined
onMounted(() => {
  observer = new ResizeObserver(([e]) => (width.value = Math.max(260, e.contentRect.width)))
  if (box.value) observer.observe(box.value)
})
onBeforeUnmount(() => observer?.disconnect())

const H = computed(() => props.height ?? 240)
const pad = { top: 12, right: 8, bottom: 26, left: 44 }
const plotW = computed(() => width.value - pad.left - pad.right)
const plotH = computed(() => H.value - pad.top - pad.bottom)

/** 0 · half · a clean top above the biggest value. */
const top = computed(() => {
  const max = Math.max(0, ...props.series.flatMap((s) => s.values))
  if (max === 0) return 4
  const mag = 10 ** Math.floor(Math.log10(max))
  const step = [1, 2, 5, 10].map((m) => m * mag).find((v) => v * 2 >= max) ?? 10 * mag
  return step * 2
})
const ticks = computed(() => [0, top.value / 2, top.value])
const y = (v: number) => pad.top + plotH.value - (v / top.value) * plotH.value

const band = computed(() => plotW.value / Math.max(1, props.weeks.length))
const barW = computed(() => Math.min(24, (band.value * 0.62 - 2 * (props.series.length - 1)) / props.series.length))
const groupW = computed(() => barW.value * props.series.length + 2 * (props.series.length - 1))
const x0 = (i: number) => pad.left + i * band.value + (band.value - groupW.value) / 2

/** Column with a 4px rounded top, square at the baseline. */
function column(x: number, v: number): string {
  const h = Math.max(0, y(0) - y(v))
  if (h === 0) return ''
  const r = Math.min(4, h, barW.value / 2)
  const b = y(0)
  const t = b - h
  return `M${x},${b} V${t + r} Q${x},${t} ${x + r},${t} H${x + barW.value - r} Q${x + barW.value},${t} ${x + barW.value},${t + r} V${b} Z`
}

const hover = ref<number | null>(null)
/** Beside the hovered week (right side, or left near the edge) so it never covers the columns. */
const tipStyle = computed(() => {
  if (hover.value === null) return {}
  const right = pad.left + (hover.value + 1) * band.value + 6
  return right + 170 < width.value
    ? { left: `${right}px` }
    : { left: `${pad.left + hover.value * band.value - 6}px`, transform: 'translateX(-100%)' }
})
/** Skip labels when columns get narrow so they never collide (every 2nd, 3rd…). */
const labelEvery = computed(() => Math.max(1, Math.ceil(44 / band.value)))
</script>

<template>
  <div ref="box" class="chart" @mouseleave="hover = null">
    <svg :width="width" :height="H" role="img" :aria-label="series.map((s) => s.label).join(', ')">
      <g class="grid">
        <g v-for="t in ticks" :key="t">
          <line :x1="pad.left" :x2="width - pad.right" :y1="y(t)" :y2="y(t)" :class="{ base: t === 0 }" />
          <text :x="pad.left - 8" :y="y(t)" dy="0.32em" text-anchor="end">{{ format(t) }}</text>
        </g>
      </g>
      <rect
        v-if="hover !== null"
        class="hover-band"
        :x="pad.left + hover * band"
        :y="pad.top"
        :width="band"
        :height="plotH"
        rx="6"
      />
      <g v-for="(w, i) in weeks" :key="w">
        <path v-for="(s, k) in series" :key="s.key" :d="column(x0(i) + k * (barW + 2), s.values[i] ?? 0)" :style="{ fill: s.color }" />
        <text v-if="i % labelEvery === (weeks.length - 1) % labelEvery" class="x" :x="pad.left + (i + 0.5) * band" :y="H - 6" text-anchor="middle">
          {{ weekLabel(w) }}
        </text>
        <rect class="hit" :x="pad.left + i * band" :y="pad.top" :width="band" :height="plotH" @mouseenter="hover = i" />
      </g>
    </svg>

    <div v-if="hover !== null" class="tip" :style="tipStyle">
      <b>{{ (tooltipLabel ?? weekLabel)(weeks[hover]) }}</b>
      <span v-for="s in series" :key="s.key" class="tip__row">
        <i :style="{ background: s.color }" />{{ s.label }}<b>{{ format(s.values[hover] ?? 0) }}</b>
      </span>
    </div>
  </div>
</template>

<style scoped>
.chart {
  position: relative;
  width: 100%;
}
svg {
  display: block;
}
.grid line {
  stroke: var(--border);
  stroke-width: 1;
  shape-rendering: crispEdges;
}
.grid line.base {
  stroke: var(--border-strong);
}
.grid text,
.x {
  fill: var(--text-soft);
  font-size: 11.5px;
  font-variant-numeric: tabular-nums;
}
.hover-band {
  fill: var(--surface-muted);
}
.hit {
  fill: transparent;
  cursor: crosshair;
}
.tip {
  position: absolute;
  top: 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 150px;
  padding: 9px 12px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface);
  box-shadow: var(--shadow-md);
  font-size: 12.5px;
  pointer-events: none;
}
.tip__row {
  display: flex;
  align-items: center;
  gap: 6px;
  color: var(--text-muted);
}
.tip__row i {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}
.tip__row b {
  margin-left: auto;
  padding-left: 12px;
  color: var(--text);
}
</style>
