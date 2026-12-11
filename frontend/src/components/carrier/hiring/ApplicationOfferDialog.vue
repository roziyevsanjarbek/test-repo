<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { WarningFilled } from '@element-plus/icons-vue'
import { applicationsApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { ApplicationWarning, PayPeriod, VacancyApplication } from '@/types/carrier'

/**
 * Sends the job offer (or replaces one the driver has not answered). The
 * driver accepts it in the app and becomes the carrier's employee.
 */
const props = defineProps<{ application: VacancyApplication | null; currencies: string[] }>()
const emit = defineEmits<{ close: []; saved: [application: VacancyApplication] }>()

const { t } = useI18n()
const PAY_PERIODS: PayPeriod[] = ['monthly', 'weekly', 'daily', 'hourly']

const open = computed(() => props.application !== null)
const form = reactive({
  salary: null as number | null,
  currency: 'UZS',
  pay_period: 'monthly' as PayPeriod,
  start_date: null as string | null,
  expires_at: null as string | null,
  note: '',
})
const errors = reactive<Record<string, string>>({})
const warnings = ref<ApplicationWarning[]>([])
const replacing = ref(false)
const saving = ref(false)

const isoDay = (offsetDays: number) => {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return d.toISOString().slice(0, 10)
}

watch(
  () => props.application,
  async (app) => {
    if (!app) return
    for (const k of Object.keys(errors)) delete errors[k]
    // The full application carries the warnings; the vacancy suggests the salary.
    const [full, vacancy] = await Promise.all([
      applicationsApi.show(app.id).catch(() => app),
      vacanciesApi.show(app.vacancy_id).catch(() => null),
    ])
    if (props.application?.id !== app.id) return
    const offer = full.offer
    replacing.value = full.status === 'offer' && !!offer
    warnings.value = full.warnings ?? []
    form.salary = offer?.salary ?? vacancy?.salary_from ?? null
    form.currency = offer?.currency ?? vacancy?.salary_currency ?? 'UZS'
    form.pay_period = offer?.pay_period ?? 'monthly'
    form.start_date = offer?.start_date ?? isoDay(7)
    form.expires_at = offer?.expires_at ? offer.expires_at.slice(0, 10) : isoDay(5)
    form.note = offer?.note ?? ''
  },
)

const disabledPast = (d: Date) => d.getTime() < Date.now() - 86400000

async function submit(): Promise<void> {
  if (!props.application) return
  for (const k of Object.keys(errors)) delete errors[k]
  if (form.salary == null) {
    errors.salary = t('carrier.hiring.offer.salary_required')
    return
  }
  saving.value = true
  try {
    const saved = await applicationsApi.offer(props.application.id, {
      salary: form.salary,
      currency: form.currency,
      pay_period: form.pay_period,
      start_date: form.start_date,
      // valid through the whole chosen day
      expires_at: form.expires_at ? `${form.expires_at} 23:59:59` : null,
      note: form.note.trim() || null,
    })
    ElMessage.success(t(replacing.value ? 'carrier.hiring.offer.updated' : 'carrier.hiring.offer.sent'))
    emit('saved', saved)
  } catch (e) {
    const parsed = parseApiError(e)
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
    append-to-body
    :model-value="open"
    :title="replacing ? $t('carrier.hiring.offer.update_title') : $t('carrier.hiring.offer.title')"
    width="560px"
    align-center
    class="hiring-dialog"
    @close="emit('close')"
  >
    <p class="lead">{{ $t('carrier.hiring.offer.lead') }}</p>

    <div v-for="w in warnings" :key="w.code" class="warning">
      <el-icon><WarningFilled /></el-icon>
      <span>{{ $t('carrier.hiring.warnings.employed_elsewhere', { company: w.carrier_name || '—' }) }}</span>
    </div>

    <el-form label-position="top" @submit.prevent="submit">
      <div class="grid">
        <el-form-item :label="$t('carrier.application.hire.salary')" :error="errors.salary" required>
          <el-input-number v-model="form.salary" :min="0" :step="500000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.application.hire.currency')" :error="errors.currency">
          <el-select v-model="form.currency" filterable class="full">
            <el-option v-for="c in currencies" :key="c" :value="c" :label="c" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.application.hire.pay_period')" :error="errors.pay_period">
          <el-select v-model="form.pay_period" class="full">
            <el-option v-for="p in PAY_PERIODS" :key="p" :value="p" :label="$t(`carrier.application.pay_period.${p}`)" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.application.hire.started_at')" :error="errors.start_date">
          <el-date-picker v-model="form.start_date" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :disabled-date="disabledPast" class="full" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.hiring.offer.expires_at')" :error="errors.expires_at">
        <el-date-picker
          v-model="form.expires_at"
          type="date"
          value-format="YYYY-MM-DD"
          format="DD.MM.YYYY"
          :disabled-date="disabledPast"
          :placeholder="$t('carrier.hiring.offer.no_expiry')"
          class="full"
        />
      </el-form-item>
      <el-form-item :label="$t('carrier.hiring.offer.note')" :error="errors.note">
        <el-input v-model="form.note" type="textarea" :rows="3" maxlength="2000" :placeholder="$t('carrier.hiring.offer.note_ph')" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ replacing ? $t('carrier.hiring.offer.save') : $t('carrier.hiring.offer.submit') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: -6px 0 14px;
  color: var(--text-muted);
}
.warning {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 14px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 13px;
}
.warning .el-icon {
  margin-top: 2px;
  color: inherit;
}
.grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
@media (max-width: 600px) {
  .grid {
    grid-template-columns: 1fr;
  }
}
</style>
