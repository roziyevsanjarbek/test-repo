<script setup lang="ts">
import type { Role } from '@/types/auth'
import { PANEL_ROLES } from '@/router/registry'

defineProps<{ active: Role }>()

// Only the panels this build serves: after the split each project has one, and no tabs.
const TABS = (['carrier', 'carrier_admin', 'admin'] as Role[]).filter((role) => PANEL_ROLES.includes(role))
</script>

<template>
  <nav v-if="TABS.length > 1" class="tabs" :aria-label="$t('auth.choose_panel')">
    <router-link
      v-for="role in TABS"
      :key="role"
      :to="{ name: `${role}-login` }"
      class="tab"
      :class="{ 'tab--active': role === active }"
      replace
    >
      {{ $t(`roles_short.${role}`) }}
    </router-link>
  </nav>
</template>

<style scoped>
.tabs {
  display: grid;
  grid-auto-columns: 1fr;
  grid-auto-flow: column;
  gap: 4px;
  padding: 4px;
  border-radius: 12px;
  background: var(--surface-muted);
  border: 1px solid var(--border);
}
.tab {
  display: grid;
  place-items: center;
  height: 38px;
  border-radius: 9px;
  color: var(--text-muted);
  font-weight: 600;
  font-size: 14px;
  transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}
.tab:hover {
  color: var(--text);
}
.tab--active {
  background: var(--surface);
  color: var(--text);
  box-shadow: var(--shadow-sm), 0 0 0 1px var(--border);
}
</style>
