<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Bell, Box, ChatDotRound, DataLine, Location, Search, Van } from '@element-plus/icons-vue'
import { useCycle, useScrollY, vReveal } from './motion'

const TABS = ['dashboard', 'market', 'tracking'] as const
const TAB_MS = 6500
const { index, paused, go } = useCycle(TABS.length, TAB_MS, { autostart: false })

// The screen starts tipped back and stands up as the section scrolls into view.
const stage = ref<HTMLElement | null>(null)
const scrollY = useScrollY()
const tilt = computed(() => {
  void scrollY.value
  if (!stage.value) return 16
  const r = stage.value.getBoundingClientRect()
  const p = Math.min(1, Math.max(0, (window.innerHeight - r.top) / (window.innerHeight * 0.75)))
  return 16 * (1 - p)
})

const kpis = [
  { key: 'trips', value: '24', delta: 12 },
  { key: 'revenue', value: '$48 200', delta: 8 },
  { key: 'drivers', value: '36', delta: 4 },
]
// Start the tab rotation from the first tab once the screen is actually seen.
const started = ref(false)
let io: IntersectionObserver | null = null
onMounted(() => {
  io = new IntersectionObserver(
    ([e]) => {
      if (!e?.isIntersecting) return
      io?.disconnect()
      started.value = true
      go(0)
    },
    { threshold: 0.35 },
  )
  if (stage.value) io.observe(stage.value)
})
onBeforeUnmount(() => io?.disconnect())

const bars = [38, 52, 44, 61, 57, 72, 66, 80, 74, 88, 82, 96]
const loads = [
  { from: 'tashkent', to: 'moscow', type: 'tent', weight: 20, price: '2 400' },
  { from: 'almaty', to: 'novosibirsk', type: 'ref', weight: 18, price: '1 850' },
  { from: 'tashkent', to: 'baku', type: 'container', weight: 24, price: '2 950' },
  { from: 'astana', to: 'kazan', type: 'board', weight: 12, price: '1 300' },
]
</script>

