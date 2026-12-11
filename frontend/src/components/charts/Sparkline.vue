<script setup lang="ts">
import { computed } from 'vue'

/** 12-week trend under a stat tile: muted line, a wash beneath, the current week as an accent dot. */
const props = defineProps<{ values: number[]; color?: string }>()

const W = 120
const H = 34
const points = computed(() => {
  const max = Math.max(1, ...props.values)
  const step = W / Math.max(1, props.values.length - 1)
  return props.values.map((v, i) => [i * step, 4 + (H - 8) * (1 - v / max)] as const)
})
const line = computed(() => points.value.map(([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' '))
const area = computed(() => `0,${H} ${line.value} ${W},${H}`)
const last = computed(() => points.value[points.value.length - 1])
</script>

<template>
  <div v-if="values.length > 1" class="spark" aria-hidden="true">
    <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="none">
      <polygon :points="area" class="spark__area" :style="{ fill: color ?? 'var(--el-color-primary)' }" />
      <polyline :points="line" class="spark__line" vector-effect="non-scaling-stroke" />
    </svg>
    <!-- HTML, not SVG: the stretched viewBox would squash a circle into an oval. -->
    <i v-if="last" class="spark__dot" :style="{ left: `${(last[0] / W) * 100}%`, top: `${(last[1] / H) * 100}%`, background: color ?? 'var(--el-color-primary)' }" />
  </div>
</template>

<style scoped>
.spark {
  position: relative;
  height: 34px;
}
.spark svg {
  display: block;
  width: 100%;
  height: 100%;
  overflow: visible;
}
.spark__area {
  opacity: 0.1;
}
.spark__line {
  fill: none;
  stroke: var(--text-soft);
  stroke-width: 2;
  stroke-linejoin: round;
  stroke-linecap: round;
}
.spark__dot {
  position: absolute;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  box-shadow: 0 0 0 2px var(--surface);
  transform: translate(-50%, -50%);
}
</style>
