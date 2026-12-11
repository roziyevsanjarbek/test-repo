<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { reviewsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { REVIEW_REPORT_REASONS, type ReviewItem, type ReviewReportReason } from '@/types/carrier'

/** "This review is unfair" — goes to an admin; the review stays up until they decide. */
const props = defineProps<{ review: ReviewItem | null }>()
const emit = defineEmits<{ close: []; done: [] }>()

const { t } = useI18n()
const reason = ref<ReviewReportReason>('false_information')
const details = ref('')
const error = ref('')
const saving = ref(false)

watch(
  () => props.review,
  (r) => {
    if (!r) return
    reason.value = 'false_information'
    details.value = ''
    error.value = ''
  },
)

async function submit(): Promise<void> {
  if (!props.review) return
  error.value = ''
  if (reason.value === 'other' && !details.value.trim()) {
    error.value = t('carrier.reviews.report.details_required')
    return
  }
  saving.value = true
  try {
    await reviewsApi.report(props.review.id, reason.value, details.value.trim() || null)
    ElMessage.success(t('carrier.reviews.report.sent'))
    emit('done')
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog :model-value="review !== null" :title="$t('carrier.reviews.report.title')" width="500px" align-center append-to-body class="review-report" @close="emit('close')">
    <p class="intro">{{ $t('carrier.reviews.report.intro') }}</p>
    <el-radio-group v-model="reason" class="reasons">
      <el-radio v-for="r in REVIEW_REPORT_REASONS" :key="r" :value="r" border>{{ $t(`carrier.reviews.report.reasons.${r}`) }}</el-radio>
    </el-radio-group>
    <el-input
      v-model="details"
      type="textarea"
      :rows="3"
      maxlength="2000"
      show-word-limit
      :placeholder="reason === 'other' ? $t('carrier.reviews.report.details_ph_required') : $t('carrier.reviews.report.details_ph')"
    />
    <p v-if="error" class="err">{{ error }}</p>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="danger" :loading="saving" @click="submit">{{ $t('carrier.reviews.report.submit') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.intro {
  margin: 0 0 12px;
  color: var(--text-muted);
  font-size: 13px;
}
.reasons {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 8px;
  margin-bottom: 12px;
}
.reasons .el-radio {
  margin: 0;
}
.err {
  margin: 6px 0 0;
  color: var(--el-color-danger);
  font-size: 12px;
}
</style>

<style>
@media (max-width: 540px) {
  .review-report {
    width: calc(100% - 24px) !important;
  }
}
</style>
