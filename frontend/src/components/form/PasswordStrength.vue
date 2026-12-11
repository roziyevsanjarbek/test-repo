<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ password: string }>()

/** 0–4: length, mixed case, digits, symbols. Only a hint; the backend just needs 6+ characters. */
const score = computed(() => {
  const p = props.password
  if (!p) return 0
  let s = p.length >= 6 ? 1 : 0
  if (p.length >= 10) s++
  if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++
  if (/\d/.test(p) && /[^A-Za-z0-9]/.test(p)) s++
  return Math.min(s, 4)
})

const LEVELS = ['weak', 'weak', 'fair', 'good', 'strong'] as const
const level = computed(() => LEVELS[score.value])
</script>

<template>
  <div v-if="password" class="strength" :class="`strength--${level}`">
    <div class="bars">
      <span v-for="i in 4" :key="i" :class="{ on: i <= Math.max(score, 1) }" />
    </div>
    <span class="text">{{ $t(`auth.strength.${level}`) }}</span>
  </div>
</template>

<style scoped>
.strength {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  margin-top: 8px;
}
.bars {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 4px;
}
.bars span {
  height: 4px;
  border-radius: 4px;
  background: var(--border);
  transition: background-color 0.2s ease;
}
.text {
  font-size: 12px;
  font-weight: 600;
  min-width: 64px;
  text-align: right;
}
.strength--weak .on {
  background: #ef4444;
}
.strength--weak .text {
  color: #ef4444;
}
.strength--fair .on {
  background: #f59e0b;
}
.strength--fair .text {
  color: #d97706;
}
.strength--good .on {
  background: var(--brand-solid, #3a6ff8);
}
.strength--good .text {
  color: var(--el-color-primary);
}
.strength--strong .on {
  background: #10b981;
}
.strength--strong .text {
  color: #059669;
}
</style>
