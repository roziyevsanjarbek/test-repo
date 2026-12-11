<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import StarRating from '@/components/carrier/StarRating.vue'
import { transportOffersApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { TransportOffer, TransportRequest } from '@/types/carrier'
import { formatDate, formatRelative } from '@/utils/date'
import { initials, weightLabel } from '@/utils/carrier'

/** One request to one of our offers (sent from the other app through the API), with the owner's answers. */
const props = defineProps<{ request: TransportRequest; showOffer?: boolean; compact?: boolean }>()
const emit = defineEmits<{ changed: [] }>()

const { t } = useI18n()
const busy = ref(false)

const place = (p: TransportOffer['from']) => p.city?.name ?? '—'
const cargo = () =>
  [
    weightLabel(props.request.cargo_weight != null ? Number(props.request.cargo_weight) : null),
    props.request.cargo_volume ? `${Number(props.request.cargo_volume)} m³` : null,
  ]
    .filter(Boolean)
    .join(' · ') || '—'

async function confirmThen(titleKey: string, textKey: string, okKey: string, action: () => Promise<unknown>, doneKey: string): Promise<void> {
  try {
    await ElMessageBox.confirm(t(textKey), t(titleKey), { confirmButtonText: t(okKey), cancelButtonText: t('common.cancel'), type: 'info' })
  } catch {
    return
  }
  await run(action, doneKey)
}
const accept = () =>
  confirmThen('carrier.tofr.req.accept_title', 'carrier.tofr.req.accept_text', 'carrier.tofr.req.accept', () => transportOffersApi.accept(props.request.id), 'carrier.tofr.req.done.accepted')
const complete = () =>
  confirmThen('carrier.tofr.req.complete_title', 'carrier.tofr.req.complete_text', 'carrier.tofr.req.complete', () => transportOffersApi.complete(props.request.id), 'carrier.tofr.req.done.completed')

async function reject(): Promise<void> {
  let reason: string | null = null
  try {
    const res = await ElMessageBox.prompt(t('carrier.tofr.req.reject_reason'), t('carrier.tofr.req.reject_title'), {
      confirmButtonText: t('carrier.tofr.req.reject'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      inputType: 'textarea',
      inputValidator: (v: string) => !v || v.length <= 500,
    })
    reason = (res as { value: string }).value?.trim() || null
  } catch {
    return
  }
  await run(() => transportOffersApi.reject(props.request.id, reason), 'carrier.tofr.req.done.rejected')
}

const reviewOpen = ref(false)
const rating = ref(0)
const comment = ref('')
async function submitReview(): Promise<void> {
  if (!rating.value) return
  await run(() => transportOffersApi.review(props.request.id, { rating: rating.value, comment: comment.value.trim() || null }), 'carrier.tofr.req.done.reviewed')
  reviewOpen.value = false
}

async function run(action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = true
  try {
    await action()
    ElMessage.success(t(doneKey))
    emit('changed')
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params))
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <article class="req" :class="[`req--${request.status}`, { 'req--compact': compact }]">
    <div class="who">
      <span class="avatar">{{ initials(request.requester?.name) }}</span>
      <span class="who__main">
        <b>{{ request.requester?.name ?? '—' }}</b>
        <span class="who__meta">
          <StarRating v-if="request.requester?.rating" :value="request.requester.rating" :count="request.requester.rating_count" :size="11" />
          <span v-else class="muted">{{ $t('carrier.tofr.client.no_reviews') }}</span>
        </span>
      </span>
    </div>

    <div class="main">
      <div class="line">
        <span class="tag" :class="`tag--${request.status}`">{{ $t(`carrier.tofr.req.status.${request.status}`) }}</span>
        <span class="when">{{ formatRelative(request.created_at) }}</span>
      </div>
      <p v-if="showOffer && request.transport_offer" class="offer">
        {{ $t('carrier.tofr.req.for_offer') }}: <b>{{ place(request.transport_offer.from) }} → {{ place(request.transport_offer.to) }}</b>
        · {{ formatDate(request.transport_offer.available_date) }}
      </p>
      <p class="cargo">{{ $t('carrier.tofr.req.cargo') }}: <b>{{ cargo() }}</b></p>
      <p class="msg">{{ request.message ? `“${request.message}”` : $t('carrier.tofr.req.no_message') }}</p>
      <p v-if="request.rejection_reason" class="reason">{{ request.rejection_reason }}</p>
    </div>

    <div class="actions">
      <template v-if="request.status === 'pending'">
        <el-button type="primary" :loading="busy" @click="accept">{{ $t('carrier.tofr.req.accept') }}</el-button>
        <el-button class="danger-soft" :disabled="busy" @click="reject">{{ $t('carrier.tofr.req.reject') }}</el-button>
      </template>
      <el-button v-else-if="request.status === 'accepted'" type="primary" plain :loading="busy" @click="complete">{{ $t('carrier.tofr.req.complete') }}</el-button>
      <el-button v-else-if="request.status === 'completed'" plain @click="(rating = 0), (comment = ''), (reviewOpen = true)">{{ $t('carrier.tofr.req.review') }}</el-button>
    </div>

    <el-dialog v-model="reviewOpen" :title="$t('carrier.tofr.req.review')" width="440px" append-to-body align-center>
      <el-form label-position="top">
        <el-form-item :label="$t('carrier.employees.review_dialog.rating')" required>
          <el-rate v-model="rating" size="large" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.review_dialog.comment')">
          <el-input v-model="comment" type="textarea" :rows="3" maxlength="1000" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="reviewOpen = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :disabled="!rating" :loading="busy" @click="submitReview">{{ $t('carrier.employees.review_dialog.submit') }}</el-button>
      </template>
    </el-dialog>
  </article>
</template>

<style scoped>
.req {
  display: grid;
  grid-template-columns: 230px minmax(0, 1fr) auto;
  gap: 16px;
  padding: 14px 18px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-left: 4px solid var(--c, var(--border));
}
.req--pending {
  --c: var(--tone-amber-ico-fg);
}
.req--accepted {
  --c: var(--tone-blue-ico-fg);
}
.req--completed {
  --c: var(--tone-green-ico-fg);
}
.req--rejected,
.req--withdrawn {
  --c: var(--status-muted);
  opacity: 0.8;
}
.who {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px;
  margin: -8px;
  flex-wrap: wrap;
  align-content: flex-start;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 14px var(--font-sans);
}
.who__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.who__main b {
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.muted {
  font-size: 12px;
  color: var(--text-soft);
}
.line {
  display: flex;
  align-items: center;
  gap: 8px;
}
.when {
  margin-left: auto;
  font-size: 12px;
  color: var(--text-soft);
}
.tag {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.tag--pending {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.tag--accepted {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.tag--completed {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.tag--rejected {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.offer,
.cargo {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.offer b,
.cargo b {
  font-weight: 500;
  color: var(--text);
}
.msg {
  margin: 6px 0 0;
  font-size: 13px;
  font-style: italic;
  color: var(--text-muted);
}
.reason {
  margin: 8px 0 0;
  padding: 6px 10px;
  border-radius: 8px;
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  font-size: 13px;
}
.actions {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 8px;
}
.actions .el-button {
  margin: 0;
}
.danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
/* Narrow places (a drawer, a phone): one column, buttons in a row. */
.req--compact {
  grid-template-columns: 1fr;
}
.req--compact .actions {
  flex-direction: row;
  justify-content: flex-start;
}
@media (max-width: 860px) {
  .req {
    grid-template-columns: 1fr;
  }
  .actions {
    flex-direction: row;
    justify-content: flex-start;
  }
}
</style>
