<script setup lang="ts">
import RouteMap from '@/components/RouteMap.vue'
import { vReveal } from './motion'

// Countries the road data covers (fuel stations, parkings, checkpoints).
const COUNTRIES = ['UZ', 'KZ', 'RU', 'KG', 'TJ', 'TM', 'BY', 'TR', 'CN', 'LT']
</script>

<template>
  <section class="net lp-container">
    <div v-reveal class="net__card">
      <div class="net__glow" />
      <div class="net__text">
        <span class="lp-eyebrow net__eyebrow">{{ $t('landing.network.eyebrow') }}</span>
        <h2 class="lp-h2">{{ $t('landing.network.title') }}</h2>
        <p>{{ $t('landing.network.subtitle') }}</p>
        <ul class="net__countries">
          <li v-for="(c, i) in COUNTRIES" :key="c" :style="{ '--i': i }">
            <b>{{ c }}</b>{{ $t(`landing.network.countries.${c}`) }}
          </li>
        </ul>
      </div>
      <div class="net__map">
        <RouteMap />
      </div>
    </div>
  </section>
</template>

<style scoped>
.net {
  padding-top: 140px;
}
.net__card {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  align-items: center;
  gap: 40px;
  padding: 56px;
  overflow: hidden;
  border-radius: 32px;
  color: #fff;
  background: linear-gradient(160deg, #0f1d46 0%, var(--lp-ink) 70%);
  isolation: isolate;
}
.net__glow {
  position: absolute;
  inset: 0;
  z-index: -1;
  background:
    radial-gradient(45% 60% at 75% 45%, rgba(58, 111, 248, 0.35), transparent 70%),
    radial-gradient(25% 35% at 62% 70%, rgba(245, 165, 36, 0.18), transparent 70%);
  animation: glow 8s ease-in-out infinite alternate;
}
@keyframes glow {
  to {
    transform: translate(-3%, 2%) scale(1.06);
  }
}
.net__eyebrow {
  color: #8fb0ff;
}
.net .lp-h2 {
  color: #fff;
}
.net__text p {
  margin: 16px 0 0;
  color: rgba(226, 234, 255, 0.72);
  font-size: 16.5px;
  line-height: 1.6;
}
.net__countries {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 28px 0 0;
  padding: 0;
  list-style: none;
}
.net__countries li {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 12px 7px 8px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.05);
  font-size: 13.5px;
  font-weight: 600;
  opacity: 0;
  transform: translateY(12px) scale(0.95);
  transition:
    opacity 0.5s ease,
    transform 0.6s var(--lp-ease),
    border-color 0.3s ease,
    background-color 0.3s ease;
  transition-delay: calc(var(--i) * 60ms + 400ms), calc(var(--i) * 60ms + 400ms), 0s, 0s;
}
.net__card.is-in .net__countries li {
  opacity: 1;
  transform: none;
}
.net__countries li:hover {
  border-color: var(--lp-amber);
  background: rgba(245, 165, 36, 0.1);
}
.net__countries b {
  display: grid;
  place-items: center;
  height: 22px;
  padding: 0 6px;
  border-radius: 999px;
  background: rgba(91, 140, 255, 0.25);
  color: #c3d3fd;
  font-size: 11px;
  letter-spacing: 0.04em;
}
.net__map {
  transform: scale(0.9);
  opacity: 0;
  transition:
    transform 1.4s var(--lp-ease) 0.2s,
    opacity 1s ease 0.2s;
}
.net__card.is-in .net__map {
  transform: none;
  opacity: 1;
}
@media (max-width: 960px) {
  .net__card {
    grid-template-columns: 1fr;
    padding: 36px 24px;
  }
}
@media (max-width: 560px) {
  .net {
    padding-top: 96px;
  }
  .net__card {
    border-radius: 24px;
    padding: 28px 18px;
  }
}
</style>
