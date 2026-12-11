<script setup lang="ts">
import { computed, type Component } from 'vue'
import { Close, TopRight } from '@element-plus/icons-vue'
import type { RouteLocationRaw } from 'vue-router'

export interface SheetSection {
  key: string
  label: string
  icon?: Component
  /** A small number beside the label (documents, trips…). */
  count?: number | null
  /** Sections with the same group sit together; a line separates the groups. */
  group?: number
}

/**
 * A record opened beside its list: a wide sheet from the right, the list
 * dimmed behind it. A header with the record's name, status and actions, a
 * column of sections on the left, and only the chosen section rendered on
 * the right — a section loads its data when it is first opened.
 *
 * The parent keeps the open record and the section in the URL, so a link
 * opens the same record on the same section. Each section is a slot named
 * `section-<key>`.
 */
const props = defineProps<{
  open: boolean
  title: string
  eyebrow?: string
  loading: boolean
  error: string
  ready: boolean
  sections: SheetSection[]
  section: string
  /** The record's full page ("Open as page"). */
  page?: RouteLocationRaw
}>()
const emit = defineEmits<{ close: []; 'update:section': [key: string] }>()

const active = computed(() =>
  props.sections.some((s) => s.key === props.section) ? props.section : (props.sections[0]?.key ?? ''),
)
/** Groups in order, so the template can draw a line between them. */
const groups = computed(() => {
  const out: SheetSection[][] = []
  let last: number | undefined
  for (const s of props.sections) {
    if (!out.length || s.group !== last) out.push([])
    out[out.length - 1]!.push(s)
    last = s.group
  }
  return out
})
</script>

<template>
  <el-drawer
    :model-value="open"
    size="min(1180px, 92vw)"
    :with-header="false"
    class="record-sheet"
    append-to-body
    @close="emit('close')"
  >
    <div class="rs">
      <header class="rs-head">
        <slot name="avatar" />
        <div class="rs-head__main">
          <p v-if="eyebrow" class="rs-head__eyebrow">{{ eyebrow }}</p>
          <h2>{{ title || ' ' }}</h2>
          <div v-if="ready" class="rs-head__meta"><slot name="meta" /></div>
        </div>
        <div class="rs-head__side">
          <div class="rs-head__tools">
            <router-link v-if="page && ready" :to="page" class="rs-page">
              <el-icon :size="14"><TopRight /></el-icon>
              {{ $t('common.open_page') }}
            </router-link>
            <button type="button" class="rs-close" :aria-label="$t('common.close')" @click="emit('close')">
              <el-icon :size="18"><Close /></el-icon>
            </button>
          </div>
          <div v-if="ready && $slots.actions" class="rs-head__actions"><slot name="actions" /></div>
        </div>
      </header>

      <div v-if="loading && !ready" class="rs-state"><el-skeleton :rows="8" animated /></div>
      <el-result v-else-if="error" class="rs-state" icon="warning" :title="error" />

      <div v-else-if="ready" class="rs-body">
        <nav class="rs-nav" :aria-label="title">
          <template v-for="(group, g) in groups" :key="g">
            <hr v-if="g > 0" class="rs-nav__line" />
            <button
              v-for="s in group"
              :key="s.key"
              type="button"
              class="rs-nav__item"
              :class="{ 'rs-nav__item--on': s.key === active }"
              :aria-current="s.key === active ? 'page' : undefined"
              @click="emit('update:section', s.key)"
            >
              <el-icon v-if="s.icon" :size="16"><component :is="s.icon" /></el-icon>
              <span class="rs-nav__label">{{ s.label }}</span>
              <span v-if="s.count" class="rs-nav__count">{{ s.count }}</span>
            </button>
          </template>
        </nav>

        <main class="rs-main">
          <slot name="alerts" />
          <slot :name="`section-${active}`" />
        </main>
      </div>
    </div>

    <slot name="overlay" />
  </el-drawer>
</template>

