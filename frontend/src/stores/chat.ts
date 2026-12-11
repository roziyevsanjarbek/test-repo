import { defineStore } from 'pinia'
import { reactive, ref, shallowRef } from 'vue'
import { chatApi } from '@/api/chat'
import { useNotificationsStore } from '@/stores/notifications'
import type { Role } from '@/types/auth'
import type { ChatEditedEvent, ChatReceivedEvent, ChatSentEvent, ChatUnreadEvent } from '@/types/chat'

export interface ThreadHandlers {
  sent: (e: ChatSentEvent) => void
  edited: (e: ChatEditedEvent) => void
  deleted: (e: { id: number; conversation_id: number }) => void
  read: () => void
}

/**
 * Chat state shared by the sidebar badge, the toast and the chat page: unread
 * counts and the real-time feeds. Rides on the notifications store's
 * connection, so it must be started after that one.
 */
export const useChatStore = defineStore('chat', () => {
  const role = ref<Role | null>(null)
  const totalUnread = ref(0)
  const unreadBy = reactive<Record<number, number>>({})
  /** Latest "new message for you" event — the layout toasts it, the list refreshes on it. */
  const lastIncoming = shallowRef<(ChatReceivedEvent & { at: number }) | null>(null)
  /** Latest unread change for one conversation (new message or read elsewhere). */
  const lastUnread = shallowRef<(ChatUnreadEvent & { at: number }) | null>(null)
  /** The conversation open on screen right now; it never counts as unread and gets no toast. */
  const activeId = ref<number | null>(null)

  let personal = ''
  let recipient = ''
  const threads = new Map<number, string>()

  async function refresh(): Promise<void> {
    if (!role.value) return
    const stats = await chatApi(role.value).unreadStats()
    totalUnread.value = stats.total
    for (const k of Object.keys(unreadBy)) delete unreadBy[Number(k)]
    for (const [k, v] of Object.entries(stats.unread_by_conversation)) unreadBy[Number(k)] = v
  }

  function start(forRole: Role, userId: number): void {
    stop()
    role.value = forRole
    refresh().catch(() => {})
    const echo = useNotificationsStore().client()
    if (!echo) return
    personal = `${forRole}.${userId}`
    recipient = `recipient.${forRole}.${userId}`
    echo.private(personal).listen('.chat.unread.updated', (e: ChatUnreadEvent) => {
      totalUnread.value = e.total_unread
      unreadBy[e.conversation.id] = e.conversation.unread_count
      lastUnread.value = { ...e, at: Date.now() }
    })
    // Same channel the notifications store already listens on — just one more event.
    echo.private(recipient).listen('.chat.message.received', (e: ChatReceivedEvent) => {
      lastIncoming.value = { ...e, at: Date.now() }
    })
  }

  function stop(): void {
    const echo = useNotificationsStore().client()
    if (echo) {
      if (personal) echo.leave(personal)
      if (recipient) echo.private(recipient).stopListening('.chat.message.received')
      threads.forEach((name) => echo.leave(name))
    }
    threads.clear()
    personal = ''
    recipient = ''
    role.value = null
    totalUnread.value = 0
    for (const k of Object.keys(unreadBy)) delete unreadBy[Number(k)]
    activeId.value = null
  }

  /** Live events of one open conversation. Returns the function that stops them. */
  function watchThread(id: number, on: ThreadHandlers): () => void {
    const echo = useNotificationsStore().client()
    if (!echo) return () => {}
    const name = `support.${id}`
    threads.set(id, name)
    echo
      .private(name)
      .listen('.support.message.sent', on.sent)
      .listen('.support.message.edited', on.edited)
      .listen('.support.message.deleted', on.deleted)
      .listen('.message.read', on.read)
    return () => {
      echo.leave(name)
      threads.delete(id)
    }
  }

  /** We have just read a conversation: drop its unread count locally right away. */
  function markSeen(id: number): void {
    totalUnread.value = Math.max(0, totalUnread.value - (unreadBy[id] ?? 0))
    unreadBy[id] = 0
  }

  return { role, totalUnread, unreadBy, lastIncoming, lastUnread, activeId, refresh, start, stop, watchThread, markSeen }
})
