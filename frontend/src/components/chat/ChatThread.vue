<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  ArrowLeft,
  Back,
  ChatLineRound,
  Close,
  CopyDocument,
  Delete,
  EditPen,
  Headset,
  Location,
  Microphone,
  MoreFilled,
  Mute,
  Paperclip,
  Picture,
  Promotion,
  Bell,
  Star,
} from '@element-plus/icons-vue'
import ChatAudio from '@/components/chat/ChatAudio.vue'
import ChatAvatar from '@/components/chat/ChatAvatar.vue'
import ChatLocation from '@/components/chat/ChatLocation.vue'
import ChatLocationDialog from '@/components/chat/ChatLocationDialog.vue'
import { MAX_SECONDS, useVoiceRecorder } from '@/composables/useVoiceRecorder'
import { chatApi } from '@/api/chat'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useChatStore } from '@/stores/chat'
import type { Role } from '@/types/auth'
import type { ChatConversation, ChatMessage, ChatPerson, ChatSentEvent, ChatThreadPage } from '@/types/chat'
import { formatDate } from '@/utils/date'

/** One open conversation: its messages (older ones load on scroll up), live updates and the composer. */
const props = defineProps<{
  id: number
  role: Role
  me: { type: string; id: number }
  /** The list row, for pin/mute state. */
  row?: ChatConversation | null
}>()
const emit = defineEmits<{ back: []; changed: [] }>()

const { t } = useI18n()
const api = computed(() => chatApi(props.role))
const store = useChatStore()

const info = ref<ChatThreadPage['conversation'] | null>(null)
const messages = ref<ChatMessage[]>([])
const page = ref(1)
const lastPage = ref(1)
const loading = ref(false)
const loadingOlder = ref(false)
const error = ref('')
const scroller = ref<HTMLElement | null>(null)

const text = ref('')
const replyTo = ref<ChatMessage | null>(null)
const editing = ref<ChatMessage | null>(null)
const sending = ref(false)
const upload = ref<{ name: string; percent: number } | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const input = ref<{ focus: () => void } | null>(null)

const isMine = (m: { sender_type: string; sender_id: number }) => m.sender_type === props.me.type && Number(m.sender_id) === Number(props.me.id)
const closed = computed(() => info.value?.status === 'closed')
const showNames = computed(() => info.value?.type !== 'private')
const isSupport = computed(() => info.value?.type === 'support')
/** The owner sees "Support"; an admin answering it sees who wrote in. */
const supportOwnerView = computed(() => isSupport.value && props.role !== 'admin' && props.role !== 'carrier_admin')
const person = computed(() => info.value?.participant ?? props.row?.participant ?? null)
const title = computed(() => (supportOwnerView.value ? t('carrier.chat.support_name') : (info.value?.name ?? props.row?.name ?? '—')))
const subtitle = computed(() => {
  if (!info.value) return ''
  if (supportOwnerView.value) return t('carrier.chat.support_sub')
  if (isSupport.value) return [personType(person.value), t('carrier.chat.conv_types.support')].filter(Boolean).join(' · ')
  return info.value.type === 'private' ? personType(info.value.participant) : t(`carrier.chat.conv_types.${info.value.type}`)
})

function fail(e: unknown): string {
  const parsed = parseApiError(e)
  return tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params)
}

/* ---------- loading ---------- */
async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  messages.value = []
  replyTo.value = null
  editing.value = null
  text.value = ''
  try {
    const res = await api.value.thread(props.id, 1)
    info.value = res.conversation
    messages.value = res.data.data
    page.value = 1
    lastPage.value = res.data.last_page
    // Render the messages first (the skeleton is still up), then jump to the newest.
    loading.value = false
    await scrollToBottom()
    markRead()
  } catch (e) {
    info.value = null
    error.value = fail(e)
  } finally {
    loading.value = false
  }
}

