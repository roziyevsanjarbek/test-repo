<script setup lang="ts">
import { Bell, Briefcase, ChatDotRound, Guide, House, Location, MapLocation, User } from '@element-plus/icons-vue'
import { useCycle, vReveal } from './motion'
import { useLandingSettings } from './settings'

const POINTS = [
  { key: 'jobs', icon: Briefcase },
  { key: 'road', icon: MapLocation },
  { key: 'border', icon: Guide },
  { key: 'chat', icon: ChatDotRound },
] as const
const NEARBY = [
  { key: 'fuel', tone: 'amber' },
  { key: 'parking', tone: 'blue' },
  { key: 'border', tone: 'green' },
] as const
// The highlighted "nearby" row walks down the list, like a driver scrolling past.
const { index: near } = useCycle(NEARBY.length, 2400)

// Store links come from IziCarrier's admin panel; a store without one stays "soon".
const { storeLinks } = useLandingSettings()
const STORES = [
  { key: 'apple', name: 'App Store', link: 'app_store' },
  { key: 'google', name: 'Google Play', link: 'google_play' },
] as const
</script>

<template>
  <section id="mobile" class="app lp-container">
    <div class="app__text">
      <span v-reveal class="lp-eyebrow">{{ $t('landing.app.eyebrow') }}</span>
      <h2 v-reveal="80" class="lp-h2">{{ $t('landing.app.title') }}</h2>
      <p v-reveal="160" class="app__sub">{{ $t('landing.app.subtitle') }}</p>

      <ul class="points">
        <li v-for="(p, i) in POINTS" :key="p.key" v-reveal="200 + i * 90">
          <span class="points__icon"><el-icon><component :is="p.icon" /></el-icon></span>
          <span>
            <b>{{ $t(`landing.app.points.${p.key}.title`) }}</b>
            <small>{{ $t(`landing.app.points.${p.key}.desc`) }}</small>
          </span>
        </li>
      </ul>

      <div v-reveal="560" class="stores">
        <component
          :is="storeLinks[s.link] ? 'a' : 'span'"
          v-for="s in STORES"
          :key="s.key"
          class="store"
          :class="{ 'store--live': storeLinks[s.link] }"
          :href="storeLinks[s.link] || undefined"
          :target="storeLinks[s.link] ? '_blank' : undefined"
          :rel="storeLinks[s.link] ? 'noopener' : undefined"
          :aria-disabled="storeLinks[s.link] ? undefined : 'true'"
        >
          <svg v-if="s.key === 'apple'" viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true">
            <path d="M16.37 12.7c-.02-2.2 1.8-3.26 1.88-3.31-1.03-1.5-2.62-1.7-3.18-1.73-1.35-.14-2.65.8-3.33.8-.7 0-1.75-.78-2.88-.76-1.48.02-2.85.86-3.61 2.19-1.54 2.67-.39 6.62 1.1 8.79.74 1.06 1.61 2.25 2.75 2.2 1.11-.04 1.52-.71 2.86-.71 1.33 0 1.71.71 2.88.69 1.19-.02 1.94-1.07 2.66-2.14.84-1.23 1.19-2.43 1.2-2.49-.03-.01-2.3-.88-2.33-3.53zM14.2 6.23c.6-.74 1.01-1.75.9-2.77-.87.04-1.93.58-2.55 1.31-.56.64-1.05 1.68-.92 2.67.97.07 1.96-.49 2.57-1.21z" />
          </svg>
          <svg v-else viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
            <path d="M4.2 2.6 13.5 12l-9.3 9.4c-.4-.2-.7-.7-.7-1.3V3.9c0-.6.3-1.1.7-1.3z" fill="#34d399" />
            <path d="m16.6 8.9-3.1 3.1-9.3-9.4c.3-.2.8-.2 1.2 0l11.2 6.3z" fill="#5bc0cf" />
            <path d="m16.6 15.1-11.2 6.3c-.4.2-.9.2-1.2 0l9.3-9.4 3.1 3.1z" fill="#f87171" />
            <path d="m20.3 12.9-3.7 2.2-3.1-3.1 3.1-3.1 3.7 2.1c.8.5.8 1.5 0 1.9z" fill="#fbbf24" />
          </svg>
          <span class="store__text">
            <small>{{ $t('landing.app.store_hint') }}</small>
            <b>{{ s.name }}</b>
          </span>
          <em v-if="!storeLinks[s.link]" class="store__soon">{{ $t('landing.app.soon') }}</em>
        </component>
      </div>
    </div>

    <div v-reveal="150" class="app__visual">
      <div class="rings" aria-hidden="true"><i /><i /><i /></div>

      <div class="phone">
        <div class="phone__screen">
          <div class="ph__status"><b>9:41</b><span><i /><i /><i /></span></div>

          <div class="ph__hello">
            <span>
              <small>{{ $t('landing.app.phone.hello') }}</small>
              <b>Akmal</b>
            </span>
            <span class="ph__bell"><el-icon><Bell /></el-icon><span class="ph__dot" /></span>
          </div>

          <div class="ph__trip">
            <small>{{ $t('landing.app.phone.trip') }}</small>
            <b>{{ $t('cities.tashkent') }} → {{ $t('cities.almaty') }}</b>
            <span class="ph__bar"><i /></span>
            <span class="ph__eta">{{ $t('landing.live.eta') }}: {{ $t('landing.live.eta_value') }}</span>
          </div>

          <div class="ph__map">
            <svg viewBox="0 0 240 110" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
              <path d="M0 80 Q 60 20 120 60 T 240 30" class="road" />
              <path id="lp-phone-route" d="M20 90 C 70 70, 90 30, 140 45 S 200 40, 225 20" class="route" />
              <circle cx="225" cy="20" r="5" class="dest" />
              <circle r="7" class="me">
                <animateMotion dur="6s" repeatCount="indefinite" keyPoints="0;0.7;0.7" keyTimes="0;0.85;1" calcMode="linear">
                  <mpath href="#lp-phone-route" />
                </animateMotion>
              </circle>
            </svg>
          </div>

          <small class="ph__title">{{ $t('landing.app.phone.nearby') }}</small>
          <ul class="ph__near">
            <li v-for="(n, i) in NEARBY" :key="n.key" :class="[`tone-${n.tone}`, { on: near === i }]" :style="{ '--i': i }">
              <span class="mark">
                <svg v-if="n.key === 'fuel'" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M3 21h12M4 10h10M14 8l3 3v6a1.5 1.5 0 0 0 3 0V8l-3-3" />
                </svg>
                <template v-else-if="n.key === 'parking'">P</template>
                <el-icon v-else><Guide /></el-icon>
              </span>
              <span>
                <b>{{ $t(`landing.app.phone.${n.key}`) }}</b>
                <small>{{ $t(`landing.app.phone.${n.key}_meta`) }}</small>
              </span>
            </li>
          </ul>

          <nav class="ph__tabs">
            <el-icon class="on"><House /></el-icon>
            <el-icon><Location /></el-icon>
            <el-icon><ChatDotRound /></el-icon>
            <el-icon><User /></el-icon>
          </nav>
        </div>
      </div>

      <span class="chip chip--a"><i />{{ $t('landing.app.chip_queue') }}</span>
      <span class="chip chip--b"><i class="amber" />{{ $t('landing.app.chip_fuel') }}</span>
    </div>
  </section>