<template>
  <section id="platform" class="plat">
    <div class="plat__bg" />
    <div class="lp-container">
      <header class="plat__head">
        <span v-reveal class="lp-eyebrow plat__eyebrow">{{ $t('landing.platform.eyebrow') }}</span>
        <h2 v-reveal="80" class="lp-h2">{{ $t('landing.platform.title') }}</h2>
        <p v-reveal="160">{{ $t('landing.platform.subtitle') }}</p>
      </header>

      <div class="plat__body">
        <div class="tabs" role="tablist">
          <button
            v-for="(t, i) in TABS"
            :key="t"
            v-reveal="i * 120"
            type="button"
            role="tab"
            class="tab"
            :class="{ 'tab--on': index === i }"
            :aria-selected="index === i"
            @click="go(i)"
          >
            <span class="tab__num">0{{ i + 1 }}</span>
            <span class="tab__text">
              <b>{{ $t(`landing.platform.tabs.${t}.title`) }}</b>
              <span class="tab__desc"><span>{{ $t(`landing.platform.tabs.${t}.desc`) }}</span></span>
            </span>
            <span class="tab__bar">
              <i v-if="started && index === i" :key="index" :style="{ animationDuration: `${TAB_MS}ms`, animationPlayState: paused ? 'paused' : 'running' }" />
            </span>
          </button>
        </div>

        <div ref="stage" v-reveal="120" class="stage" @mouseenter="paused = true" @mouseleave="paused = false">
          <div class="frame" :style="{ transform: `rotateX(${tilt}deg) scale(${1 - tilt / 200})` }">
            <div class="frame__bar">
              <i /><i /><i />
              <span class="frame__url">app.izidriver.uz/carrier</span>
            </div>
            <div class="app">
              <aside class="app__side">
                <span class="app__logo" />
                <el-icon v-for="(ic, i) in [DataLine, Box, Location, Van, ChatDotRound]" :key="i" :class="{ on: i === index }"><component :is="ic" /></el-icon>
              </aside>

              <Transition name="screen" mode="out-in">
                <!-- Dashboard -->
                <div v-if="index === 0" key="d" class="scr">
                  <div class="kpis">
                    <div v-for="(k, i) in kpis" :key="k.key" class="kpi" :style="{ '--i': i }">
                      <small>{{ $t(`landing.platform.mock.kpi_${k.key}`) }}</small>
                      <b>{{ k.value }}</b>
                      <em>+{{ k.delta }}%</em>
                    </div>
                  </div>
                  <div class="row2">
                    <div class="panel chart">
                      <small>{{ $t('landing.platform.mock.chart') }}</small>
                      <div class="bars">
                        <i v-for="(h, i) in bars" :key="i" :style="{ height: `${h}%`, '--i': i }" />
                      </div>
                    </div>
                    <div class="panel donut">
                      <small>{{ $t('landing.platform.mock.fleet') }}</small>
                      <span class="donut__ring">
                        <svg viewBox="0 0 120 120">
                          <circle cx="60" cy="60" r="46" class="donut__track" />
                          <circle cx="60" cy="60" r="46" class="donut__val" />
                        </svg>
                        <b>82%</b>
                      </span>
                      <span>{{ $t('landing.platform.mock.fleet_busy') }}</span>
                    </div>
                  </div>
                </div>

                <!-- Cargo market -->
                <div v-else-if="index === 1" key="m" class="scr">
                  <div class="search">
                    <el-icon><Search /></el-icon>
                    <span class="typing">{{ $t('cities.tashkent') }} → {{ $t('cities.moscow') }}</span>
                  </div>
                  <div class="loads">
                    <div v-for="(l, i) in loads" :key="i" class="load" :style="{ '--i': i }">
                      <span class="load__route">
                        <b>{{ $t(`cities.${l.from}`) }} → {{ $t(`cities.${l.to}`) }}</b>
                        <small>{{ $t(`landing.platform.mock.types.${l.type}`) }} · {{ l.weight }} t</small>
                      </span>
                      <span v-if="i === 0" class="badge">{{ $t('landing.platform.mock.new') }}</span>
                      <span class="load__price">${{ l.price }}</span>
                      <span class="load__btn" :class="{ 'load__btn--sent': i === 1 }">
                        <span>{{ $t('landing.platform.mock.offer') }}</span>
                        <span>✓ {{ $t('landing.platform.mock.sent') }}</span>
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Tracking -->
                <div v-else key="t" class="scr scr--map">
                  <svg class="map" viewBox="0 0 400 230" preserveAspectRatio="xMidYMin slice">
                    <defs>
                      <pattern id="lp-dots" width="14" height="14" patternUnits="userSpaceOnUse">
                        <circle cx="2" cy="2" r="1.1" fill="rgba(148,163,184,0.22)" />
                      </pattern>
                    </defs>
                    <rect width="400" height="230" fill="url(#lp-dots)" />
                    <path id="lp-route" class="route" d="M330 150 C 290 125, 250 120, 215 98 S 130 58, 70 44" />
                    <path class="route route--done" d="M330 150 C 290 125, 250 120, 215 98 S 130 58, 70 44" />
                    <g v-for="(p, i) in [[330, 150], [215, 98], [70, 44]]" :key="i" class="pin" :style="{ '--i': i }">
                      <circle :cx="p[0]" :cy="p[1]" r="9" />
                      <circle :cx="p[0]" :cy="p[1]" r="4" />
                    </g>
                    <text x="330" y="172" text-anchor="middle">{{ $t('cities.tashkent') }}</text>
                    <text x="215" y="120" text-anchor="middle">{{ $t('landing.platform.mock.border') }}</text>
                    <text x="70" y="28" text-anchor="middle">{{ $t('cities.moscow') }}</text>
                    <g class="truck">
                      <circle r="11" />
                      <animateMotion dur="7s" repeatCount="indefinite" keyPoints="0;0.62;0.62" keyTimes="0;0.8;1" calcMode="spline" keySplines="0.4 0 0.2 1;0 0 1 1">
                        <mpath href="#lp-route" />
                      </animateMotion>
                    </g>
                  </svg>
                  <div class="trip">
                    <span class="trip__driver"><i>AK</i>{{ $t('landing.platform.mock.driver') }}</span>
                    <span><small>{{ $t('landing.platform.mock.speed') }}</small><b>78 km/h</b></span>
                    <span><small>{{ $t('landing.platform.mock.next_stop') }}</small><b>{{ $t('landing.platform.mock.border') }}</b></span>
                  </div>
                </div>
              </Transition>
            </div>
          </div>

          <!-- Floating notifications around the screen -->
          <div class="float float--a"><el-icon><Bell /></el-icon>{{ $t('landing.platform.float.offer') }}</div>
          <div class="float float--b"><i class="ok">✓</i>{{ $t('landing.platform.float.applicant') }}</div>
          <div class="float float--c"><el-icon><Location /></el-icon>{{ $t('landing.platform.float.border') }}</div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.plat {
  position: relative;
  margin-top: 140px;
  padding: 120px 0 140px;
  overflow: hidden;
  color: #fff;
  background: var(--lp-ink);
  isolation: isolate;
}
.plat__bg {
  position: absolute;
  inset: 0;
  z-index: -1;
  background:
    radial-gradient(40% 50% at 85% 20%, rgba(43, 142, 157, 0.28), transparent 70%),
    radial-gradient(30% 40% at 10% 90%, rgba(245, 165, 36, 0.12), transparent 70%),
    linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px) 0 0 / 56px 56px,
    linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px) 0 0 / 56px 56px;
  mask-image: linear-gradient(180deg, transparent, #000 15%, #000 85%, transparent);
  animation: drift 30s linear infinite;
}
@keyframes drift {
  to {
    background-position:
      0 0,
      0 0,
      0 56px,
      56px 0;
  }
}
.plat__head {
  max-width: 760px;
  margin: 0 auto;
  text-align: center;
}
.plat__eyebrow {
  color: #8fd3dd;
}
.plat__head .lp-h2 {
  color: #fff;
}
.plat__head p {
  margin: 16px 0 0;
  color: rgba(233, 236, 239, 0.72);
  font-size: 17px;
  line-height: 1.6;
}
.plat__body {
  display: grid;
  grid-template-columns: 340px minmax(0, 1fr);
  gap: 56px;
  align-items: center;
  margin-top: 64px;
}

