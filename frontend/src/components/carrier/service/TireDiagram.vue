<script setup lang="ts">
import { computed } from 'vue'
import { Minus, Plus } from '@element-plus/icons-vue'
import type { ServiceItem, TirePlace, TireSide } from '@/types/carrier'
import { wheelLabel } from './service'

/**
 * The vehicle seen from above: click the wheels that got a tire. Axle 1 is
 * the steer axle; any axle can be switched between single and twin wheels.
 * The selection is the list of wheels (axle, side, outer/inner) — tire
 * brand and size are filled in by the parent.
 */
const props = defineProps<{ modelValue: ServiceItem[]; axles: number; twin: number[] }>()
const emit = defineEmits<{
  'update:modelValue': [items: ServiceItem[]]
  'update:axles': [n: number]
  'update:twin': [axles: number[]]
}>()

type Wheel = { axle: number | null; side: TireSide; place: TirePlace | null }
const key = (w: Wheel | ServiceItem) => `${w.axle ?? ''}|${w.side}|${w.place ?? ''}`
const selected = computed(() => new Set(props.modelValue.map(key)))

const W = 280
const ROW = 64
const TOP = 70
const height = computed(() => TOP + props.axles * ROW - 6)
const axleY = (i: number) => TOP + (i - 1) * ROW + 10

/** Wheels of one axle, left to right, with their x. */
function wheels(axle: number): (Wheel & { x: number })[] {
  if (props.twin.includes(axle)) {
    return [
      { axle, side: 'left', place: 'outer', x: 34 },
      { axle, side: 'left', place: 'inner', x: 56 },
      { axle, side: 'right', place: 'inner', x: W - 56 - 18 },
      { axle, side: 'right', place: 'outer', x: W - 34 - 18 },
    ]
  }
  return [
    { axle, side: 'left', place: null, x: 46 },
    { axle, side: 'right', place: null, x: W - 46 - 18 },
  ]
}

function toggle(w: Wheel): void {
  const k = key(w)
  const next = selected.value.has(k)
    ? props.modelValue.filter((i) => key(i) !== k)
    : [...props.modelValue, { axle: w.axle, side: w.side, place: w.place }]
  emit('update:modelValue', sort(next))
}

function sort(items: ServiceItem[]): ServiceItem[] {
  const order = (i: ServiceItem) => (i.side === 'spare' ? 999 : (i.axle ?? 0) * 10 + (i.side === 'left' ? 0 : 5) + (i.place === 'inner' ? 1 : 0))
  return [...items].sort((a, b) => order(a) - order(b))
}

/** Drops picks that no longer exist after the layout changed. */
function prune(axles: number, twin: number[]): void {
  const valid = new Set<string>(['|spare|'])
  for (let a = 1; a <= axles; a++) {
    const places: (TirePlace | null)[] = twin.includes(a) ? ['outer', 'inner'] : [null]
    for (const side of ['left', 'right'] as TireSide[]) for (const place of places) valid.add(key({ axle: a, side, place }))
  }
  const kept = props.modelValue.filter((i) => valid.has(key(i)))
  if (kept.length !== props.modelValue.length) emit('update:modelValue', kept)
}

function setAxles(n: number): void {
  const axles = Math.min(6, Math.max(2, n))
  const twin = props.twin.filter((a) => a <= axles)
  emit('update:axles', axles)
  emit('update:twin', twin)
  prune(axles, twin)
}
function toggleTwin(axle: number): void {
  const twin = props.twin.includes(axle) ? props.twin.filter((a) => a !== axle) : [...props.twin, axle].sort()
  emit('update:twin', twin)
  prune(props.axles, twin)
}

const spare = computed(() => selected.value.has('|spare|'))
function toggleSpare(): void {
  toggle({ axle: null, side: 'spare', place: null })
}
function selectAll(): void {
  const all: ServiceItem[] = []
  for (let a = 1; a <= props.axles; a++) for (const w of wheels(a)) all.push({ axle: w.axle, side: w.side, place: w.place })
  emit('update:modelValue', sort(all))
}
</script>

