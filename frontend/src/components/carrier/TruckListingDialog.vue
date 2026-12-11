<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import LocationPicker from '@/components/carrier/LocationPicker.vue'
import { truckMarketApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import {
  MILEAGE_STATUSES,
  TRUCK_CONDITIONS,
  type Currency,
  type MileageStatus,
  type TransportType,
  type TripLocationPayload,
  type TruckCondition,
  type TruckListing,
  type TruckListingPayload,
  type TruckPriceType,
  type YesNoUnknown,
} from '@/types/carrier'
import { transportName } from '@/utils/carrier'

/**
 * The "quick listing" form — only the truck_listings fields. Photos and
 * documents are added afterwards in the listing's drawer.
 */
const props = defineProps<{
  /** null = closed, 'new' = post, a listing = edit. */
  target: TruckListing | 'new' | null
  types: TransportType[]
  currencies: Currency[]
  /** Pre-filled phone for a new listing (the one used last time). */
  defaultPhone?: string | null
}>()
const emit = defineEmits<{ close: []; saved: [listing: TruckListing, created: boolean] }>()

const { t } = useI18n()

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))
const thisYear = new Date().getFullYear()
const YES_NO: YesNoUnknown[] = ['ha', 'yoq', 'bilmayman']
const QUICK = ['engine_condition_quick', 'transmission_condition_quick', 'tires_condition_quick'] as const

const place = (l: TruckListing): TripLocationPayload | null =>
  l.city ? { country_id: l.country_id, state_id: l.state_id, city_id: l.city.id, latitude: l.city.latitude, longitude: l.city.longitude } : null

const blank = () => ({
  transport_type_id: null as number | null,
  brand: '',
  model: '',
  year_manufactured: null as number | null,
  year_commissioned: null as number | null,
  mileage_km: null as number | null,
  mileage_status: null as MileageStatus | null,
  vin: '',
  plate_number: '',
  plate_hidden: true,
  location: null as TripLocationPayload | null,
  price: null as number | null,
  currency_id: null as number | null,
  price_type: 'kelishiladi' as TruckPriceType,
  barter_allowed: false,
  credit_allowed: false,
  installment_allowed: false,
  contact_phone: '',
  engine_condition_quick: null as TruckCondition | null,
  transmission_condition_quick: null as TruckCondition | null,
  tires_condition_quick: null as TruckCondition | null,
  service_history_exists: null as YesNoUnknown | null,
  had_accident_quick: null as YesNoUnknown | null,
})
const form = reactive(blank())
const errors = reactive<Record<string, string>>({})
const saving = ref(false)
const pickerKey = ref(0)

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(errors)) delete errors[k]
    const l = target === 'new' ? null : target
    Object.assign(form, blank(), {
      currency_id: props.currencies.find((c) => c.code === 'USD')?.id ?? props.currencies[0]?.id ?? null,
      contact_phone: props.defaultPhone ?? '',
    })
    if (l) {
      Object.assign(form, {
        transport_type_id: l.transport_type_id,
        brand: l.brand,
        model: l.model,
        year_manufactured: l.year_manufactured,
        year_commissioned: l.year_commissioned,
        mileage_km: l.mileage_km,
        mileage_status: l.mileage_status,
        vin: l.vin ?? '',
        plate_number: l.plate_number ?? '',
        plate_hidden: l.plate_hidden,
        location: place(l),
        price: Number(l.price),
        currency_id: l.currency_id,
        price_type: l.price_type ?? 'kelishiladi',
        barter_allowed: !!l.barter_allowed,
        credit_allowed: !!l.credit_allowed,
        installment_allowed: !!l.installment_allowed,
        contact_phone: l.contact_phone ?? '',
        engine_condition_quick: l.engine_condition_quick,
        transmission_condition_quick: l.transmission_condition_quick,
        tires_condition_quick: l.tires_condition_quick,
        service_history_exists: l.service_history_exists,
        had_accident_quick: l.had_accident_quick,
      })
    }
    pickerKey.value++
  },
)

// A field's error goes away as soon as the field is changed.
watch(
  () => ({ ...form }),
  (now, before) => {
    for (const k of Object.keys(now) as (keyof typeof now)[]) {
      if (now[k] !== before[k]) delete errors[k]
    }
  },
)

function validate(): boolean {
  for (const k of Object.keys(errors)) delete errors[k]
  const need = t('carrier.truck.form.rules.required')
  if (!form.transport_type_id) errors.transport_type_id = need
  if (!form.brand.trim()) errors.brand = need
  if (!form.model.trim()) errors.model = need
  if (!form.year_manufactured) errors.year_manufactured = need
  if (form.year_commissioned && form.year_manufactured && form.year_commissioned < form.year_manufactured) errors.year_commissioned = t('carrier.truck.form.rules.commissioned')
  if (form.mileage_km == null) errors.mileage_km = need
  if (!form.location) errors.location = t('carrier.truck.form.rules.city')
  if (form.price == null) errors.price = need
  if (!form.currency_id) errors.currency_id = need
  if (!/^\+?[\d\s()-]{7,20}$/.test(form.contact_phone.trim())) errors.contact_phone = t('carrier.truck.form.rules.phone')
  if (form.vin && form.vin.trim().length > 17) errors.vin = t('carrier.truck.form.rules.vin')
  return !Object.keys(errors).length
}