async function loadOlder(): Promise<void> {
  if (loadingOlder.value || page.value >= lastPage.value) return
  loadingOlder.value = true
  const el = scroller.value
  const before = el ? el.scrollHeight - el.scrollTop : 0
  try {
    const res = await api.value.thread(props.id, page.value + 1)
    const known = new Set(messages.value.map((m) => m.id))
    messages.value = [...res.data.data.filter((m) => !known.has(m.id)), ...messages.value]
    page.value = res.data.current_page
    lastPage.value = res.data.last_page
    await nextTick()
    // Keep the message the user was looking at in place.
    if (el) el.scrollTop = el.scrollHeight - before
  } catch (e) {
    ElMessage.error(fail(e))
  } finally {
    loadingOlder.value = false
  }
}

function onScroll(): void {
  if (scroller.value && scroller.value.scrollTop < 80) loadOlder()
}

async function scrollToBottom(smooth = false): Promise<void> {
  await nextTick()
  const el = scroller.value
  if (el) el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' })
}
const nearBottom = () => {
  const el = scroller.value
  return !el || el.scrollHeight - el.scrollTop - el.clientHeight < 160
}

function markRead(): void {
  if (!messages.value.some((m) => !isMine(m))) return
  store.markSeen(props.id)
  api.value.markRead(props.id).catch(() => {})
}

/* ---------- live updates ---------- */
let unwatch: () => void = () => {}

function fromEvent(e: ChatSentEvent): ChatMessage {
  const sender: ChatPerson = { id: e.sender_id, type: e.sender_type, name: e.sender_name, avatar: e.sender_avatar ? { id: 0, url: e.sender_avatar } : null }
  // The event names only the replied-to id; quote it from what is already on screen.
  const quoted = e.reply_to_id ? messages.value.find((m) => m.id === e.reply_to_id) : undefined
  return {
    id: e.id,
    conversation_id: props.id,
    type: e.type,
    message: e.message,
    file_url: e.file_url,
    audio_url: e.audio_url,
    latitude: e.latitude,
    longitude: e.longitude,
    reply_to_id: e.reply_to_id ?? null,
    reply_to: quoted ? { id: quoted.id, type: quoted.type, preview: preview(quoted), is_deleted: false, sender: quoted.sender } : null,
    sender_type: e.sender_type,
    sender_id: e.sender_id,
    sender,
    is_read: false,
    edited_at: null,
    created_at: e.created_at,
  }
}

function subscribe(): void {
  unwatch()
  unwatch = store.watchThread(props.id, {
    sent: async (e) => {
      if (messages.value.some((m) => m.id === e.id)) return
      const stick = nearBottom()
      messages.value.push(fromEvent(e))
      if (stick) await scrollToBottom(true)
      if (!isMine(e) && document.visibilityState === 'visible') markRead()
    },
    edited: (e) => {
      const m = messages.value.find((x) => x.id === e.id)
      if (m) Object.assign(m, { message: e.message, edited_at: e.edited_at })
    },
    deleted: (e) => {
      messages.value = messages.value.filter((m) => m.id !== e.id)
    },
    read: () => {
      messages.value.forEach((m) => isMine(m) && (m.is_read = true))
    },
  })
}

watch(
  () => props.id,
  () => {
    store.activeId = props.id
    load()
    subscribe()
  },
  { immediate: true },
)
function onVisible(): void {
  if (document.visibilityState === 'visible') markRead()
}
document.addEventListener('visibilitychange', onVisible)
onBeforeUnmount(() => {
  unwatch()
  if (store.activeId === props.id) store.activeId = null
  document.removeEventListener('visibilitychange', onVisible)
})

/* ---------- sending ---------- */
async function submit(): Promise<void> {
  const body = text.value.trim()
  if (!body || sending.value || closed.value) return
  sending.value = true
  try {
    if (editing.value) {
      const saved = await api.value.edit(editing.value.id, body)
      const m = messages.value.find((x) => x.id === saved.id)
      if (m) Object.assign(m, { message: saved.message, edited_at: saved.edited_at })
      editing.value = null
    } else {
      const sent = await api.value.send(props.id, { type: 'text', message: body, reply_to_id: replyTo.value?.id })
      if (!messages.value.some((m) => m.id === sent.id)) messages.value.push(sent)
      replyTo.value = null
      await scrollToBottom(true)
      emit('changed')
    }
    text.value = ''
  } catch (e) {
    ElMessage.error(fail(e))
  } finally {
    sending.value = false
    input.value?.focus()
  }
}

