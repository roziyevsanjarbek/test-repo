<script setup lang="ts">
import { computed } from 'vue'
import { RefreshLeft } from '@element-plus/icons-vue'
import { SELLER_TYPES, type TruckMarketFiltersState } from '@/composables/useTruckMarketFilters'
import { transportName } from '@/utils/carrier'
import { formatMoney } from '@/utils/date'

/** The truck market's filters, applied as soon as a field changes. Used as the sidebar and inside the mobile drawer. */
const props = defineProps<{ state: TruckMarketFiltersState }>()

const s = props.state
const f = computed(() => s.filters.value)
const thisYear = new Date().getFullYear()
const YEARS = Array.from({ length: thisYear - 1980 + 1 }, (_, i) => thisYear - i)
const MILEAGES = [100_000, 200_000, 300_000, 500_000, 800_000, 1_000_000]
const activeCount = computed(() => s.chips.value.length)

/** The other end of a year range limits this one's options. */
const yearsFrom = computed(() => YEARS.filter((y) => !f.value.year_max || y <= f.value.year_max))
const yearsTo = computed(() => YEARS.filter((y) => !f.value.year_min || y >= f.value.year_min))
/** The currencies trucks are usually priced in come first. */
const COMMON = ['USD', 'UZS', 'EUR', 'RUB', 'KZT']
const currencyOptions = computed(() =>
  [...s.currencies.value].sort((a, b) => {
    const ia = COMMON.indexOf(a.code)
    const ib = COMMON.indexOf(b.code)
    return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib) || a.code.localeCompare(b.code)
  }),
)
const sortedTypes = computed(() => [...s.types.value].sort((a, b) => transportName(a).localeCompare(transportName(b))))
</script>