async function submit(): Promise<void> {
  if (!validate()) return
  saving.value = true
  const payload: Record<string, unknown> = {
    transport_type_id: form.transport_type_id!,
    brand: form.brand.trim(),
    model: form.model.trim(),
    year_manufactured: form.year_manufactured!,
    year_commissioned: form.year_commissioned || null,
    vin: form.vin.trim().toUpperCase() || null,
    plate_number: form.plate_number.trim().toUpperCase() || null,
    plate_hidden: form.plate_hidden,
    country_id: form.location!.country_id,
    state_id: form.location!.state_id ?? null,
    city_id: form.location!.city_id,
    price: form.price!,
    currency_id: form.currency_id!,
    price_type: form.price_type,
    barter_allowed: form.barter_allowed,
    credit_allowed: form.credit_allowed,
    installment_allowed: form.installment_allowed,
    contact_phone: form.contact_phone.trim(),
    mileage_km: form.mileage_km!,
    mileage_status: form.mileage_status,
    service_history_exists: form.service_history_exists,
    engine_condition_quick: form.engine_condition_quick,
    transmission_condition_quick: form.transmission_condition_quick,
    tires_condition_quick: form.tires_condition_quick,
    had_accident_quick: form.had_accident_quick,
  }
  // On update these enums may be left out but not nulled.
  if (editing.value) for (const k of ['mileage_status', 'service_history_exists', 'had_accident_quick']) if (payload[k] == null) delete payload[k]
  try {
    const saved = editing.value
      ? await truckMarketApi.update(editing.value.id, payload as Partial<TruckListingPayload>)
      : await truckMarketApi.create(payload as unknown as TruckListingPayload)
    ElMessage.success(t(editing.value ? 'carrier.truck.form.updated' : 'carrier.truck.form.created'))
    emit('saved', saved, !editing.value)
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[/^(country|state|city)_id$/.test(f) ? 'location' : f] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="open"
    :title="editing ? $t('carrier.truck.form.edit_title') : $t('carrier.truck.form.new_title')"
    width="780px"
    align-center
    class="truck-dialog"
    @close="emit('close')"
  >
    <el-form label-position="top" @submit.prevent>
      <h4 class="sec">{{ $t('carrier.truck.form.truck') }}</h4>
      <el-form-item :label="$t('carrier.truck.drawer.f.transport_type')" :error="errors.transport_type_id" required>
        <div class="chips">
          <button
            v-for="tt in types"
            :key="tt.id"
            type="button"
            class="chip"
            :class="{ 'chip--on': form.transport_type_id === tt.id }"
            @click="form.transport_type_id = tt.id"
          >
            {{ transportName(tt) }}
          </button>
        </div>
      </el-form-item>
      <div class="grid2">
        <el-form-item :label="$t('carrier.truck.form.brand')" :error="errors.brand" required>
          <el-input v-model="form.brand" maxlength="60" :placeholder="$t('carrier.truck.form.brand_ph')" />
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.form.model')" :error="errors.model" required>
          <el-input v-model="form.model" maxlength="100" :placeholder="$t('carrier.truck.form.model_ph')" />
        </el-form-item>
      </div>
      <div class="grid3">
        <el-form-item :label="$t('carrier.truck.drawer.f.year')" :error="errors.year_manufactured" required>
          <el-input-number v-model="form.year_manufactured" :min="1970" :max="thisYear" :controls="false" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.form.year_commissioned')" :error="errors.year_commissioned">
          <el-input-number v-model="form.year_commissioned" :min="1970" :max="thisYear" :controls="false" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.form.mileage')" :error="errors.mileage_km" required>
          <el-input-number v-model="form.mileage_km" :min="0" :step="10000" :controls="false" class="full" />
        </el-form-item>
      </div>
      <div class="grid3">
        <el-form-item :label="$t('carrier.truck.drawer.f.mileage_status')" :error="errors.mileage_status">
          <el-select v-model="form.mileage_status" clearable class="full">
            <el-option v-for="m in MILEAGE_STATUSES" :key="m" :value="m" :label="$t(`carrier.truck.mileage_statuses.${m}`)" />
          </el-select>
        </el-form-item>
        <el-form-item label="VIN" :error="errors.vin">
          <el-input v-model="form.vin" maxlength="17" class="upper" />
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.drawer.f.plate')" :error="errors.plate_number">
          <el-input v-model="form.plate_number" maxlength="20" class="upper" />
        </el-form-item>
      </div>
      <el-checkbox v-model="form.plate_hidden">{{ $t('carrier.truck.form.plate_hidden') }}</el-checkbox>

      <h4 class="sec">{{ $t('carrier.truck.form.where') }}</h4>
      <el-form-item :label="$t('carrier.truck.drawer.f.location')" required>
        <LocationPicker :key="pickerKey" v-model="form.location" no-address :error="errors.location" />
      </el-form-item>

      <h4 class="sec">{{ $t('carrier.truck.form.price_block') }}</h4>
      <div class="grid3">
        <el-form-item :label="$t('carrier.truck.f_price')" :error="errors.price" required>
          <el-input-number v-model="form.price" :min="0" :step="1000" :controls="false" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.currency')" :error="errors.currency_id" required>
          <el-select v-model="form.currency_id" filterable class="full">
            <el-option v-for="c in currencies" :key="c.id" :value="c.id" :label="c.code" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.form.price_type')">
          <el-radio-group v-model="form.price_type">
            <el-radio-button v-for="p in (['kelishiladi', 'qatiy'] as const)" :key="p" :value="p">{{ $t(`carrier.truck.price_types.${p}`) }}</el-radio-button>
          </el-radio-group>
        </el-form-item>
      </div>
      <div class="checks">
        <el-checkbox v-model="form.barter_allowed">{{ $t('carrier.truck.terms.barter_allowed') }}</el-checkbox>
        <el-checkbox v-model="form.credit_allowed">{{ $t('carrier.truck.terms.credit_allowed') }}</el-checkbox>
        <el-checkbox v-model="form.installment_allowed">{{ $t('carrier.truck.terms.installment_allowed') }}</el-checkbox>
      </div>
      <el-form-item :label="$t('carrier.truck.form.phone')" :error="errors.contact_phone" required class="phone">
        <el-input v-model="form.contact_phone" maxlength="20" placeholder="+998 90 123 45 67" />
        <p class="hint">{{ $t('carrier.truck.form.phone_hint') }}</p>
      </el-form-item>

      <h4 class="sec">{{ $t('carrier.truck.drawer.condition') }}</h4>
      <div class="grid3">
        <el-form-item v-for="k in QUICK" :key="k" :label="$t(`carrier.truck.drawer.f.${k}`)">
          <el-select v-model="form[k]" clearable class="full">
            <el-option v-for="c in TRUCK_CONDITIONS" :key="c" :value="c" :label="$t(`carrier.truck.values.${c}`)" />
          </el-select>
        </el-form-item>
      </div>
      <div class="grid2">
        <el-form-item :label="$t('carrier.truck.drawer.f.service_history')">
          <el-radio-group :model-value="form.service_history_exists ?? undefined" @update:model-value="(v) => (form.service_history_exists = (v as YesNoUnknown) ?? null)">
            <el-radio-button v-for="v in YES_NO" :key="v" :value="v">{{ $t(`carrier.truck.values.${v}`) }}</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item :label="$t('carrier.truck.drawer.f.had_accident')">
          <el-radio-group :model-value="form.had_accident_quick ?? undefined" @update:model-value="(v) => (form.had_accident_quick = (v as YesNoUnknown) ?? null)">
            <el-radio-button v-for="v in YES_NO" :key="v" :value="v">{{ $t(`carrier.truck.values.${v}`) }}</el-radio-button>
          </el-radio-group>
        </el-form-item>
      </div>
    </el-form>

    <template #footer>
      <span v-if="!editing" class="foot-hint">{{ $t('carrier.truck.form.next_hint') }}</span>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ editing ? $t('carrier.truck.form.save') : $t('carrier.truck.form.create') }}
      </el-button>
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
  margin-top: 16px;
  padding-top: 14px;
  border-top: 1px solid var(--border);
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chip {
  height: 30px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
html.dark .chip {
  background: rgba(255, 255, 255, 0.1);
}
.chip:hover {
  color: var(--text);
}
html.dark .chip:hover {
  background: rgba(255, 255, 255, 0.2);
}
.chip--on,
html.dark .chip--on {
  border-color: transparent;
  background: var(--brand-50);
  color: var(--accent-text);
}
.grid2 {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  column-gap: 12px;
}
.grid3 {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
.upper :deep(input) {
  text-transform: uppercase;
}
.checks {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 18px;
  margin-bottom: 12px;
}
.phone {
  max-width: 320px;
}
.hint {
  margin: 4px 0 0;
  font-size: 12px;
  line-height: 1.4;
  color: var(--text-soft);
}
.foot-hint {
  float: left;
  max-width: 50%;
  padding-top: 6px;
  text-align: left;
  font-size: 12px;
  color: var(--text-muted);
}
@media (max-width: 720px) {

  .grid2,
  .grid3 {
    grid-template-columns: 1fr;
  }
  .foot-hint {
    float: none;
    display: block;
    max-width: none;
    margin-bottom: 10px;
  }
}
</style>

<style>
@media (max-width: 820px) {
  .truck-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
