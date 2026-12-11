<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import { Delete, Plus } from '@element-plus/icons-vue'
import { lookupApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import {
  APPLICATION_DOCUMENT_TYPES,
  HIRING_COUNTRY_ID,
  LICENSE_CATEGORIES,
  type ApplicationDocumentType,
  type LicenseCategory,
  type StateOption,
  type Vacancy,
  type VacancyPayload,
  type VacancyStatus,
} from '@/types/carrier'

const props = defineProps<{
  /** null = closed, 'new' = create, a vacancy = edit. */
  target: Vacancy | 'new' | null
  currencies: string[]
}>()
const emit = defineEmits<{ close: []; saved: [vacancy: Vacancy] }>()

const { t, te } = useI18n()

const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'shift', 'temporary']

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))

const formRef = ref<FormInstance>()
const form = reactive({
  title: '',
  description: '',
  employment_type: 'full_time' as string | null,
  salary_from: null as number | null,
  salary_to: null as number | null,
  salary_currency: 'UZS',
  requirements: [''] as string[],
  responsibilities: [''] as string[],
  expires_at: null as string | null,
  license_categories: [] as LicenseCategory[],
  min_experience_years: 0,
  state_ids: [] as number[],
  required_documents: ['passport', 'driving_license'] as ApplicationDocumentType[],
  has_trial: false,
})

/* Provinces for the hiring areas — loaded once, the first time the dialog opens. */
const states = ref<StateOption[]>([])
let statesLoaded = false
function loadStates(): void {
  if (statesLoaded) return
  statesLoaded = true
  lookupApi
    .states(HIRING_COUNTRY_ID)
    .then((list) => (states.value = list))
    .catch(() => (statesLoaded = false))
}
const saving = ref<VacancyStatus | 'save' | null>(null)
const serverErrors = reactive<Record<string, string>>({})

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(serverErrors)) delete serverErrors[k]
    const v = target === 'new' ? null : target
    form.title = v?.title ?? ''
    form.description = v?.description ?? ''
    form.employment_type = v ? v.employment_type : 'full_time'
    form.salary_from = v?.salary_from ?? null
    form.salary_to = v?.salary_to ?? null
    form.salary_currency = v?.salary_currency ?? 'UZS'
    form.requirements = v?.requirements?.length ? [...v.requirements] : ['']
    form.responsibilities = v?.responsibilities?.length ? [...v.responsibilities] : ['']
    form.expires_at = v?.expires_at ? v.expires_at.slice(0, 10) : null
    form.license_categories = v ? [...(v.license_categories ?? [])] : []
    form.min_experience_years = v?.min_experience_years ?? 0
    form.state_ids = v?.states?.map((s) => s.id) ?? []
    form.required_documents = v ? [...(v.required_documents ?? [])] : ['passport', 'driving_license']
    form.has_trial = v?.has_trial ?? false
    loadStates()
    formRef.value?.clearValidate()
  },
)

const rules = computed<FormRules>(() => ({
  title: [{ required: true, message: t('carrier.vacancy.dialog.rules.title'), trigger: 'blur' }],
  description: [{ required: true, message: t('carrier.vacancy.dialog.rules.description'), trigger: 'blur' }],
  salary_to: [
    {
      validator: (_r, value, cb) =>
        value != null && form.salary_from != null && value < form.salary_from ? cb(new Error(t('carrier.vacancy.dialog.rules.salary'))) : cb(),
      trigger: 'change',
    },
  ],
}))

const typeLabel = (type: string) => (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type)
const disabledPast = (d: Date) => d.getTime() < Date.now() - 86400000

function payload(): VacancyPayload {
  const lines = (list: string[]) => list.map((l) => l.trim()).filter(Boolean)
  return {
    title: form.title.trim(),
    description: form.description.trim(),
    employment_type: form.employment_type || null,
    salary_from: form.salary_from,
    salary_to: form.salary_to,
    salary_currency: form.salary_from != null || form.salary_to != null ? form.salary_currency : null,
    requirements: lines(form.requirements),
    responsibilities: lines(form.responsibilities),
    expires_at: form.expires_at,
    license_categories: form.license_categories,
    min_experience_years: form.min_experience_years ?? 0,
    state_ids: form.state_ids,
    required_documents: form.required_documents,
    has_trial: form.has_trial,
  }
}

