<script setup lang="ts">
import { computed } from 'vue'
import { ArrowRight, Check, Iphone, Van } from '@element-plus/icons-vue'
import { useCycle, useScrollY } from './motion'

const scrollY = useScrollY()
// The photo drifts slower than the page; capped so it never runs past its edge.
const parallax = computed(() => `translate3d(0, ${Math.min(scrollY.value, 900) * 0.22}px, 0)`)

const steps = ['loaded', 'border', 'on_way', 'delivered'] as const
const CURRENT = 2

// Notifications that keep popping under the live card.
const TOASTS = [
  { key: 'load', tone: 'amber' },
  { key: 'border', tone: 'blue' },
  { key: 'applicant', tone: 'green' },
  { key: 'delivered', tone: 'green' },
] as const
const { index: toast } = useCycle(TOASTS.length, 3400)
</script>

<template>
  <section class="hero">
    <div class="hero__media" :style="{ transform: parallax }">
      <img src="/landing/hero.webp" alt="" fetchpriority="high" />
    </div>
    <div class="hero__shade" />

    <div class="hero__inner lp-container">
      <div class="hero__copy">
        <span class="hero__badge rise" style="--d: 0.05s">
          <i class="pulse" />
          {{ $t('landing.hero.badge') }}
        </span>
        <h1>
          <span class="line"><span class="rise" style="--d: 0.15s">{{ $t('landing.hero.title_a') }}</span></span>
          <span class="line"><span class="rise accent" style="--d: 0.28s">{{ $t('landing.hero.title_b') }}</span></span>
        </h1>
        <p class="hero__sub rise" style="--d: 0.42s">{{ $t('landing.hero.subtitle') }}</p>
        <div class="hero__cta rise" style="--d: 0.54s">
          <router-link to="/carrier/register" class="btn btn--amber">
            {{ $t('landing.hero.cta_carrier') }} <el-icon><ArrowRight /></el-icon>
          </router-link>
          <a href="#mobile" class="btn btn--glass">
            <el-icon><Iphone /></el-icon> {{ $t('landing.hero.cta_driver') }}
          </a>
        </div>
        <ul class="hero__perks rise" style="--d: 0.66s">
          <li v-for="k in ['free', 'langs', 'live']" :key="k">
            <el-icon><Check /></el-icon>{{ $t(`landing.hero.perk_${k}`) }}
          </li>
        </ul>
      </div>

      <div class="hero__side">
        <aside class="live rise" style="--d: 0.75s" :aria-label="$t('landing.live.label')">
          <header class="live__head">
            <span class="live__tag"><i class="pulse pulse--green" />{{ $t('landing.live.label') }}</span>
            <span class="live__id">#IZ-2048</span>
          </header>

          <div class="live__route">
            <div>
              <small>{{ $t('landing.live.from') }}</small>
              <b>{{ $t('landing.live.from_city') }}</b>
            </div>
            <div class="live__track">
              <span class="live__bar" />
              <span class="live__truck"><el-icon :size="15"><Van /></el-icon></span>
            </div>
            <div class="live__to">
              <small>{{ $t('landing.live.to') }}</small>
              <b>{{ $t('landing.live.to_city') }}</b>
            </div>
          </div>

          <dl class="live__facts">
            <div>
              <dt>{{ $t('landing.live.cargo') }}</dt>
              <dd>{{ $t('landing.live.cargo_value') }}</dd>
            </div>
            <div>
              <dt>{{ $t('landing.live.eta') }}</dt>
              <dd>{{ $t('landing.live.eta_value') }}</dd>
            </div>
          </dl>

          <ol class="live__steps">
            <li v-for="(s, i) in steps" :key="s" :class="{ done: i < CURRENT, now: i === CURRENT }">
              <i />{{ $t(`landing.live.steps.${s}`) }}
            </li>
          </ol>
        </aside>

        <div class="toasts rise" style="--d: 1.2s" aria-hidden="true">
          <Transition name="toast">
            <div :key="toast" class="toast" :class="`toast--${TOASTS[toast]!.tone}`">
              <i />
              <span>
                <b>{{ $t(`landing.live.toasts.${TOASTS[toast]!.key}.title`) }}</b>
                <small>{{ $t(`landing.live.toasts.${TOASTS[toast]!.key}.text`) }}</small>
              </span>
              <time>{{ $t('landing.live.toasts.now') }}</time>
            </div>
          </Transition>
        </div>
      </div>
    </div>

    <a href="#stats" class="hero__scroll" :aria-label="$t('landing.hero.scroll')"><span /></a>
  </section>
</template>