/* Tabs */
.tabs {
  display: grid;
  gap: 12px;
}
.tab {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 4px 16px;
  padding: 20px 22px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  background: rgba(255, 255, 255, 0.03);
  color: rgba(233, 236, 239, 0.6);
  text-align: left;
  font: inherit;
  cursor: pointer;
  transition:
    background-color 0.4s ease,
    border-color 0.4s ease,
    color 0.4s ease;
}
.tab:hover {
  color: #fff;
}
.tab--on {
  border-color: rgba(91, 192, 207, 0.45);
  background: linear-gradient(160deg, rgba(43, 142, 157, 0.18), rgba(43, 142, 157, 0.04));
  color: #fff;
}
.tab__num {
  font: 800 14px var(--font-display);
  color: var(--lp-amber);
  padding-top: 3px;
}
.tab__text b {
  font-family: var(--font-display);
  font-size: 18px;
}
.tab__desc {
  display: grid;
  grid-template-rows: 0fr;
  transition: grid-template-rows 0.5s var(--lp-ease);
}
.tab__desc span {
  min-height: 0;
  overflow: hidden;
  color: rgba(233, 236, 239, 0.7);
  font-size: 14.5px;
  line-height: 1.55;
}
.tab--on .tab__desc {
  grid-template-rows: 1fr;
}
.tab--on .tab__desc span {
  padding-top: 8px;
}
.tab__bar {
  grid-column: 1 / -1;
  height: 3px;
  margin-top: 12px;
  overflow: hidden;
  border-radius: 3px;
  background: rgba(255, 255, 255, 0.08);
}
.tab:not(.tab--on) .tab__bar {
  visibility: hidden;
}
.tab__bar i {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, #5bc0cf, var(--lp-amber));
  transform-origin: left;
  animation: fill linear both;
}
@keyframes fill {
  from {
    transform: scaleX(0);
  }
}

