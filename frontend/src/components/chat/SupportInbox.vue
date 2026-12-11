<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Headset, InfoFilled, Search } from '@element-plus/icons-vue'
import ChatAvatar from '@/components/chat/ChatAvatar.vue'
import ChatThread from '@/components/chat/ChatThread.vue'
import { chatApi } from '@/api/chat'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'
import type { ChatConversation } from '@/types/chat'
import type { Role } from '@/types/auth'
import { formatDate } from '@/utils/date'

/**
 * The admins' support inbox: drivers' and carriers' support chats.
 * A ticket nobody has answered is open to every admin; the first reply
 * takes it, after which it is that admin's alone (the backend decides).
 * Shared by IziDriver's admin panel and IziCarrier's own (standalone).
 */
const props = defineProps<{ role: Extract<Role, 'admin' | 'carrier_admin'> }>()
const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()
const auth = useAuthStore()
const store = useChatStore()
const api = chatApi(props.role)

const me = computed(() => ({ type: props.role, id: auth.user(props.role)?.id ?? 0 }))
const openId = computed(() => Number(q('c')) || null)
type Tab = 'waiting' | 'mine' | 'all'
const tab = computed<Tab>(() => (['mine', 'all'].includes(q('tab') ?? '') ? (q('tab') as Tab) : 'waiting'))

/* ---------- list ---------- */
const list = ref<ChatConversation[]>([])
const loading = ref(false)
const error = ref('')
const search = ref('')

async function load(): Promise<void> {
  loading.value = !list.value.length
  try {
    list.value = (await api.conversations({ type: 'support', per_page: 100 })).data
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
// New tickets don't come as live events to admins, so the list also looks again every 20 s.
let poll: number | undefined
onMounted(() => {
  load()
  poll = window.setInterval(load, 20_000)
})
onBeforeUnmount(() => {
  clearTimeout(timer)
  window.clearInterval(poll)
})
watch(() => store.lastIncoming, reloadSoon)
watch(() => store.lastUnread, reloadSoon)

const unread = (c: ChatConversation) => (c.id === openId.value ? 0 : (store.unreadBy[c.id] ?? c.unread_count))
const waiting = computed(() => list.value.filter((c) => c.is_unclaimed_support))
const mine = computed(() => list.value.filter((c) => !c.is_unclaimed_support))
const shown = computed(() => {
  const rows = tab.value === 'waiting' ? waiting.value : tab.value === 'mine' ? mine.value : list.value
  const term = search.value.trim().toLowerCase()
  return term ? rows.filter((c) => (c.name ?? '').toLowerCase().includes(term) || (c.last_message ?? '').toLowerCase().includes(term)) : rows
})
const mineUnread = computed(() => mine.value.filter((c) => unread(c) > 0).length)
const openRow = computed(() => list.value.find((c) => c.id === openId.value) ?? null)

function when(v: string | null): string {
  if (!v) return ''
  const d = new Date(v)
  const now = new Date()
  if (d.toDateString() === now.toDateString()) return d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })
  if (now.getTime() - d.getTime() < 6 * 86400000) return d.toLocaleDateString(undefined, { weekday: 'short' })
  return formatDate(v)
}
const who = (c: ChatConversation) => (c.participant?.type ? t(`carrier.chat.types.${c.participant.type}`) : '')
</script>

<template>
  <div class="sup" :class="{ 'sup--open': openId }">
    <aside class="side">
      <header class="side__head">
        <h2><el-icon><Headset /></el-icon>{{ $t('admin.support.title') }}</h2>
      </header>
      <nav class="tabs" role="tablist">
        <button type="button" role="tab" :aria-selected="tab === 'waiting'" :class="{ on: tab === 'waiting' }" @click="setQuery({ tab: undefined })">
          {{ $t('admin.support.tabs.waiting') }}<span v-if="waiting.length" class="n n--hot">{{ waiting.length }}</span>
        </button>
        <button type="button" role="tab" :aria-selected="tab === 'mine'" :class="{ on: tab === 'mine' }" @click="setQuery({ tab: 'mine' })">
          {{ $t('admin.support.tabs.mine') }}<span v-if="mineUnread" class="n">{{ mineUnread }}</span>
        </button>
        <button type="button" role="tab" :aria-selected="tab === 'all'" :class="{ on: tab === 'all' }" @click="setQuery({ tab: 'all' })">
          {{ $t('admin.support.tabs.all') }}
        </button>
      </nav>
      <div class="side__search">
        <el-input v-model="search" :prefix-icon="Search" clearable :placeholder="$t('admin.support.search')" />
      </div>

      <div class="side__list">
        <template v-if="loading">
          <div v-for="i in 6" :key="i" class="row"><el-skeleton :rows="1" animated avatar /></div>
        </template>
        <el-result v-else-if="error" icon="warning" :title="error" />
        <div v-else-if="!shown.length" class="side__empty">
          <el-icon :size="30"><Headset /></el-icon>
          <b>{{ search ? $t('admin.support.nothing_found') : $t(`admin.support.empty.${tab}`) }}</b>
        </div>
        <button
          v-for="c in shown"
          :key="c.id"
          type="button"
          class="row"
          :class="{ 'row--on': c.id === openId, 'row--unread': unread(c) || c.is_unclaimed_support }"
          @click="setQuery({ c: c.id })"
        >
          <ChatAvatar :name="c.name" :url="c.avatar" :size="46" />
          <div class="row__main">
            <div class="row__top">
              <b class="row__name">{{ c.name ?? '—' }}</b>
              <span class="row__time">{{ when(c.last_message_at) }}</span>
            </div>
            <div class="row__mid">
              <span v-if="who(c)" class="who" :class="`who--${c.participant?.type}`">{{ who(c) }}</span>
              <span v-if="c.is_unclaimed_support" class="new">{{ $t('admin.support.new') }}</span>
            </div>
            <div class="row__bottom">
              <span class="row__last">
                <em v-if="c.last_message_mine">{{ $t('carrier.chat.you') }}:</em>
                {{ c.last_message ?? $t('admin.support.no_messages') }}
              </span>
              <span v-if="unread(c)" class="row__badge">{{ unread(c) > 99 ? '99+' : unread(c) }}</span>
            </div>
          </div>
        </button>
      </div>
    </aside>

    <main class="main">
      <template v-if="openId">
        <p v-if="openRow?.is_unclaimed_support" class="claim">
          <el-icon><InfoFilled /></el-icon>{{ $t('admin.support.claim_note') }}
        </p>
        <ChatThread :id="openId" :role="role" :me="me" :row="openRow" class="thread" @back="setQuery({ c: undefined })" @changed="reloadSoon" />
      </template>
      <div v-else class="placeholder">
        <div class="placeholder__icon"><el-icon :size="40"><Headset /></el-icon></div>
        <b>{{ $t('admin.support.pick_title') }}</b>
        <span>{{ waiting.length ? $t('admin.support.pick_waiting', { n: waiting.length }) : $t('admin.support.pick_text') }}</span>
      </div>
    </main>
  </div>
