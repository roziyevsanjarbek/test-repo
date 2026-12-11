<script setup lang="ts">
import { ChatDotRound, Guide, Location, Odometer, Shop, Tools, UserFilled } from '@element-plus/icons-vue'
import { vReveal } from './motion'

const trucks = [
  { img: '/landing/trucks/tent.jpg', type: 'tent', year: 2021, price: '62 000' },
  { img: '/landing/trucks/refrigerator.jpg', type: 'ref', year: 2020, price: '71 500' },
  { img: '/landing/trucks/tral.jpg', type: 'tral', year: 2019, price: '48 000' },
  { img: '/landing/trucks/avtovoz.jpg', type: 'carrier', year: 2022, price: '83 000' },
]
// Queue per hour at one crossing; the level colours follow the checkpoints page (0 / 1-49 / 50-149 / 150+).
const queue = [22, 34, 48, 61, 75, 92, 118, 142, 160, 131, 96, 64]
const level = (n: number) => (n >= 150 ? 'red' : n >= 50 ? 'amber' : 'green')
const pins = [
  [18, 30], [34, 62], [52, 24], [66, 48], [80, 70], [28, 82], [72, 18], [46, 74], [88, 38], [12, 56],
]
const columns = [
  { key: 'applied', people: ['RS', 'DT', 'BO'] },
  { key: 'interview', people: ['AM', 'KN'] },
  { key: 'check', people: ['ZU', 'SH'] },
  { key: 'hired', people: ['UJ'] },
] as const
const wave = [40, 70, 55, 90, 65, 100, 45, 80, 60, 95, 50, 75, 35, 85, 60, 70, 45, 55]
</script>

