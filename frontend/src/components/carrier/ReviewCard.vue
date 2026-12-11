<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { ChatLineSquare, EditPen, Guide, Hide, MoreFilled, WarningFilled } from '@element-plus/icons-vue'
import ChatAvatar from '@/components/chat/ChatAvatar.vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import { reviewsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { ReviewDirection, ReviewItem } from '@/types/carrier'
import type { ChatParticipantType } from '@/types/chat'
import { formatDate, formatRelative } from '@/utils/date'

/**
 * One review on our reviews page. About us (received): we can answer it
 * publicly once (and edit that answer) or complain to an admin. Written by
 * us (given): we see the other side's answer and whether an admin took it down.
 */
const props = defineProps<{ review: ReviewItem; direction: ReviewDirection }>()
const emit = defineEmits<{ changed: [review: ReviewItem]; report: [review: ReviewItem] }>()

const { t } = useI18n()
const r = computed(() => props.review)
const received = computed(() => props.direction === 'received')
/** The other party: who wrote it (received) or who it is about (given). */
const other = computed(() => (received.value ? r.value.reviewer : r.value.reviewee) ?? null)
const otherName = computed(() => (received.value && r.value.is_anonymous ? t('carrier.reviews.anonymous') : (other.value?.name ?? '—')))
const canChat = computed(() => !!other.value && !(received.value && r.value.is_anonymous) && other.value.type !== 'admin')

const editing = ref(false)
const draft = ref('')
const saving = ref(false)
const box = ref<{ focus: () => void } | null>(null)

