<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { employeesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { Employee, TerminationType } from '@/types/carrier'
import { today } from '@/utils/carrier'

const props = defineProps<{
  employee: Employee | null
  /** Plate of the vehicle the driver gives back, shown as a note. */
  plate?: string | null
}>()
const emit = defineEmits<{ close: []; done: [employee: Employee] }>()

const { t } = useI18n()

type Outcome = 'ended' | 'terminated'
// Which reason types fit each outcome.
const TYPES: Record<Outcome, TerminationType[]> = {
  ended: ['resigned', 'contract_expired', 'mutual_agreement', 'other'],
  terminated: ['fired', 'other'],
}

const form = reactive({
  outcome: 'ended' as Outcome,
  termination_type: 'resigned' as TerminationType,
  termination_reason: '',
  ended_at: today(),
  withReview: true,
  rating: 0,
  comment: '',
})
const errors = reactive<Record<string, string>>({})
const saving = ref(false)

watch(
  () => props.employee,
  (e) => {
    if (!e) return
    Object.assign(form, { outcome: 'ended', termination_type: 'resigned', termination_reason: '', ended_at: today(), withReview: true, rating: 0, comment: '' })
    for (const k of Object.keys(errors)) delete errors[k]
  },
)
watch(
  () => form.outcome,
  (o) => {
    if (!TYPES[o].includes(form.termination_type)) form.termination_type = TYPES[o][0]!
  },
)

const minDate = computed(() => props.employee?.started_at ?? null)
const disabledDate = (d: Date) =>
  d.getTime() > Date.now() || (!!minDate.value && d.getTime() < new Date(minDate.value).getTime() - 86400000)

async function submit(): Promise<void> {
  const e = props.employee
  if (!e) return
  for (const k of Object.keys(errors)) delete errors[k]
  if (!form.termination_reason.trim()) errors.termination_reason = t('auth.rules.required')
  if (form.withReview && !form.rating) errors.rating = t('auth.rules.required')
  if (Object.keys(errors).length) return

  saving.value = true
  try {
    const updated = await employeesApi.update(e.id, {
      status: form.outcome,
      termination_type: form.termination_type,
      termination_reason: form.termination_reason.trim(),
      ended_at: form.ended_at,
    })
    if (form.withReview) {
      // The employment is already closed; a failed review is reported but not fatal.
      await employeesApi
        .review(e.id, { rating: form.rating, comment: form.comment.trim() || null })
        .catch((err) => {
          const parsed = parseApiError(err)
          ElMessage.warning(tr(parsed.message, parsed.params))
        })
    }
    ElMessage.success(t('carrier.employees.done.ended'))
    emit('done', updated)
  } catch (err) {
    const parsed = parseApiError(err)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[f] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="employee !== null"
    :title="$t('carrier.employees.end_dialog.title')"
    width="600px"
    align-center
    class="end-dialog"
    @close="emit('close')"
  >
    <p class="lead">{{ $t('carrier.employees.end_dialog.text') }}</p>

    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.employees.end_dialog.outcome')">
        <div class="outcomes">
          <button
            v-for="o in (['ended', 'terminated'] as const)"
            :key="o"
            type="button"
            class="outcome"
            :class="[`outcome--${o}`, { 'outcome--on': form.outcome === o }]"
            @click="form.outcome = o"
          >
            <b>{{ $t(`carrier.employees.end_dialog.${o}`) }}</b>
            <span>{{ $t(`carrier.employees.end_dialog.${o}_hint`) }}</span>
          </button>
        </div>
      </el-form-item>

      <div class="grid2">
        <el-form-item :label="$t('carrier.employees.end_dialog.type')" :error="errors.termination_type">
          <el-select v-model="form.termination_type" class="full">
            <el-option v-for="ty in TYPES[form.outcome]" :key="ty" :value="ty" :label="$t(`carrier.termination.${ty}`)" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.ended_at')" :error="errors.ended_at">
          <el-date-picker
            v-model="form.ended_at"
            type="date"
            value-format="YYYY-MM-DD"
            format="DD.MM.YYYY"
            :clearable="false"
            :disabled-date="disabledDate"
            class="full"
          />
        </el-form-item>
      </div>

      <el-form-item :label="$t('carrier.employees.end_dialog.reason')" :error="errors.termination_reason" required>
        <el-input
          v-model="form.termination_reason"
          type="textarea"
          :rows="3"
          maxlength="1000"
          show-word-limit
          :placeholder="$t('carrier.employees.end_dialog.reason_ph')"
        />
      </el-form-item>

      <el-alert v-if="plate" type="warning" :title="$t('carrier.employees.end_dialog.vehicle_note', { plate })" show-icon :closable="false" class="note" />

      <div class="review" :class="{ 'review--off': !form.withReview }">
        <el-checkbox v-model="form.withReview">{{ $t('carrier.employees.end_dialog.with_review') }}</el-checkbox>
        <template v-if="form.withReview">
          <el-form-item :label="$t('carrier.employees.review_dialog.rating')" :error="errors.rating" required class="review__rating">
            <el-rate v-model="form.rating" size="large" />
          </el-form-item>
          <el-form-item :label="$t('carrier.employees.review_dialog.comment')" :error="errors.comment">
            <el-input v-model="form.comment" type="textarea" :rows="2" maxlength="1000" :placeholder="$t('carrier.employees.review_dialog.comment_ph')" />
          </el-form-item>
        </template>
      </div>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button :type="form.outcome === 'terminated' ? 'danger' : 'primary'" :loading="saving" @click="submit">
        {{ $t('carrier.employees.end_dialog.submit') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: 0 0 16px;
  color: var(--text-muted);
}
.outcomes {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  width: 100%;
}
.outcome {
  --c: var(--tone-blue-ico-fg);
  --c-bg: var(--tone-blue-ico-bg);
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  text-align: left;
  font: inherit;
  color: var(--text);
  cursor: pointer;
  line-height: 1.35;
}
.outcome:hover {
  background: var(--nested-hover);
}
.outcome--terminated {
  --c: var(--tone-red-ico-fg);
  --c-bg: var(--tone-red-ico-bg);
}
.outcome b {
  font-weight: 500;
}
.outcome span {
  font-size: 12px;
  color: var(--text-muted);
}
.outcome--on,
.outcome--on:hover {
  border-color: var(--c);
  background: var(--c-bg);
}
.outcome--on b {
  color: var(--c);
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
.note {
  margin-bottom: 16px;
}
.review {
  padding: 12px 14px 2px;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
}
.review .el-rate {
  --el-rate-fill-color: var(--status-warn);
  --el-rate-void-color: var(--border-strong);
}
.review--off {
  padding-bottom: 12px;
}
.review__rating {
  margin: 8px 0 6px;
}
@media (max-width: 600px) {
  .outcomes,
  .grid2 {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
@media (max-width: 640px) {
  .end-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