<template>
  <section id="features" class="feat lp-container">
    <header class="feat__head">
      <span v-reveal class="lp-eyebrow">{{ $t('landing.features.eyebrow') }}</span>
      <h2 v-reveal="80" class="lp-h2">{{ $t('landing.features.title') }}</h2>
      <p v-reveal="160">{{ $t('landing.features.subtitle') }}</p>
    </header>

    <div class="bento">
      <!-- Truck market -->
      <article v-reveal class="tile tile--wide tile--market">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><Shop /></el-icon></span>
          <h3>{{ $t('landing.features.market.title') }}</h3>
          <p>{{ $t('landing.features.market.desc') }}</p>
        </div>
        <div class="ill ill--market">
          <div class="trucks">
            <div v-for="(t, i) in [...trucks, ...trucks]" :key="i" class="truck" :aria-hidden="i >= trucks.length">
              <img :src="t.img" alt="" loading="lazy" />
              <span class="truck__info">
                <b>{{ $t(`landing.features.mock.trucks.${t.type}`) }} · {{ t.year }}</b>
                <span>${{ t.price }}</span>
              </span>
            </div>
          </div>
        </div>
      </article>

      <!-- Chat -->
      <article v-reveal="120" class="tile tile--chat">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><ChatDotRound /></el-icon></span>
          <h3>{{ $t('landing.features.chat.title') }}</h3>
          <p>{{ $t('landing.features.chat.desc') }}</p>
        </div>
        <div class="ill ill--chat">
          <span class="bub bub--in">{{ $t('landing.features.mock.chat_in') }}</span>
          <span class="bub bub--out">{{ $t('landing.features.mock.chat_out') }}</span>
          <span class="bub bub--in bub--voice">
            <i class="play" />
            <span class="wave"><i v-for="(h, n) in wave" :key="n" :style="{ height: `${h}%`, '--n': n }" /></span>
            <small>0:12</small>
          </span>
          <span class="bub bub--out bub--typing"><i /><i /><i /></span>
        </div>
      </article>

      <!-- Border queues -->
      <article v-reveal class="tile">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><Guide /></el-icon></span>
          <h3>{{ $t('landing.features.border.title') }}</h3>
          <p>{{ $t('landing.features.border.desc') }}</p>
        </div>
        <div class="ill ill--queue">
          <div class="queue__top">
            <b>{{ $t('landing.features.mock.checkpoint') }}</b>
            <span class="queue__live"><i />34 {{ $t('landing.features.mock.queue') }}</span>
          </div>
          <div class="queue__bars">
            <i v-for="(q, i) in queue" :key="i" :class="`lv-${level(q)}`" :style="{ height: `${(q / 160) * 100}%`, '--i': i }" />
          </div>
        </div>
      </article>

      <!-- Fuel stations -->
      <article v-reveal="100" class="tile">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><Location /></el-icon></span>
          <h3>{{ $t('landing.features.fuel.title') }}</h3>
          <p>{{ $t('landing.features.fuel.desc') }}</p>
        </div>
        <div class="ill ill--fuel">
          <span v-for="(p, i) in pins" :key="i" class="fpin" :style="{ left: `${p[0]}%`, top: `${p[1]}%`, '--i': i }" />
          <span class="you" />
          <span class="fuels">
            <em v-for="f in ['diesel', 'adblue', 'methane']" :key="f">{{ $t(`landing.features.mock.fuel.${f}`) }}</em>
          </span>
        </div>
      </article>

      <!-- Truck parkings -->
      <article v-reveal="200" class="tile">
        <div class="tile__text">
          <span class="tile__icon"><b class="p">P</b></span>
          <h3>{{ $t('landing.features.parking.title') }}</h3>
          <p>{{ $t('landing.features.parking.desc') }}</p>
        </div>
        <div class="ill ill--park">
          <div class="slots">
            <i v-for="n in 21" :key="n" :style="{ '--n': n }" />
          </div>
          <span class="secure">
            <span class="shields"><i v-for="n in 4" :key="n" :class="{ on: n <= 3 }" /></span>
            {{ $t('landing.features.mock.secure') }}
          </span>
        </div>
      </article>

      <!-- Hiring pipeline -->
      <article v-reveal class="tile tile--wide tile--hiring">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><UserFilled /></el-icon></span>
          <h3>{{ $t('landing.features.hiring.title') }}</h3>
          <p>{{ $t('landing.features.hiring.desc') }}</p>
        </div>
        <div class="ill ill--kanban">
          <div v-for="c in columns" :key="c.key" class="col">
            <small>{{ $t(`landing.features.mock.columns.${c.key}`) }}</small>
            <span v-for="p in c.people" :key="p" class="cand"><i />{{ p }}</span>
          </div>
          <span class="cand cand--moving"><i />AK</span>
        </div>
      </article>

      <!-- Service log -->
      <article v-reveal="120" class="tile">
        <div class="tile__text">
          <span class="tile__icon"><el-icon><Tools /></el-icon></span>
          <h3>{{ $t('landing.features.service.title') }}</h3>
          <p>{{ $t('landing.features.service.desc') }}</p>
        </div>
        <div class="ill ill--service">
          <ul class="log">
            <li v-for="(k, i) in ['oil', 'tires', 'brakes']" :key="k" :style="{ '--i': i }">
              <i />{{ $t(`landing.features.mock.service.${k}`) }}
            </li>
          </ul>
          <div class="next">
            <span><el-icon><Odometer /></el-icon>{{ $t('landing.features.mock.service.next') }}</span>
            <b>1 200 km</b>
          </div>
          <span class="meter"><i /></span>
        </div>
      </article>
    </div>
  </section>
</template>

