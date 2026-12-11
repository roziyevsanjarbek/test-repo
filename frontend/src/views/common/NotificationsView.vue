<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { ArrowRight, Bell, Check, Document, Refresh, Tickets, User, Wallet } from '@element-plus/icons-vue'
import { notificationsApi } from '@/api/notifications'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { useRoute } from 'vue-router'
import type { Role } from '@/types/auth'
import { useNotificationsStore } from '@/stores/notifications'
import type { AppNotification, NotificationPage } from '@/types/notification'
import { formatRelative, formatDate } from '@/utils/date'

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()
const store = useNotificationsStore()

// Shared by the admin and carrier panels; each panel's route says where a click leads.
const props = defineProps<{ useTarget: () => { open: (n: AppNotification) => Promise<void> | void } }>()
const panel = (useRoute().meta.role as Role | undefined) ?? 'admin'
const { open: openTarget } = props.useTarget()

/** Filter tabs map to the backend's `?filter=` (the notifiable type). */
const TABS_BY_PANEL: Record<string, { key: string; filter?: string[] }[]> = {
  admin: [
    { key: 'all' },
    { key: 'service', filter: ['service'] },
    { key: 'driver', filter: ['driver'] },
    { key: 'trip_declaration', filter: ['trip_declaration'] },
  ],
  carrier: [
    { key: 'all' },
    { key: 'vacancy', filter: ['vacancy'] },
    { key: 'cargo_trip_job', filter: ['cargo_trip_job'] },
    { key: 'transport_offer', filter: ['transport_offer'] },
  ],
}
const TABS = TABS_BY_PANEL[panel] ?? TABS_BY_PANEL.admin!
type TabKey = string

const tab = computed<TabKey>(() => (TABS.some((x) => x.key === q('tab')) ? (q('tab') as TabKey) : 'all'))
const filter = computed(() => TABS.find((x) => x.key === tab.value)?.filter)
const page = computed(() => Math.max(1, Number(q('page')) || 1))

const result = ref<NotificationPage | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await notificationsApi.list(panel, page.value, filter.value)
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch([tab, page], load)
onMounted(load)

// New ones arrive at the top of page 1; the store has already refetched the badge.
watch(
  () => store.lastEvent,
  () => {
    if (page.value === 1) load()
  },
)

const items = computed(() => result.value?.data ?? [])
const unreadHere = computed(() => items.value.filter((n) => !n.is_read).length)

/* ---------- grouping by day ---------- */
const groups = computed(() => {
  const today = new Date().toDateString()
  const yesterday = new Date(Date.now() - 86400000).toDateString()
  const out: { label: string; items: AppNotification[] }[] = []
  for (const n of items.value) {
    const d = new Date(n.created_at).toDateString()
    const label = d === today ? t('time.today') : d === yesterday ? t('time.yesterday') : formatDate(n.created_at)
    const last = out[out.length - 1]
    if (last?.label === label) last.items.push(n)
    else out.push({ label, items: [n] })
  }
  return out
})

const ICONS: Record<string, typeof Bell> = {
  admin_service_submitted: Tickets,
  admin_service_paid: Wallet,
  admin_driver_verification_submitted: User,
  admin_trip_declaration_submitted: Document,
  admin_trip_declaration_resubmitted: Document,
}
const iconOf = (n: AppNotification) => ICONS[n.type] ?? Bell
const toneOf = (n: AppNotification) => (n.type === 'admin_service_paid' ? 'green' : n.type.includes('service') ? 'blue' : 'amber')

/* ---------- actions ---------- */
async function markOne(n: AppNotification): Promise<void> {
  await store.markRead(n)
  n.is_read = true
}

async function select(n: AppNotification): Promise<void> {
  markOne(n)
  await openTarget(n)
}

const markingAll = ref(false)
async function markAll(): Promise<void> {
  markingAll.value = true
  try {
    await notificationsApi.markAllRead(panel, filter.value)
    items.value.forEach((n) => (n.is_read = true))
    await store.refresh()
    ElMessage.success(t('notify.all_marked'))
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    markingAll.value = false
  }
}
</script>

