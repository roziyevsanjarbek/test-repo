<script setup lang="ts">
import { computed } from 'vue'

/** Parts of a whole as a ring with 2px gaps; the middle carries one number. The legend lives beside it in the parent. */
const props = defineProps<{ segments: { key: string; value: number; color: string }[]; size?: number }>()

const size = computed(() => props.size ?? 128)
const stroke = 14
const r = computed(() => (size.value - stroke) / 2)
const C = computed(() => 2 * Math.PI * r.value)
const total = computed(() => props.segments.reduce((s, x) => s + x.value, 0))

const arcs = computed(() => {
  const gap = total.value > 0 && props.segments.filter((s) => s.value > 0).length > 1 ? 2 : 0
  let offset = 0
  return props.segments
    .filter((s) => s.value > 0)
    .map((s) => {
      const len = (s.value / total.value) * C.value
      const arc = { key: s.key, color: s.color, dash: `${Math.max(0, len - gap)} ${C.value}`, offset: -offset }
      offset += len
      return arc
    })
})
</script>

<template>
  <div class="ring" :style="{ width: `${size}px`, height: `${size}px` }">
    <svg :width="size" :height="size" aria-hidden="true">
      <circle :cx="size / 2" :cy="size / 2" :r="r" class="ring__track" :stroke-width="stroke" />
      <circle
        v-for="a in arcs"
        :key="a.key"
        :cx="size / 2"
        :cy="size / 2"
        :r="r"
        fill="none"
        :stroke-width="stroke"
        :stroke-dasharray="a.dash"
        :stroke-dashoffset="a.offset"
        :style="{ stroke: a.color }"
        :transform="`rotate(-90 ${size / 2} ${size / 2})`"
      />
    </svg>
    <div class="ring__center"><slot /></div>
  </div>
</template>

<style scoped>
.ring {
  position: relative;
  flex: none;
}
.ring__track {
  fill: none;
  stroke: var(--surface-muted);
}
.ring__center {
  position: absolute;
  inset: 0;
  display: grid;
  place-content: center;
  text-align: center;
}
</style>
