<script setup lang="ts">
import { Close } from '@element-plus/icons-vue'

/**
 * Shared frame of the driver and carrier drawers. The section,
 * fact-list and document-tile classes below are global (prefixed `ud-`)
 * so the drawers' slotted content can use them.
 */
defineProps<{ open: boolean; eyebrow: string; title: string; loading: boolean; error: string; ready: boolean }>()
const emit = defineEmits<{ close: [] }>()
</script>

<template>
  <el-drawer :model-value="open" size="560px" :with-header="false" class="user-drawer" @close="emit('close')">
    <div class="ud">
      <header class="ud-head">
        <slot name="avatar" />
        <div class="ud-head__main">
          <p class="ud-head__eyebrow">{{ eyebrow }}</p>
          <h2>{{ title }}</h2>
          <div v-if="ready" class="ud-head__meta"><slot name="meta" /></div>
        </div>
        <button type="button" class="ud-close" :aria-label="$t('common.close')" @click="emit('close')">
          <el-icon :size="18"><Close /></el-icon>
        </button>
      </header>

      <div class="ud-body">
        <el-skeleton v-if="loading && !ready" :rows="8" animated />
        <el-result v-else-if="error" icon="warning" :title="error" />
        <slot v-else-if="ready" />
      </div>

      <footer v-if="ready && $slots.actions" class="ud-actions">
        <slot name="actions" />
      </footer>
    </div>
    <slot name="overlay" />
  </el-drawer>
</template>

<style>
.user-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 600px) {
  .user-drawer {
    width: 100% !important;
  }
}
.ud {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.ud-head {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 24px 24px 20px;
  border-bottom: 1px solid var(--border);
}
.ud-head__main {
  flex: 1;
  min-width: 0;
}
.ud-head__eyebrow {
  margin: 0 0 4px;
  font-size: 12.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--el-color-primary);
}
.ud-head h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  overflow-wrap: anywhere;
}
.ud-head__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 12px;
  margin-top: 10px;
  font-size: 13px;
  color: var(--text-muted);
}
.ud-avatar {
  flex: none;
  display: grid;
  place-items: center;
  width: 52px;
  height: 52px;
  overflow: hidden;
  border-radius: 14px;
  background: linear-gradient(160deg, #5b8cff, #2557e6);
  color: #fff;
  font: 700 20px var(--font-display);
  text-transform: uppercase;
}
.ud-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #fff;
}
.ud-close {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.ud-close:hover {
  color: var(--text);
}
.ud-body {
  flex: 1;
  overflow-y: auto;
  padding: 20px 24px 24px;
}
.ud-block {
  margin-bottom: 16px;
}
.ud-section + .ud-section {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid var(--border);
}
.ud-section h3 {
  display: flex;
  align-items: center;
  margin: 0 0 14px;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-soft);
  font-family: var(--font-sans);
}
.ud-count {
  display: inline-grid;
  place-items: center;
  min-width: 20px;
  height: 20px;
  margin-left: 6px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--surface-muted);
  color: var(--text-muted);
  font-size: 11.5px;
  letter-spacing: 0;
}
.ud-facts {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px 20px;
  margin: 0;
}
.ud-facts dt {
  font-size: 12.5px;
  color: var(--text-muted);
}
.ud-facts dd {
  margin: 2px 0 0;
  font-weight: 500;
  overflow-wrap: anywhere;
}
.ud-facts .ud-wide {
  grid-column: 1 / -1;
}
.ud-muted {
  color: var(--text-soft);
}
.ud-card {
  padding: 14px;
  border-radius: var(--radius);
  background: var(--surface-muted);
}
.ud-card + .ud-card {
  margin-top: 10px;
}
.ud-card b {
  font-weight: 600;
}
.ud-card p {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.ud-gallery {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 12px;
}
.ud-tile {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding: 0;
  border: 0;
  background: none;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.ud-tile__media {
  position: relative;
  display: grid;
  place-items: center;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  margin-bottom: 4px;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  background: var(--surface-muted);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.ud-tile__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ud-tile:hover .ud-tile__media {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 3px var(--ring);
}
.ud-tile__icon {
  color: var(--text-soft);
}
.ud-tile__loading {
  width: 22px;
  height: 22px;
  border: 2px solid var(--border-strong);
  border-top-color: var(--el-color-primary);
  border-radius: 50%;
  animation: ud-spin 0.8s linear infinite;
}
.ud-tile__status {
  position: absolute;
  top: 8px;
  right: 8px;
  padding: 1px 7px;
  border-radius: 999px;
  color: #fff;
  font-size: 10.5px;
  font-weight: 700;
}
.ud-tile__status--green {
  background: #059669;
}
.ud-tile__status--amber {
  background: #d97706;
}
.ud-tile__status--red {
  background: #dc2626;
}
.ud-tile__status--blue {
  background: #3a6ff8;
}
.ud-tile__type {
  overflow: hidden;
  font-size: 13.5px;
  font-weight: 700;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ud-tile__note {
  font-size: 12px;
  color: var(--el-color-danger);
  line-height: 1.35;
}
.ud-tile__name {
  overflow: hidden;
  font-size: 12px;
  color: var(--text-muted);
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ud-missing {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 12px;
}
.ud-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--surface);
}
.ud-actions .el-button {
  margin: 0;
}
.ud-danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.ud-danger-soft:hover {
  background: color-mix(in srgb, var(--el-color-danger) 8%, transparent);
  color: var(--el-color-danger);
  border-color: var(--el-color-danger);
}
.ud-push {
  margin-left: auto !important;
  color: var(--text-muted);
}
@keyframes ud-spin {
  to {
    transform: rotate(360deg);
  }
}
@media (max-width: 600px) {
  .ud-facts {
    grid-template-columns: 1fr;
  }
}
</style>
