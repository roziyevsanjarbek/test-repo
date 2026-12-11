<script setup lang="ts">
/**
 * IziCarrier's logo: an amber squircle with a C wrapping a petrol load, and
 * "izi" whose i-dots wear the family colour (petrol on light, light petrol on
 * dark). The same family as IziDriver's Z mark.
 */
withDefaults(defineProps<{ inverted?: boolean; size?: number }>(), { inverted: false, size: 34 })
</script>

<template>
  <span class="logo" :class="{ 'logo--inverted': inverted }">
    <svg :width="size" :height="size" viewBox="0 0 40 40" aria-hidden="true">
      <path d="M20 0C36.4 0 40 3.6 40 20S36.4 40 20 40 0 36.4 0 20 3.6 0 20 0Z" fill="#f5a524" />
      <path d="M28.6 13.4A10.2 10.2 0 1 0 28.6 26.6" fill="none" stroke="#16181d" stroke-width="4.4" stroke-linecap="round" />
      <rect x="16.5" y="16.5" width="7" height="7" rx="1.8" fill="#0f6575" />
    </svg>
    <span class="logo__text" aria-label="IziCarrier">
      <span class="logo__i" aria-hidden="true">ı</span><span aria-hidden="true">z</span><span class="logo__i" aria-hidden="true">ı</span><b aria-hidden="true">Carrier</b>
    </span>
  </span>
</template>

<style scoped>
.logo {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: var(--text);
  --logo-dot: #0f6575;
}
.logo--inverted {
  color: #fff;
  --logo-dot: #5bc0cf;
}
.logo__text {
  font-family: var(--font-display);
  font-size: 21px;
  font-weight: 500;
  line-height: 1;
  letter-spacing: -0.035em;
  white-space: nowrap;
}
.logo__text b {
  font-weight: 800;
}
/* a dotless i with the family-coloured dot drawn over it */
.logo__i {
  position: relative;
  display: inline-block;
}
.logo__i::after {
  content: '';
  position: absolute;
  top: 0.115em;
  left: 50%;
  width: 0.135em;
  height: 0.135em;
  margin-left: -0.0675em;
  border-radius: 50%;
  background: var(--logo-dot);
}
</style>
