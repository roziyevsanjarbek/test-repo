<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Aim, ArrowRight, Close, List, MapLocation, RefreshRight, Search, Warning } from '@element-plus/icons-vue'
import { fuelStationsApi } from '@/api/carrier'
import { useQueryState } from '@/composables/useQueryState'
import { countryName } from '@/components/carrier/checkpoints/load'
import FuelBadges from '@/components/carrier/fuel/FuelBadges.vue'
import FuelStationDrawer from '@/components/carrier/fuel/FuelStationDrawer.vue'
import FuelStationsMap from '@/components/carrier/fuel/FuelStationsMap.vue'
import { FUEL_COLOR, formatKm, stationTitle } from '@/components/carrier/fuel/fuel'
import { FUEL_GROUPS, type FuelGroup, type FuelMapPoint, type FuelStationRow, type FuelStationSummary, type Page } from '@/types/carrier'
import { formatDate } from '@/utils/date'

const { t, locale } = useI18n()
const { get: q, set: setQuery } = useQueryState()

/* ---------- URL state ---------- */
const RADII = [10, 25, 50, 100, 250]
const view = computed(() => (q('view') === 'list' ? 'list' : 'map'))
const country = computed(() => q('country') ?? undefined)
const fuel = computed(() => (FUEL_GROUPS.includes(q('fuel') as FuelGroup) ? (q('fuel') as FuelGroup) : undefined))
const brand = computed(() => q('brand') ?? undefined)
const near = computed(() => q('near') === '1')
const radius = computed(() => RADII.find((r) => String(r) === q('radius')) ?? 50)
const pageNo = computed(() => Math.max(1, Number(q('page') ?? 1) || 1))
const openId = computed(() => (q('open') ? Number(q('open')) : null))
const search = ref(q('q') ?? '')
let searchTimer: number | undefined
watch(search, (v) => {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => setQuery({ q: v.trim() || undefined, page: undefined }), 300)
})
const mapFilters = computed(() => ({ country: country.value, fuel: fuel.value, brand: brand.value }))

/* ---------- summary ---------- */
const summary = ref<FuelStationSummary | null>(null)
const summaryFailed = ref(false)
async function loadSummary(): Promise<void> {
  try {
    summary.value = await fuelStationsApi.summary()
    summaryFailed.value = false
  } catch {
    summaryFailed.value = true
  }
}
onMounted(loadSummary)

const fuelCount = (g: FuelGroup) => summary.value?.fuels.find((f) => f.key === g)?.count ?? 0
const pctOfInfo = (n: number) => (summary.value?.with_fuels ? Math.round((n / summary.value.with_fuels) * 100) : 0)
const maxCountry = computed(() => Math.max(1, ...(summary.value?.countries ?? []).map((c) => c.total)))
const maxFuel = computed(() => Math.max(1, ...(summary.value?.fuels ?? []).map((f) => f.count)))
const maxBrand = computed(() => Math.max(1, ...(summary.value?.brands ?? []).map((b) => b.count)))
const bar = (n: number, max: number) => `${Math.max(2, Math.round((n / max) * 100))}%`

/* ---------- position ---------- */
const me = ref<{ lat: number; lng: number } | null>(null)
const locating = ref(false)
function locate(): void {
  if (!('geolocation' in navigator)) {
    ElMessage.warning(t('carrier.fuel.near.unsupported'))
    return
  }
  locating.value = true
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      me.value = { lat: pos.coords.latitude, lng: pos.coords.longitude }
      locating.value = false
      setQuery({ near: 1, country: undefined, page: undefined })
    },
    () => {
      locating.value = false
      setQuery({ near: undefined })
      ElMessage.warning(t('carrier.fuel.near.denied'))
    },
    { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
  )
}
function clearNear(): void {
  me.value = null
  setQuery({ near: undefined, radius: undefined, page: undefined })
}
// A shared link with ?near=1 asks for the position again — it is never put in the URL.
onMounted(() => near.value && !me.value && locate())

