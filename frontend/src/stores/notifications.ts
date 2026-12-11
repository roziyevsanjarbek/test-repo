import { defineStore } from 'pinia'
import { ref, shallowRef } from 'vue'
import { notificationsApi } from '@/api/notifications'
import { createEcho, type EchoClient } from '@/realtime/echo'
import type { Role } from '@/types/auth'
import type { AppNotification, ModelStatusUpdatedEvent, RecipientPushEvent } from '@/types/notification'

export type ConnectionState = 'off' | 'connecting' | 'connected' | 'unavailable'

/**
 * Real-time notifications of one signed-in panel user: the unread badge, the
 * latest items for the bell, and a `lastEvent` pages can watch to refresh
 * themselves when something they show has changed.
 */
export const useNotificationsStore = defineStore('notifications', () => {
  const role = ref<Role | null>(null)
  const unread = ref(0)
  const latest = ref<AppNotification[]>([])
  const loading = ref(false)
  const connection = ref<ConnectionState>('off')
  const lastEvent = ref<(ModelStatusUpdatedEvent & { at: number }) | null>(null)
  /** Set by the layout: shows a toast for a freshly arrived notification. */
  const onArrived = shallowRef<((n: AppNotification) => void) | null>(null)

  let echo: EchoClient | null = null
  let channelName = ''
  const seen = new Set<number>()

  async function refresh(): Promise<void> {
    // IziCarrier's own admins have no notification inbox: they use only the connection (support chat).
    if (!role.value || role.value === 'carrier_admin') return
    loading.value = true
    try {
      const [page, count] = await Promise.all([notificationsApi.list(role.value), notificationsApi.unreadCount(role.value)])
      latest.value = page.data.slice(0, 15)
      unread.value = count
      return
    } finally {
      loading.value = false
    }
  }

  async function onModelUpdated(event: ModelStatusUpdatedEvent): Promise<void> {
    lastEvent.value = { ...event, at: Date.now() }
    const before = new Set(latest.value.map((n) => n.id))
    await refresh().catch(() => {})
    // Toast only what is new to this tab, once.
    const fresh = latest.value.filter((n) => !before.has(n.id) && !n.is_read && !seen.has(n.id))
    for (const n of fresh.reverse()) {
      seen.add(n.id)
      onArrived.value?.(n)
    }
  }

  async function start(forRole: Role, userId: number): Promise<void> {
    if (role.value === forRole && echo) return
    stop()
    role.value = forRole
    await refresh().catch(() => {})
    latest.value.forEach((n) => seen.add(n.id))

    echo = createEcho(forRole)
    if (!echo) {
      connection.value = 'unavailable'
      return
    }
    connection.value = 'connecting'
    channelName = `recipient.${forRole}.${userId}`
    echo
      .private(channelName)
      .listen('.recipient.push.notification', (e: RecipientPushEvent) => (unread.value = e.unread_count))
      .listen('.model.status.updated', (e: ModelStatusUpdatedEvent) => onModelUpdated(e))
      .error(() => (connection.value = 'unavailable'))

    const pusher = (echo.connector as { pusher?: { connection: { bind: (e: string, cb: (s: { current: string }) => void) => void } } }).pusher
    pusher?.connection.bind('state_change', (s) => {
      connection.value = s.current === 'connected' ? 'connected' : s.current === 'connecting' ? 'connecting' : 'unavailable'
    })
  }

  function stop(): void {
    if (echo) {
      if (channelName) echo.leave(channelName)
      echo.disconnect()
    }
    echo = null
    channelName = ''
    role.value = null
    unread.value = 0
    latest.value = []
    seen.clear()
    connection.value = 'off'
  }

  async function markRead(n: AppNotification): Promise<void> {
    if (!role.value || n.is_read) return
    n.is_read = true
    unread.value = Math.max(0, unread.value - 1)
    await notificationsApi.markRead(role.value, n.id).catch(() => {})
  }

  async function markAllRead(): Promise<void> {
    if (!role.value) return
    latest.value.forEach((n) => (n.is_read = true))
    unread.value = 0
    await notificationsApi.markAllRead(role.value).catch(() => {})
  }

  /** The panel's one real-time connection (null until start() has run, or when real-time is off). */
  const client = (): EchoClient | null => echo

  return { unread, latest, loading, connection, lastEvent, onArrived, start, stop, refresh, markRead, markAllRead, client }
})
