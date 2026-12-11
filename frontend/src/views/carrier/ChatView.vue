<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ChatDotRound, Headset, Mute, Search, Star } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import ChatAvatar from '@/components/chat/ChatAvatar.vue'
import ChatThread from '@/components/chat/ChatThread.vue'
import { chatApi } from '@/api/chat'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'
import type { ChatConversation } from '@/types/chat'
import { formatDate } from '@/utils/date'

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()
const auth = useAuthStore()
const store = useChatStore()
const api = chatApi('carrier')

const me = computed(() => ({ type: 'carrier', id: auth.user('carrier')?.id ?? 0 }))
const openId = computed(() => Number(q('c')) || null)

/* ---------- conversation list ---------- */
const list = ref<ChatConversation[]>([])
const loading = ref(false)
const error = ref('')
const search = ref('')

async function load(): Promise<void> {
  loading.value = !list.value.length
  try {
    list.value = (await api.conversations()).data
    error.value = ''
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
let timer: ReturnType<typeof setTimeout> | undefined
function reloadSoon(): void {
  clearTimeout(timer)
  timer = setTimeout(load, 300)
}
onMounted(load)
onBeforeUnmount(() => clearTimeout(timer))
// Any new message or read elsewhere reorders/updates the list.
watch(() => store.lastIncoming, reloadSoon)
watch(() => store.lastUnread, reloadSoon)

const filter = ref<'all' | 'unread'>('all')
/** Our support ticket has its own fixed row at the top, so it is not repeated in the list. */
const supportRow = computed(() => list.value.find((c) => c.type === 'support') ?? null)
const shown = computed(() => {
  const term = search.value.trim().toLowerCase()
  // A chat opened with "Write" but never written in stays out of the list (unless it is the open one).
  let rows = list.value.filter((c) => c.type !== 'support' && (c.last_message_at || c.id === openId.value))
  if (filter.value === 'unread') rows = rows.filter((c) => unread(c) || c.id === openId.value)
  return term ? rows.filter((c) => (c.name ?? '').toLowerCase().includes(term) || (c.last_message ?? '').toLowerCase().includes(term)) : rows
})
const unreadChats = computed(() => list.value.filter((c) => c.type !== 'support' && unread(c)).length)

/* ---------- support ---------- */
const openingSupport = ref(false)
async function openSupport(): Promise<void> {
  if (supportRow.value) {
    setQuery({ c: supportRow.value.id })
    return
  }
  openingSupport.value = true
  try {
    const res = await api.support()
    setQuery({ c: res.conversation.id })
    reloadSoon()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    openingSupport.value = false
  }
}
const openRow = computed(() => list.value.find((c) => c.id === openId.value) ?? null)
/** The store's live count wins over the list's snapshot; the open chat is never unread. */
const unread = (c: ChatConversation) => (c.id === openId.value ? 0 : (store.unreadBy[c.id] ?? c.unread_count))

function when(v: string | null): string {
  if (!v) return ''
  const d = new Date(v)
  const now = new Date()
  if (d.toDateString() === now.toDateString()) return d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })
  if (now.getTime() - d.getTime() < 6 * 86400000) return d.toLocaleDateString(undefined, { weekday: 'short' })
  return formatDate(v)
}
const kind = (c: ChatConversation) =>
  c.type === 'private' ? (c.participant?.type ? t(`carrier.chat.types.${c.participant.type}`) : '') : t(`carrier.chat.conv_types.${c.type}`)
</script>

