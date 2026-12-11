<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Right } from '@element-plus/icons-vue'
import LocationPicker from '@/components/carrier/LocationPicker.vue'
import { tripJobsApi, vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { Currency, TransportType, TripJob, TripJobPayload, TripLocationPayload, Vehicle } from '@/types/carrier'
import { placeName, transportName, tripView } from '@/utils/carrier'

const props = defineProps<{
  /** null = closed, 'new' = post a trip, a job = edit its terms. */
  target: TripJob | 'new' | null
  types: TransportType[]
  currencies: Currency[]
}>()
const emit = defineEmits<{ close: []; saved: [job: TripJob] }>()

const { t } = useI18n()

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))

const form = reactive({
  cargo_name: '',
  from: null as TripLocationPayload | null,
  to: null as TripLocationPayload | null,
  weight: null as number | null,
  transport_type_id: null as number | null,
  loading_at: null as string | null,
  unloading_at: null as string | null,
  vehicle_id: null as number | null,
  pay_amount: null as number | null,
  pay_currency_id: null as number | null,
  advance_amount: null as number | null,
  payment_terms: '',
  requirements: '',
  expires_at: null as string | null,
})
const errors = reactive<Record<string, string>>({})
const saving = ref<string | null>(null)
const vehicles = ref<Vehicle[]>([])
const pickerKey = ref(0)

const defaultCurrency = () => props.currencies.find((c) => c.code === 'UZS')?.id ?? props.currencies[0]?.id ?? null

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(errors)) delete errors[k]
    const j = target === 'new' ? null : target
    Object.assign(form, {
      cargo_name: '',
      from: null,
      to: null,
      weight: null,
      transport_type_id: null,
      loading_at: null,
      unloading_at: null,
      vehicle_id: j?.vehicle?.id ?? null,
      pay_amount: j?.pay_amount ?? null,
      pay_currency_id: j?.pay_currency?.id ?? defaultCurrency(),
      advance_amount: j?.advance_amount ?? null,
      payment_terms: j?.payment_terms ?? '',
      requirements: j?.requirements ?? '',
      expires_at: j?.expires_at ?? null,
    })
    pickerKey.value++
    vehiclesApi
      .list({ status: 'active', per_page: 100 })
      .then((p) => (vehicles.value = p.items))
      .catch(() => (vehicles.value = []))
  },
)

const fixed = computed(() => (editing.value ? tripView(editing.value) : null))
const disabledPast = (d: Date) => d.getTime() < Date.now() - 86400000

function validate(): boolean {
  for (const k of Object.keys(errors)) delete errors[k]
  if (!editing.value) {
    if (!form.from) errors.from = t('carrier.trips.dialog.rules.city')
    if (!form.to) errors.to = t('carrier.trips.dialog.rules.city')
    if (!form.cargo_name.trim()) errors.cargo_name = t('carrier.trips.dialog.rules.cargo_name')
    if (!form.loading_at) errors.loading_at = t('carrier.trips.dialog.rules.loading_at')
  }
  if (!form.pay_amount) errors.pay_amount = t('carrier.trips.dialog.rules.pay_amount')
  if (!form.pay_currency_id) errors.pay_currency_id = t('carrier.trips.dialog.rules.currency')
  if (form.advance_amount != null && form.pay_amount != null && form.advance_amount > form.pay_amount) {
    errors.advance_amount = t('carrier.trips.dialog.rules.advance')
  }
  return !Object.keys(errors).length
}

const terms = () => ({
  vehicle_id: form.vehicle_id,
  pay_amount: form.pay_amount!,
  pay_currency_id: form.pay_currency_id!,
  advance_amount: form.advance_amount,
  payment_terms: form.payment_terms.trim() || null,
  requirements: form.requirements.trim() || null,
  expires_at: form.expires_at,
})