<style scoped>
.feat {
  padding-top: 130px;
}
.feat__head {
  max-width: 760px;
  margin: 0 auto;
  text-align: center;
}
.feat__head p {
  margin: 16px 0 0;
  color: var(--text-muted);
  font-size: 17px;
  line-height: 1.6;
}
.bento {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-top: 56px;
}
.tile {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
  padding: 26px;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 26px;
  background: var(--surface);
  transition:
    opacity 0.8s var(--lp-ease) var(--reveal-delay, 0ms),
    transform 0.8s var(--lp-ease) var(--reveal-delay, 0ms),
    box-shadow 0.4s ease,
    border-color 0.4s ease;
}
.tile::before {
  content: '';
  position: absolute;
  inset: -1px;
  border-radius: inherit;
  background: radial-gradient(400px circle at 50% 0%, var(--brand-50), transparent 70%);
  opacity: 0;
  transition: opacity 0.4s ease;
  pointer-events: none;
}
.tile:hover {
  border-color: var(--el-color-primary-light-7);
  box-shadow: var(--shadow-lg);
}
.tile:hover::before {
  opacity: 1;
}
.tile.reveal.is-in:hover {
  transform: translateY(-4px);
}
.tile--wide {
  grid-column: span 2;
  flex-direction: row;
  align-items: stretch;
}
.tile--wide .tile__text {
  flex: 0 0 38%;
}
.tile--wide .ill {
  flex: 1;
}
.tile__text {
  position: relative;
}
.tile__icon {
  display: grid;
  place-items: center;
  width: 46px;
  height: 46px;
  border-radius: 14px;
  background: var(--brand-50);
  color: var(--el-color-primary);
  font-size: 20px;
  transition: transform 0.5s var(--lp-ease);
}
.tile:hover .tile__icon {
  transform: rotate(-8deg) scale(1.08);
}
.p {
  font: 900 20px var(--font-display);
}
.tile h3 {
  margin: 18px 0 8px;
  font-family: var(--font-display);
  font-size: 21px;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.tile p {
  margin: 0;
  color: var(--text-muted);
  font-size: 15px;
  line-height: 1.55;
}
.ill {
  position: relative;
  min-height: 190px;
  overflow: hidden;
  border-radius: 18px;
  background: var(--surface-muted);
}
/* Illustrations only start moving once their tile is on screen. */
.tile:not(.is-in) .ill * {
  animation-play-state: paused !important;
}

/* market: an endless conveyor of listings */
.ill--market {
  display: flex;
  align-items: center;
  mask-image: linear-gradient(90deg, transparent, #000 8%, #000 92%, transparent);
}
.trucks {
  display: flex;
  gap: 14px;
  width: max-content;
  padding: 0 14px;
  animation: conveyor 26s linear infinite;
}
.tile--market:hover .trucks {
  animation-play-state: paused;
}
@keyframes conveyor {
  to {
    transform: translateX(calc(-50% - 7px));
  }
}
.truck {
  width: 270px;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 16px;
  background: var(--surface);
  box-shadow: var(--shadow-md);
}
.truck img {
  display: block;
  width: 100%;
  height: 180px;
  object-fit: cover;
}
.truck__info {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  padding: 10px 12px;
  font-size: 14px;
}
.truck__info span {
  color: var(--el-color-primary);
  font-weight: 800;
}

/* chat */
.ill--chat {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px;
}
.bub {
  max-width: 82%;
  padding: 9px 13px;
  border-radius: 16px 16px 16px 4px;
  background: var(--surface);
  box-shadow: var(--shadow-sm);
  font-size: 13.5px;
  animation: bubble 0.5s var(--lp-ease) both;
}
.bub:nth-child(2) {
  animation-delay: 0.5s;
}
.bub:nth-child(3) {
  animation-delay: 1s;
}
.bub:nth-child(4) {
  animation-delay: 1.5s;
}
.bub--out {
  align-self: flex-end;
  border-radius: 16px 16px 4px 16px;
  background: var(--el-color-primary);
  color: #fff;
}
@keyframes bubble {
  from {
    opacity: 0;
    transform: translateY(10px) scale(0.92);
  }
}
.bub--voice {
  display: flex;
  align-items: center;
  gap: 10px;
}
.play {
  width: 0;
  height: 0;
  border-left: 9px solid var(--el-color-primary);
  border-top: 6px solid transparent;
  border-bottom: 6px solid transparent;
}
.wave {
  display: flex;
  align-items: center;
  gap: 2px;
  height: 22px;
}
.wave i {
  width: 3px;
  border-radius: 2px;
  background: var(--el-color-primary);
  animation: wave 1.1s ease-in-out infinite alternate;
  animation-delay: calc(var(--n) * -90ms);
}
@keyframes wave {
  to {
    transform: scaleY(0.35);
  }
}
.bub small {
  color: var(--text-soft);
}
.bub--typing {
  display: flex;
  gap: 4px;
  padding: 12px 14px;
}
.bub--typing i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #fff;
  animation: blink 1.2s ease-in-out infinite;
}
.bub--typing i:nth-child(2) {
  animation-delay: 0.15s;
}
.bub--typing i:nth-child(3) {
  animation-delay: 0.3s;
}
@keyframes blink {
  0%,
  60%,
  100% {
    opacity: 0.35;
    transform: none;
  }
  30% {
    opacity: 1;
    transform: translateY(-3px);
  }
}

/* border queues */
.ill--queue {
  display: flex;
  flex-direction: column;
  padding: 16px;
}
.queue__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13.5px;
}
.queue__live {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--text-muted);
  font-size: 12.5px;
}
.queue__live i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #16a34a;
  animation: blink 1.6s ease-in-out infinite;
}
.queue__bars {
  display: flex;
  align-items: flex-end;
  gap: 5px;
  flex: 1;
  padding-top: 14px;
}
.queue__bars i {
  flex: 1;
  border-radius: 5px 5px 2px 2px;
  transform-origin: bottom;
  animation:
    grow-y 0.8s var(--lp-ease) both,
    breathe 3s ease-in-out infinite alternate;
  animation-delay: calc(var(--i) * 60ms), calc(var(--i) * 200ms + 1s);
}
.lv-green {
  background: #22c55e;
}
.lv-amber {
  background: #f59e0b;
}
.lv-red {
  background: #ef4444;
}
@keyframes grow-y {
  from {
    transform: scaleY(0);
  }
}
@keyframes breathe {
  to {
    transform: scaleY(0.82);
  }
}

