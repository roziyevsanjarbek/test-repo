<script setup lang="ts">
import type { ServiceType } from '@/types/carrier'

/** Round badge with a pictogram per job type. */
withDefaults(defineProps<{ type: ServiceType; size?: number }>(), { size: 36 })

const PATHS: Record<ServiceType, string> = {
  // drop
  oil_change: 'M12 3.5c3 3.9 5.5 7 5.5 10a5.5 5.5 0 0 1-11 0c0-3 2.5-6.1 5.5-10z',
  // wheel
  tire_change:
    'M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18zm0 3.2a5.8 5.8 0 1 0 0 11.6 5.8 5.8 0 0 0 0-11.6zm0 3.3a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z',
  // wrench
  repair:
    'M20.6 6.3l-3 3-2.3-.6-.6-2.3 3-3a5 5 0 0 0-6.4 6.3L4.7 16.3a1.8 1.8 0 0 0 2.6 2.6l6.6-6.6a5 5 0 0 0 6.7-6z',
  // clipboard check
  inspection:
    'M9 3h6a1 1 0 0 1 1 1h2a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1-1zm6.3 7.3-4.3 4.3-2.3-2.3-1.4 1.4 3.7 3.7 5.7-5.7-1.4-1.4z',
  // dots
  other: 'M6 10.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3z',
}
</script>

<template>
  <span class="sic" :class="`sic--${type}`" :style="{ width: `${size}px`, height: `${size}px` }" aria-hidden="true">
    <svg viewBox="0 0 24 24" :width="Math.round(size * 0.5)" :height="Math.round(size * 0.5)" fill="currentColor"><path :d="PATHS[type]" fill-rule="evenodd" /></svg>
  </span>
</template>

<style scoped>
/* CRM icon circle per job type (tone tokens). */
.sic {
  display: inline-grid;
  flex: none;
  place-items: center;
  border-radius: 50%;
  background: var(--tone-neutral-ico-bg);
  color: var(--tone-neutral-ico-fg);
}
.sic--oil_change {
  background: var(--tone-amber-ico-bg);
  color: var(--tone-amber-ico-fg);
}
.sic--repair {
  background: var(--tone-violet-ico-bg);
  color: var(--tone-violet-ico-fg);
}
.sic--inspection {
  background: var(--tone-cyan-ico-bg);
  color: var(--tone-cyan-ico-fg);
}
</style>