async function save(status?: 'draft' | 'published'): Promise<void> {
  if (!validate()) return
  saving.value = status ?? 'save'
  try {
    let saved: TripJob
    if (editing.value) {
      saved = await tripJobsApi.update(editing.value.id, terms())
    } else {
      const payload: TripJobPayload = {
        ...terms(),
        cargo_name: form.cargo_name.trim(),
        from: form.from!,
        to: form.to!,
        weight: form.weight,
        transport_type_id: form.transport_type_id,
        loading_at: form.loading_at!,
        unloading_at: form.unloading_at,
        status,
      }
      saved = await tripJobsApi.create(payload)
    }
    ElMessage.success(t(editing.value ? 'carrier.trips.done.updated' : status === 'draft' ? 'carrier.trips.done.drafted' : 'carrier.trips.done.published'))
    emit('saved', saved)
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[f.split('.')[0]!] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = null
  }
}
</script>

<template>
  <el-dialog
    :model-value="open"
    :title="editing ? $t('carrier.trips.dialog.edit_title') : $t('carrier.trips.dialog.new_title')"
    width="760px"
    align-center
    class="trip-dialog"
    @close="emit('close')"
  >
    <el-form label-position="top" @submit.prevent>
      <!-- route & cargo: only when posting -->
      <template v-if="!editing">
        <h4 class="sec">{{ $t('carrier.trips.dialog.section_route') }}</h4>
        <div class="route">
          <el-form-item :label="$t('carrier.trips.dialog.from')" required class="route__end">
            <LocationPicker :key="`f${pickerKey}`" v-model="form.from" :error="errors.from" />
          </el-form-item>
          <span class="route__arrow"><el-icon><Right /></el-icon></span>
          <el-form-item :label="$t('carrier.trips.dialog.to')" required class="route__end">
            <LocationPicker :key="`t${pickerKey}`" v-model="form.to" :error="errors.to" />
          </el-form-item>
        </div>
        <div class="grid2">
          <el-form-item :label="$t('carrier.trips.dialog.loading_at')" :error="errors.loading_at" required>
            <el-date-picker v-model="form.loading_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" format="DD.MM.YYYY HH:mm" :disabled-date="disabledPast" class="full" />
          </el-form-item>
          <el-form-item :label="$t('carrier.trips.dialog.unloading_at')" :error="errors.unloading_at">
            <el-date-picker v-model="form.unloading_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" format="DD.MM.YYYY HH:mm" :disabled-date="disabledPast" class="full" />
          </el-form-item>
        </div>

        <h4 class="sec">{{ $t('carrier.trips.dialog.section_cargo') }}</h4>
        <div class="grid2">
          <el-form-item :label="$t('carrier.trips.dialog.cargo_name')" :error="errors.cargo_name" required>
            <el-input v-model="form.cargo_name" :placeholder="$t('carrier.trips.dialog.cargo_name_ph')" maxlength="255" />
          </el-form-item>
          <el-form-item :label="$t('carrier.trips.dialog.weight')" :error="errors.weight">
            <el-input-number v-model="form.weight" :min="0" :step="500" controls-position="right" class="full" />
          </el-form-item>
        </div>
        <el-form-item :label="$t('carrier.trips.dialog.transport_type')" :error="errors.transport_type_id">
          <div class="types">
            <button type="button" class="type" :class="{ 'type--on': form.transport_type_id === null }" @click="form.transport_type_id = null">
              {{ $t('carrier.trips.dialog.any_type') }}
            </button>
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
      </template>

      <!-- editing: the fixed part, read-only -->
      <template v-else-if="fixed">
        <el-alert v-if="editing" type="info" :title="$t('carrier.trips.dialog.edit_note')" show-icon :closable="false" class="note" />
        <div class="fixed">
          <b>{{ placeName(fixed.from) }}</b>
          <el-icon><Right /></el-icon>
          <b>{{ placeName(fixed.to) }}</b>
          <span v-if="fixed.name">· {{ fixed.name }}</span>
        </div>
      </template>

      <h4 class="sec">{{ $t('carrier.trips.dialog.section_pay') }}</h4>
      <div class="grid3">
        <el-form-item :label="$t('carrier.trips.dialog.pay_amount')" :error="errors.pay_amount" required>
          <el-input-number v-model="form.pay_amount" :min="0" :step="100000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.trips.dialog.currency')" :error="errors.pay_currency_id" required>
          <el-select v-model="form.pay_currency_id" filterable class="full">
            <el-option v-for="c in currencies" :key="c.id" :value="c.id" :label="c.code" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.trips.dialog.advance_amount')" :error="errors.advance_amount">
          <el-input-number v-model="form.advance_amount" :min="0" :step="100000" controls-position="right" class="full" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.trips.dialog.payment_terms')" :error="errors.payment_terms">
        <el-input v-model="form.payment_terms" :placeholder="$t('carrier.trips.dialog.payment_terms_ph')" maxlength="255" />
      </el-form-item>
      <el-form-item :label="$t('carrier.trips.dialog.requirements')" :error="errors.requirements">
        <el-input v-model="form.requirements" type="textarea" :rows="2" :placeholder="$t('carrier.trips.dialog.requirements_ph')" maxlength="2000" />
      </el-form-item>
      <div class="grid2">
        <el-form-item :label="$t('carrier.trips.dialog.vehicle')" :error="errors.vehicle_id">
          <el-select v-model="form.vehicle_id" clearable :placeholder="$t('carrier.trips.dialog.vehicle_ph')" class="full">
            <el-option v-for="v in vehicles" :key="v.id" :value="v.id" :label="`${v.plate_number} · ${[v.brand, v.model].filter(Boolean).join(' ')}`" />
          </el-select>
          <p class="hint">{{ $t('carrier.trips.dialog.vehicle_hint') }}</p>
        </el-form-item>
        <el-form-item :label="$t('carrier.trips.dialog.expires_at')" :error="errors.expires_at">
          <el-date-picker v-model="form.expires_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" format="DD.MM.YYYY HH:mm" :disabled-date="disabledPast" class="full" />
        </el-form-item>
      </div>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button v-if="editing" type="primary" :loading="saving === 'save'" @click="save()">{{ $t('carrier.trips.dialog.save') }}</el-button>
      <template v-else>
        <el-button :loading="saving === 'draft'" @click="save('draft')">{{ $t('carrier.trips.dialog.save_draft') }}</el-button>
        <el-button type="primary" :loading="saving === 'published'" @click="save('published')">{{ $t('carrier.trips.dialog.save_publish') }}</el-button>
      </template>
    </template>
  </el-dialog>