<style scoped>
.hero {
  position: relative;
  display: flex;
  align-items: center;
  min-height: max(680px, 100svh);
  padding: 120px 0 150px;
  overflow: hidden;
  color: #fff;
  background: var(--lp-ink);
  isolation: isolate;
}
.hero__media {
  position: absolute;
  inset: -2% 0 -18%;
  z-index: -2;
  will-change: transform;
}
.hero__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: 50% 62%;
  /* The truck sits left in the photo; mirrored it drives in from the right, away from the copy. */
  transform: scaleX(-1);
  animation: settle 2.6s var(--lp-ease) both;
}
@keyframes settle {
  from {
    transform: scaleX(-1) scale(1.14);
    filter: blur(6px) brightness(0.6);
  }
  to {
    transform: scaleX(-1) scale(1);
    filter: none;
  }
}
.hero__shade {
  position: absolute;
  inset: 0;
  z-index: -1;
  background:
    linear-gradient(90deg, rgba(14, 16, 19, 0.92) 0%, rgba(14, 16, 19, 0.62) 36%, rgba(22, 24, 29, 0.12) 64%, transparent 100%),
    linear-gradient(180deg, rgba(14, 16, 19, 0.6) 0%, transparent 20%, transparent 74%, var(--lp-ink) 100%),
    radial-gradient(50% 40% at 80% 20%, rgba(43, 142, 157, 0.3), transparent 70%);
}
.hero__inner {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.75fr);
  align-items: start;
  gap: 56px;
}

/* Staggered entrance: every `.rise` slides up after its own --d. */
.rise {
  display: inline-block;
  animation: rise 1s var(--lp-ease) both;
  animation-delay: var(--d, 0s);
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(40px);
  }
}
.line {
  display: block;
  overflow: hidden;
  padding-bottom: 0.08em;
}
.line .rise {
  animation-name: rise-line;
}
@keyframes rise-line {
  from {
    transform: translateY(105%);
  }
}