<template>
  <div class="panel">
    <header class="panel__head">
      <b>{{ $t('carrier.truck.filters') }}</b>
      <el-button v-if="activeCount" text type="primary" size="small" :icon="RefreshLeft" @click="s.reset()">{{ $t('carrier.truck.reset_short') }}</el-button>
    </header>

    <section class="group">
      <label>{{ $t('carrier.truck.drawer.f.transport_type') }}</label>
      <el-select
        :model-value="f.transport_type_id"
        filterable
        clearable
        :placeholder="$t('carrier.truck.all_types')"
        class="full"
        popper-class="truck-type-popper"
        @update:model-value="(v: number | '') => s.set('type', v || undefined)"
      >
        <el-option v-for="tt in sortedTypes" :key="tt.id" :value="tt.id" :label="transportName(tt)">
          <div class="type-opt">
            <img v-if="tt.image_url" :src="tt.image_url" alt="" loading="lazy" @error="(e) => ((e.target as HTMLImageElement).style.visibility = 'hidden')" />
            <span>{{ transportName(tt) }}</span>
          </div>
        </el-option>
      </el-select>
    </section>

    <section class="group">
      <label>{{ $t('carrier.truck.f_price') }}</label>
      <div class="pair">
        <el-input-number
          :model-value="f.price_min"
          :min="0"
          :step="1000"
          :controls="false"
          :placeholder="$t('carrier.truck.from')"
          @change="(v: number | undefined) => s.set('price_min', v || undefined)"
        />
        <span class="dash">–</span>
        <el-input-number
          :model-value="f.price_max"
          :min="0"
          :step="1000"
          :controls="false"
          :placeholder="$t('carrier.truck.to')"
          @change="(v: number | undefined) => s.set('price_max', v || undefined)"
        />
      </div>
      <el-select
        :model-value="f.currency_id"
        filterable
        clearable
        :placeholder="$t('carrier.truck.any_currency_full')"
        class="full"
        @update:model-value="(v: number | '') => s.set('currency', v || undefined)"
      >
        <el-option v-for="c in currencyOptions" :key="c.id" :value="c.id" :label="c.code">
          <span class="cur"><b>{{ c.code }}</b><em>{{ c.name }}</em></span>
        </el-option>
      </el-select>
    </section>

    <section class="group">
      <label>{{ $t('carrier.truck.f_year') }}</label>
      <div class="pair">
        <el-select :model-value="f.year_min" clearable filterable :placeholder="$t('carrier.truck.from')" @update:model-value="(v: number | '') => s.set('year_min', v || undefined)">
          <el-option v-for="y in yearsFrom" :key="y" :value="y" :label="String(y)" />
        </el-select>
        <span class="dash">–</span>
        <el-select :model-value="f.year_max" clearable filterable :placeholder="$t('carrier.truck.to')" @update:model-value="(v: number | '') => s.set('year_max', v || undefined)">
          <el-option v-for="y in yearsTo" :key="y" :value="y" :label="String(y)" />
        </el-select>
      </div>
    </section>

    <section class="group">
      <label>{{ $t('carrier.truck.f_mileage') }}</label>
      <el-select :model-value="f.mileage_max" clearable :placeholder="$t('carrier.truck.any_mileage')" class="full" @update:model-value="(v: number | '') => s.set('mileage_max', v || undefined)">
        <el-option v-for="m in MILEAGES" :key="m" :value="m" :label="$t('carrier.truck.mileage_upto', { km: formatMoney(m) })" />
      </el-select>
    </section>

    <section class="group">
      <label>{{ $t('carrier.truck.drawer.f.location') }}</label>
      <el-select
        :model-value="f.country_id"
        filterable
        clearable
        :placeholder="$t('carrier.truck.any_country')"
        class="full"
        @update:model-value="(v: number | '') => s.set('country', v || undefined)"
      >
        <el-option v-for="c in s.countries.value" :key="c.id" :value="c.id" :label="c.name" />
      </el-select>
      <el-select
        :model-value="f.city_id"
        filterable
        remote
        clearable
        :remote-method="(text: string) => s.loadCities(text || undefined)"
        :loading="s.citiesLoading.value"
        :disabled="!f.country_id"
        :placeholder="f.country_id ? $t('carrier.truck.any_city') : $t('carrier.truck.country_first')"
        class="full"
        @update:model-value="(v: number | '') => s.set('city', v || undefined)"
      >
        <el-option v-for="c in s.cities.value" :key="c.id" :value="c.id" :label="c.name" />
      </el-select>
    </section>

    <section class="group">
      <label>{{ $t('carrier.truck.seller') }}</label>
      <div class="sellers">
        <button type="button" class="seg" :class="{ 'seg--on': !f.seller_type }" @click="s.set('seller', undefined)">{{ $t('carrier.truck.all') }}</button>
        <button v-for="st in SELLER_TYPES" :key="st" type="button" class="seg" :class="{ 'seg--on': f.seller_type === st }" @click="s.set('seller', st)">
          {{ $t(`carrier.truck.seller_types_short.${st}`) }}
        </button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.panel {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.panel__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 24px;
  font-size: 15px;
}
.panel__head b {
  font-weight: 500;
}

.group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.group label {
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.full {
  width: 100%;
}
.pair {
  display: grid;
  grid-template-columns: 1fr 12px 1fr;
  align-items: center;
  gap: 4px;
}
.pair .el-input-number,
.pair .el-select {
  width: 100%;
}
.pair :deep(.el-input__inner) {
  text-align: left;
}
.dash {
  text-align: center;
  color: var(--text-soft);
}
.cur {
  display: flex;
  gap: 8px;
}
.cur em {
  font-style: normal;
  color: var(--text-muted);
}
.type-opt {
  display: flex;
  align-items: center;
  gap: 10px;
}
.type-opt img {
  width: 42px;
  height: 26px;
  object-fit: contain;
}
.sellers {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
}
.seg {
  height: 32px;
  padding: 0 8px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
html.dark .seg {
  background: rgba(255, 255, 255, 0.1);
}
.seg:hover {
  color: var(--text);
}
html.dark .seg:hover {
  background: rgba(255, 255, 255, 0.2);
}
.seg--on,
html.dark .seg--on {
  border-color: transparent;
  background: var(--brand-50);
  color: var(--accent-text);
}

</style>

<style>
.truck-type-popper .el-select-dropdown__item {
  height: auto;
  padding-top: 4px;
  padding-bottom: 4px;
}
</style>
