<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { ArrowRight, CircleCheck, User, Van } from '@element-plus/icons-vue'
import { vReveal, vTilt } from './motion'

const cards = [
  { key: 'carrier', icon: Van, img: '/landing/mountains.webp', to: '/carrier/register', pos: '74% 50%' },
  { key: 'driver', icon: User, img: '/landing/driver.webp', to: '#mobile' },
] as const
</script>

<template>
  <section id="audience" class="aud lp-container">
    <header class="aud__head">
      <span v-reveal class="lp-eyebrow">{{ $t('landing.audience.eyebrow') }}</span>
      <h2 v-reveal="80" class="lp-h2">{{ $t('landing.audience.title') }}</h2>
      <p v-reveal="160">{{ $t('landing.audience.subtitle') }}</p>
    </header>

    <div class="aud__grid">
      <div v-for="(c, i) in cards" :key="c.key" v-reveal="i * 140" class="aud__slot">
        <component
          :is="c.to.startsWith('#') ? 'a' : RouterLink"
          v-tilt="5"
          :href="c.to.startsWith('#') ? c.to : undefined"
          :to="c.to.startsWith('#') ? undefined : c.to"
          class="card"
        >
          <img :src="c.img" alt="" loading="lazy" class="card__img" :style="{ objectPosition: 'pos' in c ? c.pos : undefined }" />
          <span class="card__shade" />
          <span class="card__spot" />

          <span class="card__top">
            <span class="card__role"><el-icon><component :is="c.icon" /></el-icon>{{ $t(`landing.audience.${c.key}.role`) }}</span>
            <span class="card__num">0{{ i + 1 }}</span>
          </span>

          <span class="card__body">
            <span class="card__title">{{ $t(`landing.audience.${c.key}.title`) }}</span>
            <span class="card__desc">{{ $t(`landing.audience.${c.key}.desc`) }}</span>
            <span class="card__more">
              <span class="card__list">
                <span v-for="n in 3" :key="n" class="card__item" :style="{ '--n': n }">
                  <el-icon><CircleCheck /></el-icon>{{ $t(`landing.audience.${c.key}.points.${n - 1}`) }}
                </span>
              </span>
            </span>
            <span class="card__cta">
              {{ $t(`landing.audience.${c.key}.cta`) }}
              <span class="card__arrow"><el-icon><ArrowRight /></el-icon></span>
            </span>
          </span>
        </component>
      </div>
    </div>
  </section>
</template>

