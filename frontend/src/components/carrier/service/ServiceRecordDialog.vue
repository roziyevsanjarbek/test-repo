<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox, type UploadFile } from 'element-plus'
import { Delete, Document, Plus, Upload } from '@element-plus/icons-vue'
import { lookupApi, serviceApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import {
  OIL_FILTERS,
  SERVICE_ACTIONS,
  SERVICE_COMPONENTS,
  SERVICE_TYPES,
  type OilFilter,
  type ServiceAction,
  type ServiceComponent,
  type ServiceEntry,
  type ServiceItem,
  type ServicePayload,
  type ServiceRecord,
  type ServiceType,
  type VehicleServiceState,
} from '@/types/carrier'
import ServiceIcon from './ServiceIcon.vue'
import TireDiagram from './TireDiagram.vue'
import { addDays, daysBetween, todayStr, wheelLabel } from './service'

/**
 * Adds or edits one service record. The form follows the type: oil (oil,
 * litres, filters), tires (which wheels on a diagram, then brand/size),
 * repair (units repaired, in/out dates), inspection (next date). For
 * recurring jobs the next due mileage/date is suggested from the interval
 * the previous record used.
 */
const props = defineProps<{
  /** null = closed. */
  vehicle: { id: number; plate_number: string; mileage: number | string | null } | null
  /** Set to edit; the type is then fixed. */
  record?: ServiceRecord | null
  /** Pre-picked type for a new record. */
  presetType?: ServiceType | null
  /** Current state of the vehicle, for interval suggestions. */
  state?: VehicleServiceState | null
  /** Opened from "out of repair": the out switch starts on, dated today. */
  closeRepair?: boolean
}>()
const emit = defineEmits<{ close: []; saved: [record: ServiceRecord] }>()
const { t } = useI18n()

const open = computed(() => props.vehicle !== null)
const editing = computed(() => props.record ?? null)

type RepairRow = { component: ServiceComponent | null; action: ServiceAction; part_name: string; cost: number | null }
const form = reactive({
  type: 'oil_change' as ServiceType,
  performed_at: todayStr(),
  completed: false,
  completed_at: todayStr(),
  mileage_km: null as number | null,
  service_place: '',
  cost: null as number | null,
  currency_id: null as number | null,
  next_due_km: null as number | null,
  next_due_date: null as string | null,
  notes: '',
  oil_brand: '',
  viscosity: '',
  liters: null as number | null,
  filters: [] as OilFilter[],
  repairs: [] as RepairRow[],
  wheels: [] as ServiceItem[],
  axles: 3,
  twin: [2, 3] as number[],
  tire_brand: '',
  tire_size: '',
  is_new: true,
})
const files = ref<File[]>([])
const existing = ref<ServiceRecord['files']>([])
const errors = reactive<Record<string, string>>({})
const saving = ref(false)

const currencies = ref<{ id: number; code: string }[]>([])
lookupApi
  .currencies()
  .then((list) => (currencies.value = list))
  .catch(() => {})

const recurs = computed(() => ['oil_change', 'tire_change', 'inspection'].includes(form.type))
const last = computed<ServiceEntry | null>(() =>
  props.state && recurs.value ? props.state[form.type as 'oil_change' | 'tire_change' | 'inspection'] : null,
)

/* ---------- open / reset ---------- */
watch(
  () => [props.vehicle, props.record] as const,
  ([vehicle, record]) => {
    if (!vehicle) return
    for (const k of Object.keys(errors)) delete errors[k]
    files.value = []
    const r = record ?? null
    form.type = r?.type ?? props.presetType ?? 'oil_change'
    form.performed_at = r?.performed_at ?? todayStr()
    form.completed = !!r?.completed_at
    form.completed_at = r?.completed_at ?? todayStr()
    form.mileage_km = r ? r.mileage_km : vehicle.mileage != null && Number(vehicle.mileage) > 0 ? Math.round(Number(vehicle.mileage)) : null
    form.service_place = r?.service_place ?? ''
    form.cost = r?.cost ?? null
    form.currency_id = r?.currency?.id ?? form.currency_id ?? currencies.value.find((c) => c.code === 'USD')?.id ?? null
    form.next_due_km = r?.next_due_km ?? null
    form.next_due_date = r?.next_due_date ?? null
    form.notes = r?.notes ?? ''
    form.oil_brand = r?.details?.oil_brand ?? ''
    form.viscosity = r?.details?.viscosity ?? ''
    form.liters = r?.details?.liters ?? null
    form.filters = r?.details?.filters ?? (r ? [] : ['oil'])
    form.repairs = r?.type === 'repair'
      ? r.items.map((i) => ({ component: i.component ?? null, action: i.action ?? 'replaced', part_name: i.part_name ?? '', cost: i.cost ?? null }))
      : [{ component: null, action: 'replaced', part_name: '', cost: null }]
    form.wheels = r?.type === 'tire_change' ? r.items.map((i) => ({ axle: i.axle, side: i.side, place: i.place })) : []
    const twinAxles = new Set(form.wheels.filter((w) => w.place).map((w) => w.axle!))
    form.axles = Math.max(3, ...form.wheels.map((w) => w.axle ?? 0))
    form.twin = r?.type === 'tire_change' && form.wheels.length ? [...twinAxles] : [2, 3]
    const firstTire = r?.items.find((i) => i.tire_brand || i.tire_size)
    form.tire_brand = firstTire?.tire_brand ?? ''
    form.tire_size = firstTire?.tire_size ?? ''
    form.is_new = r?.items[0]?.is_new ?? true
    existing.value = r?.files ?? []
    if (r?.type === 'repair' && !r.completed_at && props.closeRepair) {
      form.completed = true
      form.completed_at = todayStr()
    }
    if (!r) suggestNext()
  },
)
watch(currencies, (list) => {
  if (form.currency_id === null) form.currency_id = list.find((c) => c.code === 'USD')?.id ?? list[0]?.id ?? null
})

/* ---------- next due suggestions ---------- */
/** The interval the previous record of this type used, if it set one. */
const prevInterval = computed(() => {
  const l = last.value
  if (!l || editing.value) return null
  return {
    km: l.next_due_km !== null && l.mileage_km !== null ? l.next_due_km - l.mileage_km : null,
    days: l.next_due_date !== null ? daysBetween(l.performed_at, l.next_due_date) : null,
  }
})
function suggestNext(): void {
  const p = prevInterval.value
  form.next_due_km = p?.km && form.mileage_km !== null ? form.mileage_km + p.km : null
  form.next_due_date = p?.days ? addDays(form.performed_at, p.days) : null
}
watch(() => form.type, () => !editing.value && suggestNext())

const QUICK: Record<string, { km?: number; days?: number }[]> = {
  oil_change: [{ km: 30000 }, { km: 50000 }, { days: 180 }, { days: 365 }],
  tire_change: [{ km: 100000 }, { days: 365 }],
  inspection: [{ days: 180 }, { days: 365 }],
}
function quick(q: { km?: number; days?: number }): void {
  if (q.km && form.mileage_km !== null) form.next_due_km = form.mileage_km + q.km
  if (q.days) form.next_due_date = addDays(form.performed_at, q.days)
}
const quickLabel = (q: { km?: number; days?: number }) =>
  q.km ? `+${q.km.toLocaleString('ru-RU')} km` : q.days! % 365 === 0 ? t('carrier.service.form.plus_years', { n: q.days! / 365 }) : t('carrier.service.form.plus_months', { n: Math.round(q.days! / 30) })

/* ---------- repair rows ---------- */
function addRepair(): void {
  form.repairs.push({ component: null, action: 'replaced', part_name: '', cost: null })
}
const itemsCost = computed(() => form.repairs.reduce((s, r) => s + (Number(r.cost) || 0), 0))

/* ---------- files ---------- */
function onPick(file: UploadFile): void {
  if (file.raw) files.value.push(file.raw)
}
async function removeExisting(id: number): Promise<void> {
  if (!editing.value) return
  try {
    await ElMessageBox.confirm(t('carrier.service.form.file_delete_confirm'), { type: 'warning', confirmButtonText: t('carrier.service.actions.delete'), cancelButtonText: t('common.cancel') })
  } catch {
    return
  }
  try {
    const r = await serviceApi.removeFile(editing.value.id, id)
    existing.value = r.files
    emit('saved', r)
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}

/* ---------- submit ---------- */
function check(): boolean {
  for (const k of Object.keys(errors)) delete errors[k]
  if (!form.performed_at) errors.performed_at = t('carrier.service.form.err.date')
  if (form.type === 'repair') {
    if (!form.repairs.some((r) => r.component)) errors.items = t('carrier.service.form.err.repair_items')
    if (form.completed && form.completed_at < form.performed_at) errors.completed_at = t('carrier.service.form.err.completed_before')
  }
  if (form.type === 'tire_change' && !form.wheels.length) errors.items = t('carrier.service.form.err.wheels')
  if (recurs.value && form.next_due_km !== null && form.mileage_km !== null && form.next_due_km <= form.mileage_km) {
    errors.next_due_km = t('carrier.service.form.err.next_km')
  }
  if (recurs.value && form.next_due_date && form.next_due_date <= form.performed_at) errors.next_due_date = t('carrier.service.form.err.next_date')
  if (form.cost !== null && !form.currency_id) errors.cost = t('carrier.service.form.err.currency')
  return Object.keys(errors).length === 0
}

function payload(): ServicePayload {
  const p: ServicePayload = {
    type: form.type,
    performed_at: form.performed_at,
    mileage_km: form.mileage_km,
    service_place: form.service_place.trim() || null,
    cost: form.cost,
    currency_id: form.cost !== null ? form.currency_id : null,
    notes: form.notes.trim() || null,
  }
  if (form.type === 'repair') {
    p.completed_at = form.completed ? form.completed_at : null
    p.items = form.repairs
      .filter((r) => r.component)
      .map((r) => ({ component: r.component, action: r.action, part_name: r.part_name.trim() || null, cost: r.cost }))
  }
  if (form.type === 'tire_change') {
    p.items = form.wheels.map((w) => ({
      ...w,
      tire_brand: form.tire_brand.trim() || null,
      tire_size: form.tire_size.trim() || null,
      is_new: form.is_new,
    }))
  }
  if (form.type === 'oil_change') {
    p.details = { oil_brand: form.oil_brand.trim() || null, viscosity: form.viscosity.trim() || null, liters: form.liters, filters: form.filters }
  }
  if (recurs.value) {
    p.next_due_km = form.next_due_km
    p.next_due_date = form.next_due_date
  }
  return p
}

async function submit(): Promise<void> {
  if (!props.vehicle || !check()) return
  saving.value = true
  try {
    const saved = editing.value
      ? await serviceApi.update(editing.value.id, payload())
      : await serviceApi.create(props.vehicle.id, payload(), files.value)
    if (editing.value && files.value.length) await serviceApi.addFiles(saved.id, files.value)
    ElMessage.success(t(editing.value ? 'carrier.service.done.updated' : 'carrier.service.done.created'))
    emit('saved', saved)
    emit('close')
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[f.startsWith('items') ? 'items' : f.replace(/^details\./, '')] = tr(m)
    }
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

const VISCOSITIES = ['5W-30', '10W-30', '10W-40', '15W-40', '5W-40']
</script>

<template>
  <el-dialog
    :model-value="open"
    width="720px"
    align-center
    class="svc-dialog"
    :close-on-click-modal="false"
    @close="emit('close')"
  >
    <template #header>
      <div class="dh">
        <b>{{ editing ? $t('carrier.service.form.edit_title') : $t('carrier.service.form.new_title') }}</b>
        <PlateBadge v-if="vehicle" :plate="vehicle.plate_number" size="sm" />
      </div>
    </template>

    <form class="sf" @submit.prevent="submit">
      <!-- type -->
      <div class="types" role="radiogroup">
        <button
          v-for="tp in SERVICE_TYPES"
          :key="tp"
          type="button"
          role="radio"
          :aria-checked="form.type === tp"
          class="type"
          :class="{ 'type--on': form.type === tp }"
          :disabled="!!editing && form.type !== tp"
          @click="form.type = tp"
        >
          <ServiceIcon :type="tp" :size="30" />
          <span>{{ $t(`carrier.service.types.${tp}`) }}</span>
        </button>
      </div>

      <!-- when / where -->
      <div class="grid3">
        <label class="f">
          <span>{{ form.type === 'repair' ? $t('carrier.service.form.repair_in') : $t('carrier.service.form.date') }}</span>
          <el-date-picker v-model="form.performed_at" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :clearable="false" :disabled-date="(d: Date) => d > new Date()" />
          <small v-if="errors.performed_at" class="err">{{ errors.performed_at }}</small>
        </label>
        <label class="f">
          <span>{{ $t('carrier.service.form.mileage') }}</span>
          <el-input-number v-model="form.mileage_km" :min="0" :max="9999999" :step="1000" :controls="false" :placeholder="$t('carrier.service.form.mileage_ph')" class="num" />
          <small v-if="errors.mileage_km" class="err">{{ errors.mileage_km }}</small>
        </label>
        <label class="f">
          <span>{{ $t('carrier.service.form.place') }}</span>
          <el-input v-model="form.service_place" maxlength="150" :placeholder="$t('carrier.service.form.place_ph')" />
        </label>
      </div>

      <!-- repair: out date -->
      <section v-if="form.type === 'repair'" class="box">
        <div class="out">
          <el-switch v-model="form.completed" />
          <span class="out__label">{{ form.completed ? $t('carrier.service.form.repair_done') : $t('carrier.service.form.repair_open') }}</span>
          <el-date-picker
            v-if="form.completed"
            v-model="form.completed_at"
            type="date"
            value-format="YYYY-MM-DD"
            format="DD.MM.YYYY"
            :clearable="false"
            :disabled-date="(d: Date) => d > new Date()"
            class="out__date"
          />
        </div>
        <small v-if="errors.completed_at" class="err">{{ errors.completed_at }}</small>
        <p v-if="!form.completed" class="hint">{{ $t('carrier.service.form.repair_open_hint') }}</p>
      </section>

      <!-- repair: units -->
      <section v-if="form.type === 'repair'" class="box">
        <h4>{{ $t('carrier.service.form.repaired_units') }}</h4>
        <div v-for="(row, i) in form.repairs" :key="i" class="rrow">
          <el-select v-model="row.component" filterable :placeholder="$t('carrier.service.form.unit')" class="rrow__unit">
            <el-option v-for="c in SERVICE_COMPONENTS" :key="c" :value="c" :label="$t(`carrier.service.components.${c}`)" />
          </el-select>
          <el-select v-model="row.action" class="rrow__action">
            <el-option v-for="a in SERVICE_ACTIONS" :key="a" :value="a" :label="$t(`carrier.service.actions_done.${a}`)" />
          </el-select>
          <el-input v-model="row.part_name" maxlength="150" :placeholder="$t('carrier.service.form.part_ph')" class="rrow__part" />
          <el-input-number v-model="row.cost" :min="0" :controls="false" :placeholder="$t('carrier.service.form.cost')" class="rrow__cost" />
          <el-button :icon="Delete" circle text :disabled="form.repairs.length === 1" :aria-label="$t('carrier.service.actions.delete')" @click="form.repairs.splice(i, 1)" />
        </div>
        <div class="rfoot">
          <el-button :icon="Plus" size="small" @click="addRepair">{{ $t('carrier.service.form.add_unit') }}</el-button>
          <span v-if="itemsCost" class="hint">{{ $t('carrier.service.form.parts_total', { n: itemsCost.toLocaleString('ru-RU') }) }}</span>
        </div>
        <small v-if="errors.items" class="err">{{ errors.items }}</small>
      </section>

      <!-- tires -->
      <section v-if="form.type === 'tire_change'" class="box tires">
        <TireDiagram v-model="form.wheels" v-model:axles="form.axles" v-model:twin="form.twin" />
        <div class="tires__side">
          <h4>{{ $t('carrier.service.tires.picked', { n: form.wheels.length }) }}</h4>
          <ul v-if="form.wheels.length" class="picked">
            <li v-for="w in form.wheels" :key="`${w.axle}${w.side}${w.place}`">{{ wheelLabel(w) }}</li>
          </ul>
          <p v-else class="hint">{{ $t('carrier.service.tires.none_picked') }}</p>
          <small v-if="errors.items" class="err">{{ errors.items }}</small>
          <label class="f">
            <span>{{ $t('carrier.service.tires.brand') }}</span>
            <el-input v-model="form.tire_brand" maxlength="60" placeholder="Michelin, Continental…" />
          </label>
          <label class="f">
            <span>{{ $t('carrier.service.tires.size') }}</span>
            <el-input v-model="form.tire_size" maxlength="30" placeholder="315/80 R22.5" />
          </label>
          <el-radio-group v-model="form.is_new" size="small">
            <el-radio-button :value="true">{{ $t('carrier.service.tires.new') }}</el-radio-button>
            <el-radio-button :value="false">{{ $t('carrier.service.tires.used') }}</el-radio-button>
          </el-radio-group>
        </div>
      </section>

      <!-- oil -->
      <section v-if="form.type === 'oil_change'" class="box">
        <div class="grid3">
          <label class="f">
            <span>{{ $t('carrier.service.oil.brand') }}</span>
            <el-input v-model="form.oil_brand" maxlength="60" placeholder="Shell Rimula, Mobil Delvac…" />
          </label>
          <label class="f">
            <span>{{ $t('carrier.service.oil.viscosity') }}</span>
            <el-select v-model="form.viscosity" filterable allow-create clearable default-first-option placeholder="10W-40">
              <el-option v-for="v in VISCOSITIES" :key="v" :value="v" :label="v" />
            </el-select>
          </label>
          <label class="f">
            <span>{{ $t('carrier.service.oil.liters') }}</span>
            <el-input-number v-model="form.liters" :min="0" :max="500" :precision="1" :controls="false" placeholder="38" class="num" />
          </label>
        </div>
        <div class="f">
          <span>{{ $t('carrier.service.oil.filters') }}</span>
          <el-checkbox-group v-model="form.filters">
            <el-checkbox-button v-for="fl in OIL_FILTERS" :key="fl" :value="fl">{{ $t(`carrier.service.oil.filter.${fl}`) }}</el-checkbox-button>
          </el-checkbox-group>
        </div>
      </section>

      <!-- next due -->
      <section v-if="recurs" class="box">
        <h4>{{ $t('carrier.service.form.next_title') }}</h4>
        <div class="grid2">
          <label class="f">
            <span>{{ $t('carrier.service.form.next_km') }}</span>
            <el-input-number v-model="form.next_due_km" :min="0" :max="9999999" :step="1000" :controls="false" :placeholder="$t('carrier.service.form.next_km_ph')" class="num" />
            <small v-if="errors.next_due_km" class="err">{{ errors.next_due_km }}</small>
          </label>
          <label class="f">
            <span>{{ $t('carrier.service.form.next_date') }}</span>
            <el-date-picker v-model="form.next_due_date" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :placeholder="$t('carrier.service.form.next_date_ph')" />
            <small v-if="errors.next_due_date" class="err">{{ errors.next_due_date }}</small>
          </label>
        </div>
        <div class="quick">
          <button v-for="(qk, i) in QUICK[form.type] ?? []" :key="i" type="button" class="quick__btn" :disabled="!!qk.km && form.mileage_km === null" @click="quick(qk)">{{ quickLabel(qk) }}</button>
          <span v-if="prevInterval && (prevInterval.km || prevInterval.days)" class="hint">
            {{ $t('carrier.service.form.prev_interval', {
              v: [prevInterval.km ? `${prevInterval.km.toLocaleString('ru-RU')} km` : null, prevInterval.days ? $t('carrier.service.form.days_n', { n: prevInterval.days }) : null].filter(Boolean).join(' / '),
            }) }}
          </span>
        </div>
        <p class="hint">{{ $t('carrier.service.form.next_hint') }}</p>
      </section>

      <!-- cost / notes -->
      <div class="grid2">
        <label class="f">
          <span>{{ $t('carrier.service.form.total_cost') }}</span>
          <div class="money">
            <el-input-number v-model="form.cost" :min="0" :controls="false" :placeholder="$t('carrier.service.form.cost_ph')" class="num" />
            <el-select v-model="form.currency_id" class="money__cur">
              <el-option v-for="c in currencies" :key="c.id" :value="c.id" :label="c.code" />
            </el-select>
          </div>
          <small v-if="errors.cost" class="err">{{ errors.cost }}</small>
        </label>
        <label class="f">
          <span>{{ $t('carrier.service.form.notes') }}</span>
          <el-input v-model="form.notes" type="textarea" :rows="2" maxlength="2000" :placeholder="$t('carrier.service.form.notes_ph')" />
        </label>
      </div>

      <!-- files -->
      <div class="f">
        <span>{{ $t('carrier.service.form.files') }}</span>
        <ul v-if="existing.length || files.length" class="files">
          <li v-for="fl in existing" :key="`e${fl.id}`">
            <el-icon><Document /></el-icon><a :href="fl.url" target="_blank" rel="noopener">{{ fl.name }}</a>
            <el-button :icon="Delete" circle text size="small" @click="removeExisting(fl.id)" />
          </li>
          <li v-for="(fl, i) in files" :key="`n${i}`">
            <el-icon><Upload /></el-icon><span>{{ fl.name }}</span>
            <el-button :icon="Delete" circle text size="small" @click="files.splice(i, 1)" />
          </li>
        </ul>
        <el-upload
          :auto-upload="false"
          :show-file-list="false"
          multiple
          accept="image/*,.pdf"
          :disabled="existing.length + files.length >= 10"
          :on-change="onPick"
        >
          <el-button :icon="Upload" size="small" :disabled="existing.length + files.length >= 10">{{ $t('carrier.service.form.add_files') }}</el-button>
        </el-upload>
      </div>
    </form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.service.form.save') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat blocks, 6–8px toggles, soft accent for the selection. */
.dh {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 16px;
}
.dh b {
  font-weight: 500;
}
.sf {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.types {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 8px;
}
.type {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 10px 6px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--surface);
  color: var(--text);
  font: 500 12px var(--font-sans);
  text-align: center;
  cursor: pointer;
}
html.dark .type {
  background: rgba(255, 255, 255, 0.06);
}
.type:hover:not(:disabled) {
  border-color: var(--el-border-color-hover);
}
.type--on,
html.dark .type--on,
.type--on:hover:not(:disabled) {
  border-color: var(--el-color-primary);
  background: var(--brand-50);
  color: var(--accent-text);
}
.type:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.grid2,
.grid3 {
  display: grid;
  gap: 12px;
}
.grid2 {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}
.grid3 {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.f {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}
.f > span {
  font-size: 13px;
  font-weight: 500;
  color: var(--text-muted);
}
.f :deep(.el-date-editor),
.num {
  width: 100%;
}
.num :deep(.el-input__inner) {
  text-align: left;
}
.box {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.box h4 {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
}
.out {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px 12px;
}
.out__label {
  font-weight: 500;
}
.out__date {
  width: 170px;
}
.rrow {
  display: grid;
  grid-template-columns: 1.2fr 1fr 1.4fr 0.8fr auto;
  gap: 8px;
  align-items: center;
}
.rrow__cost {
  width: 100%;
}
.rfoot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.tires {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 16px;
  align-items: start;
}
.tires__side {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.picked {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.picked li {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.quick {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}
.quick__btn {
  height: 28px;
  padding: 0 10px;
  border: 1px dashed var(--border-strong);
  border-radius: 6px;
  background: transparent;
  color: var(--text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}
.quick__btn:hover:not(:disabled) {
  border-color: var(--el-color-primary);
  color: var(--accent-text);
}
.quick__btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.money {
  display: flex;
  gap: 8px;
}
.money__cur {
  width: 100px;
  flex: none;
}
.files {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: 13px;
}
.files li {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 2px 4px 2px 10px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.files a {
  color: var(--accent-text);
}
.files a,
.files span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.hint {
  margin: 0;
  font-size: 12px;
  color: var(--text-soft);
}
.err {
  color: var(--el-color-danger);
  font-size: 12px;
}
@media (max-width: 720px) {
  .types {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .grid2,
  .grid3,
  .tires {
    grid-template-columns: 1fr;
  }
  .rrow {
    grid-template-columns: 1fr 1fr;
  }
  .rrow__part {
    grid-column: 1 / -1;
  }
}
</style>

<style>
@media (max-width: 760px) {
  .svc-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
