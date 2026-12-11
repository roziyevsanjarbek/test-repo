<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Refresh } from '@element-plus/icons-vue'
import { carrierAdminModerationApi, type Page, type ReviewReport, type ReviewReportStatus } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { formatDate } from '@/utils/date'

/**
 * Complaints about reviews a carrier wrote or received. Upholding one hides
 * the review (and takes it out of the rating); dismissing leaves it as it is.
 */
const { t } = useI18n()
const STATUSES: ReviewReportStatus[] = ['pending', 'upheld', 'dismissed']

const status = ref<ReviewReportStatus | ''>('pending')
const pageNo = ref(1)
const result = ref<Page<ReviewReport> | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await carrierAdminModerationApi.reports({ status: status.value || undefined, page: pageNo.value, per_page: 20 })
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)
watch(status, () => {
  pageNo.value = 1
  load()
})
watch(pageNo, load)

/* ---------- decision ---------- */
const deciding = ref<{ report: ReviewReport; status: 'upheld' | 'dismissed' } | null>(null)
const note = ref('')
const saving = ref(false)

function decide(report: ReviewReport, decision: 'upheld' | 'dismissed'): void {
  deciding.value = { report, status: decision }
  note.value = ''
}

async function save(): Promise<void> {
  if (!deciding.value) return
  saving.value = true
  try {
    await carrierAdminModerationApi.resolveReport(deciding.value.report.id, deciding.value.status, note.value.trim() || null)
    ElMessage.success(t(`carrier_admin.moderation.reports.done.${deciding.value.status}`))
    deciding.value = null
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

const asReport = (row: unknown) => row as ReviewReport
const person = (p?: { type: string; id: number; name: string | null }) =>
  p ? `${p.name ?? '—'} (${t(`carrier.chat.types.${p.type}`)} #${p.id})` : t('carrier_admin.moderation.reports.anonymous')
const reason = (r: ReviewReport) => (r.reason ? t(`carrier.reviews.report.reasons.${r.reason}`) : '—')
</script>

<template>
  <div class="pane">
    <div class="pane__tools">
      <el-select v-model="status" class="pane__filter">
        <el-option value="" :label="$t('carrier_admin.common.all')" />
        <el-option v-for="s in STATUSES" :key="s" :value="s" :label="$t(`carrier_admin.moderation.reports.statuses.${s}`)" />
      </el-select>
      <span class="pane__spacer" />
      <el-tooltip :content="$t('carrier_admin.common.refresh')">
        <el-button :icon="Refresh" circle :loading="loading" @click="load" />
      </el-tooltip>
    </div>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="result?.data ?? []" row-key="id">
        <el-table-column :label="$t('carrier_admin.moderation.reports.review')" min-width="300">
          <template #default="{ row }">
            <div class="review">
              <span class="stars">{{ '★'.repeat(asReport(row).review?.rating ?? 0) }}<i>{{ '★'.repeat(5 - (asReport(row).review?.rating ?? 0)) }}</i></span>
              <p class="review__text">{{ asReport(row).review?.comment || $t('carrier_admin.moderation.reports.no_comment') }}</p>
              <span class="muted">
                {{ person(asReport(row).review?.reviewer) }} → {{ person(asReport(row).review?.reviewee) }}
                <template v-if="asReport(row).review?.is_anonymous"> · {{ $t('carrier_admin.moderation.reports.anonymous_review') }}</template>
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.moderation.reports.complaint')" min-width="220">
          <template #default="{ row }">
            <div class="who">
              <b>{{ reason(asReport(row)) }}</b>
              <span v-if="asReport(row).details">{{ asReport(row).details }}</span>
              <span>{{ $t(`carrier.chat.types.${asReport(row).reporter.type}`) }} #{{ asReport(row).reporter.id }} · {{ formatDate(asReport(row).created_at, true) }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.common.status')" min-width="210">
          <template #default="{ row }">
            <div v-if="asReport(row).status === 'pending'" class="actions">
              <el-button size="small" type="danger" plain @click="decide(asReport(row), 'upheld')">{{ $t('carrier_admin.moderation.reports.uphold') }}</el-button>
              <el-button size="small" @click="decide(asReport(row), 'dismissed')">{{ $t('carrier_admin.moderation.reports.dismiss') }}</el-button>
            </div>
            <div v-else class="who">
              <b :class="`decision--${asReport(row).status}`">{{ $t(`carrier_admin.moderation.reports.statuses.${asReport(row).status}`) }}</b>
              <span v-if="asReport(row).resolution_note">{{ asReport(row).resolution_note }}</span>
              <span>{{ formatDate(asReport(row).resolved_at, true) }}</span>
            </div>
          </template>
        </el-table-column>
        <template #empty>
          <span class="muted">{{ $t('carrier_admin.moderation.reports.empty') }}</span>
        </template>
      </el-table>
      <footer v-if="result && result.last_page > 1" class="pager">
        <el-pagination v-model:current-page="pageNo" :page-size="result.per_page" :total="result.total" layout="prev, pager, next" background />
      </footer>
    </section>

    <el-dialog
      :model-value="!!deciding"
      :title="deciding ? $t(`carrier_admin.moderation.reports.${deciding.status === 'upheld' ? 'uphold' : 'dismiss'}_title`) : ''"
      width="480px"
      align-center
      append-to-body
      @close="deciding = null"
    >
      <p class="muted">{{ deciding ? $t(`carrier_admin.moderation.reports.${deciding.status === 'upheld' ? 'uphold' : 'dismiss'}_text`) : '' }}</p>
      <el-input v-model="note" type="textarea" :rows="3" maxlength="2000" show-word-limit :placeholder="$t('carrier_admin.moderation.reports.note')" />
      <template #footer>
        <el-button @click="deciding = null">{{ $t('common.cancel') }}</el-button>
        <el-button :type="deciding?.status === 'upheld' ? 'danger' : 'primary'" :loading="saving" @click="save">
          {{ $t('carrier_admin.common.confirm') }}
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped src="../panel.css"></style>
<style scoped src="./moderation.css"></style>
<style scoped>
.review {
  display: grid;
  gap: 4px;
  padding: 4px 0;
}
.stars {
  color: #f59e0b;
  letter-spacing: 1px;
}
.stars i {
  font-style: normal;
  color: var(--border);
}
.review__text {
  margin: 0;
  white-space: pre-line;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.actions .el-button + .el-button {
  margin-left: 0;
}
.decision--upheld {
  color: var(--el-color-danger);
}
.decision--dismissed {
  color: var(--text-muted);
}
</style>
