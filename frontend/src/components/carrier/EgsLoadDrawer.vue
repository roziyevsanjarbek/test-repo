<script setup lang="ts">
import { computed } from 'vue'
import { Close, CopyDocument, Message, Phone, Right } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { useI18n } from 'vue-i18n'
import ChatLocation from '@/components/chat/ChatLocation.vue'
import type { EgsLoad } from '@/types/carrier'
import { formatDate } from '@/utils/date'

/**
 * One EGS (Zanjeer CRM) load. The CRM has no single-load endpoint, so this
 * shows the row as it came in the list. Read-only: the carrier calls the operator.
 */
const props = defineProps<{ load: EgsLoad | null }>()
const emit = defineEmits<{ close: [] }>()

const { t } = useI18n()

const l = computed(() => props.load)
const stops = computed(() => {
  const list = l.value?.addresses ?? []
  if (list.length) return list
  return [
    { address: l.value?.from_address ?? '—', is_from: true },
    { address: l.value?.to_address ?? '—', is_from: false },
  ]
})
const hasPoint = computed(() => l.value?.from_lat != null && l.value?.from_lng != null)

async function copyPhone(phone: string): Promise<void> {
  try {
    await navigator.clipboard.writeText(phone)
    ElMessage.success(t('carrier.market.egs.copied'))
  } catch {
    // clipboard blocked — the number is on screen anyway
  }
}
</script>

<template>
  <el-drawer :model-value="load !== null" size="640px" :with-header="false" class="egs-drawer" @close="emit('close')">
    <div v-if="l" class="drawer">
      <header class="head">
        <div class="head__main">
          <span class="kind"><span class="egs-badge">EGS</span> #{{ l.id }}</span>
          <h2 class="route">
            <span>{{ l.from_address ?? '—' }}</span>
            <el-icon class="route__arrow"><Right /></el-icon>
            <span>{{ l.to_address ?? '—' }}</span>
          </h2>
          <p v-if="l.title" class="sub">{{ l.title }}</p>
        </div>
        <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
      </header>

      <div class="body">
        <section class="section">
          <h3>{{ $t('carrier.market.drawer.route') }}</h3>
          <div class="ends">
            <div v-for="(s, i) in stops" :key="i" class="end">
              <span class="dot" :class="s.is_from ? 'dot--from' : 'dot--to'" />
              <div>
                <b>{{ s.address }}</b>
                <span>{{ s.is_from ? $t('carrier.market.egs.loading_point') : $t('carrier.market.egs.unloading_point') }}</span>
              </div>
            </div>
          </div>
        </section>

        <section class="section">
          <h3>{{ $t('carrier.market.drawer.cargo') }}</h3>
          <dl class="grid">
            <div class="wide"><dt>{{ $t('carrier.trips.dialog.cargo_name') }}</dt><dd>{{ l.title || '—' }}</dd></div>
            <div><dt>{{ $t('carrier.trips.dialog.transport_type') }}</dt><dd>{{ l.transport_type_name ?? '—' }}</dd></div>
            <div><dt>{{ $t('carrier.market.egs.cars_label') }}</dt><dd>{{ l.count_of_cars ?? '—' }}</dd></div>
            <div><dt>{{ $t('carrier.trips.loading') }}</dt><dd>{{ formatDate(l.loading_at) }}</dd></div>
          </dl>
        </section>

        <section v-if="hasPoint" class="section">
          <h3>{{ $t('carrier.market.egs.loading_point') }}</h3>
          <ChatLocation :lat="l.from_lat!" :lng="l.from_lng!" class="map" />
        </section>

        <section class="section">
          <h3>{{ $t('carrier.market.egs.operator') }}</h3>
          <div class="operator">
            <span class="operator__avatar">{{ (l.operator.name ?? '?').trim().charAt(0).toUpperCase() }}</span>
            <div class="operator__main">
              <b>{{ l.operator.name ?? '—' }}</b>
              <span v-if="l.operator.phone">{{ l.operator.phone }}</span>
              <span v-if="l.operator.email">{{ l.operator.email }}</span>
            </div>
            <el-tooltip v-if="l.operator.phone" :content="$t('carrier.market.egs.copy')">
              <el-button :icon="CopyDocument" circle @click="copyPhone(l.operator.phone)" />
            </el-tooltip>
          </div>
          <p class="hint">{{ $t('carrier.market.egs.hint') }}</p>
        </section>
      </div>

      <footer class="actions">
        <a v-if="l.operator.phone" :href="`tel:${l.operator.phone}`" class="el-button el-button--primary el-button--large">
          <el-icon><Phone /></el-icon><span>{{ $t('carrier.market.egs.call') }}</span>
        </a>
        <a v-if="l.operator.email" :href="`mailto:${l.operator.email}`" class="el-button el-button--large">
          <el-icon><Message /></el-icon><span>{{ $t('carrier.market.egs.email') }}</span>
        </a>
      </footer>
    </div>
  </el-drawer>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat sections, soft badges, nested blocks. */
.drawer {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.head {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--border);
}
.head__main {
  flex: 1;
  min-width: 0;
}
.kind {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--text-soft);
}
.egs-badge {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-cyan-bg);
  color: var(--tone-cyan-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.route {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin: 8px 0 0;
  font-size: 20px;
  font-weight: 500;
}
.route__arrow {
  color: var(--accent-text);
}
.sub {
  margin: 6px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.close {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.close:hover {
  color: var(--text);
  background: var(--nested-hover);
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .close:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.2);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 0 24px 26px;
}
.section {
  margin-top: 22px;
}
.section h3,
html.dark .section h3 {
  margin: 0 0 10px;
  font: 500 12px var(--font-sans);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.ends {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.ends::before {
  content: '';
  position: absolute;
  top: 12px;
  bottom: 24px;
  left: 5px;
  border-left: 2px dashed var(--border-strong);
}
.end {
  display: flex;
  gap: 12px;
}
.end div {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.end b {
  font-weight: 500;
}
.end span {
  font-size: 12px;
  color: var(--text-muted);
}
.dot {
  position: relative;
  flex: none;
  width: 12px;
  height: 12px;
  margin-top: 4px;
  border-radius: 50%;
  border: 3px solid;
  background: var(--surface);
}
.dot--from {
  border-color: var(--tone-blue-ico-fg);
}
.dot--to {
  border-color: var(--tone-green-ico-fg);
}
.grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 20px;
  margin: 0;
}
.grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.grid dd {
  margin: 3px 0 0;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
.grid .wide {
  grid-column: 1 / -1;
}
.section .map {
  width: 100%;
}
.map :deep(.loc__map) {
  height: 220px;
}
.operator {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.operator__avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font-weight: 500;
}
.operator__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.operator__main b {
  font-weight: 500;
}
.operator__main span {
  font-size: 12px;
  color: var(--text-muted);
}
.hint {
  margin: 10px 0 0;
  font-size: 12px;
  color: var(--text-soft);
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
}
.actions .el-button {
  margin: 0;
  gap: 6px;
  text-decoration: none;
}
</style>

<style>
@media (max-width: 680px) {
  .egs-drawer {
    width: 100% !important;
  }
}
</style>