/* ---------- table ---------- */
const list = ref<Page<FuelStationRow> | null>(null)
const listLoading = ref(false)
const listFailed = ref(false)
async function loadList(): Promise<void> {
  if (view.value !== 'list' || (near.value && !me.value)) return
  listLoading.value = true
  try {
    list.value = await fuelStationsApi.list({
      search: q('q') || undefined,
      country: country.value,
      fuel: fuel.value,
      brand: brand.value,
      page: pageNo.value,
      ...(near.value && me.value ? { lat: me.value.lat, lng: me.value.lng, radius_km: radius.value } : {}),
    })
    listFailed.value = false
  } catch {
    listFailed.value = true
  } finally {
    listLoading.value = false
  }
}
watch(() => [view.value, q('q'), country.value, fuel.value, brand.value, pageNo.value, near.value, radius.value, me.value], loadList, { immediate: true })

/* ---------- map side list ---------- */
const inView = ref<Extract<FuelMapPoint, { type: 'station' }>[]>([])
const inViewTotal = ref(0)
const mapBusy = ref(false)
function onPoints(stations: Extract<FuelMapPoint, { type: 'station' }>[], total: number): void {
  inView.value = [...stations].sort((a, b) => Number(!stationTitle(a)) - Number(!stationTitle(b)) || (stationTitle(a) ?? '').localeCompare(stationTitle(b) ?? ''))
  inViewTotal.value = total
}

/* ---------- selection ---------- */
const mapRef = ref<InstanceType<typeof FuelStationsMap> | null>(null)
const open = (id: number) => setQuery({ open: id })
function showOnMap(lat: number, lng: number): void {
  setQuery({ view: undefined })
  // The map may only be mounting now; give it a frame.
  window.setTimeout(() => mapRef.value?.focus(lat, lng), view.value === 'map' ? 0 : 600)
}

const nameOf = (code?: string | null, fallback?: string | null) => countryName(code, locale.value, fallback)
const fmt = (n: number) => n.toLocaleString('ru-RU')
const brandOptions = computed(() => {
  const list = (summary.value?.brands ?? []).map((b) => b.brand)
  return brand.value && !list.includes(brand.value) ? [brand.value, ...list] : list
})
const anyFilter = computed(() => !!(country.value || fuel.value || brand.value || q('q') || near.value))
function resetFilters(): void {
  search.value = ''
  me.value = null
  setQuery({ country: undefined, fuel: undefined, brand: undefined, q: undefined, near: undefined, radius: undefined, page: undefined })
}
</script>