</template>

<style scoped>
.sup {
  display: grid;
  grid-template-columns: 360px minmax(0, 1fr);
  height: calc(100vh - 120px);
  min-height: 480px;
  max-width: 1320px;
  margin: 0 auto;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-sm);
}
.side {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-right: 1px solid var(--border);
}
.side__head {
  padding: 16px 16px 6px;
}
.side__head h2 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 19px;
  font-weight: 800;
}
.tabs {
  display: flex;
  gap: 2px;
  margin: 8px 14px 0;
  padding: 3px;
  border-radius: 11px;
  background: var(--surface-muted);
}
.tabs button {
  display: inline-flex;
  flex: 1;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 32px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text-muted);
  font: 600 13px var(--font-sans);
  cursor: pointer;
}
.tabs button.on {
  background: var(--surface);
  color: var(--text);
  box-shadow: var(--shadow-sm);
}
.n {
  min-width: 18px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--brand-50);
  color: var(--el-color-primary);
  font-size: 11px;
  line-height: 18px;
}
.n--hot {
  background: #dc2626;
  color: #fff;
}
.side__search {
  padding: 10px 14px;
}
.side__list {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding: 0 8px 10px;
}
.side__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 40px 16px;
  color: var(--text-soft);
  text-align: center;
}
.row {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 10px;
  border: 0;
  border-radius: 12px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.row:hover {
  background: var(--surface-muted);
}
.row--on,
.row--on:hover {
  background: var(--brand-50);
}
.row__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.row__top,
.row__bottom,
.row__mid {
  display: flex;
  align-items: center;
  gap: 8px;
}
.row__name {
  flex: 1;
  overflow: hidden;
  font-size: 14px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.row__time {
  flex: none;
  font-size: 12px;
  color: var(--text-soft);
}
.row__last {
  flex: 1;
  overflow: hidden;
  font-size: 13px;
  color: var(--text-muted);
  white-space: nowrap;
  text-overflow: ellipsis;
}
.row--unread .row__last {
  color: var(--text);
  font-weight: 600;
}
.row__last em {
  font-style: normal;
  color: var(--text-soft);
}
.row__badge {
  flex: none;
  min-width: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--el-color-primary);
  color: #fff;
  font-size: 11.5px;
  font-weight: 700;
  line-height: 20px;
  text-align: center;
}
.who {
  --c: #64748b;
  padding: 0 7px;
  border-radius: 6px;
  color: var(--c);
  background: color-mix(in srgb, var(--c) 12%, transparent);
  font-size: 11px;
  font-weight: 700;
  line-height: 18px;
}
.who--driver {
  --c: #2563eb;
}
.who--carrier {
  --c: #7c3aed;
}
.new {
  padding: 0 7px;
  border-radius: 6px;
  background: #dc2626;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  line-height: 18px;
}
.main {
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 0;
}
.claim {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  padding: 10px 16px;
  border-bottom: 1px solid color-mix(in srgb, #d97706 30%, transparent);
  background: color-mix(in srgb, #d97706 9%, var(--surface));
  font-size: 13px;
}
.claim .el-icon {
  color: #d97706;
}
.thread {
  flex: 1;
  min-height: 0;
}
.placeholder {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 24px;
  color: var(--text-muted);
  text-align: center;
}
.placeholder__icon {
  display: grid;
  place-items: center;
  width: 80px;
  height: 80px;
  border-radius: 24px;
  background: var(--brand-50);
  color: var(--el-color-primary);
}
.placeholder b {
  color: var(--text);
  font-size: 16px;
}
@media (max-width: 900px) {
  .sup {
    grid-template-columns: 1fr;
    height: calc(100vh - 104px);
  }
  .sup--open .side,
  .sup:not(.sup--open) .main {
    display: none;
  }
}
</style>
