<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { User as UserIcon } from '@element-plus/icons-vue'
import PanelShell from '@/layouts/PanelShell.vue'
import { CARRIER_ADMIN_MENU, STANDALONE_ONLY } from '@/config/carrierAdminMenu'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'
import { useNotificationsStore } from '@/stores/notifications'
import { chatApi } from '@/api/chat'
import { useBrandTheme } from '@/composables/useBrandTheme'

/** IziCarrier's own admin panel: its admins, its menu by their permissions and the mode it runs in. */
const router = useRouter()
const auth = useAuthStore()
const { can, standalone } = useCarrierAdminPermissions()

// The panel wears IziDriver's admin look (styles/brand-theme.css + admin-live.css).
useBrandTheme()

/* ---------- support (standalone only): the live connection and the menu badge ---------- */
const chat = useChatStore()
const notifications = useNotificationsStore()
const answersSupport = computed(() => standalone.value && can('support.answer'))
const supportWaiting = ref(0)

async function refreshSupport(): Promise<void> {
  if (!answersSupport.value) return
  try {
    const page = await chatApi('carrier_admin').conversations({ type: 'support', per_page: 100 })
    supportWaiting.value = page.data.filter((c) => c.is_unclaimed_support || (chat.unreadBy[c.id] ?? c.unread_count) > 0).length
  } catch {
    /* the badge just stays as it was */
  }
}

let supportTimer: number | undefined
function startSupport(): void {
  stopSupport()
  const id = auth.user('carrier_admin')?.id
  if (!answersSupport.value || !id) return
  // Only the connection is used (no inbox); the chat store rides on it.
  notifications.start('carrier_admin', id).finally(() => chat.start('carrier_admin', id))
  refreshSupport()
  // New tickets don't come as live events to admins, so look again now and then.
  supportTimer = window.setInterval(refreshSupport, 30_000)
}
function stopSupport(): void {
  window.clearInterval(supportTimer)
  supportTimer = undefined
  supportWaiting.value = 0
  chat.stop()
  notifications.stop()
}
watch(() => [chat.lastIncoming, chat.lastUnread], refreshSupport)
watch(answersSupport, startSupport)

const menu = computed(() =>
  CARRIER_ADMIN_MENU.map((g) => ({
    ...g,
    items: g.items
      .filter((i) => can(i.permission) && (standalone.value || !STANDALONE_ONLY.includes(i.key)))
      .map((i) => (i.key === 'support' && supportWaiting.value ? { ...i, badge: supportWaiting.value } : i)),
  })).filter((g) => g.items.length),
)

const admin = computed(() => auth.user('carrier_admin'))
const user = computed(() =>
  admin.value
    ? { name: admin.value.name, subtitle: admin.value.is_super_admin ? 'super_admin' : (admin.value.roles[0] ?? ''), email: admin.value.email, avatar: null }
    : null,
)

// Permissions and the mode may have changed since sign-in.
onMounted(() => {
  startSupport()
  auth.refreshCarrierAdmin()
})
onBeforeUnmount(stopSupport)

async function logout(): Promise<void> {
  stopSupport()
  await auth.signOut('carrier_admin')
  await router.replace({ name: 'carrier_admin-login' })
}
</script>

<template>
  <PanelShell :menu="menu" prefix="carrier_admin" home-route="carrier_admin-home" soon-route="carrier_admin-soon" :user="user" @logout="logout">
    <template #tools>
      <el-tooltip :content="standalone ? '' : $t('carrier_admin.mode.connected_hint')" :disabled="standalone" placement="bottom">
        <span class="mode" :class="{ 'mode--standalone': standalone }">
          {{ standalone ? $t('carrier_admin.mode.standalone') : $t('carrier_admin.mode.connected') }}
        </span>
      </el-tooltip>
    </template>
    <template #menu>
      <el-dropdown-item :icon="UserIcon" @click="router.push({ name: 'carrier_admin-profile' })">{{ $t('carrier_admin.profile.menu') }}</el-dropdown-item>
    </template>
  </PanelShell>
</template>

<style scoped>
.mode {
  display: inline-flex;
  align-items: center;
  height: 30px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface-muted);
  color: var(--text-muted);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}
.mode--standalone {
  border-color: transparent;
  background: var(--brand-50);
  color: var(--accent-text);
}
</style>