<template>
  <div class="page notif-page">
    <header class="head">
      <nav class="tabs">
        <button
          v-for="x in TABS"
          :key="x.key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': x.key === tab }"
          @click="setQuery({ tab: x.key === 'all' ? undefined : x.key, page: undefined })"
        >
          {{ $t(`notify.tabs.${x.key}`) }}
        </button>
      </nav>
      <div class="head__tools">
        <span class="live" :class="`live--${store.connection}`"><i />{{ $t(`notify.connection.${store.connection}`) }}</span>
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
        <el-button :icon="Check" :loading="markingAll" :disabled="!store.unread" @click="markAll">
          {{ tab === 'all' ? $t('notify.mark_all') : $t('notify.mark_tab') }}
        </el-button>
      </div>
    </header>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-skeleton v-if="loading && !result" :rows="8" animated class="pad" />

      <div v-else-if="!items.length" class="empty">
        <span class="empty__icon"><el-icon :size="28"><Bell /></el-icon></span>
        <b>{{ $t('notify.empty') }}</b>
        <span>{{ $t('notify.empty_hint') }}</span>
      </div>

      <template v-else>
        <p v-if="unreadHere" class="summary">{{ $t('notify.unread_here', { n: unreadHere }) }}</p>
        <div v-for="g in groups" :key="g.label" class="group">
          <h4 class="group__label">{{ g.label }}</h4>
          <ul class="list">
            <li v-for="n in g.items" :key="n.id" class="row" :class="{ 'row--unread': !n.is_read }" @click="select(n)">
              <span class="row__icon" :class="`row__icon--${toneOf(n)}`"><el-icon :size="18"><component :is="iconOf(n)" /></el-icon></span>
              <div class="row__body">
                <div class="row__top">
                  <b>{{ n.title }}</b>
                  <span class="row__time" :title="formatDate(n.created_at, true)">{{ formatRelative(n.created_at) }}</span>
                </div>
                <p>{{ n.message }}</p>
              </div>
              <div class="row__actions" @click.stop>
                <el-tooltip v-if="!n.is_read" :content="$t('notify.mark_one')">
                  <el-button :icon="Check" circle text @click="markOne(n)" />
                </el-tooltip>
                <el-button :icon="ArrowRight" circle text @click="select(n)" />
              </div>
              <span v-if="!n.is_read" class="row__dot" />
            </li>
          </ul>
        </div>
      </template>

      <footer v-if="result && result.last_page > 1" class="foot">
        <span class="muted">{{ $t('services.total', { n: result.total }) }}</span>
        <el-pagination
          :current-page="result.current_page"
          :page-size="result.per_page"
          :total="result.total"
          layout="prev, pager, next"
          background
          @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
        />
      </footer>
    </section>
  </div>
</template>

<style scoped>
.page {
  max-width: 920px;
  margin: 0 auto;
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}
.tabs {
  display: flex;
  gap: 4px;
  padding: 4px;
  border-radius: 12px;
  background: var(--surface-muted);
  border: 1px solid var(--border);
  overflow-x: auto;
}
.tabs__tab {
  height: 36px;
  padding: 0 14px;
  border: 0;
  border-radius: 9px;
  background: none;
  color: var(--text-muted);
  font: 600 13.5px var(--font-sans);
  white-space: nowrap;
  cursor: pointer;
}
.tabs__tab--on {
  background: var(--surface);
  color: var(--text);
  box-shadow: var(--shadow-sm), 0 0 0 1px var(--border);
}
.head__tools {
  display: flex;
  align-items: center;
  gap: 10px;
}
.head__tools .el-button + .el-button {
  margin-left: 0;
}
.live {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  color: var(--text-muted);
}
.live i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--text-soft);
}
.live--connected i {
  background: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
}
.live--connecting i {
  background: #f59e0b;
}
.live--unavailable i {
  background: #ef4444;
}
.block {
  margin-bottom: 16px;
}
.card {
  border-radius: var(--radius-lg);
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-sm);
  overflow: hidden;
}
.pad {
  padding: 24px;
}
.summary {
  margin: 0;
  padding: 12px 20px;
  font-size: 13px;
  color: var(--el-color-primary);
  background: var(--brand-50);
  border-bottom: 1px solid var(--border);
}
.group__label {
  margin: 0;
  padding: 14px 20px 6px;
  font: 700 11.5px var(--font-sans);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-soft);
}
.list {
  list-style: none;
  margin: 0;
  padding: 0 8px 8px;
}
.row {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 14px 12px;
  border-radius: 12px;
  cursor: pointer;
  transition: background-color 0.15s ease;
}
.row:hover {
  background: var(--surface-muted);
}
.row--unread {
  background: color-mix(in srgb, var(--brand-50) 70%, transparent);
}
.row__icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 40px;
  height: 40px;
  border-radius: 12px;
}
.row__icon--blue {
  background: var(--brand-50);
  color: var(--el-color-primary);
}
.row__icon--green {
  background: rgba(16, 185, 129, 0.14);
  color: #059669;
}
.row__icon--amber {
  background: rgba(245, 165, 36, 0.14);
  color: #d97706;
}
.row__body {
  flex: 1;
  min-width: 0;
}
.row__top {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}
.row__top b {
  font-size: 14.5px;
  font-weight: 600;
}
.row__time {
  flex: none;
  font-size: 12px;
  color: var(--text-soft);
}
.row__body p {
  margin: 3px 0 0;
  color: var(--text-muted);
  font-size: 13.5px;
}
.row__actions {
  display: flex;
  gap: 2px;
  opacity: 0;
  transition: opacity 0.15s ease;
}
.row:hover .row__actions {
  opacity: 1;
}
.row__actions .el-button + .el-button {
  margin-left: 0;
}
.row__dot {
  position: absolute;
  left: 4px;
  top: 50%;
  width: 6px;
  height: 6px;
  margin-top: -3px;
  border-radius: 50%;
  background: var(--el-color-primary);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 64px 16px;
  text-align: center;
  color: var(--text-muted);
}
.empty__icon {
  display: grid;
  place-items: center;
  width: 64px;
  height: 64px;
  margin-bottom: 8px;
  border-radius: 20px;
  background: var(--surface-muted);
  color: var(--text-soft);
}
.empty b {
  color: var(--text);
}
.foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
  border-top: 1px solid var(--border);
}
.muted {
  color: var(--text-muted);
  font-size: 13px;
}
@media (max-width: 640px) {
  .row__actions {
    display: none;
  }
}
</style>
