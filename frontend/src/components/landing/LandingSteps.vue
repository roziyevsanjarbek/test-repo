<script setup lang="ts">
import { computed, ref } from 'vue'
import { Checked, DocumentAdd, Location, User, Van } from '@element-plus/icons-vue'
import { useScrollY, vReveal } from './motion'

const STEPS = [
  { key: 'signup', icon: User },
  { key: 'post', icon: DocumentAdd },
  { key: 'deal', icon: Checked },
  { key: 'track', icon: Location },
] as const

// The road fills while the section crosses the middle of the screen; a step lights up when the truck reaches it.
const road = ref<HTMLElement | null>(null)
const scrollY = useScrollY()
const progress = computed(() => {
  void scrollY.value
  if (!road.value) return 0
  const r = road.value.getBoundingClientRect()
  const start = window.innerHeight * 0.85
  const end = window.innerHeight * 0.35
  return Math.min(1, Math.max(0, (start - r.top) / (start - end)))
})
const reached = (i: number) => progress.value >= i / (STEPS.length - 1) - 0.001
</script>

<template>
  <section id="how" class="how lp-container">
    <header class="how__head">
      <span v-reveal class="lp-eyebrow">{{ $t('landing.steps.eyebrow') }}</span>
      <h2 v-reveal="80" class="lp-h2">{{ $t('landing.steps.title') }}</h2>
    </header>

    <div ref="road" class="road" :style="{ '--p': progress }">
      <div class="road__line"><i /></div>
      <span class="road__truck"><el-icon><Van /></el-icon></span>

      <ol class="steps">
        <li v-for="(s, i) in STEPS" :key="s.key" class="step" :class="{ 'step--on': reached(i) }">
          <span class="step__dot">
            <el-icon :size="22"><component :is="s.icon" /></el-icon>
          </span>
          <span class="step__num">0{{ i + 1 }}</span>
          <h3>{{ $t(`landing.steps.items.${s.key}.title`) }}</h3>
          <p>{{ $t(`landing.steps.items.${s.key}.desc`) }}</p>
        </li>
      </ol>
    </div>
  </section>
</template>

<style scoped>
.how {
  padding-top: 140px;
}
.how__head {
  max-width: 720px;
}
.road {
  --dot: 64px;
  position: relative;
  margin-top: 64px;
}
/* Horizontal road through the centres of the first and last dots. */
.road__line {
  position: absolute;
  top: calc(var(--dot) / 2 - 2px);
  /* Column centres: the grid has 4 columns with 3 gaps of 24px. */
  left: calc((100% - 72px) / 8);
  right: calc((100% - 72px) / 8);
  height: 4px;
  border-radius: 4px;
  background: repeating-linear-gradient(90deg, var(--border-strong) 0 10px, transparent 10px 20px);
}
.road__line i {
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--el-color-primary), var(--lp-amber));
  transform: scaleX(var(--p));
  transform-origin: left;
}
.road__truck {
  position: absolute;
  top: calc(var(--dot) / 2);
  left: calc((100% - 72px) / 8 + (75% + 18px) * var(--p));
  z-index: 2;
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: var(--lp-amber);
  color: #1b1202;
  box-shadow: 0 0 0 8px color-mix(in srgb, var(--lp-amber) 22%, transparent);
  transform: translate(-50%, -50%);
  opacity: calc(1 - (var(--p) - 0.98) * 50);
}
.steps {
  position: relative;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 24px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.step {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.step__dot {
  position: relative;
  z-index: 1;
  display: grid;
  place-items: center;
  width: var(--dot);
  height: var(--dot);
  border: 2px solid var(--border-strong);
  border-radius: 50%;
  background: var(--bg);
  color: var(--text-soft);
  transition:
    background 0.5s ease,
    border-color 0.5s ease,
    color 0.5s ease,
    transform 0.6s var(--lp-ease),
    box-shadow 0.6s ease;
}
.step--on .step__dot {
  border-color: transparent;
  background: linear-gradient(160deg, #5b8cff, #2557e6);
  color: #fff;
  transform: scale(1.08);
  box-shadow: 0 16px 36px -12px rgba(58, 111, 248, 0.75);
}
.step__num {
  margin-top: 22px;
  color: var(--text-soft);
  font: 800 13px var(--font-display);
  letter-spacing: 0.12em;
  transition: color 0.5s ease;
}
.step--on .step__num {
  color: var(--lp-amber);
}
.step h3 {
  margin: 8px 0;
  font-family: var(--font-display);
  font-size: 20px;
  font-weight: 800;
  opacity: 0.5;
  transform: translateY(8px);
  transition:
    opacity 0.6s ease,
    transform 0.6s var(--lp-ease);
}
.step p {
  max-width: 250px;
  margin: 0;
  color: var(--text-muted);
  font-size: 14.5px;
  line-height: 1.55;
  opacity: 0.4;
  transition: opacity 0.6s ease 0.1s;
}
.step--on h3 {
  opacity: 1;
  transform: none;
}
.step--on p {
  opacity: 1;
}

/* Phones: the road turns vertical down the left edge. */
@media (max-width: 760px) {
  .how {
    padding-top: 96px;
  }
  .road {
    --dot: 52px;
  }
  .road__line {
    top: calc(var(--dot) / 2);
    bottom: calc(var(--dot) / 2 + 60px);
    left: calc(var(--dot) / 2 - 2px);
    right: auto;
    width: 4px;
    height: auto;
    background: repeating-linear-gradient(180deg, var(--border-strong) 0 10px, transparent 10px 20px);
  }
  .road__line i {
    background: linear-gradient(180deg, var(--el-color-primary), var(--lp-amber));
    transform: scaleY(var(--p));
    transform-origin: top;
  }
  .road__truck {
    display: none;
  }
  .steps {
    grid-template-columns: 1fr;
    gap: 36px;
  }
  .step {
    display: grid;
    grid-template-columns: var(--dot) 1fr;
    column-gap: 18px;
    align-items: start;
    text-align: left;
  }
  .step__dot {
    grid-row: span 3;
  }
  .step__num {
    margin-top: 2px;
  }
  .step h3 {
    margin: 4px 0 6px;
  }
}
</style>
