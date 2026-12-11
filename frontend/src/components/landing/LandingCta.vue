<script setup lang="ts">
import { ArrowRight, Iphone } from '@element-plus/icons-vue'
import { vReveal } from './motion'
</script>

<template>
  <section class="cta lp-container">
    <div v-reveal class="cta__card">
      <img src="/landing/plains.webp" alt="" loading="lazy" class="cta__img" />
      <span class="cta__shade" />
      <span class="cta__sweep" />

      <div class="cta__body">
        <h2>{{ $t('landing.cta.title') }}</h2>
        <p>{{ $t('landing.cta.subtitle') }}</p>
        <div class="cta__actions">
          <router-link to="/carrier/register" class="btn btn--amber">
            {{ $t('landing.hero.cta_carrier') }} <el-icon><ArrowRight /></el-icon>
          </router-link>
          <a href="#mobile" class="btn btn--glass">
            <el-icon><Iphone /></el-icon> {{ $t('landing.hero.cta_driver') }}
          </a>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.cta {
  padding-top: 150px;
}
.cta__card {
  position: relative;
  display: flex;
  align-items: center;
  min-height: 440px;
  padding: 64px;
  overflow: hidden;
  border-radius: 32px;
  color: #fff;
  background: var(--lp-ink);
  isolation: isolate;
}
.cta__img {
  position: absolute;
  inset: 0;
  z-index: -3;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: 60% 60%;
  transform: scale(1.18);
  transition: transform 2.4s var(--lp-ease);
}
.cta__card.is-in .cta__img {
  transform: scale(1.02);
}
.cta__shade {
  position: absolute;
  inset: 0;
  z-index: -2;
  background:
    linear-gradient(90deg, rgba(14, 16, 19, 0.92) 0%, rgba(14, 16, 19, 0.7) 45%, rgba(14, 16, 19, 0.15) 100%),
    linear-gradient(0deg, rgba(15, 101, 117, 0.35), transparent 60%);
}
/* A soft beam crossing the card every few seconds. */
.cta__sweep {
  position: absolute;
  inset: -50% auto -50% -30%;
  z-index: -1;
  width: 30%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.12), transparent);
  transform: skewX(-20deg);
  animation: sweep 7s ease-in-out 1.5s infinite;
}
@keyframes sweep {
  0% {
    left: -30%;
  }
  40%,
  100% {
    left: 130%;
  }
}
.cta__body {
  max-width: 620px;
}
.cta h2 {
  margin: 0;
  color: #fff;
  font-family: var(--font-display);
  font-size: clamp(32px, 4.4vw, 56px);
  font-weight: 800;
  line-height: 1.05;
  letter-spacing: -0.035em;
}
.cta p {
  margin: 18px 0 0;
  color: rgba(233, 236, 239, 0.8);
  font-size: 17.5px;
  line-height: 1.6;
}
.cta__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 34px;
}
.btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  height: 56px;
  padding: 0 26px;
  border-radius: 14px;
  font-size: 16px;
  font-weight: 700;
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    background-color 0.2s ease;
}
.btn:hover {
  transform: translateY(-2px);
}
.btn--amber {
  color: #1b1202;
  background: linear-gradient(180deg, #ffbe47, var(--lp-amber));
  box-shadow: 0 16px 40px -14px rgba(245, 165, 36, 0.85);
  animation: glow 2.8s ease-in-out infinite;
}
.btn--amber:hover {
  color: #1b1202;
}
@keyframes glow {
  50% {
    box-shadow: 0 16px 50px -8px rgba(245, 165, 36, 0.95);
  }
}
.btn--glass {
  color: #fff;
  border: 1px solid var(--lp-glass-border);
  background: var(--lp-glass);
  backdrop-filter: blur(10px);
}
.btn--glass:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.14);
}
@media (max-width: 760px) {
  .cta {
    padding-top: 100px;
  }
  .cta__card {
    min-height: 0;
    padding: 40px 24px;
    border-radius: 24px;
  }
  .btn {
    flex: 1 1 100%;
    justify-content: center;
  }
}
</style>