</template>

<style scoped>
.app {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  align-items: center;
  gap: 64px;
  padding-top: 150px;
}
.app__sub {
  margin: 16px 0 0;
  color: var(--text-muted);
  font-size: 17px;
  line-height: 1.6;
}
.points {
  display: grid;
  gap: 18px;
  margin: 32px 0 0;
  padding: 0;
  list-style: none;
}
.points li {
  display: flex;
  gap: 16px;
}
.points__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 14px;
  background: var(--brand-50);
  color: var(--el-color-primary);
  font-size: 19px;
}
.points b {
  display: block;
  font-size: 16px;
}
.points small {
  display: block;
  margin-top: 3px;
  color: var(--text-muted);
  font-size: 14.5px;
  line-height: 1.5;
}
.stores {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 36px;
}
.store {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 12px;
  height: 58px;
  padding: 0 22px 0 18px;
  border-radius: 16px;
  background: #111317;
  color: #fff;
  cursor: not-allowed;
  opacity: 0.92;
}
.store__text {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}
.store__text small {
  color: rgba(255, 255, 255, 0.6);
  font-size: 11px;
}
.store__text b {
  font-size: 17px;
}
.store__soon {
  position: absolute;
  top: -10px;
  right: -8px;
  padding: 3px 9px;
  border-radius: 999px;
  background: var(--lp-amber);
  color: #1b1202;
  font-size: 11px;
  font-style: normal;
  font-weight: 800;
  box-shadow: 0 6px 14px -6px rgba(245, 165, 36, 0.9);
  animation: wiggle 3.6s ease-in-out infinite;
}
@keyframes wiggle {
  0%,
  86%,
  100% {
    transform: rotate(0);
  }
  90% {
    transform: rotate(-8deg);
  }
  94% {
    transform: rotate(6deg);
  }
}
a.store--live {
  cursor: pointer;
  opacity: 1;
  text-decoration: none;
  transition: transform 0.2s;
}
a.store--live:hover {
  transform: translateY(-2px);
}
html.dark .store {
  background: #23262d;
}