<template>
  <div class="chat" :class="{ 'chat--open': openId }">
    <aside class="side">
      <header class="side__head">
        <h2>{{ $t('carrier.chat.title') }}</h2>
        <nav class="seg">
          <button type="button" :class="{ on: filter === 'all' }" @click="filter = 'all'">{{ $t('carrier.chat.filter_all') }}</button>
          <button type="button" :class="{ on: filter === 'unread' }" @click="filter = 'unread'">
            {{ $t('carrier.chat.filter_unread') }}<span v-if="unreadChats" class="seg__n">{{ unreadChats }}</span>
          </button>
        </nav>
      </header>
      <div class="side__search">
        <el-input v-model="search" :prefix-icon="Search" clearable :placeholder="$t('carrier.chat.search_ph')" />
      </div>
      <button
        type="button"
        class="row row--support"
        :class="{ 'row--on': supportRow && supportRow.id === openId }"
        :disabled="openingSupport"
        @click="openSupport"
      >
        <span class="support-ava"><el-icon :size="20"><Headset /></el-icon></span>
        <div class="row__main">
          <div class="row__top">
            <b class="row__name">{{ $t('carrier.chat.support_name') }}</b>
            <span class="row__time">{{ when(supportRow?.last_message_at ?? null) }}</span>
          </div>
          <div class="row__bottom">
            <span class="row__last">{{ supportRow?.last_message ?? $t('carrier.chat.support_hint') }}</span>
            <span v-if="supportRow && unread(supportRow)" class="row__badge">{{ unread(supportRow) }}</span>
          </div>
        </div>
      </button>
      <div class="side__list">
        <template v-if="loading">
          <div v-for="i in 6" :key="i" class="row"><el-skeleton :rows="1" animated avatar /></div>
        </template>
        <el-result v-else-if="error" icon="warning" :title="error" />
        <div v-else-if="!shown.length" class="side__empty">
          <el-icon :size="30"><ChatDotRound /></el-icon>
          <b>{{ search ? $t('carrier.chat.nothing_found') : filter === 'unread' ? $t('carrier.chat.all_read') : $t('carrier.chat.empty_title') }}</b>
          <span v-if="!search && filter === 'all'">{{ $t('carrier.chat.empty_text') }}</span>
        </div>
        <button
          v-for="c in shown"
          :key="c.id"
          type="button"
          class="row"
          :class="{ 'row--on': c.id === openId, 'row--unread': unread(c) }"
          @click="setQuery({ c: c.id })"
        >
          <ChatAvatar :name="c.name" :url="c.avatar" :size="46" />
          <div class="row__main">
            <div class="row__top">
              <b class="row__name">{{ c.name ?? '—' }}</b>
              <el-icon v-if="c.is_pinned" class="row__flag"><Star /></el-icon>
              <el-icon v-if="c.is_muted" class="row__flag"><Mute /></el-icon>
              <span class="row__time">{{ when(c.last_message_at) }}</span>
            </div>
            <div class="row__bottom">
              <span class="row__last">
                <em v-if="c.last_message_mine">{{ $t('carrier.chat.you') }}:</em>
                {{ c.last_message ?? kind(c) }}
              </span>
              <span v-if="unread(c)" class="row__badge" :class="{ 'row__badge--muted': c.is_muted }">{{ unread(c) > 99 ? '99+' : unread(c) }}</span>
            </div>
          </div>
        </button>
      </div>
    </aside>

    <main class="main">
      <ChatThread v-if="openId" :id="openId" role="carrier" :me="me" :row="openRow" @back="setQuery({ c: undefined })" @changed="reloadSoon" />
      <div v-else class="placeholder">
        <div class="placeholder__icon"><el-icon :size="40"><ChatDotRound /></el-icon></div>
        <b>{{ $t('carrier.chat.pick_title') }}</b>
        <span>{{ $t('carrier.chat.pick_text') }}</span>
        <el-button :icon="Headset" :loading="openingSupport" @click="openSupport">{{ $t('carrier.chat.write_support') }}</el-button>
      </div>
    </main>
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat card, segmented filter, soft count badges. */
.chat {
  display: grid;
  grid-template-columns: 340px minmax(0, 1fr);
  height: calc(100vh - 120px);
  min-height: 480px;
  margin: 0 auto;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.side {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-right: 1px solid var(--border);
}
.side__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 14px 14px 4px;
}
.side__head h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 500;
}
.seg {
  display: flex;
  gap: 2px;
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
}
html.dark .seg {
  background: rgba(255, 255, 255, 0.1);
}
.seg button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 28px;
  padding: 0 10px;
  border: 0;
  border-radius: 6px;
  background: none;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.seg button:hover {
  color: var(--text);
}
.seg button.on {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 2px rgba(17, 24, 39, 0.08);
}
html.dark .seg button.on {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  box-shadow: none;
}
.seg__n {
  min-width: 18px;
  padding: 0 5px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 18px;
  text-align: center;
}
.seg button.on .seg__n {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.side__search {
  padding: 10px 12px 12px;
}
.side__search :deep(.el-input__wrapper) {
  border-radius: 6px;
  background: var(--nested-bg);
  box-shadow: 0 0 0 1px var(--nested-border) inset;
}
.row--support {
  border-top: 1px solid var(--border);
}
.row--support .row__last {
  color: var(--text-muted);
}
.support-ava {
  display: grid;
  flex: none;
  place-items: center;
  width: 46px;
  height: 46px;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
}
.side__list {
  flex: 1;
  overflow-y: auto;
}
.side__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 50px 20px;
  font-size: 13px;
  text-align: center;
  color: var(--text-muted);
}
.side__empty > .el-icon {
  box-sizing: content-box;
  margin-bottom: 4px;
  padding: 12px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.side__empty b {
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
.row {
  position: relative;
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 10px 14px;
  border: 0;
  border-bottom: 1px solid var(--border);
  background: none;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.row:hover {
  background: var(--nested-hover);
}
.row--on,
.row--on:hover {
  background: var(--brand-50);
}
.row--on::before {
  content: '';
  position: absolute;
  left: 0;
  top: 8px;
  bottom: 8px;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: var(--accent-text);
}
.row__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.row__top,
.row__bottom {
  display: flex;
  align-items: center;
  gap: 6px;
}
.row__name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 14px;
  font-weight: 500;
}
.row__flag {
  flex: none;
  color: var(--text-soft);
}
.row__time {
  margin-left: auto;
  flex: none;
  font-size: 11px;
  color: var(--text-soft);
}
.row__last {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 13px;
  color: var(--text-muted);
}
.row__last em {
  font-style: normal;
  color: var(--text-soft);
}
.row--unread .row__last {
  color: var(--text);
  font-weight: 500;
}
.row--unread .row__time {
  color: var(--accent-text);
  font-weight: 600;
}
.row__badge {
  flex: none;
  min-width: 20px;
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 20px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}
.row__badge--muted {
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.main {
  min-width: 0;
  min-height: 0;
}
.placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 100%;
  padding: 20px;
  font-size: 13px;
  text-align: center;
  color: var(--text-muted);
  background: var(--nested-bg);
}
.placeholder b {
  color: var(--text);
  font-size: 15px;
  font-weight: 500;
}
.placeholder__icon {
  display: grid;
  place-items: center;
  width: 56px;
  height: 56px;
  margin-bottom: 4px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
/* the template asks for a 40px icon; the CRM empty-state circle wants it smaller */
.placeholder__icon .el-icon {
  font-size: 26px !important;
}
.placeholder .el-button {
  margin-top: 8px;
}
@media (max-width: 900px) {
  .chat {
    grid-template-columns: 1fr;
    height: calc(100vh - 100px);
  }
  .chat--open .side {
    display: none;
  }
  .chat:not(.chat--open) .main {
    display: none;
  }
  .side {
    border-right: 0;
  }
}
</style>
