<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useCountUp, vReveal } from './motion'

const { locale } = useI18n()

// Real counts from the platform's reference data (fuel_stations, truck_parkings, checkpoints;
// countries = fuel-station countries without the stray SG rows).
const items = (
  [
    ['fuel', 47000, true],
    ['parkings', 4100, true],
    ['checkpoints', 48, false],
    ['countries', 10, false],
  ] as const
).map(([key, target, plus]) => {
  const { el, value } = useCountUp(target)
  return { key, plus, el, count: value }
})

const fmt = (n: number) => n.toLocaleString(locale.value === 'en' ? 'en-US' : 'ru-RU')
</script>

<template>
  <section id="stats" class="stats lp-container">
    <div v-reveal class="stats__card">
      <div v-for="s in items" :key="s.key" :ref="(el) => (s.el.value = el as HTMLElement)" class="stat">
        <b>{{ fmt(s.count.value) }}<span v-if="s.plus">+</span></b>
        <span>{{ $t(`landing.stats.${s.key}`) }}</span>
      </div>
    </div>
  </section>
</template>

<style scoped>
.stats {
  position: relative;
  z-index: 2;
  margin-top: -88px;
}
.stats__card {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  padding: 30px 8px;
  border: 1px solid var(--border);
  border-radius: 24px;
  background: var(--surface);
  box-shadow: 0 30px 70px -30px rgba(14, 16, 19, 0.45);
}
.stat {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 4px 28px;
}
.stat + .stat {
  border-left: 1px solid var(--border);
}
.stat b {
  font-family: var(--font-display);
  font-size: clamp(30px, 3.4vw, 44px);
  font-weight: 800;
  letter-spacing: -0.03em;
  font-variant-numeric: tabular-nums;
  line-height: 1.05;
}
.stat b span {
  color: var(--lp-amber);
}
.stat > span {
  color: var(--text-muted);
  font-size: 14.5px;
  line-height: 1.45;
}
@media (max-width: 860px) {
  .stats__card {
    grid-template-columns: 1fr 1fr;
    row-gap: 24px;
    padding: 24px 4px;
  }
  .stat:nth-child(3) {
    border-left: 0;
  }
  .stat {
    padding: 4px 20px;
  }
}
</style>