function onKey(ev: Event | KeyboardEvent): void {
  const e = ev as KeyboardEvent
  if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
    e.preventDefault()
    submit()
  } else if (e.key === 'Escape') {
    cancelMode()
  }
}

const MAX_MB = 20

/** Sends an image, a voice note or a point, showing upload progress for files. */
async function sendExtra(payload: { type: 'image' | 'audio'; file: File } | { type: 'location'; latitude: number; longitude: number }): Promise<boolean> {
  if ('file' in payload) upload.value = { name: payload.type === 'audio' ? t('carrier.chat.kinds.audio') : payload.file.name, percent: 0 }
  else sending.value = true
  try {
    const sent = await api.value.send(props.id, { ...payload, reply_to_id: replyTo.value?.id }, (p) => upload.value && (upload.value.percent = p))
    if (!messages.value.some((m) => m.id === sent.id)) messages.value.push(sent)
    replyTo.value = null
    await scrollToBottom(true)
    emit('changed')
    return true
  } catch (e) {
    ElMessage.error(fail(e))
    return false
  } finally {
    upload.value = null
    sending.value = false
  }
}

async function onFile(ev: Event): Promise<void> {
  const el = ev.target as HTMLInputElement
  const file = el.files?.[0]
  el.value = ''
  if (!file) return
  if (!file.type.startsWith('image/')) {
    ElMessage.error(t('carrier.chat.only_images'))
    return
  }
  if (file.size > MAX_MB * 1024 * 1024) {
    ElMessage.error(t('carrier.chat.too_big', { mb: MAX_MB }))
    return
  }
  await sendExtra({ type: 'image', file })
}

/* ---------- voice ---------- */
const voice = useVoiceRecorder(() => finishVoice())
async function startVoice(): Promise<void> {
  const problem = await voice.start()
  if (problem) ElMessage.error(t(`carrier.chat.voice.${problem}`))
}
async function finishVoice(): Promise<void> {
  const file = await voice.stop()
  if (!file) return
  if (voice.seconds.value < 1 && file.size < 2000) {
    ElMessage.warning(t('carrier.chat.voice.too_short'))
    return
  }
  await sendExtra({ type: 'audio', file })
}
const recTime = computed(() => `${Math.floor(voice.seconds.value / 60)}:${String(voice.seconds.value % 60).padStart(2, '0')}`)
/** The last few meter readings, newest on the right. */
const levels = ref<number[]>(Array(24).fill(0))
watch(voice.level, (l) => {
  levels.value = [...levels.value.slice(1), l]
})
watch(voice.recording, (on) => on || (levels.value = Array(24).fill(0)))

/* ---------- location ---------- */
const locOpen = ref(false)
async function sendLocation(p: { lat: number; lng: number }): Promise<void> {
  if (await sendExtra({ type: 'location', latitude: Number(p.lat.toFixed(7)), longitude: Number(p.lng.toFixed(7)) })) locOpen.value = false
}
function onAttach(cmd: 'image' | 'location'): void {
  if (cmd === 'image') fileInput.value?.click()
  else locOpen.value = true
}