<template>
  <div class="fsv">
    <!-- header -->
    <section class="hello">
      <div>
        <p class="hello__date">{{ summary?.synced_at ? $t('carrier.fuel.synced', { date: formatDate(summary.synced_at) }) : ' ' }}</p>
        <h2>{{ $t('carrier.fuel.title') }}</h2>
        <p class="hello__sub">{{ $t('carrier.fuel.subtitle') }}</p>
      </div>
      <div class="hello__side">
        <button v-if="!near" type="button" class="btn btn--primary" :disabled="locating" @click="locate">
          <el-icon :class="{ spin: locating }"><Aim /></el-icon>{{ $t('carrier.fuel.near.button') }}
        </button>
        <span v-else class="near-on">
          <el-icon><Aim /></el-icon>{{ $t('carrier.fuel.near.active') }}
          <el-select :model-value="radius" size="small" class="near-on__radius" @update:model-value="(r: number) => setQuery({ radius: r === 50 ? undefined : r, page: undefined })">
            <el-option v-for="r in RADII" :key="r" :value="r" :label="$t('carrier.fuel.near.radius', { n: r })" />
          </el-select>
          <button type="button" class="near-on__x" :aria-label="$t('carrier.fuel.close')" @click="clearNear"><el-icon><Close /></el-icon></button>
        </span>
      </div>
    </section>

    <div v-if="summaryFailed" class="card failed">
      <el-icon :size="28"><Warning /></el-icon>
      <b>{{ $t('carrier.fuel.error') }}</b>
      <el-button :icon="RefreshRight" @click="loadSummary">{{ $t('carrier.fuel.retry') }}</el-button>
    </div>

    <!-- KPI tiles -->
    <section class="kpis">
      <div class="kpi">
        <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--green"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M5 3h8a1 1 0 0 1 1 1v7h1a2 2 0 0 1 2 2v4a1 1 0 0 0 2 0V9.4l-2.3-2.3 1.4-1.4L21 8.6V17a3 3 0 0 1-6 0v-4h-1v7H4V4a1 1 0 0 1 1-1zm1 2v5h6V5H6z" /></svg></i>{{ $t('carrier.fuel.kpi.total') }}</span>
        <el-skeleton v-if="!summary" :rows="1" animated />
        <template v-else>
          <span class="kpi__value">{{ fmt(summary.total) }}</span>
          <span class="kpi__sub">{{ $t('carrier.fuel.kpi.total_sub', { n: summary.countries.length, m: fmt(summary.named) }) }}</span>
        </template>
      </div>
      <button v-for="g in (['diesel', 'lpg', 'adblue'] as FuelGroup[])" :key="g" type="button" class="kpi kpi--btn" :class="{ 'kpi--on': fuel === g }" @click="setQuery({ fuel: fuel === g ? undefined : g, page: undefined })">
        <span class="kpi__label"><i class="kpi__dot" :style="{ background: FUEL_COLOR[g] }" />{{ $t(`carrier.fuel.kpi.${g}`) }}</span>
        <el-skeleton v-if="!summary" :rows="1" animated />
        <template v-else>
          <span class="kpi__value">{{ fmt(fuelCount(g)) }}</span>
          <span class="kpi__sub">
            <template v-if="g === 'lpg'">{{ $t('carrier.fuel.kpi.lpg_sub', { n: fmt(fuelCount('methane')) }) }}</template>
            <template v-else-if="g === 'adblue'">{{ $t('carrier.fuel.kpi.adblue_sub') }}</template>
            <template v-else>{{ $t('carrier.fuel.kpi.share', { n: pctOfInfo(fuelCount(g)) }) }}</template>
          </span>
          <span class="meter"><i :style="{ width: `${pctOfInfo(fuelCount(g))}%`, background: FUEL_COLOR[g] }" /></span>
        </template>
      </button>
    </section>

    <!-- statistics -->
    <section class="stats">
      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.fuel.stats.countries') }}</h3>
          <p>{{ $t('carrier.fuel.stats.countries_sub') }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <ul v-else class="bars">
          <li v-for="c in summary.countries" :key="c.code">
            <button type="button" class="brow" :class="{ 'brow--on': country === c.code }" @click="setQuery({ country: country === c.code ? undefined : c.code, near: undefined, page: undefined })">
              <span class="brow__label"><img v-if="c.flag" :src="c.flag" alt="" class="flag flag--sm" />{{ nameOf(c.code, c.name) }}</span>
              <span class="brow__bar"><i :style="{ width: bar(c.total, maxCountry) }" /></span>
              <b class="brow__num">{{ fmt(c.total) }}</b>
              <small class="brow__extra">{{ $t('carrier.fuel.stats.diesel_n', { n: fmt(c.fuels.diesel) }) }}</small>
            </button>
          </li>
        </ul>
      </article>

      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.fuel.stats.fuels') }}</h3>
          <p v-if="summary">{{ $t('carrier.fuel.stats.fuels_sub', { n: fmt(summary.with_fuels), m: fmt(summary.total) }) }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <ul v-else class="bars">
          <li v-for="f in summary.fuels" :key="f.key">
            <button type="button" class="brow brow--fuel" :class="{ 'brow--on': fuel === f.key }" @click="setQuery({ fuel: fuel === f.key ? undefined : f.key, page: undefined })">
              <span class="brow__label"><i class="dot" :style="{ background: FUEL_COLOR[f.key] }" />{{ $t(`carrier.fuel.groups.${f.key}`) }}</span>
              <span class="brow__bar"><i :style="{ width: f.count ? bar(f.count, maxFuel) : '0', background: FUEL_COLOR[f.key] }" /></span>
              <b class="brow__num">{{ fmt(f.count) }}</b>
              <small class="brow__extra">{{ pctOfInfo(f.count) }}%</small>
            </button>
          </li>
        </ul>
      </article>

      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.fuel.stats.brands') }}</h3>
          <p>{{ $t('carrier.fuel.stats.brands_sub') }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <ol v-else class="bars">
          <li v-for="(b, i) in summary.brands.slice(0, 10)" :key="b.brand">
            <button type="button" class="brow brow--brand" :class="{ 'brow--on': brand === b.brand }" @click="setQuery({ brand: brand === b.brand ? undefined : b.brand, page: undefined })">
              <span class="brow__label"><span class="rank">{{ i + 1 }}</span>{{ b.brand }}</span>
              <span class="brow__bar"><i :style="{ width: bar(b.count, maxBrand) }" /></span>
              <b class="brow__num">{{ fmt(b.count) }}</b>
            </button>
          </li>
        </ol>
      </article>
    </section>

    <!-- map / table -->
    <section class="card board">
      <div class="toolbar">
        <div class="seg" role="tablist">
          <button type="button" role="tab" :aria-selected="view === 'map'" class="seg__btn" :class="{ 'seg__btn--on': view === 'map' }" @click="setQuery({ view: undefined })">
            <el-icon><MapLocation /></el-icon>{{ $t('carrier.fuel.view.map') }}
          </button>
          <button type="button" role="tab" :aria-selected="view === 'list'" class="seg__btn" :class="{ 'seg__btn--on': view === 'list' }" @click="setQuery({ view: 'list' })">
            <el-icon><List /></el-icon>{{ $t('carrier.fuel.view.list') }}
          </button>
        </div>
        <div class="toolbar__right">
          <el-input v-if="view === 'list'" v-model="search" :prefix-icon="Search" clearable :placeholder="$t('carrier.fuel.search')" class="search" />
          <el-select
            :model-value="brand"
            filterable
            allow-create
            clearable
            default-first-option
            :placeholder="$t('carrier.fuel.brand')"
            class="brand"
            @update:model-value="(v: string) => setQuery({ brand: v || undefined, page: undefined })"
          >
            <el-option v-for="b in brandOptions" :key="b" :value="b" :label="b" />
          </el-select>
        </div>
      </div>

      <div class="chips">
        <button type="button" class="chip" :class="{ 'chip--on': !country }" @click="setQuery({ country: undefined, page: undefined })">
          {{ $t('carrier.fuel.all_countries') }}
        </button>
        <button
          v-for="c in summary?.countries ?? []"
          :key="c.code"
          type="button"
          class="chip"
          :class="{ 'chip--on': country === c.code }"
          @click="setQuery({ country: country === c.code ? undefined : c.code, near: undefined, page: undefined })"
        >
          <img v-if="c.flag" :src="c.flag" alt="" class="flag" />{{ nameOf(c.code, c.name) }}<small>{{ fmt(c.total) }}</small>
        </button>
      </div>

      <div class="fuels">
        <button type="button" class="fuel" :class="{ 'fuel--on': !fuel }" @click="setQuery({ fuel: undefined, page: undefined })">{{ $t('carrier.fuel.any_fuel') }}</button>
        <button
          v-for="g in FUEL_GROUPS"
          :key="g"
          type="button"
          class="fuel"
          :class="{ 'fuel--on': fuel === g }"
          @click="setQuery({ fuel: fuel === g ? undefined : g, page: undefined })"
        >
          <i :style="{ background: FUEL_COLOR[g] }" />{{ $t(`carrier.fuel.groups.${g}`) }}
        </button>
        <button v-if="anyFilter" type="button" class="reset" @click="resetFilters">{{ $t('carrier.fuel.reset') }}</button>
      </div>

      <!-- map + what is in view -->
      <div v-if="view === 'map'" class="split">
        <FuelStationsMap
          ref="mapRef"
          :filters="mapFilters"
          :selected="openId"
          :me="near ? me : null"
          class="split__map"
          @select="open"
          @points="onPoints"
          @loading="(b: boolean) => (mapBusy = b)"
        />
        <aside class="side">
          <p class="side__head">
            <span>{{ $t('carrier.fuel.in_view', { n: fmt(inViewTotal) }) }}</span>
            <span v-if="mapBusy" class="side__busy" />
          </p>
          <ol v-if="inView.length" class="side__list">
            <li v-for="s in inView.slice(0, 80)" :key="s.id">
              <button type="button" class="srow" :class="{ 'srow--on': openId === s.id }" @click="open(s.id)">
                <span class="srow__icon"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M5 3h8a1 1 0 0 1 1 1v7h1a2 2 0 0 1 2 2v4a1 1 0 0 0 2 0V9.4l-2.3-2.3 1.4-1.4L21 8.6V17a3 3 0 0 1-6 0v-4h-1v7H4V4a1 1 0 0 1 1-1zm1 2v5h6V5H6z" /></svg></span>
                <span class="srow__main">
                  <span class="srow__name" :class="{ none: !stationTitle(s) }">{{ stationTitle(s) ?? $t('carrier.fuel.unnamed') }}</span>
                  <span v-if="s.brand && s.name && s.brand !== s.name" class="srow__meta">{{ s.brand }}</span>
                </span>
                <el-icon class="srow__go"><ArrowRight /></el-icon>
              </button>
            </li>
          </ol>
          <div v-else class="side__hint">
            <el-icon :size="26"><MapLocation /></el-icon>
            <p>{{ inViewTotal ? $t('carrier.fuel.zoom_in') : $t('carrier.fuel.empty') }}</p>
          </div>
        </aside>
      </div>

      <!-- stations table -->
      <div v-else class="table-wrap">
        <div v-if="near && !me" class="pad muted">{{ $t('carrier.fuel.near.waiting') }}</div>
        <el-skeleton v-else-if="listLoading && !list" :rows="8" animated class="pad" />
        <div v-else-if="listFailed" class="failed">
          <b>{{ $t('carrier.fuel.error') }}</b>
          <el-button :icon="RefreshRight" @click="loadList">{{ $t('carrier.fuel.retry') }}</el-button>
        </div>
        <template v-else-if="list">
          <table v-if="list.items.length" class="tbl" :class="{ busy: listLoading }">
            <thead>
              <tr>
                <th>{{ $t('carrier.fuel.col.station') }}</th>
                <th class="c-hide-sm">{{ $t('carrier.fuel.col.country') }}</th>
                <th>{{ $t('carrier.fuel.col.fuels') }}</th>
                <th class="c-hide-md">{{ $t('carrier.fuel.col.address') }}</th>
                <th v-if="near" class="c-num">{{ $t('carrier.fuel.col.distance') }}</th>
                <th class="c-go" />
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in list.items" :key="row.id" :class="{ on: openId === row.id }" tabindex="0" @click="open(row.id)" @keydown.enter="open(row.id)">
                <td>
                  <span class="st">
                    <span class="st__icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M5 3h8a1 1 0 0 1 1 1v7h1a2 2 0 0 1 2 2v4a1 1 0 0 0 2 0V9.4l-2.3-2.3 1.4-1.4L21 8.6V17a3 3 0 0 1-6 0v-4h-1v7H4V4a1 1 0 0 1 1-1zm1 2v5h6V5H6z" /></svg></span>
                    <span class="st__text">
                      <b :class="{ none: !stationTitle(row) }">{{ stationTitle(row) ?? $t('carrier.fuel.unnamed') }}</b>
                      <small v-if="row.brand && row.name && row.brand !== row.name">{{ row.brand }}</small>
                    </span>
                  </span>
                </td>
                <td class="c-hide-sm">
                  <span class="ctry"><img v-if="row.country?.flag" :src="row.country.flag" alt="" class="flag flag--sm" />{{ nameOf(row.country?.code, row.country?.name) }}</span>
                </td>
                <td><FuelBadges :fuels="row.fuels" /></td>
                <td class="c-hide-md muted addr">{{ row.address || `${row.latitude.toFixed(4)}, ${row.longitude.toFixed(4)}` }}</td>
                <td v-if="near" class="c-num"><b>{{ formatKm(row.distance_km) }}</b></td>
                <td class="c-go"><el-icon><ArrowRight /></el-icon></td>
              </tr>
            </tbody>
          </table>
          <p v-else class="empty">{{ near ? $t('carrier.fuel.near.none', { n: radius }) : $t('carrier.fuel.empty') }}</p>
          <footer v-if="list.items.length" class="pager">
            <span class="muted">{{ $t('carrier.fuel.found', { n: fmt(list.pagination.total) }) }}</span>
            <el-pagination
              v-if="list.pagination.last_page > 1"
              :current-page="list.pagination.current_page"
              :page-size="list.pagination.per_page"
              :total="list.pagination.total"
              layout="prev, pager, next"
              :pager-count="5"
              background
              @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
            />
          </footer>
        </template>
      </div>
    </section>

    <FuelStationDrawer :id="openId" @close="setQuery({ open: undefined })" @open="open" @show="showOnMap" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, accent bars. */
.fsv {
  --fs-c1: var(--chart-1);
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

/* ---------- header ---------- */
.hello {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 4px;
}
.hello__date {
  margin: 0 0 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--accent-text);
}
.hello h2 {
  margin: 0;
  font-size: 24px;
  line-height: 1.25;
  font-weight: 500;
}
.hello__sub {
  margin: 4px 0 0;
  max-width: 640px;
  font-size: 14px;
  color: var(--text-muted);
}
.hello__side {
  display: flex;
  align-items: center;
  gap: 8px;
}
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font: 500 14px var(--font-sans);
  white-space: nowrap;
  cursor: pointer;
}
html.dark .btn {
  background: rgba(255, 255, 255, 0.1);
}
.btn--primary,
html.dark .btn--primary {
  border-color: transparent;
  color: #fff;
  background: var(--el-color-primary);
}
.btn--primary:hover,
html.dark .btn--primary:hover {
  background: color-mix(in srgb, var(--el-color-primary) 90%, transparent);
}
.btn:disabled {
  opacity: 0.7;
  cursor: progress;
}
.spin {
  animation: spin 1s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
.near-on {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 34px;
  padding: 0 4px 0 12px;
  border-radius: 6px;
  background: var(--brand-50);
  color: var(--accent-text);
  font-weight: 500;
  font-size: 13px;
}
.near-on__radius {
  width: 104px;
}
.near-on__x {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: inherit;
  cursor: pointer;
}
.near-on__x:hover {
  background: var(--surface);
}
html.dark .near-on__x:hover {
  background: rgba(255, 255, 255, 0.1);
}

/* ---------- cards ---------- */
.card {
  min-width: 0;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.failed {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 40px 20px;
  color: var(--text-muted);
}
.failed b {
  font-weight: 500;
  color: var(--text);
}
.pad {
  padding: 20px;
}
.muted {
  color: var(--text-muted);
}
.none {
  color: var(--text-soft);
  font-weight: 500;
}
.flag {
  flex: none;
  width: 22px;
  height: 15px;
  border-radius: 3px;
  object-fit: cover;
  box-shadow: 0 0 0 1px var(--border);
}
.flag--sm {
  width: 18px;
  height: 12px;
  border-radius: 2px;
}
.dot {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

/* ---------- KPI tiles: icon circle · label / value / meta ---------- */
.kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.kpi {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-content: center;
  align-items: center;
  column-gap: 12px;
  min-width: 0;
  min-height: 92px;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  line-height: 1.3;
  text-align: left;
  font: inherit;
}
.kpi > * {
  grid-column: 2;
  min-width: 0;
}
.kpi--btn {
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.kpi--btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.kpi--on,
.kpi--on:hover {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 1px var(--el-color-primary);
}
/* The label's text joins the tile grid next to the icon; the icon spans the rows on the left. */
.kpi__label {
  display: contents;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.kpi__icon {
  font-style: normal;
}
.kpi .kpi__icon,
.kpi .kpi__dot {
  grid-column: 1;
  grid-row: 1 / span 4;
}
/* Fuel tiles: the fuel's colour dot sits in a neutral 40px circle, like an icon. */
.kpi__dot {
  flex: none;
  width: 12px;
  height: 12px;
  margin: 14px;
  border-radius: 50%;
  box-shadow: 0 0 0 14px var(--tone-neutral-ico-bg);
}
.kpi__value {
  margin-top: 4px;
  font: 500 24px/1.15 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .kpi__value {
  color: #fff;
}
.kpi__sub {
  margin-top: 4px;
  font-size: 11px;
  line-height: 1.35;
  color: var(--text-muted);
}
html.dark .kpi__sub {
  color: rgba(255, 255, 255, 0.6);
}
.meter {
  display: block;
  height: 6px;
  margin-top: 8px;
  border-radius: 999px;
  background: var(--track);
  overflow: hidden;
}
.meter i {
  display: block;
  height: 100%;
  border-radius: 999px;
}

/* ---------- statistics ---------- */
.stats {
  display: grid;
  grid-template-columns: 1.15fr 1fr 1fr;
  gap: 12px;
}
.stat {
  padding: 18px 20px 14px;
}
.stat__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.stat__head p {
  margin: 2px 0 12px;
  font-size: 12px;
  color: var(--text-muted);
}
.bars {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin: 0 -8px;
  padding: 0;
  list-style: none;
}
.brow {
  display: grid;
  grid-template-columns: minmax(96px, 128px) minmax(0, 1fr) auto;
  grid-template-areas: 'label bar num' 'label bar extra';
  align-items: center;
  column-gap: 12px;
  width: 100%;
  padding: 6px 8px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.brow:hover {
  background: var(--nested-hover);
}
.brow--on,
.brow--on:hover {
  background: var(--brand-50);
}
.brow__label {
  display: flex;
  grid-area: label;
  align-items: center;
  gap: 8px;
  min-width: 0;
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.brow__bar {
  grid-area: bar;
  height: 6px;
  border-radius: 999px;
  background: var(--track);
  overflow: hidden;
}
.brow__bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--fs-c1);
}
.brow__num {
  grid-area: num;
  font-size: 13px;
  font-weight: 700;
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.brow__extra {
  grid-area: extra;
  font-size: 11px;
  color: var(--text-soft);
  text-align: right;
  white-space: nowrap;
}
.brow--brand {
  grid-template-areas: 'label bar num';
}
.rank {
  flex: none;
  width: 16px;
  font-size: 11px;
  font-weight: 500;
  color: var(--text-soft);
  text-align: right;
  font-variant-numeric: tabular-nums;
}

/* ---------- board ---------- */
.board {
  overflow: hidden;
}
.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 16px 12px;
}
.toolbar__right {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.seg {
  display: inline-flex;
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
}
html.dark .seg {
  background: rgba(255, 255, 255, 0.1);
}
.seg__btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 30px;
  padding: 0 14px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.seg__btn:hover {
  color: var(--text);
}
.seg__btn--on {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 2px rgba(17, 24, 39, 0.08);
}
html.dark .seg__btn--on {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  box-shadow: none;
}
.search {
  width: 280px;
}
.brand {
  width: 200px;
}
.search :deep(.el-input__wrapper),
.brand :deep(.el-select__wrapper) {
  min-height: 34px;
  border-radius: 6px;
}
.chips {
  display: flex;
  gap: 8px;
  padding: 0 16px 12px;
  overflow-x: auto;
  scrollbar-width: none;
}
.chip {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 30px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
  white-space: nowrap;
}
html.dark .chip {
  background: rgba(255, 255, 255, 0.1);
}
.chip small {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.chip:hover {
  background: var(--nested-hover);
}
html.dark .chip:hover {
  background: rgba(255, 255, 255, 0.2);
}
.chip--on,
.chip--on:hover,
html.dark .chip--on,
html.dark .chip--on:hover {
  border-color: transparent;
  background: var(--brand-50);
  color: var(--accent-text);
}
.chip--on small {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.fuels {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 6px;
  padding: 8px 16px;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: var(--nested-bg);
}
.fuel {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 28px;
  padding: 0 10px;
  border: 1px solid transparent;
  border-radius: 6px;
  background: transparent;
  color: var(--text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}
.fuel i {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}
.fuel:hover {
  background: var(--nested-hover);
}
.fuel--on,
.fuel--on:hover {
  border-color: var(--border);
  background: var(--surface);
  color: var(--accent-text);
}
.reset {
  margin-left: auto;
  border: 0;
  background: none;
  color: var(--accent-text);
  font: 500 12px var(--font-sans);
  cursor: pointer;
}

/* map + side list */
.split {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  height: 620px;
}
.split__map {
  min-height: 0;
}
.side {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-left: 1px solid var(--border);
}
.side__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 0;
  padding: 12px 16px 8px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.side__busy {
  width: 14px;
  height: 14px;
  border: 2px solid var(--border);
  border-top-color: var(--el-color-primary);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
.side__list {
  flex: 1;
  margin: 0;
  padding: 0 8px 10px;
  overflow-y: auto;
  list-style: none;
}
.side__hint {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 24px;
  color: var(--text-muted);
  text-align: center;
  font-size: 13px;
}
.side__hint > .el-icon {
  display: grid;
  place-items: center;
  box-sizing: content-box;
  padding: 13px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.side__hint p {
  margin: 0;
  max-width: 220px;
}
.srow {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 8px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.srow:hover {
  background: var(--nested-hover);
}
.srow--on,
.srow--on:hover {
  background: var(--brand-50);
}
.srow__icon,
.st__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: var(--tone-green-ico-bg);
  color: var(--tone-green-ico-fg);
}
.srow__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.srow__name {
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.srow__meta {
  font-size: 12px;
  color: var(--text-soft);
}
.srow__go {
  flex: none;
  color: var(--text-soft);
}

/* table */
.table-wrap {
  overflow-x: auto;
}
.tbl {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  transition: opacity 0.15s ease;
}
.tbl.busy {
  opacity: 0.55;
}
.tbl th {
  padding: 10px 14px;
  border-bottom: 1px solid var(--border);
  color: var(--text-muted);
  font-size: 12px;
  font-weight: 500;
  text-align: left;
  white-space: nowrap;
}
html.dark .tbl th {
  background: rgba(255, 255, 255, 0.04);
}
.tbl td {
  padding: 10px 14px;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
}
.tbl tbody tr {
  cursor: pointer;
  transition: background 0.12s ease;
}
.tbl tbody tr:hover,
.tbl tbody tr:focus-visible {
  background: var(--nested-hover);
  outline: none;
}
.tbl tbody tr.on {
  background: var(--brand-50);
}
.st {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 200px;
}
.st__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.st__text b {
  font-weight: 500;
}
.st__text small {
  font-size: 12px;
  color: var(--text-soft);
}
.ctry {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.addr {
  max-width: 280px;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
}
.c-num {
  text-align: right !important;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}
.c-num b {
  font-weight: 700;
}
.c-go {
  width: 36px;
  color: var(--text-soft);
}
.empty {
  margin: 0;
  padding: 40px 20px;
  font-size: 13px;
  color: var(--text-muted);
  text-align: center;
}
.pager {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 16px;
  border-top: 1px solid var(--border);
  font-size: 13px;
}

/* ---------- responsive ---------- */
@media (max-width: 1180px) {
  .stats {
    grid-template-columns: 1fr 1fr;
  }
  .stats .stat:first-child {
    grid-column: 1 / -1;
  }
}
@media (max-width: 1100px) {
  .kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .c-hide-md {
    display: none;
  }
}
@media (max-width: 900px) {
  .split {
    grid-template-columns: 1fr;
    grid-template-rows: 440px auto;
    height: auto;
  }
  .side {
    max-height: 380px;
    border-left: 0;
    border-top: 1px solid var(--border);
  }
  .stats {
    grid-template-columns: 1fr;
  }
  /* On a phone the map/table is what people came for; the charts go below it. */
  .board {
    order: 1;
  }
  .stats {
    order: 2;
  }
}
@media (max-width: 640px) {
  .hello__side,
  .hello__side .btn,
  .near-on {
    width: 100%;
  }
  .hello__side .btn {
    justify-content: center;
  }
  .near-on__radius {
    margin-left: auto;
  }
  .toolbar,
  .toolbar__right {
    flex-direction: column;
    align-items: stretch;
  }
  .search,
  .brand {
    width: 100%;
  }
  .seg__btn {
    flex: 1;
    justify-content: center;
  }
  .c-hide-sm {
    display: none;
  }
  .kpi__value {
    font-size: 22px;
  }
  .st {
    min-width: 0;
  }
}
</style>
