<script setup lang="ts">
import { Right } from '@element-plus/icons-vue'

const ROUTES: [string, string][] = [
  ['tashkent', 'moscow'],
  ['almaty', 'novosibirsk'],
  ['tashkent', 'almaty'],
  ['baku', 'yerevan'],
  ['tashkent', 'dushanbe'],
  ['moscow', 'minsk'],
  ['astana', 'moscow'],
  ['tashkent', 'ashgabat'],
  ['almaty', 'bishkek'],
  ['moscow', 'kazan'],
  ['tashkent', 'baku'],
  ['tashkent', 'novosibirsk'],
]
// Two rows running in opposite directions; the second starts mid-list.
const rows = [ROUTES, [...ROUTES.slice(6), ...ROUTES.slice(0, 6)]]
</script>

<template>
  <section class="mq" :aria-label="$t('landing.marquee')">
    <div v-for="(row, r) in rows" :key="r" class="mq__row" :class="{ 'mq__row--back': r === 1 }">
      <!-- The list is doubled so the loop has no seam: the track moves by exactly one copy. -->
      <div class="mq__track">
        <span v-for="(pair, i) in [...row, ...row]" :key="i" class="mq__chip" :aria-hidden="i >= row.length">
          <i class="dot" />{{ $t(`cities.${pair[0]}`) }}
          <el-icon class="arr"><Right /></el-icon>
          {{ $t(`cities.${pair[1]}`) }}
        </span>
      </div>
    </div>
  </section>
</template>

<style scoped>
.mq {
  display: grid;
  gap: 12px;
  margin: 72px 0 0;
  overflow: hidden;
  mask-image: linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent);
}
.mq__track {
  display: flex;
  gap: 12px;
  width: max-content;
  animation: slide 46s linear infinite;
}
.mq__row--back .mq__track {
  animation-direction: reverse;
  animation-duration: 54s;
}
.mq:hover .mq__track {
  animation-play-state: paused;
}
@keyframes slide {
  to {
    transform: translateX(calc(-50% - 6px));
  }
}
.mq__chip {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  height: 48px;
  padding: 0 20px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  font-weight: 600;
  white-space: nowrap;
  transition:
    border-color 0.2s ease,
    color 0.2s ease;
}
.mq__chip:hover {
  border-color: var(--lp-amber);
}
.dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--el-color-primary);
  box-shadow: 0 0 0 4px var(--brand-50);
}
.arr {
  color: var(--lp-amber);
}
</style>
