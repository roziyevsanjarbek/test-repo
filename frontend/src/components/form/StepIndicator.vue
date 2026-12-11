<script setup lang="ts">
import { ref, watch } from 'vue'
import { Check } from '@element-plus/icons-vue'

const props = defineProps<{ steps: string[]; current: number }>()

// On a long step (phones) the next step would open scrolled past its top: bring the steps back into view.
const list = ref<HTMLElement | null>(null)
watch(
  () => props.current,
  () => {
    if (list.value && list.value.getBoundingClientRect().top < 0) list.value.scrollIntoView({ behavior: 'smooth', block: 'start' })
  },
)
</script>

<template>
  <ol ref="list" class="steps" :style="{ '--n': steps.length, '--p': props.current / Math.max(1, steps.length - 1) }">
    <li class="steps__track" aria-hidden="true"><i /></li>
    <li
      v-for="(label, i) in steps"
      :key="label"
      class="step"
      :class="{ 'step--done': i < current, 'step--active': i === current }"
      :aria-current="i === current ? 'step' : undefined"
    >
      <span class="step__dot">
        <el-icon v-if="i < current" :size="15"><Check /></el-icon>
        <template v-else>{{ i + 1 }}</template>
      </span>
      <span class="step__label">{{ label }}</span>
    </li>
  </ol>
</template>

<style scoped>
.steps {
  position: relative;
  display: grid;
  scroll-margin-top: 16px;
  grid-template-columns: repeat(var(--n), 1fr);
  margin: 0 0 32px;
  padding: 0;
  list-style: none;
}
/* Line between the first and last dot; the coloured part follows the current step. */
.steps__track {
  position: absolute;
  top: 17px;
  left: calc(50% / var(--n));
  right: calc(50% / var(--n));
  height: 3px;
  border-radius: 3px;
  background: var(--border);
}
.steps__track i {
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--el-color-primary), #f5a524);
  transform: scaleX(var(--p));
  transform-origin: left;
  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
.step {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  min-width: 0;
  text-align: center;
}
.step__dot {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 2px solid var(--border-strong);
  border-radius: 50%;
  background: var(--surface);
  color: var(--text-soft);
  font: 800 14px var(--font-display);
  transition:
    background 0.35s ease,
    border-color 0.35s ease,
    color 0.35s ease,
    transform 0.45s cubic-bezier(0.22, 1, 0.36, 1),
    box-shadow 0.35s ease;
}
.step--active .step__dot {
  border-color: transparent;
  background: var(--brand-gradient, linear-gradient(160deg, #5b8cff, #2557e6));
  color: #fff;
  transform: scale(1.1);
  box-shadow:
    0 0 0 5px var(--ring),
    0 10px 20px -8px rgba(37, 87, 230, 0.7);
}
.step--done .step__dot {
  border-color: transparent;
  background: var(--el-color-primary);
  color: #fff;
}
.step__label {
  max-width: 100%;
  overflow: hidden;
  color: var(--text-soft);
  font-size: 13px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
  transition: color 0.3s ease;
}
.step--active .step__label {
  color: var(--text);
}
.step--done .step__label {
  color: var(--text-muted);
}
/* Phones: only the current step keeps its name, so nothing wraps. */
@media (max-width: 560px) {
  .step:not(.step--active) .step__label {
    visibility: hidden;
  }
  .step--active .step__label {
    overflow: visible;
  }
}
</style>