/** New vacancy: `status` decides draft vs published. Edit: keeps the current status. */
async function save(status?: VacancyStatus): Promise<void> {
  if (!(await formRef.value?.validate().catch(() => false))) return
  saving.value = status ?? 'save'
  for (const k of Object.keys(serverErrors)) delete serverErrors[k]
  try {
    const saved = editing.value
      ? await vacanciesApi.update(editing.value.id, payload())
      : await vacanciesApi.create({ ...payload(), status })
    ElMessage.success(
      editing.value ? t('carrier.vacancy.done.updated') : status === 'draft' ? t('carrier.vacancy.done.drafted') : t('carrier.vacancy.done.created'),
    )
    emit('saved', saved)
  } catch (error) {
    const parsed = parseApiError(error)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) serverErrors[f.split('.')[0]!] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = null
  }
}

function addLine(list: string[]): void {
  list.push('')
}
function removeLine(list: string[], i: number): void {
  list.splice(i, 1)
  if (!list.length) list.push('')
}
</script>

<template>
  <el-dialog
    :model-value="open"
    :title="editing ? $t('carrier.vacancy.dialog.edit_title') : $t('carrier.vacancy.dialog.new_title')"
    width="760px"
    align-center
    class="vacancy-dialog"
    @close="emit('close')"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent>
      <el-form-item :label="$t('carrier.vacancy.dialog.title')" prop="title" :error="serverErrors.title">
        <el-input v-model="form.title" maxlength="255" :placeholder="$t('carrier.vacancy.dialog.title_ph')" />
      </el-form-item>

      <div class="grid">
        <el-form-item :label="$t('carrier.vacancy.dialog.employment_type')" :error="serverErrors.employment_type">
          <el-select v-model="form.employment_type" filterable allow-create clearable class="full">
            <el-option v-for="type in EMPLOYMENT_TYPES" :key="type" :value="type" :label="typeLabel(type)" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.vacancy.dialog.expires_at')" :error="serverErrors.expires_at">
          <el-date-picker
            v-model="form.expires_at"
            type="date"
            value-format="YYYY-MM-DD"
            format="DD.MM.YYYY"
            :placeholder="$t('carrier.vacancy.dialog.expires_ph')"
            :disabled-date="disabledPast"
            class="full"
          />
        </el-form-item>
      </div>

      <el-form-item :label="$t('carrier.vacancy.dialog.salary')" prop="salary_to" :error="serverErrors.salary_from || serverErrors.salary_to">
        <div class="salary">
          <el-input-number v-model="form.salary_from" :min="0" :step="500000" controls-position="right" :placeholder="$t('carrier.vacancy.dialog.salary_from')" class="salary__num" />
          <span class="salary__dash">—</span>
          <el-input-number v-model="form.salary_to" :min="0" :step="500000" controls-position="right" :placeholder="$t('carrier.vacancy.dialog.salary_to')" class="salary__num" />
          <el-select v-model="form.salary_currency" class="salary__cur" filterable>
            <el-option v-for="c in currencies" :key="c" :value="c" :label="c" />
          </el-select>
        </div>
      </el-form-item>

      <el-form-item :label="$t('carrier.vacancy.dialog.description')" prop="description" :error="serverErrors.description">
        <el-input v-model="form.description" type="textarea" :rows="5" :placeholder="$t('carrier.vacancy.dialog.description_ph')" />
      </el-form-item>

      <section class="sec">
        <h4 class="sec__title">{{ $t('carrier.vacancy.dialog.hiring.requirements') }}</h4>
        <p class="sec__hint">{{ $t('carrier.vacancy.dialog.hiring.requirements_hint') }}</p>
        <div class="grid">
          <el-form-item :label="$t('carrier.vacancy.dialog.hiring.license_categories')" :error="serverErrors.license_categories">
            <el-checkbox-group v-model="form.license_categories" class="licenses">
              <el-checkbox-button v-for="c in LICENSE_CATEGORIES" :key="c" :value="c">{{ c }}</el-checkbox-button>
            </el-checkbox-group>
          </el-form-item>
          <el-form-item :label="$t('carrier.vacancy.dialog.hiring.min_experience')" :error="serverErrors.min_experience_years">
            <el-input-number v-model="form.min_experience_years" :min="0" :max="50" controls-position="right" class="full" />
          </el-form-item>
        </div>
      </section>

      <section class="sec">
        <h4 class="sec__title">{{ $t('carrier.vacancy.dialog.hiring.areas') }}</h4>
        <p class="sec__hint">{{ $t('carrier.vacancy.dialog.hiring.areas_hint') }}</p>
        <el-form-item :error="serverErrors.state_ids">
          <el-select
            v-model="form.state_ids"
            multiple
            filterable
            clearable
            :placeholder="$t('carrier.vacancy.dialog.hiring.areas_ph')"
            :loading="!states.length && statesLoaded"
            class="full"
          >
            <el-option v-for="s in states" :key="s.id" :value="s.id" :label="s.name" />
          </el-select>
        </el-form-item>
      </section>

      <section class="sec">
        <h4 class="sec__title">{{ $t('carrier.vacancy.dialog.hiring.documents') }}</h4>
        <p class="sec__hint">{{ $t('carrier.vacancy.dialog.hiring.documents_hint') }}</p>
        <el-form-item :error="serverErrors.required_documents">
          <el-checkbox-group v-model="form.required_documents" class="docs">
            <el-checkbox v-for="d in APPLICATION_DOCUMENT_TYPES" :key="d" :value="d" border class="docs__item">
              {{ $t(`carrier.hiring.document_types.${d}`) }}
            </el-checkbox>
          </el-checkbox-group>
        </el-form-item>
      </section>

      <section class="sec sec--row">
        <div>
          <h4 class="sec__title">{{ $t('carrier.vacancy.dialog.hiring.trial') }}</h4>
          <p class="sec__hint">{{ $t('carrier.vacancy.dialog.hiring.trial_hint') }}</p>
        </div>
        <el-switch v-model="form.has_trial" />
      </section>

      <div class="grid">
        <div v-for="field in (['requirements', 'responsibilities'] as const)" :key="field" class="list">
          <p class="list__label">{{ $t(`carrier.vacancy.dialog.${field}`) }}</p>
          <div v-for="(_, i) in form[field]" :key="i" class="list__row">
            <span class="list__dot" />
            <el-input v-model="form[field][i]" :placeholder="$t(`carrier.vacancy.dialog.${field}_ph`)" @keydown.enter.prevent="addLine(form[field])" />
            <el-button :icon="Delete" circle text @click="removeLine(form[field], i)" />
          </div>
          <el-button text :icon="Plus" size="small" @click="addLine(form[field])">{{ $t('carrier.vacancy.dialog.add_line') }}</el-button>
        </div>
      </div>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <template v-if="editing">
        <el-button type="primary" :loading="saving === 'save'" @click="save()">{{ $t('carrier.vacancy.dialog.save') }}</el-button>
      </template>
      <template v-else>
        <el-button :loading="saving === 'draft'" @click="save('draft')">{{ $t('carrier.vacancy.dialog.save_draft') }}</el-button>
        <el-button type="primary" :loading="saving === 'published'" @click="save('published')">{{ $t('carrier.vacancy.dialog.save_publish') }}</el-button>
      </template>
    </template>
  </el-dialog>
</template>

<style scoped>
.grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
.salary {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
}
.salary__num {
  flex: 1;
}
.salary__dash {
  color: var(--text-soft);
}
.salary__cur {
  width: 100px;
}
.list {
  margin-bottom: 18px;
}
.sec {
  margin: 4px 0 18px;
  padding: 14px 16px 0;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.sec--row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 14px;
}
.sec__title {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
}
.sec__hint {
  margin: 2px 0 12px;
  color: var(--text-muted);
  font-size: 12px;
}
.sec--row .sec__hint {
  margin-bottom: 0;
}
.licenses {
  display: flex;
  flex-wrap: wrap;
}
.docs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  width: 100%;
}
.docs__item {
  margin-right: 0 !important;
  background: var(--surface);
}
.list__label {
  margin: 0 0 8px;
  font-size: 13px;
  font-weight: 500;
}
.list__row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 6px;
}
.list__dot {
  flex: none;
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--el-color-primary);
}
@media (max-width: 720px) {
  .grid,
  .docs {
    grid-template-columns: 1fr;
  }
  .salary {
    flex-wrap: wrap;
  }
}
</style>

<style>
@media (max-width: 800px) {
  .vacancy-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
