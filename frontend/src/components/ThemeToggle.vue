<script setup lang="ts">
import { Moon, Sunny } from '@element-plus/icons-vue'
import { useTheme } from '@/composables/useTheme'

const { isDark, toggle } = useTheme()
</script>

<template>
  <button type="button" class="toggle" :aria-label="$t('ui.toggle_theme')" @click="toggle">
    <el-icon :size="16"><Sunny v-if="isDark" /><Moon v-else /></el-icon>
  </button>
</template>

<style scoped>
.toggle {
  display: inline-grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
  transition: border-color 0.15s ease;
}
.toggle:hover {
  border-color: var(--border-strong);
}
</style>