<template>
  <div class="td">
    <div class="td__controls">
      <span class="td__axles">
        {{ $t('carrier.service.tires.axles') }}
        <el-button :icon="Minus" size="small" circle :disabled="axles <= 2" @click="setAxles(axles - 1)" />
        <b>{{ axles }}</b>
        <el-button :icon="Plus" size="small" circle :disabled="axles >= 6" @click="setAxles(axles + 1)" />
      </span>
      <button type="button" class="link" @click="selectAll">{{ $t('carrier.service.tires.select_all') }}</button>
      <button v-if="modelValue.length" type="button" class="link" @click="emit('update:modelValue', [])">{{ $t('carrier.service.tires.clear') }}</button>
    </div>

    <svg :viewBox="`0 0 ${W} ${height}`" :width="W" :height="height" class="td__svg" role="group" :aria-label="$t('carrier.service.tires.diagram')">
      <!-- cab and frame -->
      <rect x="92" y="6" width="96" height="44" rx="12" class="td__cab" />
      <text x="140" y="33" text-anchor="middle" class="td__front">{{ $t('carrier.service.tires.front') }}</text>
      <line x1="118" :y1="50" x2="118" :y2="height - 4" class="td__rail" />
      <line x1="162" :y1="50" x2="162" :y2="height - 4" class="td__rail" />

      <g v-for="a in axles" :key="a">
        <line x1="60" :y1="axleY(a) + 20" :x2="W - 60" :y2="axleY(a) + 20" class="td__axle" />
        <g class="td__twin" role="button" tabindex="0" @click="toggleTwin(a)" @keydown.enter="toggleTwin(a)">
          <rect x="112" :y="axleY(a) + 9" width="56" height="22" rx="11" />
          <text x="140" :y="axleY(a) + 24" text-anchor="middle">{{ a }}{{ twin.includes(a) ? ' ×2' : '' }}</text>
        </g>
        <rect
          v-for="w in wheels(a)"
          :key="key(w)"
          :x="w.x"
          :y="axleY(a)"
          width="18"
          height="40"
          rx="5"
          class="td__wheel"
          :class="{ 'td__wheel--on': selected.has(key(w)) }"
          role="checkbox"
          tabindex="0"
          :aria-checked="selected.has(key(w))"
          :aria-label="wheelLabel(w)"
          @click="toggle(w)"
          @keydown.enter.prevent="toggle(w)"
          @keydown.space.prevent="toggle(w)"
        >
          <title>{{ wheelLabel(w) }}</title>
        </rect>
      </g>
    </svg>

    <div class="td__foot">
      <button type="button" class="spare" :class="{ 'spare--on': spare }" :aria-pressed="spare" @click="toggleSpare">
        <i />{{ $t('carrier.service.tires.spare') }}
      </button>
      <span class="hint">{{ $t('carrier.service.tires.hint') }}</span>
    </div>
  </div>
</template>

<style scoped>
/* CRM: SVG colours from tokens — body on the nested surface, tyres neutral, picked tyres in the accent series. */
.td {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 12px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.td__controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px 16px;
  font-size: 13px;
  color: var(--text-muted);
}
.td__axles {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.td__axles b {
  min-width: 14px;
  color: var(--text);
  font-weight: 500;
  text-align: center;
}
.link {
  border: 0;
  background: none;
  color: var(--accent-text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}
.td__svg {
  max-width: 100%;
  height: auto;
}
.td__cab {
  fill: var(--surface);
  stroke: var(--border-strong);
  stroke-width: 1.5;
}
.td__front {
  fill: var(--text-soft);
  font-size: 11px;
  font-weight: 500;
}
.td__rail {
  stroke: var(--border-strong);
  stroke-width: 3;
}
.td__axle {
  stroke: var(--text-soft);
  stroke-width: 3;
  stroke-linecap: round;
}
.td__twin {
  cursor: pointer;
}
.td__twin rect {
  fill: var(--surface);
  stroke: var(--border-strong);
}
.td__twin text {
  fill: var(--text-muted);
  font-size: 11.5px;
  font-weight: 600;
}
.td__twin:hover rect,
.td__twin:focus-visible rect {
  stroke: var(--el-color-primary);
}
.td__wheel {
  fill: var(--tone-neutral-ico-fg);
  stroke: var(--nested-bg);
  stroke-width: 2;
  cursor: pointer;
  transition: fill 0.12s ease;
}
.td__wheel:hover,
.td__wheel:focus-visible {
  fill: color-mix(in srgb, var(--chart-1) 45%, var(--tone-neutral-ico-fg));
  outline: none;
}
.td__wheel--on,
.td__wheel--on:hover {
  fill: var(--chart-1);
}
.td__foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px 14px;
}
.spare {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 30px;
  padding: 0 12px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}
html.dark .spare {
  background: rgba(255, 255, 255, 0.1);
}
.spare i {
  width: 12px;
  height: 12px;
  border: 3px solid var(--tone-neutral-ico-fg);
  border-radius: 50%;
}
.spare--on,
html.dark .spare--on {
  border-color: var(--el-color-primary);
  background: var(--brand-50);
  color: var(--accent-text);
}
.spare--on i {
  border-color: var(--chart-1);
}
.hint {
  font-size: 12px;
  color: var(--text-soft);
}
</style>
