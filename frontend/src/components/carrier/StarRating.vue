<script setup lang="ts">
withDefaults(defineProps<{ value: number | null; count?: number; size?: number }>(), { count: undefined, size: 14 })
</script>

<template>
  <span class="stars" :aria-label="value ? `${value} / 5` : ''">
    <span class="stars__row" :style="{ fontSize: `${size}px` }">
      <span class="stars__bg">★★★★★</span>
      <span class="stars__fg" :style="{ width: `${((value ?? 0) / 5) * 100}%` }">★★★★★</span>
    </span>
    <b v-if="value">{{ value.toFixed(1) }}</b>
    <span v-if="count !== undefined" class="stars__count">({{ count }})</span>
  </span>
</template>

<style scoped>
.stars {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.stars__row {
  position: relative;
  display: inline-block;
  line-height: 1;
  letter-spacing: 1px;
}
.stars__bg {
  color: var(--status-muted-2);
}
.stars__fg {
  position: absolute;
  inset: 0 auto 0 0;
  overflow: hidden;
  color: var(--status-warn);
}
.stars b {
  font-size: 13px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.stars__count {
  font-size: 12px;
  color: var(--text-soft);
}
</style>
