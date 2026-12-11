<script setup lang="ts">
import { computed } from 'vue'
import { ArrowDown } from '@element-plus/icons-vue'
import { LOCALES, i18n, setLocale, type Locale } from '@/i18n'

const current = computed(() => LOCALES.find((l) => l.value === i18n.global.locale.value) ?? LOCALES[0]!)
</script>

<template>
  <el-dropdown trigger="click" @command="(value: Locale) => setLocale(value)">
    <button type="button" class="chip" :aria-label="current.label">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="9" />
        <path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z" />
      </svg>
      <span>{{ current.short }}</span>
      <el-icon :size="12"><ArrowDown /></el-icon>
    </button>
    <template #dropdown>
      <el-dropdown-menu>
        <el-dropdown-item v-for="l in LOCALES" :key="l.value" :command="l.value" :class="{ active: l.value === current.value }">
          {{ l.label }}
        </el-dropdown-item>
      </el-dropdown-menu>
    </template>
  </el-dropdown>
</template>

<style scoped>
.chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 36px;
  padding: 0 12px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
  transition: border-color 0.15s ease;
}
.chip:hover {
  border-color: var(--border-strong);
}
.active {
  color: var(--el-color-primary);
  font-weight: 600;
}
</style>