async function startReply(): Promise<void> {
  draft.value = r.value.reply ?? ''
  editing.value = true
  await nextTick()
  box.value?.focus()
}
async function saveReply(): Promise<void> {
  const text = draft.value.trim()
  if (!text) return
  saving.value = true
  try {
    const saved = await reviewsApi.reply(r.value.id, text)
    ElMessage.success(t('carrier.reviews.reply_saved'))
    editing.value = false
    emit('changed', { ...r.value, reply: saved.reply, replied_at: saved.replied_at })
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

const categories = computed(() => Object.entries(r.value.categories ?? {}).filter(([, v]) => typeof v === 'number'))
const tone = computed(() => (r.value.rating >= 4 ? 'good' : r.value.rating === 3 ? 'mid' : 'bad'))
</script>

<template>
  <article class="review" :class="[`review--${tone}`, { 'review--hidden': r.is_visible === false }]">
    <header class="review__head">
      <ChatAvatar :name="received && r.is_anonymous ? '?' : other?.name" :size="42" />
      <div class="review__who">
        <div class="review__name">
          <span v-if="!received" class="review__to">{{ $t('carrier.reviews.to') }}</span>
          <b>{{ otherName }}</b>
          <span v-if="other?.type && !(received && r.is_anonymous)" class="tag">{{ $t(`carrier.chat.types.${other.type}`) }}</span>
        </div>
        <span class="review__when" :title="formatDate(r.created_at, true)">{{ formatRelative(r.created_at) }}</span>
      </div>
      <span class="spacer" />
      <div class="review__score">
        <span class="review__stars" :style="{ '--p': `${(r.rating / 5) * 100}%` }">★★★★★</span>
        <b>{{ r.rating }}.0</b>
      </div>
      <el-dropdown trigger="click" @command="() => emit('report', r)">
        <el-button :icon="MoreFilled" circle text :disabled="!!r.my_report" />
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item :icon="WarningFilled" command="report">{{ $t('carrier.reviews.report.action') }}</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </header>

    <div v-if="r.context?.title || categories.length || r.is_visible === false || r.my_report" class="review__meta">
      <span v-if="r.context?.title" class="chip chip--route"><el-icon><Guide /></el-icon>{{ r.context.title }}</span>
      <span v-for="[k, v] in categories" :key="k" class="chip">{{ $t(`carrier.reviews.categories.${k}`) }} <b>{{ v }}</b></span>
      <span v-if="r.is_visible === false" class="chip chip--warn"><el-icon><Hide /></el-icon>{{ $t('carrier.reviews.hidden') }}</span>
      <span v-if="r.my_report" class="chip" :class="`chip--report-${r.my_report.status}`">
        <el-icon><WarningFilled /></el-icon>{{ $t(`carrier.reviews.report.status.${r.my_report.status}`) }}
      </span>
    </div>

    <p v-if="r.comment" class="review__text">{{ r.comment }}</p>
    <p v-else class="review__text review__text--empty">{{ $t('carrier.reviews.no_comment') }}</p>

    <!-- the reviewed side's answer -->
    <div v-if="r.reply && !editing" class="answer">
      <div class="answer__head">
        <b>{{ received ? $t('carrier.reviews.your_reply') : $t('carrier.reviews.their_reply', { name: other?.name ?? '' }) }}</b>
        <span v-if="r.replied_at">{{ formatRelative(r.replied_at) }}</span>
        <span class="spacer" />
        <el-button v-if="received" :icon="EditPen" text size="small" @click="startReply">{{ $t('carrier.reviews.edit_reply') }}</el-button>
      </div>
      <p>{{ r.reply }}</p>
    </div>

    <div v-if="editing" class="editor">
      <el-input ref="box" v-model="draft" type="textarea" :autosize="{ minRows: 2, maxRows: 6 }" maxlength="1000" show-word-limit :placeholder="$t('carrier.reviews.reply_ph')" />
      <div class="editor__btns">
        <span class="editor__hint">{{ $t('carrier.reviews.reply_hint') }}</span>
        <el-button @click="editing = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="saving" :disabled="!draft.trim()" @click="saveReply">{{ $t('carrier.reviews.publish_reply') }}</el-button>
      </div>
    </div>

    <footer v-if="!editing && ((received && !r.reply) || canChat)" class="review__foot">
      <el-button v-if="received && !r.reply" type="primary" plain :icon="ChatLineSquare" @click="startReply">{{ $t('carrier.reviews.reply') }}</el-button>
      <span class="spacer" />
      <ChatButton v-if="canChat" :type="other!.type as ChatParticipantType" :id="other!.id" size="default" text />
    </footer>
  </article>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat card, soft badges, nested answer block. */
.review {
  --tone-bg: var(--tone-green-bg);
  --tone-fg: var(--tone-green-fg);
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.review--mid {
  --tone-bg: var(--tone-amber-bg);
  --tone-fg: var(--tone-amber-fg);
}
.review--bad {
  --tone-bg: var(--tone-red-bg);
  --tone-fg: var(--tone-red-fg);
}
.review--hidden {
  opacity: 0.7;
}
.review__head {
  display: flex;
  align-items: center;
  gap: 12px;
}
.review__who {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.review__name {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}
.review__name b {
  font-size: 15px;
  font-weight: 500;
  color: var(--text);
}
html.dark .review__name b {
  color: #fff;
}
.review__to {
  font-size: 12px;
  color: var(--text-muted);
}
.review__when {
  font-size: 12px;
  color: var(--text-muted);
}
.tag {
  padding: 1px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.spacer {
  flex: 1;
}
.review__score {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
}
.review__score b {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-bg);
  color: var(--tone-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.review__stars {
  font-size: 15px;
  letter-spacing: 1px;
  background: linear-gradient(90deg, var(--status-warn) var(--p), var(--status-muted-2) var(--p));
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.review__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.chip b {
  font-weight: 600;
}
.chip--route {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.chip--warn,
.chip--report-upheld {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.chip--report-pending {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.review__text {
  margin: 0;
  font-size: 14px;
  line-height: 1.55;
  white-space: pre-line;
}
.review__text--empty {
  color: var(--text-soft);
  font-style: italic;
}
.answer {
  padding: 10px 14px;
  border: 1px solid var(--nested-border);
  border-left: 3px solid var(--el-color-primary);
  border-radius: 8px;
  background: var(--nested-bg);
}
.answer__head {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--text-muted);
}
.answer__head b {
  font-weight: 500;
  color: var(--accent-text);
}
.answer p {
  margin: 4px 0 0;
  font-size: 13px;
  line-height: 1.5;
  white-space: pre-line;
}
.editor {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.editor__btns {
  display: flex;
  align-items: center;
  gap: 8px;
}
.editor__btns .el-button + .el-button {
  margin-left: 0;
}
.editor__hint {
  flex: 1;
  font-size: 12px;
  color: var(--text-soft);
}
.review__foot {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-top: 10px;
  border-top: 1px solid var(--border);
}
@media (max-width: 560px) {
  .review__head {
    flex-wrap: wrap;
  }
  .editor__btns {
    flex-wrap: wrap;
  }
  .editor__hint {
    flex-basis: 100%;
  }
}
</style>
