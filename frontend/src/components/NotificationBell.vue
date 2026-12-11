<script setup lang="ts">
import { ref } from 'vue'
import { Bell, Check, Document, Tickets, User, Wallet } from '@element-plus/icons-vue'
import { useNotificationsStore } from '@/stores/notifications'
import type { AppNotification } from '@/types/notification'
import { formatRelative } from '@/utils/date'

const props = defineProps<{
  /** Opens what a notification is about (each panel routes differently). */
  open: (n: AppNotification) => Promise<void> | void
  /** Route name of the panel's full notifications page. */
  allRoute: string
}>()

const store = useNotificationsStore()
const visible = ref(false)

const ICONS: Record<string, typeof Bell> = {
  admin_service_submitted: Tickets,
  admin_service_paid: Wallet,
  admin_driver_verification_submitted: User,
  admin_trip_declaration_submitted: Document,
  admin_trip_declaration_resubmitted: Document,
  vacancy_application_received: User,
  cargo_trip_application_received: User,
  transport_offer_request_created: Tickets,
}
const iconOf = (n: AppNotification) => ICONS[n.type] ?? Bell
const toneOf = (n: AppNotification) => (n.type === 'admin_service_paid' ? 'green' : n.type.includes('service') ? 'blue' : 'amber')

async function select(n: AppNotification): Promise<void> {
  visible.value = false
  store.markRead(n)
  await props.open(n)
}
</script>

<template>
  <el-popover v-model:visible="visible" trigger="click" placement="bottom-end" :width="400" popper-class="bell-pop" :show-arrow="false">
    <template #reference>
      <button type="button" class="bell" :aria-label="$t('notify.title')">
        <el-icon :size="18"><Bell /></el-icon>
        <span v-if="store.unread" class="bell__badge">{{ store.unread > 99 ? '99+' : store.unread }}</span>
        <span v-if="store.connection === 'connected'" class="bell__live" :title="$t('notify.live')" />
      </button>
    </template>

    <div class="pop">
      <header class="pop__head">
        <div>
          <b>{{ $t('notify.title') }}</b>
          <span class="pop__status" :class="`pop__status--${store.connection}`">
            <i />{{ $t(`notify.connection.${store.connection}`) }}
          </span>
        </div>
        <el-button v-if="store.unread" text size="small" :icon="Check" @click="store.markAllRead()">
          {{ $t('notify.mark_all') }}
        </el-button>
      </header>

      <ul v-if="store.latest.length" class="list">
        <li v-for="n in store.latest" :key="n.id">
          <button type="button" class="item" :class="{ 'item--unread': !n.is_read }" @click="select(n)">
            <span class="item__icon" :class="`item__icon--${toneOf(n)}`"><el-icon :size="16"><component :is="iconOf(n)" /></el-icon></span>
            <span class="item__body">
              <b>{{ n.title }}</b>
              <span class="item__msg">{{ n.message }}</span>
              <span class="item__time">{{ formatRelative(n.created_at) }}</span>
            </span>
            <span v-if="!n.is_read" class="item__dot" />
          </button>
        </li>
      </ul>
      <div v-else class="empty">
        <el-icon :size="28"><Bell /></el-icon>
        <span>{{ store.loading ? $t('viewer.loading') : $t('notify.empty') }}</span>
      </div>
      <router-link :to="{ name: allRoute }" class="pop__all" @click="visible = false">
        {{ $t('notify.see_all') }} →
      </router-link>
    </div>
  </el-popover>
</template>

<style scoped>
.bell {
  position: relative;
  display: inline-grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
}
.bell:hover {
  border-color: var(--border-strong);
}
.bell__badge {
  position: absolute;
  top: -5px;
  right: -6px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  border: 2px solid var(--bg);
  background: #ef4444;
  color: #fff;
  font: 700 10.5px/14px var(--font-sans);
  text-align: center;
  box-sizing: content-box;
}
.bell__live {
  position: absolute;
  bottom: 1px;
  right: 1px;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  border: 2px solid var(--surface);
}
.pop__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px 12px;
  border-bottom: 1px solid var(--border);
}
.pop__head b {
  display: block;
  font: 700 15px var(--font-display);
}
.pop__status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--text-soft);
}
.pop__status i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--text-soft);
}
.pop__status--connected i {
  background: #10b981;
}
.pop__status--connecting i {
  background: #f59e0b;
}
.pop__status--unavailable i {
  background: #ef4444;
}
.list {
  list-style: none;
  margin: 0;
  padding: 6px;
  max-height: 420px;
  overflow-y: auto;
}
.item {
  position: relative;
  display: flex;
  gap: 12px;
  width: 100%;
  padding: 10px;
  border: 0;
  border-radius: 10px;
  background: none;
  text-align: left;
  font: inherit;
  color: var(--text);
  cursor: pointer;
}
.item:hover {
  background: var(--surface-muted);
}
.item--unread {
  background: var(--brand-50);
}
.item__icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 34px;
  height: 34px;
  border-radius: 10px;
}
.item__icon--blue {
  background: var(--brand-50);
  color: var(--accent-text);
}
.item__icon--green {
  background: rgba(16, 185, 129, 0.14);
  color: #059669;
}
.item__icon--amber {
  background: rgba(245, 165, 36, 0.14);
  color: #d97706;
}
.item__body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.item__body b {
  font-size: 13.5px;
  font-weight: 600;
}
.item__msg {
  font-size: 13px;
  color: var(--text-muted);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.item__time {
  font-size: 11.5px;
  color: var(--text-soft);
}
.item__dot {
  flex: none;
  width: 8px;
  height: 8px;
  margin-top: 6px;
  border-radius: 50%;
  background: var(--el-color-primary);
}
.pop__all {
  display: block;
  padding: 12px;
  border-top: 1px solid var(--border);
  text-align: center;
  font-weight: 600;
  font-size: 13.5px;
}
.pop__all:hover {
  background: var(--surface-muted);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 36px 16px;
  color: var(--text-soft);
  font-size: 13.5px;
}
</style>

<style>
.bell-pop.el-popover {
  padding: 0 !important;
  border-radius: 14px !important;
  overflow: hidden;
}
</style>
