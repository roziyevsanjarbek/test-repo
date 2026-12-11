<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import { employeesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { EMPLOYMENT_TYPES, PAY_PERIODS, type Employee, type PayPeriod } from '@/types/carrier'
import { today } from '@/utils/carrier'

const props = defineProps<{
  /** null = closed, 'new' = add a driver by phone, an employee = edit the terms. */
  target: Employee | 'new' | null
  currencies: string[]
}>()
const emit = defineEmits<{ close: []; saved: [employee: Employee] }>()

const { t, te } = useI18n()

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))

const formRef = ref<FormInstance>()
const form = reactive({
  phone_number: '',
  fio: '',
  employee_number: '',
  position: '',
  employment_type: 'full_time',
  salary: null as number | null,
  salary_currency: 'UZS',
  pay_period: 'monthly' as PayPeriod,
  started_at: today() as string | null,
  notes: '',
})
const serverErrors = reactive<Record<string, string>>({})
const saving = ref(false)

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(serverErrors)) delete serverErrors[k]
    const e = target === 'new' ? null : target
    form.phone_number = '+998'
    form.fio = ''
    form.employee_number = e?.employee_number ?? ''
    form.position = e?.position ?? ''
    form.employment_type = e?.employment_type ?? 'full_time'
    form.salary = e?.salary != null ? Number(e.salary) : null
    form.salary_currency = e?.salary_currency ?? 'UZS'
    form.pay_period = e?.pay_period ?? 'monthly'
    form.started_at = e ? e.started_at : today()
    form.notes = e?.notes ?? ''
    formRef.value?.clearValidate()
  },
)

const rules = computed<FormRules>(() => {
  const required = { required: true, message: t('auth.rules.required'), trigger: 'blur' }
  return {
    position: [required],
    employment_type: [{ ...required, trigger: 'change' }],
    ...(editing.value
      ? {}
      : {
          fio: [required],
          phone_number: [
            required,
            {
              validator: (_r, v: string, cb) => (v.replace(/\D/g, '').length >= 9 ? cb() : cb(new Error(t('auth.rules.required')))),
              trigger: 'blur',
            },
          ],
        }),
  }
})

const typeLabel = (type: string) => (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type)

async function submit(): Promise<void> {
  if (!(await formRef.value?.validate().catch(() => false))) return
  saving.value = true
  for (const k of Object.keys(serverErrors)) delete serverErrors[k]
  const terms = {
    employee_number: form.employee_number.trim() || null,
    position: form.position.trim(),
    employment_type: form.employment_type,
    salary: form.salary,
    salary_currency: form.salary != null ? form.salary_currency : null,
    pay_period: form.pay_period,
    started_at: form.started_at,
    notes: form.notes.trim() || null,
  }
  try {
    const saved = editing.value
      ? await employeesApi.update(editing.value.id, terms)
      : await employeesApi.addDriver({ ...terms, phone_number: form.phone_number.replace(/[^\d+]/g, ''), fio: form.fio.trim() })
    ElMessage.success(t(editing.value ? 'carrier.employees.done.updated' : 'carrier.employees.done.added'))
    emit('saved', saved)
  } catch (error) {
    const parsed = parseApiError(error)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) serverErrors[f] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="open"
    :title="editing ? $t('carrier.employees.edit_dialog.title') : $t('carrier.employees.add_dialog.title')"
    width="620px"
    align-center
    class="employee-dialog"
    @close="emit('close')"
  >
    <el-alert v-if="!editing" type="info" :title="$t('carrier.employees.add_dialog.text')" show-icon :closable="false" class="note" />

    <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="submit">
      <div v-if="!editing" class="grid2">
        <el-form-item :label="$t('carrier.employees.fields.phone')" prop="phone_number" :error="serverErrors.phone_number">
          <el-input v-model="form.phone_number" :placeholder="$t('carrier.employees.fields.phone_ph')" inputmode="tel" maxlength="20" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.fio')" prop="fio" :error="serverErrors.fio">
          <el-input v-model="form.fio" :placeholder="$t('carrier.employees.fields.fio_ph')" maxlength="255" />
        </el-form-item>
      </div>

      <div class="grid2">
        <el-form-item :label="$t('carrier.employees.fields.position')" prop="position" :error="serverErrors.position">
          <el-input v-model="form.position" :placeholder="$t('carrier.employees.fields.position_ph')" maxlength="255" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.employment_type')" prop="employment_type" :error="serverErrors.employment_type">
          <el-select v-model="form.employment_type" filterable allow-create class="full">
            <el-option v-for="ty in EMPLOYMENT_TYPES" :key="ty" :value="ty" :label="typeLabel(ty)" />
          </el-select>
        </el-form-item>
      </div>

      <div class="grid3">
        <el-form-item :label="$t('carrier.employees.fields.salary')" :error="serverErrors.salary">
          <el-input-number v-model="form.salary" :min="0" :step="500000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.currency')">
          <el-select v-model="form.salary_currency" filterable class="full">
            <el-option v-for="c in currencies" :key="c" :value="c" :label="c" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.pay_period')">
          <el-select v-model="form.pay_period" class="full">
            <el-option v-for="p in PAY_PERIODS" :key="p" :value="p" :label="$t(`carrier.application.pay_period.${p}`)" />
          </el-select>
        </el-form-item>
      </div>

      <div class="grid2">
        <el-form-item :label="$t('carrier.employees.fields.started_at')" :error="serverErrors.started_at">
          <el-date-picker v-model="form.started_at" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.fields.employee_number')" :error="serverErrors.employee_number">
          <el-input v-model="form.employee_number" :placeholder="$t('carrier.employees.fields.employee_number_ph')" maxlength="100" />
        </el-form-item>
      </div>

      <el-form-item :label="$t('carrier.employees.fields.notes')">
        <el-input v-model="form.notes" type="textarea" :rows="2" />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ editing ? $t('carrier.employees.edit_dialog.submit') : $t('carrier.employees.add_dialog.submit') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.note {
  margin-bottom: 16px;
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.grid3 {
  display: grid;
  grid-template-columns: 1.4fr 1fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
@media (max-width: 640px) {
  .grid2,
  .grid3 {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
@media (max-width: 680px) {
  .employee-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
