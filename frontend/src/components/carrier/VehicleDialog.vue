<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import { vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { VEHICLE_STATUSES, type TransportType, type Vehicle, type VehicleStatus } from '@/types/carrier'
import { transportName } from '@/utils/carrier'

const props = defineProps<{
  /** null = closed, 'new' = create, a vehicle = edit. */
  target: Vehicle | 'new' | null
  types: TransportType[]
}>()
const emit = defineEmits<{ close: []; saved: [vehicle: Vehicle] }>()

const { t } = useI18n()

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))
const maxYear = new Date().getFullYear() + 1

const formRef = ref<FormInstance>()
const form = reactive({
  transport_type_id: null as number | null,
  plate_number: '',
  vin: '',
  brand: '',
  model: '',
  year: null as number | null,
  mileage: null as number | null,
  status: 'active' as VehicleStatus,
  is_available: true,
  notes: '',
})
const serverErrors = reactive<Record<string, string>>({})
const saving = ref(false)

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(serverErrors)) delete serverErrors[k]
    const v = target === 'new' ? null : target
    form.transport_type_id = v?.transport_type_id ?? null
    form.plate_number = v?.plate_number ?? ''
    form.vin = v?.vin ?? ''
    form.brand = v?.brand ?? ''
    form.model = v?.model ?? ''
    form.year = v?.year ?? null
    form.mileage = v?.mileage != null ? Number(v.mileage) : null
    form.status = v?.status ?? 'active'
    form.is_available = v?.is_available ?? true
    form.notes = v?.notes ?? ''
    formRef.value?.clearValidate()
  },
)

const rules = computed<FormRules>(() => ({
  transport_type_id: [{ required: true, message: t('vehicle.validation.transport_type_id_required'), trigger: 'change' }],
  plate_number: [{ required: true, message: t('vehicle.validation.plate_number_required'), trigger: 'blur' }],
}))

async function submit(): Promise<void> {
  if (!(await formRef.value?.validate().catch(() => false))) return
  saving.value = true
  for (const k of Object.keys(serverErrors)) delete serverErrors[k]
  const payload = {
    transport_type_id: form.transport_type_id,
    plate_number: form.plate_number.replace(/\s+/g, '').toUpperCase(),
    vin: form.vin.trim().toUpperCase() || null,
    brand: form.brand.trim() || null,
    model: form.model.trim() || null,
    year: form.year,
    mileage: form.mileage,
    status: form.status,
    is_available: form.is_available,
    notes: form.notes.trim() || null,
  }
  try {
    const saved = editing.value ? await vehiclesApi.update(editing.value.id, payload) : await vehiclesApi.create(payload)
    ElMessage.success(t(editing.value ? 'carrier.vehicles.done.updated' : 'carrier.vehicles.done.created'))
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
    :title="editing ? $t('carrier.vehicles.dialog.edit_title') : $t('carrier.vehicles.dialog.new_title')"
    width="640px"
    align-center
    class="vehicle-dialog"
    @close="emit('close')"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.vehicles.fields.transport_type')" prop="transport_type_id" :error="serverErrors.transport_type_id">
        <div class="types">
          <button
            v-for="tt in types"
            :key="tt.id"
            type="button"
            class="type"
            :class="{ 'type--on': form.transport_type_id === tt.id }"
            @click="form.transport_type_id = tt.id"
          >
            {{ transportName(tt) }}
          </button>
        </div>
      </el-form-item>

      <div class="grid2">
        <el-form-item :label="$t('carrier.vehicles.fields.plate_number')" prop="plate_number" :error="serverErrors.plate_number">
          <el-input v-model="form.plate_number" :placeholder="$t('carrier.vehicles.fields.plate_ph')" maxlength="50" class="plate-input" />
        </el-form-item>
        <div class="preview">
          <PlateBadge v-if="form.plate_number.trim()" :plate="form.plate_number" size="lg" />
        </div>
      </div>

      <div class="grid2">
        <el-form-item :label="$t('carrier.vehicles.fields.brand')" :error="serverErrors.brand">
          <el-input v-model="form.brand" :placeholder="$t('carrier.vehicles.fields.brand_ph')" maxlength="100" />
        </el-form-item>
        <el-form-item :label="$t('carrier.vehicles.fields.model')" :error="serverErrors.model">
          <el-input v-model="form.model" :placeholder="$t('carrier.vehicles.fields.model_ph')" maxlength="100" />
        </el-form-item>
      </div>

      <div class="grid3">
        <el-form-item :label="$t('carrier.vehicles.fields.year')" :error="serverErrors.year">
          <el-input-number v-model="form.year" :min="1950" :max="maxYear" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.vehicles.fields.mileage')" :error="serverErrors.mileage">
          <el-input-number v-model="form.mileage" :min="0" :step="1000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.vehicles.fields.status')" :error="serverErrors.status">
          <el-select v-model="form.status" class="full">
            <el-option v-for="s in VEHICLE_STATUSES" :key="s" :value="s" :label="$t(`carrier.vehicles.status.${s}`)" />
          </el-select>
        </el-form-item>
      </div>

      <el-form-item :label="$t('carrier.vehicles.fields.vin')" :error="serverErrors.vin">
        <el-input v-model="form.vin" maxlength="100" class="mono" />
      </el-form-item>

      <el-form-item :label="$t('carrier.vehicles.fields.notes')">
        <el-input v-model="form.notes" type="textarea" :rows="2" maxlength="5000" />
      </el-form-item>

      <el-checkbox v-model="form.is_available">{{ $t('carrier.vehicles.fields.is_available') }}</el-checkbox>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ editing ? $t('carrier.vehicles.dialog.save') : $t('carrier.vehicles.dialog.create') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
/* CRM: type chips are 6px-radius toggles; selected = soft accent. */
.types {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.type {
  padding: 6px 12px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
html.dark .type {
  background: rgba(255, 255, 255, 0.1);
}
.type:hover {
  border-color: var(--el-border-color-hover);
}
html.dark .type:hover {
  background: rgba(255, 255, 255, 0.2);
}
.type--on,
html.dark .type--on {
  border-color: var(--el-color-primary);
  background: var(--brand-50);
  color: var(--accent-text);
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 14px;
}
.grid3 {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  column-gap: 14px;
}
.preview {
  display: flex;
  align-items: center;
  padding-top: 8px;
}
.full {
  width: 100% !important;
}
.plate-input :deep(input),
.mono :deep(input) {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  text-transform: uppercase;
}
@media (max-width: 640px) {
  .grid2,
  .grid3 {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
@media (max-width: 700px) {
  .vehicle-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