/* Visual: rotating rings, a floating phone and two chips */
.app__visual {
  position: relative;
  display: grid;
  place-items: center;
  min-height: 640px;
}
.app__visual.reveal {
  transform: translateY(80px) rotate(3deg);
}
.app__visual.is-in {
  transform: none;
}
.rings {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
}
.rings i {
  position: absolute;
  border: 1.5px dashed var(--border-strong);
  border-radius: 50%;
  animation: spin 60s linear infinite;
}
.rings i:nth-child(1) {
  width: 340px;
  height: 340px;
  border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
}
.rings i:nth-child(2) {
  width: 480px;
  height: 480px;
  animation-direction: reverse;
  animation-duration: 80s;
}
.rings i:nth-child(3) {
  width: 620px;
  height: 620px;
  border-style: solid;
  border-color: var(--border);
}
.rings::before {
  content: '';
  width: 380px;
  height: 380px;
  border-radius: 50%;
  background: radial-gradient(circle, color-mix(in srgb, var(--el-color-primary) 30%, transparent), transparent 70%);
  filter: blur(20px);
}
.rings i:nth-child(1)::after,
.rings i:nth-child(2)::after {
  content: '';
  position: absolute;
  top: -6px;
  left: 50%;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: var(--lp-amber);
  box-shadow: 0 0 0 6px color-mix(in srgb, var(--lp-amber) 25%, transparent);
}
.rings i:nth-child(2)::after {
  background: var(--el-color-primary);
  box-shadow: 0 0 0 6px var(--brand-50);
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
.phone {
  position: relative;
  width: 290px;
  height: 600px;
  padding: 11px;
  border-radius: 48px;
  background: linear-gradient(160deg, #2e323a, #111317 40%);
  box-shadow:
    0 0 0 2px #40454f,
    0 60px 100px -40px rgba(14, 16, 19, 0.6),
    inset 0 0 0 1px rgba(255, 255, 255, 0.08);
  animation: float 6s ease-in-out infinite;
}
@keyframes float {
  50% {
    transform: translateY(-14px) rotate(-1deg);
  }
}
.phone::before {
  content: '';
  position: absolute;
  top: 22px;
  left: 50%;
  z-index: 2;
  width: 92px;
  height: 26px;
  border-radius: 20px;
  background: #08090b;
  transform: translateX(-50%);
}
.phone__screen {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  height: 100%;
  padding: 16px 16px 76px;
  overflow: hidden;
  border-radius: 38px;
  background: #f6f5f2;
  color: #16181d;
  font-size: 12px;
}
.ph__status {
  display: flex;
  justify-content: space-between;
  padding: 0 10px;
  font-size: 12.5px;
}
.ph__status span {
  display: flex;
  gap: 3px;
  align-items: flex-end;
}
.ph__status i {
  width: 4px;
  border-radius: 1px;
  background: #16181d;
}
.ph__status i:nth-child(1) {
  height: 5px;
}
.ph__status i:nth-child(2) {
  height: 8px;
}
.ph__status i:nth-child(3) {
  height: 11px;
}
.ph__hello {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 12px;
}
.ph__hello small {
  display: block;
  color: #64748b;
}
.ph__hello b {
  font: 800 19px var(--font-display);
}
.ph__bell {
  position: relative;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 12px;
  background: #fff;
  font-size: 16px;
  box-shadow: 0 2px 6px rgba(22, 24, 29, 0.06);
  animation: ring 4s ease-in-out infinite;
}
.ph__dot {
  position: absolute;
  top: 7px;
  right: 8px;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #ef4444;
}
@keyframes ring {
  0%,
  80%,
  100% {
    transform: rotate(0);
  }
  84% {
    transform: rotate(14deg);
  }
  88% {
    transform: rotate(-12deg);
  }
  92% {
    transform: rotate(8deg);
  }
}
.ph__trip {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px;
  border-radius: 18px;
  background: linear-gradient(150deg, #2b8e9d, #0b4a55);
  color: #fff;
  box-shadow: 0 14px 26px -14px rgba(15, 101, 117, 0.9);
}
.ph__trip small {
  opacity: 0.75;
}
.ph__trip b {
  font-size: 15px;
}
.ph__bar {
  height: 6px;
  margin-top: 6px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.25);
}
.ph__bar i {
  display: block;
  width: 64%;
  height: 100%;
  border-radius: inherit;
  background: var(--lp-amber);
  animation: grow 2.4s var(--lp-ease) 0.6s both;
}
@keyframes grow {
  from {
    width: 0;
  }
}
.ph__eta {
  margin-top: 2px;
  font-size: 11px;
  opacity: 0.85;
}
.ph__map {
  height: 104px;
  overflow: hidden;
  border-radius: 16px;
  background:
    radial-gradient(circle at 1px 1px, #d8d6cf 1px, transparent 0) 0 0 / 12px 12px,
    #ecebe6;
}
.ph__map svg {
  width: 100%;
  height: 100%;
}
.road {
  fill: none;
  stroke: #fff;
  stroke-width: 9;
}
.route {
  fill: none;
  stroke: #0f6575;
  stroke-width: 3.5;
  stroke-linecap: round;
  stroke-dasharray: 300;
  stroke-dashoffset: 300;
  animation: draw 2s var(--lp-ease) 0.4s forwards;
}
@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}
.dest {
  fill: #ef4444;
  stroke: #fff;
  stroke-width: 3;
}
.me {
  fill: var(--lp-amber);
  stroke: #fff;
  stroke-width: 3;
}
.ph__title {
  margin-top: 2px;
  color: #64748b;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-size: 10.5px;
}
.ph__near {
  display: grid;
  gap: 7px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.ph__near li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border: 1.5px solid transparent;
  border-radius: 14px;
  background: #fff;
  transition:
    border-color 0.4s ease,
    transform 0.4s var(--lp-ease),
    box-shadow 0.4s ease;
  animation: slide-in 0.6s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 140ms + 600ms);
}
@keyframes slide-in {
  from {
    opacity: 0;
    transform: translateX(24px);
  }
}
.ph__near li.on {
  border-color: var(--tone);
  transform: scale(1.03);
  box-shadow: 0 10px 20px -12px var(--tone);
}
.ph__near .mark {
  flex: none;
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 10px;
  background: color-mix(in srgb, var(--tone) 16%, #fff);
  color: var(--tone);
  font-weight: 900;
  font-size: 14px;
}
.ph__near b {
  display: block;
  font-size: 12.5px;
}
.ph__near small {
  color: #64748b;
  font-size: 11px;
}
.tone-amber {
  --tone: #f59e0b;
}
.tone-blue {
  --tone: #0f6575;
}
.tone-green {
  --tone: #16a34a;
}
.ph__tabs {
  position: absolute;
  right: 12px;
  bottom: 12px;
  left: 12px;
  display: flex;
  justify-content: space-around;
  height: 54px;
  align-items: center;
  border-radius: 22px;
  background: #fff;
  color: #94a3b8;
  font-size: 19px;
  box-shadow: 0 -4px 18px -10px rgba(22, 24, 29, 0.2);
}
.ph__tabs .on {
  color: #0f6575;
}

.chip {
  position: absolute;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border: 1px solid var(--border);
  border-radius: 14px;
  background: var(--surface);
  box-shadow: var(--shadow-lg);
  font-size: 13.5px;
  font-weight: 700;
  white-space: nowrap;
}
.chip i {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
}
.chip i.amber {
  background: var(--lp-amber);
  box-shadow: 0 0 0 4px rgba(245, 165, 36, 0.22);
}
.chip--a {
  top: 22%;
  left: 2%;
  animation: float 5s ease-in-out 0.8s infinite;
}
.chip--b {
  right: 2%;
  bottom: 24%;
  animation: float 5.5s ease-in-out 1.6s infinite reverse;
}

@media (max-width: 1020px) {
  .app {
    grid-template-columns: 1fr;
    gap: 24px;
  }
}
@media (max-width: 560px) {
  .app {
    padding-top: 100px;
  }
  .app__visual {
    min-height: 600px;
  }
  .rings i:nth-child(3) {
    display: none;
  }
  .chip i.amber {
  background: var(--lp-amber);
  box-shadow: 0 0 0 4px rgba(245, 165, 36, 0.22);
}
.chip--a {
    top: 6%;
    left: 0;
  }
  .chip--b {
    right: 0;
    bottom: 4%;
  }
}
</style>
