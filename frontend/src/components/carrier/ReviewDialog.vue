<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { employeesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'

/** A carrier's review of one employment (one per employment). */
const props = defineProps<{ employeeId: number | null; name?: string | null }>()
const emit = defineEmits<{ close: []; done: [] }>()

const { t } = useI18n()
const rating = ref(0)
const comment = ref('')
const error = ref('')
const saving = ref(false)

watch(
  () => props.employeeId,
  () => {
    rating.value = 0
    comment.value = ''
    error.value = ''
  },
)

async function submit(): Promise<void> {
  if (!props.employeeId) return
  if (!rating.value) {
    error.value = t('auth.rules.required')
    return
  }
  saving.value = true
  try {
    await employeesApi.review(props.employeeId, { rating: rating.value, comment: comment.value.trim() || null })
    ElMessage.success(t('carrier.employees.done.reviewed'))
    emit('done')
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="employeeId !== null"
    :title="name ? `${$t('carrier.employees.review_dialog.title')}: ${name}` : $t('carrier.employees.review_dialog.title')"
    width="480px"
    align-center
    append-to-body
    @close="emit('close')"
  >
    <p class="lead">{{ $t('carrier.employees.review_dialog.text') }}</p>
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.employees.review_dialog.rating')" :error="error" required>
        <el-rate v-model="rating" size="large" @change="error = ''" />
      </el-form-item>
      <el-form-item :label="$t('carrier.employees.review_dialog.comment')">
        <el-input v-model="comment" type="textarea" :rows="4" maxlength="1000" show-word-limit :placeholder="$t('carrier.employees.review_dialog.comment_ph')" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.employees.review_dialog.submit') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: 0 0 14px;
  color: var(--text-muted);
}
.el-rate {
  --el-rate-fill-color: var(--status-warn);
  --el-rate-void-color: var(--border-strong);
}
</style>