</template>

<style scoped>
.sec {
  margin: 4px 0 12px;
  font: 500 15px var(--font-sans);
  color: var(--text);
}
.sec:not(:first-child) {
  margin-top: 8px;
  padding-top: 14px;
  border-top: 1px solid var(--border);
}
.route {
  display: grid;
  grid-template-columns: 1fr 28px 1fr;
  align-items: start;
  gap: 8px;
}
.route__arrow {
  display: grid;
  place-items: center;
  height: 32px;
  margin-top: 30px;
  color: var(--accent-text);
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.grid3 {
  display: grid;
  grid-template-columns: 1.3fr 0.8fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
.types {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.type {
  height: 30px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
html.dark .type {
  background: rgba(255, 255, 255, 0.1);
}
.type:hover {
  color: var(--text);
}
html.dark .type:hover {
  background: rgba(255, 255, 255, 0.2);
}
.type--on,
html.dark .type--on {
  border-color: transparent;
  background: var(--brand-50);
  color: var(--accent-text);
}
.note {
  margin-bottom: 12px;
}
.fixed {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
  padding: 12px 14px;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
}
.fixed b {
  font-weight: 500;
  color: var(--text);
}
.fixed > .el-icon {
  color: var(--accent-text);
}
.fixed span {

  color: var(--text-muted);
}
.hint {
  margin: 4px 0 0;
  font-size: 12px;
  line-height: 1.4;
  color: var(--text-soft);
}
@media (max-width: 720px) {
  .route,
  .grid2,
  .grid3 {
    grid-template-columns: 1fr;
  }
  .route__arrow {
    display: none;
  }
}
</style>

<style>
@media (max-width: 800px) {
  .trip-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