.hero__badge {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 8px 16px 8px 12px;
  border: 1px solid var(--lp-glass-border);
  border-radius: 999px;
  background: var(--lp-glass);
  backdrop-filter: blur(10px);
  color: #dcedef;
  font-size: 13.5px;
  font-weight: 600;
}
.pulse {
  position: relative;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--lp-amber);
}
.pulse::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: inherit;
  animation: ping 1.8s ease-out infinite;
}
.pulse--green {
  background: #34d399;
}
@keyframes ping {
  to {
    transform: scale(3.2);
    opacity: 0;
  }
}
.hero h1 {
  margin: 26px 0 22px;
  color: #fff;
  font-family: var(--font-display);
  font-size: clamp(40px, 6.2vw, 80px);
  font-weight: 800;
  line-height: 1.02;
  letter-spacing: -0.04em;
}
.accent {
  background: linear-gradient(92deg, #ffd27a 0%, var(--lp-amber) 45%, #ff8a3d 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.hero__sub {
  display: block;
  max-width: 560px;
  margin: 0;
  color: rgba(233, 236, 239, 0.8);
  font-size: clamp(16px, 1.4vw, 18.5px);
  line-height: 1.6;
}
.hero__cta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 38px;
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
}
.btn--amber:hover {
  color: #1b1202;
  box-shadow: 0 20px 44px -12px rgba(245, 165, 36, 0.95);
}
.btn--amber .el-icon {
  transition: transform 0.2s ease;
}
.btn--amber:hover .el-icon {
  transform: translateX(4px);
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
.hero__perks {
  display: flex;
  flex-wrap: wrap;
  gap: 10px 24px;
  margin: 30px 0 0;
  padding: 0;
  list-style: none;
  color: rgba(233, 236, 239, 0.72);
  font-size: 14px;
}
.hero__perks li {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.hero__perks .el-icon {
  color: #34d399;
}

/* Live shipment card */
.hero__side {
  display: grid;
  gap: 14px;
  margin-top: 24px;
}
.live {
  display: block;
  padding: 22px;
  border: 1px solid var(--lp-glass-border);
  border-radius: 22px;
  background: linear-gradient(160deg, rgba(30, 34, 40, 0.72), rgba(16, 18, 22, 0.62));
  backdrop-filter: blur(18px) saturate(1.4);
  box-shadow: 0 40px 80px -30px rgba(0, 0, 0, 0.7);
}
.live__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.live__tag {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: #a7f3d0;
  font-size: 13px;
  font-weight: 700;
}
.live__id {
  color: rgba(233, 236, 239, 0.55);
  font: 600 12.5px var(--font-sans);
  letter-spacing: 0.04em;
}
.live__route {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 14px;
  margin-top: 20px;
}
.live__route small {
  display: block;
  color: rgba(233, 236, 239, 0.55);
  font-size: 11.5px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}
.live__route b {
  font-family: var(--font-display);
  font-size: 20px;
  font-weight: 800;
}
.live__to {
  text-align: right;
}
.live__track {
  position: relative;
  height: 4px;
  border-radius: 4px;
  background: repeating-linear-gradient(90deg, rgba(255, 255, 255, 0.28) 0 6px, transparent 6px 12px);
}
.live__bar {
  position: absolute;
  inset: 0 auto 0 0;
  width: 64%;
  border-radius: 4px;
  background: linear-gradient(90deg, #5bc0cf, var(--lp-amber));
  animation: grow 2.4s var(--lp-ease) 1s both;
}
.live__truck {
  position: absolute;
  top: 50%;
  left: 64%;
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: var(--lp-amber);
  color: #1b1202;
  box-shadow: 0 0 0 6px rgba(245, 165, 36, 0.22);
  transform: translate(-50%, -50%);
  animation: drive 2.4s var(--lp-ease) 1s both;
}
@keyframes grow {
  from {
    width: 0;
  }
}
@keyframes drive {
  from {
    left: 0;
  }
}
.live__facts {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin: 22px 0 0;
}
.live__facts div {
  padding: 12px 14px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.06);
}
.live__facts dt {
  color: rgba(233, 236, 239, 0.55);
  font-size: 12px;
}
.live__facts dd {
  margin: 4px 0 0;
  font-weight: 700;
}
.live__steps {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 6px;
  margin: 20px 0 0;
  padding: 0;
  list-style: none;
  font-size: 11.5px;
  color: rgba(233, 236, 239, 0.5);
}
.live__steps li {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.live__steps i {
  height: 4px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.14);
}
.live__steps .done {
  color: rgba(233, 236, 239, 0.85);
}
.live__steps .done i {
  background: #34d399;
}
.live__steps .now {
  color: #fff;
  font-weight: 700;
}
.live__steps .now i {
  background: linear-gradient(90deg, var(--lp-amber) 50%, rgba(255, 255, 255, 0.14) 50%);
  background-size: 200% 100%;
  animation: loading 1.6s linear infinite;
}
@keyframes loading {
  from {
    background-position: 100% 0;
  }
  to {
    background-position: 0 0;
  }
}

.toasts {
  display: grid;
  height: 68px;
}
.toast {
  grid-area: 1 / 1;
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border: 1px solid var(--lp-glass-border);
  border-radius: 16px;
  background: rgba(20, 22, 27, 0.7);
  backdrop-filter: blur(14px);
}
.toast i {
  width: 34px;
  height: 34px;
  border-radius: 11px;
  background: var(--tone) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center / 16px no-repeat;
  box-shadow: 0 0 0 5px color-mix(in srgb, var(--tone) 22%, transparent);
}
.toast--amber {
  --tone: var(--lp-amber);
}
.toast--blue {
  --tone: #0f6575;
}
.toast--green {
  --tone: #16a34a;
}
.toast span {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.toast b {
  font-size: 14px;
}
.toast small {
  overflow: hidden;
  color: rgba(233, 236, 239, 0.65);
  font-size: 12.5px;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.toast time {
  align-self: start;
  color: rgba(233, 236, 239, 0.45);
  font-size: 11.5px;
}
.toast-enter-active,
.toast-leave-active {
  transition:
    opacity 0.45s ease,
    transform 0.6s var(--lp-ease);
}
.toast-enter-from {
  opacity: 0;
  transform: translateY(24px) scale(0.94);
}
.toast-leave-to {
  opacity: 0;
  transform: translateY(-16px) scale(0.97);
}

.hero__scroll {
  position: absolute;
  left: 50%;
  bottom: 112px;
  width: 26px;
  height: 42px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-radius: 14px;
  transform: translateX(-50%);
}
.hero__scroll span {
  position: absolute;
  top: 8px;
  left: 50%;
  width: 4px;
  height: 8px;
  margin-left: -2px;
  border-radius: 2px;
  background: #fff;
  animation: wheel 1.8s ease-in-out infinite;
}
@keyframes wheel {
  0% {
    opacity: 0;
    transform: translateY(0);
  }
  30% {
    opacity: 1;
  }
  100% {
    opacity: 0;
    transform: translateY(14px);
  }
}

@media (max-width: 1020px) {
  .hero__inner {
    grid-template-columns: 1fr;
    gap: 40px;
  }
  .hero__side {
    max-width: 460px;
    margin-top: 0;
  }
  .hero__scroll {
    display: none;
  }
}
@media (max-width: 560px) {
  .hero {
    padding: 104px 0 130px;
  }
  .btn {
    flex: 1 1 100%;
    justify-content: center;
  }
  .live__route b {
    font-size: 17px;
  }
}
</style>
