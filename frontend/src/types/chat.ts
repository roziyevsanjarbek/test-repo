/** Who is on the other side of a chat — the public card, never contact data. */
export interface ChatPerson {
  id: number | null
  type: ChatParticipantType | null
  name: string | null
  avatar: { id: number; url: string } | null
}
export type ChatParticipantType = 'driver' | 'carrier' | 'admin'
export type ChatMessageType = 'text' | 'image' | 'audio' | 'location' | 'system'

export interface ChatConversation {
  id: number
  type: 'private' | 'group' | 'support' | string
  name: string | null
  avatar: string | null
  status: 'open' | 'closed' | string | null
  participant: ChatPerson | null
  last_message: string | null
  last_message_at: string | null
  last_message_mine: boolean
  unread_count: number
  /** Admin view: a support chat no admin has answered yet. */
  is_unclaimed_support?: boolean
  is_muted: boolean
  muted_until: string | null
  is_pinned: boolean
  pinned_at: string | null
}

export interface ChatMessage {
  id: number
  conversation_id: number
  type: ChatMessageType
  message: string | null
  file_url: string | null
  audio_url: string | null
  latitude: string | number | null
  longitude: string | number | null
  reply_to_id: number | null
  reply_to?: { id: number; type: ChatMessageType; preview: string | null; is_deleted: boolean; sender: ChatPerson } | null
  sender_type: ChatParticipantType
  sender_id: number
  sender: ChatPerson
  is_read?: boolean
  edited_at: string | null
  created_at: string
  updated_at?: string
}

export interface ChatThreadPage {
  conversation: { id: number; type: string; name: string | null; avatar: string | null; status: string | null; participant: ChatPerson | null }
  data: { current_page: number; last_page: number; per_page: number; total: number; data: ChatMessage[] }
}

export interface ChatConversationPage {
  data: ChatConversation[]
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}

export interface ChatSendPayload {
  type: Exclude<ChatMessageType, 'system'>
  message?: string
  file?: File
  latitude?: number
  longitude?: number
  reply_to_id?: number | null
}

/* ---------- real-time payloads ---------- */
export interface ChatSentEvent {
  id: number
  type: ChatMessageType
  message: string | null
  file_url: string | null
  audio_url: string | null
  latitude: string | number | null
  longitude: string | number | null
  sender_type: ChatParticipantType
  sender_id: number
  sender_name: string | null
  sender_avatar: string | null
  reply_to_id?: number | null
  created_at: string
}
export interface ChatEditedEvent {
  id: number
  message: string
  edited_at: string
  sender_type: ChatParticipantType
  sender_id: number
}
export interface ChatUnreadEvent {
  conversation: { id: number; unread_count: number; last_message: string | null; created_at: string | null }
  total_unread: number
}
export interface ChatReceivedEvent {
  conversation_id: number
  message_id: number
  sender: { type: ChatParticipantType; id: number; name: string | null }
  preview: string | null
  created_at: string
}