/* Stage + browser frame */
.stage {
  position: relative;
  perspective: 1600px;
}
.frame {
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 18px;
  background: #16181d;
  box-shadow:
    0 60px 120px -40px rgba(0, 0, 0, 0.8),
    0 0 0 1px rgba(0, 0, 0, 0.4),
    0 0 80px -20px rgba(43, 142, 157, 0.35);
  transform-origin: 50% 100%;
  transition: transform 0.2s linear;
}
.frame__bar {
  display: flex;
  align-items: center;
  gap: 7px;
  height: 40px;
  padding: 0 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  background: #121418;
}
.frame__bar i {
  width: 11px;
  height: 11px;
  border-radius: 50%;
  background: #ef4444;
}
.frame__bar i:nth-child(2) {
  background: #f59e0b;
}
.frame__bar i:nth-child(3) {
  background: #22c55e;
}
.frame__url {
  margin: 0 auto;
  padding: 4px 16px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.05);
  color: rgba(233, 236, 239, 0.5);
  font-size: 12px;
}
.app {
  display: grid;
  grid-template-columns: 60px 1fr;
  height: 420px;
}
.app__side {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18px;
  padding-top: 16px;
  border-right: 1px solid rgba(255, 255, 255, 0.06);
  color: rgba(233, 236, 239, 0.4);
}
.app__logo {
  width: 28px;
  height: 28px;
  margin-bottom: 6px;
  border-radius: 9px;
  background: linear-gradient(160deg, #5bc0cf, #0f6575);
}
.app__side .el-icon {
  padding: 8px;
  border-radius: 10px;
  box-sizing: content-box;
  transition:
    background-color 0.4s ease,
    color 0.4s ease;
}
.app__side .on {
  background: rgba(15, 101, 117, 0.25);
  color: #5bc0cf;
}
.scr {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
  padding: 20px;
}
.screen-enter-active,
.screen-leave-active {
  transition:
    opacity 0.35s ease,
    transform 0.45s var(--lp-ease);
}
.screen-enter-from {
  opacity: 0;
  transform: translateY(18px);
}
.screen-leave-to {
  opacity: 0;
  transform: translateY(-12px);
}
.scr small {
  color: rgba(233, 236, 239, 0.5);
  font-size: 12px;
}

/* dashboard */
.kpis {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.kpi,
.panel {
  padding: 14px 16px;
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.04);
}
.kpi {
  display: grid;
  grid-template-columns: 1fr auto;
  align-items: end;
  gap: 4px 8px;
  animation: pop 0.6s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 90ms + 150ms);
}
.kpi small {
  grid-column: 1 / -1;
}
.kpi b {
  font: 800 22px var(--font-display);
}
.kpi em {
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(34, 197, 94, 0.18);
  color: #86efac;
  font-size: 11.5px;
  font-style: normal;
  font-weight: 700;
}
@keyframes pop {
  from {
    opacity: 0;
    transform: translateY(14px) scale(0.96);
  }
}
.row2 {
  display: grid;
  grid-template-columns: 1.7fr 1fr;
  gap: 12px;
  flex: 1;
  min-height: 0;
}
.chart {
  display: flex;
  flex-direction: column;
}
.bars {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  flex: 1;
  padding-top: 14px;
}
.bars i {
  flex: 1;
  border-radius: 6px 6px 2px 2px;
  background: linear-gradient(180deg, #5bc0cf, #0f6575);
  transform-origin: bottom;
  animation: grow-y 0.9s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 55ms + 300ms);
}
.bars i:nth-child(n + 10) {
  background: linear-gradient(180deg, #ffd27a, var(--lp-amber));
}
@keyframes grow-y {
  from {
    transform: scaleY(0);
  }
}
.donut {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.donut small {
  align-self: flex-start;
}
.donut svg {
  width: 120px;
  margin-top: 10px;
  transform: rotate(-90deg);
}
.donut__track,
.donut__val {
  fill: none;
  stroke-width: 12;
}
.donut__track {
  stroke: rgba(255, 255, 255, 0.08);
}
.donut__val {
  stroke: #16a34a;
  stroke-linecap: round;
  stroke-dasharray: 289;
  stroke-dashoffset: 52;
  animation: dash 1.4s var(--lp-ease) 0.4s both;
}
@keyframes dash {
  from {
    stroke-dashoffset: 289;
  }
}
.donut__ring {
  position: relative;
  display: block;
}
.donut b {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -40%);
  font: 800 24px var(--font-display);
}
.donut span {
  margin-top: 8px;
  color: rgba(233, 236, 239, 0.6);
  font-size: 12px;
}

/* market */
.search {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 42px;
  padding: 0 14px;
  border: 1px solid rgba(91, 192, 207, 0.4);
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.04);
  color: rgba(233, 236, 239, 0.85);
  font-size: 14px;
}
.typing {
  overflow: hidden;
  white-space: nowrap;
  border-right: 2px solid #5bc0cf;
  animation:
    type 1.4s steps(24) 0.2s both,
    caret 0.8s step-end infinite;
}
@keyframes type {
  from {
    max-width: 0;
  }
  to {
    max-width: 300px;
  }
}
@keyframes caret {
  50% {
    border-color: transparent;
  }
}
.loads {
  display: grid;
  gap: 10px;
}
.load {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.04);
  animation: slide-in 0.6s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 110ms + 700ms);
}
.load:first-child {
  border-color: rgba(245, 165, 36, 0.4);
  background: rgba(245, 165, 36, 0.06);
}
@keyframes slide-in {
  from {
    opacity: 0;
    transform: translateX(30px);
  }
}
.load__route {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  margin-right: auto;
}
.load__route b {
  overflow: hidden;
  font-size: 14px;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.badge {
  padding: 3px 9px;
  border-radius: 999px;
  background: var(--lp-amber);
  color: #1b1202;
  font-size: 11px;
  font-weight: 800;
  animation: throb 1.6s ease-in-out infinite;
}
@keyframes throb {
  50% {
    box-shadow: 0 0 0 6px rgba(245, 165, 36, 0.18);
  }
}
.load__price {
  font: 800 15px var(--font-display);
}
.load__btn {
  display: grid;
  height: 32px;
  overflow: hidden;
  border-radius: 9px;
  background: #0f6575;
  font-size: 12.5px;
  font-weight: 700;
  line-height: 32px;
}
.load__btn span {
  grid-area: 1 / 1;
  padding: 0 14px;
  text-align: center;
  transition: transform 0.45s var(--lp-ease);
}
.load__btn span:last-child {
  transform: translateY(100%);
}
.load__btn--sent {
  animation: sent-bg 0.01s linear 2.6s both;
}
.load__btn--sent span:first-child {
  animation: up-out 0.5s var(--lp-ease) 2.6s both;
}
.load__btn--sent span:last-child {
  animation: up-in 0.5s var(--lp-ease) 2.6s both;
}
@keyframes sent-bg {
  to {
    background: #16a34a;
  }
}
@keyframes up-out {
  to {
    transform: translateY(-100%);
  }
}
@keyframes up-in {
  to {
    transform: none;
  }
}

/* tracking */
.scr--map {
  position: relative;
  padding: 0;
}
.map {
  width: 100%;
  height: 100%;
  background: radial-gradient(70% 80% at 60% 50%, rgba(15, 101, 117, 0.16), transparent);
}
.map text {
  fill: rgba(233, 236, 239, 0.75);
  font: 600 10px var(--font-sans);
}
.route {
  fill: none;
  stroke: rgba(255, 255, 255, 0.16);
  stroke-width: 3;
  stroke-dasharray: 2 7;
  stroke-linecap: round;
}
.route--done {
  stroke: #5bc0cf;
  stroke-dasharray: 400;
  stroke-dashoffset: 400;
  stroke-width: 3.5;
  filter: drop-shadow(0 0 6px rgba(91, 192, 207, 0.7));
  animation: draw 2.2s var(--lp-ease) 0.3s forwards;
}
@keyframes draw {
  to {
    stroke-dashoffset: 150;
  }
}
.pin {
  transform-box: fill-box;
  transform-origin: center;
  animation: pin 0.5s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 0.5s + 0.2s);
}
.pin circle:first-child {
  fill: rgba(91, 192, 207, 0.18);
}
.pin circle:last-child {
  fill: #5bc0cf;
}
@keyframes pin {
  from {
    transform: scale(0);
  }
}
.truck circle {
  fill: var(--lp-amber);
  stroke: rgba(245, 165, 36, 0.35);
  stroke-width: 8;
}
.trip {
  position: absolute;
  right: 16px;
  bottom: 30px;
  left: 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 16px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 14px;
  background: rgba(18, 20, 24, 0.85);
  backdrop-filter: blur(8px);
  animation: pop 0.6s var(--lp-ease) 0.9s both;
}
.trip > span {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
}
.trip__driver {
  flex-direction: row !important;
  align-items: center;
  gap: 10px !important;
  font-weight: 700;
}
.trip__driver i {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: linear-gradient(160deg, #5bc0cf, #0f6575);
  font: 800 11px var(--font-sans);
  font-style: normal;
}

/* floating notifications */
.float {
  position: absolute;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 14px;
  background: rgba(22, 24, 29, 0.82);
  backdrop-filter: blur(12px);
  box-shadow: 0 20px 40px -16px rgba(0, 0, 0, 0.7);
  color: #fff;
  font-size: 13.5px;
  font-weight: 700;
  white-space: nowrap;
  opacity: 0;
  transform: translateY(20px) scale(0.9);
  transition:
    opacity 0.6s ease,
    transform 0.8s var(--lp-ease);
}
.stage.is-in .float {
  opacity: 1;
  transform: none;
}
.float--a {
  top: -22px;
  left: -36px;
  transition-delay: 0.7s;
}
.float--a .el-icon {
  color: var(--lp-amber);
}
.float--b {
  top: -24px;
  right: 6%;
  transition-delay: 1s;
}
.float--c {
  bottom: -24px;
  left: 30%;
  transition-delay: 1.3s;
}
.float--c .el-icon {
  color: #5bc0cf;
}
.stage.is-in .float--a {
  animation: bob 5s ease-in-out 1.5s infinite;
}
.stage.is-in .float--b {
  animation: bob 6s ease-in-out 2s infinite reverse;
}
.stage.is-in .float--c {
  animation: bob 5.5s ease-in-out 2.4s infinite;
}
@keyframes bob {
  50% {
    transform: translateY(-10px);
  }
}
.ok {
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #16a34a;
  font-size: 12px;
  font-style: normal;
}

@media (max-width: 1100px) {
  .plat__body {
    grid-template-columns: 1fr;
    gap: 40px;
  }
  .tabs {
    grid-template-columns: repeat(3, 1fr);
  }
  .float--a {
    left: -8px;
  }
}
@media (max-width: 760px) {
  .plat {
    margin-top: 100px;
    padding: 88px 0 100px;
  }
  .tabs {
    grid-template-columns: 1fr;
  }
  .app {
    grid-template-columns: 1fr;
    height: 400px;
  }
  .app__side,
  .float {
    display: none;
  }
  .kpis {
    grid-template-columns: 1fr 1fr;
  }
  .kpi:last-child {
    display: none;
  }
  .row2 {
    grid-template-columns: 1fr;
  }
  .donut {
    display: none;
  }
  .scr {
    padding: 14px;
  }
  .load__price {
    display: none;
  }
}
</style>