/* fuel */
.ill--fuel {
  background:
    radial-gradient(circle at 1px 1px, var(--border-strong) 1px, transparent 0) 0 0 / 14px 14px,
    var(--surface-muted);
}
.fpin {
  position: absolute;
  width: 14px;
  height: 14px;
  margin: -7px 0 0 -7px;
  border: 3px solid var(--surface);
  border-radius: 50%;
  background: var(--lp-amber);
  box-shadow: 0 4px 10px -2px rgba(245, 165, 36, 0.7);
  animation: drop 0.6s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 120ms + 200ms);
}
.fpin:nth-child(3n) {
  background: var(--el-color-primary);
  box-shadow: 0 4px 10px -2px rgba(58, 111, 248, 0.7);
}
@keyframes drop {
  from {
    opacity: 0;
    transform: translateY(-24px) scale(0.6);
  }
}
.you {
  position: absolute;
  left: 50%;
  top: 46%;
  width: 16px;
  height: 16px;
  margin: -8px;
  border: 3px solid #fff;
  border-radius: 50%;
  background: #16a34a;
}
.you::after {
  content: '';
  position: absolute;
  inset: -3px;
  border-radius: 50%;
  border: 2px solid #16a34a;
  animation: radar 2.2s ease-out infinite;
}
@keyframes radar {
  to {
    transform: scale(5);
    opacity: 0;
  }
}
.fuels {
  position: absolute;
  left: 12px;
  bottom: 12px;
  display: flex;
  gap: 6px;
}
.fuels em {
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--surface);
  box-shadow: var(--shadow-sm);
  font-size: 12px;
  font-style: normal;
  font-weight: 700;
}