<style scoped>
.aud {
  padding-top: 120px;
}
.aud__head {
  max-width: 720px;
}
.aud__head p {
  margin: 16px 0 0;
  color: var(--text-muted);
  font-size: 17px;
  line-height: 1.6;
}
.aud__grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
  margin-top: 48px;
  perspective: 1200px;
}
/* The slot does the scroll reveal; the card inside unveils with a clip wipe. */
.aud__slot.reveal {
  transform: translateY(60px);
}
.aud__slot.is-in {
  transform: none;
}
.card {
  --rx: 0deg;
  --ry: 0deg;
  --mx: 50%;
  --my: 30%;
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  height: 560px;
  padding: 26px;
  overflow: hidden;
  border-radius: 28px;
  color: #fff;
  isolation: isolate;
  transform: rotateX(var(--rx)) rotateY(var(--ry));
  transform-style: preserve-3d;
  transition: transform 0.5s var(--lp-ease), box-shadow 0.5s var(--lp-ease);
  clip-path: inset(18% 0 0 0 round 28px);
  box-shadow: 0 30px 60px -36px rgba(14, 16, 19, 0.6);
}
.aud__slot.is-in .card {
  clip-path: inset(0 0 0 0 round 28px);
  transition:
    clip-path 1.2s var(--lp-ease) var(--reveal-delay, 0ms),
    transform 0.5s var(--lp-ease),
    box-shadow 0.5s var(--lp-ease);
}
.card:hover {
  color: #fff;
  box-shadow: 0 40px 80px -30px rgba(14, 16, 19, 0.7);
}
.card__img {
  position: absolute;
  inset: 0;
  z-index: -3;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transform: scale(1.25);
  transition: transform 1.6s var(--lp-ease);
}
.aud__slot.is-in .card__img {
  transform: scale(1.04);
}
.aud__slot.is-in .card:hover .card__img {
  transform: scale(1.12);
  transition-duration: 0.9s;
}
.card__shade {
  position: absolute;
  inset: 0;
  z-index: -2;
  background: linear-gradient(180deg, rgba(14, 16, 19, 0.35) 0%, rgba(14, 16, 19, 0.05) 30%, rgba(14, 16, 19, 0.78) 62%, rgba(14, 16, 19, 0.96) 100%);
  transition: background-color 0.5s ease;
}
.card:hover .card__shade {
  background-color: rgba(22, 24, 29, 0.25);
}
.card__spot {
  position: absolute;
  inset: 0;
  z-index: -1;
  background: radial-gradient(420px circle at var(--mx) var(--my), rgba(255, 255, 255, 0.16), transparent 60%);
  opacity: 0;
  transition: opacity 0.4s ease;
}
.card:hover .card__spot {
  opacity: 1;
}
.card__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  transform: translateZ(30px);
}
.card__role {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border: 1px solid rgba(255, 255, 255, 0.22);
  border-radius: 999px;
  background: rgba(14, 16, 19, 0.35);
  backdrop-filter: blur(10px);
  font-size: 13.5px;
  font-weight: 700;
}
.card__num {
  font: 800 15px var(--font-display);
  color: rgba(255, 255, 255, 0.6);
  letter-spacing: 0.08em;
}
.card__body {
  display: flex;
  flex-direction: column;
  transform: translateZ(40px);
}
.card__title {
  font-family: var(--font-display);
  font-size: 26px;
  font-weight: 800;
  line-height: 1.15;
  letter-spacing: -0.02em;
}
.card__desc {
  margin-top: 12px;
  color: rgba(233, 236, 239, 0.78);
  font-size: 15px;
  line-height: 1.55;
}
/* The checklist folds open on hover (grid-rows 0fr → 1fr animates the height). */
.card__more {
  display: grid;
  grid-template-rows: 0fr;
  transition: grid-template-rows 0.55s var(--lp-ease);
}
.card:hover .card__more,
.card:focus-visible .card__more {
  grid-template-rows: 1fr;
}
.card__list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-height: 0;
  overflow: hidden;
}
.card__item {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 14.5px;
  font-weight: 600;
  opacity: 0;
  transform: translateX(-14px);
  transition:
    opacity 0.4s ease,
    transform 0.4s var(--lp-ease);
}
.card__item:first-child {
  margin-top: 18px;
}
.card__item .el-icon {
  color: var(--lp-amber);
}
.card:hover .card__item,
.card:focus-visible .card__item {
  opacity: 1;
  transform: none;
  transition-delay: calc(var(--n) * 70ms + 120ms);
}
.card__cta {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  margin-top: 22px;
  font-weight: 700;
}
.card__arrow {
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.14);
  transition:
    background-color 0.3s ease,
    transform 0.3s var(--lp-ease),
    color 0.3s ease;
}
.card:hover .card__arrow {
  background: var(--lp-amber);
  color: #1b1202;
  transform: translateX(6px) rotate(-45deg);
}

/* Touch screens have no hover: show the checklist from the start. */
@media (hover: none) {
  .card__more {
    grid-template-rows: 1fr;
  }
  .card__item {
    opacity: 1;
    transform: none;
  }
}
@media (max-width: 1020px) {
  .aud__grid {
    grid-template-columns: 1fr;
  }
  .card {
    height: 460px;
  }
}
@media (max-width: 560px) {
  .aud {
    padding-top: 88px;
  }
  .card {
    height: 480px;
    padding: 20px;
  }
  .card__title {
    font-size: 23px;
  }
}
</style>
