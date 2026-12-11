<script setup lang="ts">
import { useId } from 'vue'

// Each logo needs its own gradient id: a duplicate id inside a hidden
// (display: none) copy would leave the visible one without a fill.
const gradientId = `logo-g-${useId()}`

withDefaults(defineProps<{ inverted?: boolean; size?: number }>(), { inverted: false, size: 34 })
</script>

<template>
  <span class="logo" :class="{ 'logo--inverted': inverted }">
    <svg :width="size" :height="size" viewBox="0 0 40 40" aria-hidden="true">
      <defs>
        <linearGradient :id="gradientId" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="#5b8cff" />
          <stop offset="1" stop-color="#2557e6" />
        </linearGradient>
      </defs>
      <rect width="40" height="40" rx="11" :fill="`url(#${gradientId})`" />
      <path d="M11 27c4-9 9-13 18-14" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-dasharray="0.1 5.2" />
      <circle cx="11" cy="27" r="3.4" fill="#fff" />
      <circle cx="29" cy="13" r="3.4" fill="#f5a524" />
    </svg>
    <span class="logo__text">Izi<b>Driver</b></span>
  </span>
</template>

<style scoped>
.logo {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: var(--text);
}
.logo--inverted {
  color: #fff;
}
.logo__text {
  font-family: var(--font-display);
  font-size: 20px;
  font-weight: 600;
  letter-spacing: -0.02em;
}
.logo__text b {
  font-weight: 800;
}
</style>
