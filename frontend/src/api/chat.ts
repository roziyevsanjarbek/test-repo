import { http } from './http'
import type { Role } from '@/types/auth'
import type { ChatConversation, ChatConversationPage, ChatMessage, ChatParticipantType, ChatSendPayload, ChatThreadPage } from '@/types/chat'

/** IziCarrier's own admins reach the same chat under their panel's prefix. */
const BASE: Record<Role, string> = { admin: '/chat', carrier: '/chat', carrier_admin: '/carrier-admin/chat' }

/** The chat endpoints answer without the usual { success, data } envelope. */
export function chatApi(role: Role) {
  const c = http[role]
  const base = BASE[role]
  return {
    async conversations(params: { page?: number; per_page?: number; type?: string } = {}): Promise<ChatConversationPage> {
      const { data } = await c.get<ChatConversationPage>(`${base}/conversations`, { params: { per_page: 50, ...params } })
      return data
    },
    /** One conversation with a page of messages (page 1 = newest), oldest first within the page. */
    async thread(id: number, page = 1): Promise<ChatThreadPage> {
      const { data } = await c.get<ChatThreadPage>(`${base}/conversations/${id}`, { params: { page } })
      return data
    },
    /** Our one support chat with the admins (created on first use). */
    async support(): Promise<ChatThreadPage> {
      const { data } = await c.post<ChatThreadPage>(`${base}/support`)
      return data
    },
    /** Opens (or finds) the one private chat with someone. */
    async openPrivate(type: ChatParticipantType, id: number): Promise<{ id: number }> {
      const { data } = await c.post<{ data: { id: number } }>(`${base}/conversations/private`, { participant_type: type, participant_id: id })
      return data.data
    },
    async send(id: number, payload: ChatSendPayload, onProgress?: (percent: number) => void): Promise<ChatMessage> {
      const body = new FormData()
      body.append('type', payload.type)
      if (payload.message) body.append('message', payload.message)
      if (payload.file) body.append('file', payload.file)
      if (payload.latitude != null) body.append('latitude', String(payload.latitude))
      if (payload.longitude != null) body.append('longitude', String(payload.longitude))
      if (payload.reply_to_id) body.append('reply_to_id', String(payload.reply_to_id))
      const { data } = await c.post<{ data: ChatMessage }>(`${base}/conversations/${id}/messages`, body, {
        onUploadProgress: (e) => e.total && onProgress?.(Math.round((e.loaded / e.total) * 100)),
      })
      return data.data
    },
    async edit(messageId: number, message: string): Promise<ChatMessage> {
      const { data } = await c.put<{ data: ChatMessage }>(`${base}/messages/${messageId}`, { message })
      return data.data
    },
    remove: (messageId: number) => c.delete(`${base}/messages/${messageId}`),
    markRead: (id: number) => c.post(`${base}/conversations/${id}/read`),
    pin: (id: number) => c.post(`${base}/conversations/${id}/pin`),
    unpin: (id: number) => c.post(`${base}/conversations/${id}/unpin`),
    mute: (id: number) => c.post(`${base}/conversations/${id}/mute`),
    unmute: (id: number) => c.post(`${base}/conversations/${id}/unmute`),
    async unreadStats(): Promise<{ total: number; unread_by_conversation: Record<string, number> }> {
      const { data } = await c.get<{ data: { total: number; unread_by_conversation: Record<string, number> | [] } }>(`${base}/unread-stats`)
      const by = Array.isArray(data.data.unread_by_conversation) ? {} : data.data.unread_by_conversation
      return { total: data.data.total, unread_by_conversation: by }
    },
  }
}

export type { ChatConversation }