<style>
/* global: the drawer is teleported to <body>; `rs-` cards are used by the slotted sections */
.record-sheet .el-drawer__body {
  padding: 0;
  overflow: hidden;
}
.rs {
  display: flex;
  flex-direction: column;
  height: 100%;
  background: var(--bg);
}
.rs-head {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 18px 22px 16px;
  border-bottom: 1px solid var(--border);
  background: var(--surface);
}
.rs-head__main {
  flex: 1;
  min-width: 0;
}
.rs-head__eyebrow {
  margin: 0 0 2px;
  font-family: var(--font-mono, inherit);
  font-size: 11px;
  font-weight: 500;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.rs-head h2 {
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-family: var(--font-display, inherit);
  font-size: 21px;
  font-weight: 650;
  letter-spacing: -0.01em;
}
.rs-head__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 14px;
  margin-top: 6px;
  font-size: 13px;
  color: var(--text-muted);
}
.rs-head__meta a {
  color: inherit;
}
.rs-head__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 10px;
}
.rs-head__tools {
  display: flex;
  align-items: center;
  gap: 6px;
}
.rs-head__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 8px;
}
.rs-head__actions .el-button + .el-button {
  margin-left: 0;
}
.rs-page {
  display: inline-flex;
  white-space: nowrap;
  align-items: center;
  gap: 5px;
  padding: 5px 9px;
  border-radius: 8px;
  font-size: 13px;
  color: var(--text-muted);
}
.rs-page:hover {
  background: var(--surface-muted);
  color: var(--text);
}
.rs-close {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.rs-close:hover {
  border-color: var(--border-strong);
  color: var(--text);
}
.rs-state {
  padding: 24px;
}

.rs-body {
  flex: 1;
  display: grid;
  grid-template-columns: 210px minmax(0, 1fr);
  min-height: 0;
}
.rs-nav {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 14px 10px;
  overflow-y: auto;
  border-right: 1px solid var(--border);
  background: var(--surface);
}
.rs-nav__line {
  width: calc(100% - 12px);
  margin: 8px 6px;
  border: 0;
  border-top: 1px solid var(--border);
}
.rs-nav__item {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 36px;
  padding: 0 10px;
  border: 0;
  border-radius: 9px;
  background: none;
  color: var(--text-soft);
  font: inherit;
  font-size: 14px;
  text-align: left;
  cursor: pointer;
}
.rs-nav__item:hover {
  background: var(--surface-muted);
  color: var(--text);
}
.rs-nav__item--on,
.rs-nav__item--on:hover {
  background: var(--active, var(--brand-50));
  color: var(--accent-text);
  font-weight: 600;
}
.rs-nav__label {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.rs-nav__count {
  min-width: 20px;
  padding: 0 6px;
  border-radius: 10px;
  background: var(--surface-muted);
  color: var(--text-muted);
  font-size: 11.5px;
  font-weight: 600;
  line-height: 20px;
  text-align: center;
}
.rs-main {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
  padding: 18px 22px 28px;
  overflow-y: auto;
}
.rs-main > * {
  flex-shrink: 0;
}

/* cards the sections are made of */
.rs-card {
  padding: 18px 20px;
  border-radius: var(--radius-lg, 14px);
  border: 1px solid var(--border);
  background: var(--surface);
}
.rs-card > h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 14px;
  font-size: 15px;
  font-weight: 650;
}
.rs-card > h3 .el-button {
  margin-left: auto;
}
.rs-tiles {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
}
.rs-tile {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 16px;
  border-radius: var(--radius-lg, 14px);
  border: 1px solid var(--border);
  background: var(--surface);
}
.rs-tile span {
  font-size: 12.5px;
  color: var(--text-muted);
}
.rs-tile b {
  font-size: 22px;
  font-weight: 650;
  font-variant-numeric: tabular-nums;
}
.rs-tile small {
  font-size: 12px;
  color: var(--text-muted);
}
.rs-facts {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px 24px;
  margin: 0;
}
.rs-facts dt {
  margin-bottom: 3px;
  font-size: 12.5px;
  color: var(--text-muted);
}
.rs-facts dd {
  margin: 0;
  font-size: 14px;
  overflow-wrap: anywhere;
}
.rs-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.rs-muted {
  color: var(--text-muted);
}

@media (max-width: 760px) {
  .record-sheet {
    width: 100vw !important;
  }
  .rs-head {
    flex-wrap: wrap;
    padding: 14px 16px;
  }
  .rs-head__main {
    flex-basis: calc(100% - 140px);
  }
  .rs-head__side {
    display: contents;
  }
  .rs-head__tools {
    order: -1;
    margin-left: auto;
    align-self: flex-start;
  }
  .rs-head > :first-child {
    order: -2;
  }
  .rs-head__actions {
    order: 2;
    width: 100%;
    justify-content: flex-start;
  }
  .rs-body {
    grid-template-columns: 1fr;
    grid-template-rows: auto minmax(0, 1fr);
  }
  .rs-nav {
    flex-direction: row;
    padding: 8px 12px;
    overflow-x: auto;
    border-right: 0;
    border-bottom: 1px solid var(--border);
  }
  .rs-nav__line {
    display: none;
  }
  .rs-nav__item {
    flex-shrink: 0;
  }
  .rs-main {
    padding: 14px 16px 24px;
  }
}
</style>
