<script setup lang="ts">
import { computed, h, onBeforeUnmount, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElNotification } from 'element-plus'
import { User as UserIcon } from '@element-plus/icons-vue'
import PanelShell from '@/layouts/PanelShell.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import { useCarrierCounters } from '@/composables/useCarrierCounters'
import { useNotificationsStore } from '@/stores/notifications'
import { useChatStore } from '@/stores/chat'
import { useCarrierNotificationTarget } from '@/composables/useCarrierNotificationTarget'
import { useAuthStore } from '@/stores/auth'
import { CARRIER_MENU } from '@/config/carrierMenu'
import { carrierCan } from '@/config/carrierFeatures'
import { initTheme, preferTheme } from '@/composables/useTheme'
import { useBrandTheme } from '@/composables/useBrandTheme'
import type { AppNotification } from '@/types/notification'

const router = useRouter()
const auth = useAuthStore()

// The carrier panel keeps the CRM theme's parts (styles/crm-theme.css) and wears
// the admin panel's colours over them (brand-theme.css, admin-live.css,
// cabinet-brand.css); dark unless the user picked light. Set before the first
// paint; teleported popups need it on <html>.
document.documentElement.classList.add('theme-crm')
useBrandTheme()
preferTheme('dark')
onBeforeUnmount(() => {
  document.documentElement.classList.remove('theme-crm')
  initTheme()
})

const carrier = computed(() => auth.user('carrier'))
const user = computed(() =>
  carrier.value
    ? { name: carrier.value.company_name, subtitle: carrier.value.username, email: carrier.value.email, avatar: carrier.value.logo?.url ?? null }
    : null,
)

/* ---------- sidebar badges: new applications, unread chat ---------- */
const { pendingApplications, refresh: refreshBadge } = useCarrierCounters()
const chat = useChatStore()
const BADGES: Record<string, () => number> = {
  applications: () => pendingApplications.value,
  chat: () => chat.totalUnread,
}
// Pages the carrier's package leaves out are not shown at all.
const can = (key: string) => carrierCan(carrier.value, key)
const menu = computed(() =>
  CARRIER_MENU.map((g) => ({
    ...g,
    items: g.items
      .filter((i) => can(i.key))
      .map((i) => (BADGES[i.key] ? { ...i, badge: BADGES[i.key]!() } : i)),
  })).filter((g) => g.items.length),
)

/* ---------- real-time notifications ---------- */
const notifications = useNotificationsStore()
const { open: openTarget } = useCarrierNotificationTarget()

function toast(n: AppNotification): void {
  const handle = ElNotification({
    title: n.title,
    message: h('span', { class: 'toast-msg' }, n.message),
    type: 'info',
    position: 'top-right',
    offset: 76,
    duration: 9000,
    customClass: 'panel-toast',
    onClick: () => {
      handle.close()
      notifications.markRead(n)
      openTarget(n)
    },
  })
}

// A chat message for us: toast it unless that conversation is already open.
watch(
  () => chat.lastIncoming,
  (e) => {
    if (!e || chat.activeId === e.conversation_id) return
    const handle = ElNotification({
      title: e.sender.name ?? '',
      message: h('span', { class: 'toast-msg' }, e.preview ?? ''),
      type: 'info',
      position: 'top-right',
      offset: 76,
      duration: 7000,
      customClass: 'panel-toast',
      onClick: () => {
        handle.close()
        router.push({ name: 'carrier-chat', query: { c: e.conversation_id } })
      },
    })
  },
)

// A new application lands on a vacancy: keep the sidebar count right.
watch(
  () => notifications.lastEvent,
  (e) => e?.model_type === 'vacancy' && can('applications') && refreshBadge(),
)

onMounted(async () => {
  notifications.onArrived = toast
  // Fresh pages first: an admin may have changed them since the last visit.
  await auth.refreshCarrier()
  if (carrier.value) {
    const id = carrier.value.id
    // The chat rides on the notifications connection, so it starts once that is up.
    const started = notifications.start('carrier', id)
    if (can('chat')) started.finally(() => chat.start('carrier', id))
  }
  if (can('applications')) refreshBadge()
})

// The pages changed while the panel is open (see api/session.ts): follow along.
watch(
  () => can('chat'),
  (on) => {
    if (!on) chat.stop()
    else if (carrier.value) chat.start('carrier', carrier.value.id)
  },
)
onBeforeUnmount(() => {
  notifications.onArrived = null
  chat.stop()
  notifications.stop()
  document.title = BASE_TITLE
})

const BASE_TITLE = document.title
watch(
  () => notifications.unread,
  (n) => (document.title = n ? `(${n > 99 ? '99+' : n}) ${BASE_TITLE}` : BASE_TITLE),
  { immediate: true },
)

async function logout(): Promise<void> {
  chat.stop()
  notifications.stop()
  await auth.signOut('carrier')
  await router.replace({ name: 'carrier-login' })
}

</script>

<template>
  <PanelShell :menu="menu" prefix="carrier" home-route="carrier-home" soon-route="carrier-soon" :user="user" @logout="logout">
    <template #tools>
      <NotificationBell :open="openTarget" all-route="carrier-notifications" />
    </template>
    <template #menu>
      <el-dropdown-item :icon="UserIcon" @click="router.push({ name: 'carrier-profile' })">{{ $t('carrier.profile.menu') }}</el-dropdown-item>
    </template>
  </PanelShell>
</template>
