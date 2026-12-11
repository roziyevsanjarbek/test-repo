<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Right } from '@element-plus/icons-vue'
import LocationPicker from '@/components/carrier/LocationPicker.vue'
import { transportOffersApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { Currency, PaymentType, TransportOffer, TransportType, TripLocationPayload } from '@/types/carrier'
import { today, transportName } from '@/utils/carrier'

const props = defineProps<{
  /** null = closed, 'new' = post, a listing = edit. */
  target: TransportOffer | 'new' | null
  types: TransportType[]
  currencies: Currency[]
}>()
const emit = defineEmits<{ close: []; saved: [offer: TransportOffer] }>()

const { t } = useI18n()

const open = computed(() => props.target !== null)
const editing = computed(() => (props.target && props.target !== 'new' ? props.target : null))

/** The picker works in whole locations; the listing only needs the ids. */
const place = (p: TransportOffer['from']): TripLocationPayload | null =>
  p.city ? { country_id: p.country_id, state_id: p.state_id, city_id: p.city.id, latitude: p.city.latitude, longitude: p.city.longitude } : null

const form = reactive({
  from: null as TripLocationPayload | null,
  to: null as TripLocationPayload | null,
  transport_type_id: null as number | null,
  available_date: today() as string | null,
  capacity_weight: null as number | null,
  capacity_volume: null as number | null,
  has_partial_cargo: false,
  price: null as number | null,
  currency_id: null as number | null,
  advance_amount: null as number | null,
  payment_type: null as PaymentType | null,
  additional_info: '',
})
const errors = reactive<Record<string, string>>({})
const saving = ref(false)
const pickerKey = ref(0)

watch(
  () => props.target,
  (target) => {
    if (!target) return
    for (const k of Object.keys(errors)) delete errors[k]
    const o = target === 'new' ? null : target
    Object.assign(form, {
      from: o ? place(o.from) : null,
      to: o ? place(o.to) : null,
      transport_type_id: o?.transport_type?.id ?? null,
      available_date: o?.available_date ?? today(),
      capacity_weight: o?.capacity_weight != null ? Number(o.capacity_weight) : null,
      capacity_volume: o?.capacity_volume != null ? Number(o.capacity_volume) : null,
      has_partial_cargo: o?.has_partial_cargo ?? false,
      price: o?.price != null ? Number(o.price) : null,
      currency_id: o?.currency?.id ?? props.currencies.find((c) => c.code === 'UZS')?.id ?? null,
      advance_amount: o?.advance_amount != null ? Number(o.advance_amount) : null,
      payment_type: o?.payment_type ?? null,
      additional_info: o?.additional_info ?? '',
    })
    pickerKey.value++
  },
)

const disabledPast = (d: Date) => d.getTime() < Date.now() - 86400000

async function submit(): Promise<void> {
  for (const k of Object.keys(errors)) delete errors[k]
  if (!form.from) errors.from = t('carrier.tofr.dialog.rules.city')
  if (!form.to) errors.to = t('carrier.tofr.dialog.rules.city')
  if (!form.transport_type_id) errors.transport_type_id = t('carrier.tofr.dialog.rules.type')
  if (!form.available_date) errors.available_date = t('carrier.tofr.dialog.rules.date')
  if (form.price != null && !form.currency_id) errors.currency_id = t('carrier.tofr.dialog.rules.currency')
  if (form.advance_amount != null && form.price != null && form.advance_amount > form.price) errors.advance_amount = t('carrier.tofr.dialog.rules.advance')
  if (Object.keys(errors).length) return

  saving.value = true
  const payload = {
    from_country_id: form.from!.country_id,
    from_state_id: form.from!.state_id ?? null,
    from_city_id: form.from!.city_id,
    to_country_id: form.to!.country_id,
    to_state_id: form.to!.state_id ?? null,
    to_city_id: form.to!.city_id,
    transport_type_id: form.transport_type_id!,
    available_date: form.available_date!,
    capacity_weight: form.capacity_weight,
    capacity_volume: form.capacity_volume,
    has_partial_cargo: form.has_partial_cargo,
    price: form.price,
    currency_id: form.price != null ? form.currency_id : null,
    advance_amount: form.advance_amount,
    payment_type: form.payment_type,
    additional_info: form.additional_info.trim() || null,
  }
  try {
    const saved = editing.value ? await transportOffersApi.update(editing.value.id, payload) : await transportOffersApi.create(payload)
    ElMessage.success(t(editing.value ? 'carrier.tofr.dialog.updated' : 'carrier.tofr.dialog.created'))
    emit('saved', saved)
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[f.replace(/^(from|to)_.*/, '$1')] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    :model-value="open"
    :title="editing ? $t('carrier.tofr.dialog.edit_title') : $t('carrier.tofr.dialog.new_title')"
    width="740px"
    align-center
    class="tofr-dialog"
    @close="emit('close')"
  >
    <el-form label-position="top" @submit.prevent>
      <h4 class="sec">{{ $t('carrier.tofr.dialog.route') }}</h4>
      <div class="route">
        <el-form-item :label="$t('carrier.tofr.dialog.from')" required>
          <LocationPicker :key="`f${pickerKey}`" v-model="form.from" :error="errors.from" />
        </el-form-item>
        <span class="route__arrow"><el-icon><Right /></el-icon></span>
        <el-form-item :label="$t('carrier.tofr.dialog.to')" required>
          <LocationPicker :key="`t${pickerKey}`" v-model="form.to" :error="errors.to" />
        </el-form-item>
      </div>

      <h4 class="sec">{{ $t('carrier.tofr.dialog.truck') }}</h4>
      <el-form-item :label="$t('carrier.tofr.dialog.transport_type')" :error="errors.transport_type_id" required>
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
      <div class="grid3">
        <el-form-item :label="$t('carrier.tofr.dialog.available_date')" :error="errors.available_date" required>
          <el-date-picker v-model="form.available_date" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :clearable="false" :disabled-date="disabledPast" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.tofr.dialog.weight')" :error="errors.capacity_weight">
          <el-input-number v-model="form.capacity_weight" :min="0" :step="1000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.tofr.dialog.volume')" :error="errors.capacity_volume">
          <el-input-number v-model="form.capacity_volume" :min="0" :step="5" controls-position="right" class="full" />
        </el-form-item>
      </div>
      <el-checkbox v-model="form.has_partial_cargo">{{ $t('carrier.tofr.dialog.partial') }}</el-checkbox>

      <h4 class="sec">{{ $t('carrier.tofr.dialog.price_block') }}</h4>
      <div class="grid3">
        <el-form-item :label="$t('carrier.tofr.dialog.price')" :error="errors.price">
          <el-input-number v-model="form.price" :min="0" :step="100000" controls-position="right" class="full" />
        </el-form-item>
        <el-form-item :label="$t('carrier.tofr.dialog.currency')" :error="errors.currency_id">
          <el-select v-model="form.currency_id" filterable class="full">
            <el-option v-for="c in currencies" :key="c.id" :value="c.id" :label="c.code" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.tofr.dialog.advance')" :error="errors.advance_amount">
          <el-input-number v-model="form.advance_amount" :min="0" :step="100000" controls-position="right" class="full" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.tofr.dialog.payment_type')">
        <el-radio-group :model-value="form.payment_type ?? undefined" @update:model-value="(v) => (form.payment_type = (v as PaymentType) ?? null)">
          <el-radio-button v-for="p in (['cash', 'card', 'transfer'] as const)" :key="p" :value="p">{{ $t(`carrier.tofr.pay_types.${p}`) }}</el-radio-button>
        </el-radio-group>
      </el-form-item>
      <el-form-item :label="$t('carrier.tofr.dialog.info')" :error="errors.additional_info">
        <el-input v-model="form.additional_info" type="textarea" :rows="3" maxlength="2000" show-word-limit :placeholder="$t('carrier.tofr.dialog.info_ph')" />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ editing ? $t('carrier.tofr.dialog.save') : $t('carrier.tofr.dialog.create') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): muted section labels, 6px chips. */
.sec,
html.dark .sec {
  margin: 4px 0 12px;
  font: 500 12px var(--font-sans);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.sec:not(:first-child) {
  margin-top: 14px;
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
.types {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.type {
  height: 28px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.type:hover {
  background: var(--nested-hover);
}
html.dark .type {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .type:hover {
  background: rgba(255, 255, 255, 0.2);
}
.type--on,
.type--on:hover,
html.dark .type--on,
html.dark .type--on:hover {
  border-color: transparent;
  background: var(--el-color-primary);
  color: #fff;
}
.grid3 {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
@media (max-width: 720px) {
  .route,
  .grid3 {
    grid-template-columns: 1fr;
  }
  .route__arrow {
    display: none;
  }
}
</style>

<style>
@media (max-width: 780px) {
  .tofr-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