/* parking */
.ill--park {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 16px;
}
.slots {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 6px;
}
.slots i {
  height: 30px;
  border: 1.5px dashed var(--border-strong);
  border-radius: 6px;
  animation: park 7s ease-in-out infinite;
  animation-delay: calc(var(--n) * 0.29s);
}
@keyframes park {
  0%,
  20% {
    background: transparent;
    border-color: var(--border-strong);
  }
  30%,
  80% {
    background: var(--el-color-primary);
    border-color: var(--el-color-primary);
  }
  90%,
  100% {
    background: transparent;
  }
}
.secure {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  align-self: flex-start;
  margin-top: 14px;
  padding: 6px 12px;
  border-radius: 999px;
  background: var(--surface);
  box-shadow: var(--shadow-sm);
  font-size: 12.5px;
  font-weight: 700;
}
.shields {
  display: flex;
  gap: 3px;
}
.shields i {
  width: 10px;
  height: 12px;
  border-radius: 3px 3px 6px 6px;
  background: var(--border-strong);
}
.shields .on {
  background: #16a34a;
}

/* hiring kanban */
.ill--kanban {
  min-height: 236px;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
  padding: 14px;
}
.col {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 10px;
  border-radius: 14px;
  background: color-mix(in srgb, var(--surface) 60%, transparent);
}
.col small {
  color: var(--text-muted);
  font-size: 12px;
  font-weight: 700;
}
.cand {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 36px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface);
  font-size: 12.5px;
  font-weight: 700;
}
.cand i {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: linear-gradient(160deg, #5b8cff, #2557e6);
}
/* One candidate walks the whole pipeline: applied → interview → check → hired. */
.cand--moving {
  position: absolute;
  top: 180px;
  left: 24px;
  width: calc((100% - 28px - 30px) / 4 - 20px);
  border-color: var(--lp-amber);
  box-shadow: 0 12px 24px -10px rgba(245, 165, 36, 0.7);
  animation: pipeline 8s var(--lp-ease) infinite;
}
.cand--moving i {
  background: var(--lp-amber);
}
@keyframes pipeline {
  0%,
  12% {
    transform: translateX(0);
  }
  25%,
  37% {
    transform: translateX(calc(100% + 30px));
  }
  50%,
  62% {
    transform: translateX(calc(200% + 60px));
  }
  75%,
  92% {
    transform: translateX(calc(300% + 90px));
    border-color: #16a34a;
  }
  100% {
    transform: translateX(0);
    opacity: 0;
  }
}

/* service log */
.ill--service {
  display: flex;
  flex-direction: column;
  padding: 16px;
}
.log {
  display: grid;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.log li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 12px;
  border-radius: 12px;
  background: var(--surface);
  font-size: 13px;
  font-weight: 600;
  animation: slide-in 0.6s var(--lp-ease) both;
  animation-delay: calc(var(--i) * 150ms + 200ms);
}
.log i {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #16a34a url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center / 11px no-repeat;
}
@keyframes slide-in {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
}
.next {
  display: flex;
  justify-content: space-between;
  margin-top: auto;
  padding-top: 12px;
  font-size: 13px;
}
.next span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--text-muted);
}
.meter {
  height: 8px;
  margin-top: 8px;
  overflow: hidden;
  border-radius: 8px;
  background: var(--border);
}
.meter i {
  display: block;
  width: 84%;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, #22c55e, #f59e0b);
  transform-origin: left;
  animation: fill-x 1.6s var(--lp-ease) 0.6s both;
}
@keyframes fill-x {
  from {
    transform: scaleX(0);
  }
}

@media (max-width: 1020px) {
  .bento {
    grid-template-columns: 1fr 1fr;
  }
  .tile--wide {
    flex-direction: column;
  }
}
@media (max-width: 680px) {
  .feat {
    padding-top: 96px;
  }
  .bento {
    grid-template-columns: 1fr;
  }
  .tile--wide {
    grid-column: auto;
  }
  .tile {
    padding: 20px;
  }
  .ill--kanban {
    grid-template-columns: repeat(2, 1fr);
  }
  .cand--moving {
    display: none;
  }
}
</style>