/* ---------- message actions ---------- */
function startReply(m: ChatMessage): void {
  editing.value = null
  replyTo.value = m
  input.value?.focus()
}
function startEdit(m: ChatMessage): void {
  replyTo.value = null
  editing.value = m
  text.value = m.message ?? ''
  input.value?.focus()
}
function cancelMode(): void {
  if (editing.value) text.value = ''
  editing.value = null
  replyTo.value = null
}
async function copy(m: ChatMessage): Promise<void> {
  await navigator.clipboard?.writeText(m.message ?? '').catch(() => {})
  ElMessage.success(t('carrier.chat.copied'))
}
async function remove(m: ChatMessage): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier.chat.delete_text'), t('carrier.chat.delete_title'), {
      confirmButtonText: t('carrier.chat.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await api.value.remove(m.id)
    messages.value = messages.value.filter((x) => x.id !== m.id)
    emit('changed')
  } catch (e) {
    ElMessage.error(fail(e))
  }
}
function jumpTo(id: number): void {
  document.getElementById(`msg-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

/* ---------- conversation actions ---------- */
async function toggle(kind: 'pin' | 'mute'): Promise<void> {
  const on = kind === 'pin' ? props.row?.is_pinned : props.row?.is_muted
  try {
    if (kind === 'pin') await (on ? api.value.unpin(props.id) : api.value.pin(props.id))
    else await (on ? api.value.unmute(props.id) : api.value.mute(props.id))
    emit('changed')
  } catch (e) {
    ElMessage.error(fail(e))
  }
}

/* ---------- rendering helpers ---------- */
const time = (v: string) => new Date(v).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })
function dayLabel(v: string): string {
  const d = new Date(v)
  const today = new Date()
  const yesterday = new Date(Date.now() - 86400000)
  const same = (a: Date, b: Date) => a.toDateString() === b.toDateString()
  if (same(d, today)) return t('carrier.chat.today')
  if (same(d, yesterday)) return t('carrier.chat.yesterday')
  return formatDate(v)
}
/** Messages with a day separator before the first of each day and grouping of a sender's run. */
const rows = computed(() =>
  messages.value.map((m, i) => {
    const prev = messages.value[i - 1]
    const newDay = !prev || new Date(prev.created_at).toDateString() !== new Date(m.created_at).toDateString()
    const sameSender = !!prev && !newDay && prev.sender_type === m.sender_type && prev.sender_id === m.sender_id && prev.type !== 'system'
    return { m, mine: isMine(m), day: newDay ? dayLabel(m.created_at) : null, first: !sameSender }
  }),
)
const preview = (m: ChatMessage) =>
  m.type === 'image' ? t('carrier.chat.kinds.image') : m.type === 'audio' ? t('carrier.chat.kinds.audio') : m.type === 'location' ? t('carrier.chat.kinds.location') : (m.message ?? '')
const personType = (p: ChatPerson | null | undefined) => (p?.type ? t(`carrier.chat.types.${p.type}`) : '')
</script>

<template>
  <section class="thread">
    <header class="thread__head">
      <el-button class="back" :icon="ArrowLeft" circle text @click="emit('back')" />
      <template v-if="info">
        <span v-if="supportOwnerView" class="support-ava"><el-icon :size="20"><Headset /></el-icon></span>
        <ChatAvatar v-else :name="title" :url="info.avatar ?? props.row?.avatar ?? person?.avatar?.url" :size="42" />
        <div class="who">
          <b>{{ title }}</b>
          <span>{{ subtitle }}</span>
        </div>
      </template>
      <span class="spacer" />
      <el-dropdown v-if="row" trigger="click" @command="toggle">
        <el-button :icon="MoreFilled" circle text />
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="pin" :icon="Star">{{ row.is_pinned ? $t('carrier.chat.unpin') : $t('carrier.chat.pin') }}</el-dropdown-item>
            <el-dropdown-item command="mute" :icon="row.is_muted ? Bell : Mute">{{ row.is_muted ? $t('carrier.chat.unmute') : $t('carrier.chat.mute') }}</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </header>

    <div ref="scroller" class="thread__body" @scroll.passive="onScroll">
      <el-skeleton v-if="loading" :rows="6" animated class="pad" />
      <el-result v-else-if="error" icon="warning" :title="error" />
      <template v-else>
        <div v-if="loadingOlder" class="older"><el-icon class="is-loading"><MoreFilled /></el-icon></div>
        <div v-if="!messages.length" class="hello">
          <el-icon :size="34"><ChatLineRound /></el-icon>
          <span>{{ $t('carrier.chat.no_messages') }}</span>
        </div>
        <template v-for="r in rows" :key="r.m.id">
          <div v-if="r.day" class="day"><span>{{ r.day }}</span></div>
          <div v-if="r.m.type === 'system'" class="system">{{ r.m.message }}</div>
          <div v-else :id="`msg-${r.m.id}`" class="msg" :class="{ 'msg--mine': r.mine, 'msg--first': r.first }">
            <div class="bubble">
              <span v-if="showNames && !r.mine && r.first" class="bubble__name">{{ r.m.sender.name }}</span>
              <button v-if="r.m.reply_to" type="button" class="quote" @click="jumpTo(r.m.reply_to.id)">
                <b>{{ r.m.reply_to.sender.name }}</b>
                <span>{{ r.m.reply_to.is_deleted ? $t('carrier.chat.deleted_msg') : r.m.reply_to.preview }}</span>
              </button>
              <el-image
                v-if="r.m.type === 'image' && r.m.file_url"
                :src="r.m.file_url"
                :preview-src-list="[r.m.file_url]"
                preview-teleported
                fit="cover"
                class="bubble__img"
                @load="r.mine || nearBottom() ? scrollToBottom() : null"
              />
              <ChatAudio v-else-if="r.m.type === 'audio' && r.m.audio_url" :src="r.m.audio_url" :mine="r.mine" />
              <ChatLocation
                v-else-if="r.m.type === 'location' && r.m.latitude != null && r.m.longitude != null"
                :lat="Number(r.m.latitude)"
                :lng="Number(r.m.longitude)"
                :mine="r.mine"
              />
              <p v-if="r.m.message && r.m.type !== 'location'" class="bubble__text">{{ r.m.message }}</p>
              <span class="bubble__meta">
                <em v-if="r.m.edited_at">{{ $t('carrier.chat.edited') }}</em>
                {{ time(r.m.created_at) }}
                <i v-if="r.mine" class="ticks" :class="{ 'ticks--read': r.m.is_read }">{{ r.m.is_read ? '✓✓' : '✓' }}</i>
              </span>
            </div>
            <div v-if="!closed" class="tools">
              <el-tooltip :content="$t('carrier.chat.reply')"><el-button :icon="Back" circle text size="small" @click="startReply(r.m)" /></el-tooltip>
              <el-tooltip v-if="r.m.message" :content="$t('carrier.chat.copy')"><el-button :icon="CopyDocument" circle text size="small" @click="copy(r.m)" /></el-tooltip>
              <el-tooltip v-if="r.mine && r.m.type === 'text'" :content="$t('carrier.chat.edit')"><el-button :icon="EditPen" circle text size="small" @click="startEdit(r.m)" /></el-tooltip>
              <el-tooltip v-if="r.mine" :content="$t('carrier.chat.delete')"><el-button :icon="Delete" circle text size="small" @click="remove(r.m)" /></el-tooltip>
            </div>
          </div>
        </template>
      </template>
    </div>

    <footer v-if="info" class="composer">
      <div v-if="closed" class="closed">{{ $t('carrier.chat.closed') }}</div>
      <template v-else>
        <div v-if="replyTo || editing" class="mode">
          <el-icon><component :is="editing ? EditPen : Back" /></el-icon>
          <div class="mode__main">
            <b>{{ editing ? $t('carrier.chat.editing') : $t('carrier.chat.replying_to', { name: replyTo!.sender.name ?? '' }) }}</b>
            <span>{{ preview((editing ?? replyTo)!) }}</span>
          </div>
          <el-button :icon="Close" circle text size="small" @click="cancelMode" />
        </div>
        <div v-if="upload" class="upload">
          <span>{{ upload.name }}</span>
          <el-progress :percentage="upload.percent" :stroke-width="5" />
        </div>
        <div v-if="voice.recording.value" class="composer__row composer__row--rec">
          <el-tooltip :content="$t('carrier.chat.voice.cancel')">
            <el-button :icon="Delete" circle text size="large" class="rec-cancel" @click="voice.cancel()" />
          </el-tooltip>
          <div class="rec">
            <i class="rec__dot" />
            <span class="rec__time">{{ recTime }}</span>
            <div class="rec__bars">
              <i v-for="(l, i) in levels" :key="i" :style="{ height: `${12 + l * 88}%` }" />
            </div>
            <span class="rec__limit">{{ $t('carrier.chat.voice.limit', { m: MAX_SECONDS / 60 }) }}</span>
          </div>
          <el-button type="primary" circle size="large" :icon="Promotion" @click="finishVoice" />
        </div>
        <div v-else class="composer__row">
          <el-dropdown trigger="click" placement="top-start" :disabled="!!editing || !!upload" @command="onAttach">
            <el-button :icon="Paperclip" circle text size="large" :disabled="!!editing || !!upload" />
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="image" :icon="Picture">{{ $t('carrier.chat.attach_image') }}</el-dropdown-item>
                <el-dropdown-item command="location" :icon="Location">{{ $t('carrier.chat.attach_location') }}</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
          <input ref="fileInput" type="file" accept="image/*" hidden @change="onFile" />
          <el-input
            ref="input"
            v-model="text"
            type="textarea"
            :autosize="{ minRows: 1, maxRows: 6 }"
            resize="none"
            maxlength="5000"
            :placeholder="$t('carrier.chat.placeholder')"
            class="composer__input"
            @keydown="onKey"
          />
          <el-button v-if="text.trim() || editing" type="primary" circle size="large" :icon="Promotion" :loading="sending" @click="submit" />
          <el-tooltip v-else :content="voice.supported ? $t('carrier.chat.voice.record') : $t('carrier.chat.voice.unsupported')">
            <el-button type="primary" plain circle size="large" :icon="Microphone" :disabled="!voice.supported || !!upload" @click="startVoice" />
          </el-tooltip>
        </div>
      </template>
    </footer>
    <ChatLocationDialog :open="locOpen" :sending="sending" @close="locOpen = false" @send="sendLocation" />
  </section>
</template>

<style scoped>
.thread {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-width: 0;
  background: var(--surface);
}
.thread__head {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 68px;
  padding: 10px 16px;
  border-bottom: 1px solid var(--border);
  background: var(--surface);
}
.support-ava {
  display: grid;
  flex: none;
  place-items: center;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: var(--chat-accent-bg, linear-gradient(135deg, var(--el-color-primary), #7c3aed));
  color: #fff;
}
.back {
  display: none;
}
.who {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.who b {
  font-size: 15px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.who span {
  font-size: 12.5px;
  color: var(--text-muted);
}
.spacer {
  flex: 1;
}
.thread__body {
  flex: 1;
  overflow-y: auto;
  padding: 16px 22px 12px;
  background-color: var(--surface-muted);
  background-image: radial-gradient(color-mix(in srgb, var(--el-color-primary) 9%, transparent) 1px, transparent 1px);
  background-size: 18px 18px;
}
.pad {
  padding: 8px;
}
.older {
  display: flex;
  justify-content: center;
  padding: 4px 0 10px;
  color: var(--text-soft);
}
.hello {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 60px 0;
  color: var(--text-soft);
}
.day {
  display: flex;
  justify-content: center;
  margin: 14px 0 8px;
}
.day span {
  padding: 3px 12px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--surface) 85%, transparent);
  backdrop-filter: blur(4px);
  border: 1px solid var(--border);
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
}
.system {
  margin: 8px auto;
  max-width: 80%;
  text-align: center;
  font-size: 12.5px;
  color: var(--text-muted);
}
.msg {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 3px;
}
.msg--first {
  margin-top: 10px;
}
.msg--mine {
  flex-direction: row-reverse;
}
.bubble {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 5px;
  max-width: min(70%, 540px);
  padding: 8px 12px 6px;
  border-radius: 16px;
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: 0 1px 2px rgb(15 23 42 / 0.06);
}
.msg--first:not(.msg--mine) .bubble {
  border-top-left-radius: 4px;
}
.msg--mine .bubble {
  border-color: transparent;
  background: var(--chat-mine-bg, linear-gradient(135deg, var(--el-color-primary), color-mix(in srgb, var(--el-color-primary) 80%, #7c3aed)));
  color: #fff;
}
.msg--first.msg--mine .bubble {
  border-top-right-radius: 4px;
}
.bubble__name {
  font-size: 12px;
  font-weight: 700;
  color: var(--el-color-primary);
}
.bubble__text {
  margin: 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  line-height: 1.45;
}
.bubble__img {
  display: block;
  width: 280px;
  max-width: 100%;
  height: 200px;
  border-radius: 10px;
  cursor: zoom-in;
}
.bubble__meta {
  align-self: flex-end;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
  opacity: 0.7;
}
.bubble__meta em {
  font-style: normal;
}
.ticks {
  font-style: normal;
  letter-spacing: -3px;
  padding-right: 3px;
}
.msg--mine .ticks--read {
  color: #bbf7d0;
  opacity: 1;
}
.quote {
  display: flex;
  flex-direction: column;
  gap: 1px;
  padding: 4px 8px;
  border: 0;
  border-left: 3px solid var(--el-color-primary);
  border-radius: 6px;
  background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
  color: inherit;
  font: inherit;
  font-size: 12.5px;
  text-align: left;
  cursor: pointer;
}
.msg--mine .quote {
  border-left-color: #fff;
  background: rgb(255 255 255 / 0.16);
}
.quote span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  opacity: 0.85;
}
.tools {
  display: flex;
  opacity: 0;
  transition: opacity 0.12s ease;
}
.msg:hover .tools {
  opacity: 1;
}
.tools .el-button + .el-button {
  margin-left: 0;
}
.composer {
  padding: 10px 14px 12px;
  border-top: 1px solid var(--border);
  background: var(--surface);
}
.closed {
  padding: 10px;
  text-align: center;
  color: var(--text-muted);
}
.mode {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
  padding: 6px 10px;
  border-left: 3px solid var(--el-color-primary);
  border-radius: 6px;
  background: var(--surface-muted);
  color: var(--el-color-primary);
}
.mode__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
  font-size: 12.5px;
}
.mode__main span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--text-muted);
}
.upload {
  display: grid;
  grid-template-columns: minmax(0, 200px) 1fr;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
  font-size: 12.5px;
}
.upload span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.composer__row {
  display: flex;
  align-items: flex-end;
  gap: 8px;
}
.composer__row .el-button + .el-button {
  margin-left: 0;
}
.composer__input :deep(.el-textarea__inner) {
  padding: 9px 14px;
  border-radius: 20px;
  background: var(--surface-muted);
  box-shadow: none;
  font-size: 14px;
  line-height: 1.4;
}
.composer__input :deep(.el-textarea__inner:focus) {
  background: var(--surface);
  box-shadow: 0 0 0 1px var(--el-color-primary) inset;
}
.composer__row--rec {
  align-items: center;
}
.rec-cancel {
  color: var(--el-color-danger);
}
.rec {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 10px;
  min-width: 0;
  height: 40px;
  padding: 0 14px;
  border-radius: 20px;
  background: var(--surface-muted);
}
.rec__dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: var(--el-color-danger);
  animation: rec-blink 1s infinite;
}
@keyframes rec-blink {
  50% {
    opacity: 0.25;
  }
}
.rec__time {
  font: 700 14px var(--font-sans);
  font-variant-numeric: tabular-nums;
}
.rec__bars {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 2px;
  height: 24px;
  min-width: 0;
  overflow: hidden;
}
.rec__bars i {
  flex: 1;
  max-width: 4px;
  border-radius: 2px;
  background: var(--el-color-primary);
  transition: height 0.08s linear;
}
.rec__limit {
  flex: none;
  font-size: 11.5px;
  color: var(--text-soft);
}
@media (max-width: 900px) {
  .rec__limit {
    display: none;
  }
  .back {
    display: inline-flex;
  }
  .bubble {
    max-width: 85%;
  }
  .tools {
    display: none;
  }
}
</style>
