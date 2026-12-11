<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Aim, ArrowRight, Close, List, MapLocation, RefreshRight, Search, Warning } from '@element-plus/icons-vue'
import { parkingsApi } from '@/api/carrier'
import { useQueryState } from '@/composables/useQueryState'
import { countryName } from '@/components/carrier/checkpoints/load'
import { formatKm } from '@/components/carrier/fuel/fuel'
import ParkingDrawer from '@/components/carrier/parking/ParkingDrawer.vue'
import ParkingLevel from '@/components/carrier/parking/ParkingLevel.vue'
import ParkingServices from '@/components/carrier/parking/ParkingServices.vue'
import ParkingsMap from '@/components/carrier/parking/ParkingsMap.vue'
import { SECURITY_SERVICES, SERVICE_ICON, parseServices, toggleService } from '@/components/carrier/parking/parking'
import { PARKING_SERVICES, type Page, type ParkingMapPoint, type ParkingRow, type ParkingService, type ParkingSummary } from '@/types/carrier'
import { formatDate } from '@/utils/date'

const { t, locale } = useI18n()
const { get: q, set: setQuery } = useQueryState()

/* ---------- URL state ---------- */
const RADII = [10, 25, 50, 100, 250]
const LEVELS = [1, 2, 3, 4, 5]
const KPI_SERVICES: ParkingService[] = ['guard', 'video', 'sanitary']
const view = computed(() => (q('view') === 'list' ? 'list' : 'map'))
const country = computed(() => q('country') ?? undefined)
const services = computed(() => parseServices(q('services')))
const minSecurity = computed(() => LEVELS.find((l) => String(l) === q('sec')))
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
const mapFilters = computed(() => ({
  country: country.value,
  services: services.value.length ? services.value : undefined,
  min_security: minSecurity.value,
}))
const toggle = (s: ParkingService) => setQuery({ services: toggleService(services.value, s), page: undefined })
const setLevel = (l: number | undefined) => setQuery({ sec: l, page: undefined })

/* ---------- summary ---------- */
const summary = ref<ParkingSummary | null>(null)
const summaryFailed = ref(false)
async function loadSummary(): Promise<void> {
  try {
    summary.value = await parkingsApi.summary()
    summaryFailed.value = false
  } catch {
    summaryFailed.value = true
  }
}
onMounted(loadSummary)

const serviceCount = (s: ParkingService) => summary.value?.services.find((x) => x.key === s)?.count ?? 0
const pctOfTotal = (n: number) => (summary.value?.total ? Math.round((n / summary.value.total) * 100) : 0)
const levelCount = (l: number) => summary.value?.security_levels[String(l)] ?? 0
const atLeast = (l: number) => LEVELS.filter((x) => x >= l).reduce((sum, x) => sum + levelCount(x), 0)
const unrated = computed(() => (summary.value ? summary.value.total - Object.values(summary.value.security_levels).reduce((a, b) => a + b, 0) : 0))
const maxCountry = computed(() => Math.max(1, ...(summary.value?.countries ?? []).map((c) => c.total)))
const maxService = computed(() => Math.max(1, ...(summary.value?.services ?? []).map((s) => s.count)))
const maxLevel = computed(() => Math.max(1, ...LEVELS.map(levelCount)))
const bar = (n: number, max: number) => `${Math.max(2, Math.round((n / max) * 100))}%`
/** Most common services first, so the chart reads as a ranking. */
const servicesRanked = computed(() => [...(summary.value?.services ?? [])].sort((a, b) => b.count - a.count))

/* ---------- position ---------- */
const me = ref<{ lat: number; lng: number } | null>(null)
const locating = ref(false)
function locate(): void {
  if (!('geolocation' in navigator)) {
    ElMessage.warning(t('carrier.parking.near.unsupported'))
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
      ElMessage.warning(t('carrier.parking.near.denied'))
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
const list = ref<Page<ParkingRow> | null>(null)
const listLoading = ref(false)
const listFailed = ref(false)
async function loadList(): Promise<void> {
  if (view.value !== 'list' || (near.value && !me.value)) return
  listLoading.value = true
  try {
    list.value = await parkingsApi.list({
      search: q('q') || undefined,
      ...mapFilters.value,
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
watch(() => [view.value, q('q'), country.value, q('services'), minSecurity.value, pageNo.value, near.value, radius.value, me.value], loadList, { immediate: true })

/* ---------- map side list ---------- */
const inView = ref<Extract<ParkingMapPoint, { type: 'parking' }>[]>([])
const inViewTotal = ref(0)
const mapBusy = ref(false)
function onPoints(parkings: Extract<ParkingMapPoint, { type: 'parking' }>[], total: number): void {
  // Rated parkings first, then by name.
  inView.value = [...parkings].sort((a, b) => (b.security_level ?? -1) - (a.security_level ?? -1) || a.name.localeCompare(b.name))
  inViewTotal.value = total
}

/* ---------- selection ---------- */
const mapRef = ref<InstanceType<typeof ParkingsMap> | null>(null)
const open = (id: number) => setQuery({ open: id })
function showOnMap(lat: number, lng: number): void {
  setQuery({ view: undefined })
  // The map may only be mounting now; give it a frame.
  window.setTimeout(() => mapRef.value?.focus(lat, lng), view.value === 'map' ? 0 : 600)
}

const nameOf = (code?: string | null, fallback?: string | null) => countryName(code, locale.value, fallback)
const fmt = (n: number) => n.toLocaleString('ru-RU')
const anyFilter = computed(() => !!(country.value || services.value.length || minSecurity.value || q('q') || near.value))
function resetFilters(): void {
  search.value = ''
  me.value = null
  setQuery({ country: undefined, services: undefined, sec: undefined, q: undefined, near: undefined, radius: undefined, page: undefined })
}
</script>

<template>
  <div class="pkv">
    <!-- header -->
    <section class="hello">
      <div>
        <p class="hello__date">{{ summary?.synced_at ? $t('carrier.parking.synced', { date: formatDate(summary.synced_at) }) : ' ' }}</p>
        <h2>{{ $t('carrier.parking.title') }}</h2>
        <p class="hello__sub">{{ $t('carrier.parking.subtitle') }}</p>
      </div>
      <div class="hello__side">
        <button v-if="!near" type="button" class="btn btn--primary" :disabled="locating" @click="locate">
          <el-icon :class="{ spin: locating }"><Aim /></el-icon>{{ $t('carrier.parking.near.button') }}
        </button>
        <span v-else class="near-on">
          <el-icon><Aim /></el-icon>{{ $t('carrier.parking.near.active') }}
          <el-select :model-value="radius" size="small" class="near-on__radius" @update:model-value="(r: number) => setQuery({ radius: r === 50 ? undefined : r, page: undefined })">
            <el-option v-for="r in RADII" :key="r" :value="r" :label="$t('carrier.parking.near.radius', { n: r })" />
          </el-select>
          <button type="button" class="near-on__x" :aria-label="$t('carrier.parking.close')" @click="clearNear"><el-icon><Close /></el-icon></button>
        </span>
      </div>
    </section>

    <div v-if="summaryFailed" class="card failed">
      <el-icon :size="28"><Warning /></el-icon>
      <b>{{ $t('carrier.parking.error') }}</b>
      <el-button :icon="RefreshRight" @click="loadSummary">{{ $t('carrier.parking.retry') }}</el-button>
    </div>

    <!-- KPI tiles -->
    <section class="kpis">
      <div class="kpi">
        <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--blue kpi__p">P</i>{{ $t('carrier.parking.kpi.total') }}</span>
        <el-skeleton v-if="!summary" :rows="1" animated />
        <template v-else>
          <span class="kpi__value">{{ fmt(summary.total) }}</span>
          <span class="kpi__sub">{{ $t('carrier.parking.kpi.total_sub', { n: summary.countries.length, m: fmt(summary.with_details) }) }}</span>
        </template>
      </div>
      <button v-for="s in KPI_SERVICES" :key="s" type="button" class="kpi kpi--btn" :class="{ 'kpi--on': services.includes(s) }" @click="toggle(s)">
        <span class="kpi__label"><i class="kpi__icon crm-ico" :class="SECURITY_SERVICES.includes(s) ? 'crm-ico--blue' : 'crm-ico--green'"><el-icon><component :is="SERVICE_ICON[s]" /></el-icon></i>{{ $t(`carrier.parking.kpi.${s}`) }}</span>
        <el-skeleton v-if="!summary" :rows="1" animated />
        <template v-else>
          <span class="kpi__value">{{ fmt(serviceCount(s)) }}</span>
          <span class="kpi__sub">{{ $t('carrier.parking.kpi.share', { n: pctOfTotal(serviceCount(s)) }) }}</span>
          <span class="meter"><i :style="{ width: `${pctOfTotal(serviceCount(s))}%` }" /></span>
        </template>
      </button>
    </section>

    <!-- statistics -->
    <section class="stats">
      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.parking.stats.countries') }}</h3>
          <p>{{ $t('carrier.parking.stats.countries_sub') }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <ul v-else class="bars">
          <li v-for="c in summary.countries" :key="c.code">
            <button type="button" class="brow brow--one" :class="{ 'brow--on': country === c.code }" @click="setQuery({ country: country === c.code ? undefined : c.code, near: undefined, page: undefined })">
              <span class="brow__label"><img v-if="c.flag" :src="c.flag" alt="" class="flag flag--sm" />{{ nameOf(c.code, c.name) }}</span>
              <span class="brow__bar"><i :style="{ width: bar(c.total, maxCountry) }" /></span>
              <b class="brow__num">{{ fmt(c.total) }}</b>
            </button>
          </li>
        </ul>
      </article>

      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.parking.stats.services') }}</h3>
          <p>{{ $t('carrier.parking.stats.services_sub') }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <ul v-else class="bars">
          <li v-for="s in servicesRanked" :key="s.key">
            <button type="button" class="brow brow--one brow--svc" :class="{ 'brow--on': services.includes(s.key) }" :title="`${pctOfTotal(s.count)}%`" @click="toggle(s.key)">
              <span class="brow__label"><el-icon class="brow__ico"><component :is="SERVICE_ICON[s.key]" /></el-icon>{{ $t(`carrier.parking.services.${s.key}`) }}</span>
              <span class="brow__bar"><i :style="{ width: s.count ? bar(s.count, maxService) : '0' }" /></span>
              <b class="brow__num">{{ fmt(s.count) }}</b>
            </button>
          </li>
        </ul>
      </article>

      <article class="card stat">
        <header class="stat__head">
          <h3>{{ $t('carrier.parking.stats.security') }}</h3>
          <p>{{ $t('carrier.parking.stats.security_sub') }}</p>
        </header>
        <el-skeleton v-if="!summary" :rows="6" animated />
        <template v-else>
          <ul class="bars">
            <li v-for="l in [...LEVELS].reverse()" :key="l">
              <button type="button" class="brow" :class="{ 'brow--on': minSecurity === l }" @click="setLevel(minSecurity === l ? undefined : l)">
                <span class="brow__label"><ParkingLevel :level="l" kind="security" :label="false" />{{ l }}/5</span>
                <span class="brow__bar brow__bar--sec"><i :style="{ width: levelCount(l) ? bar(levelCount(l), maxLevel) : '0' }" /></span>
                <b class="brow__num">{{ fmt(levelCount(l)) }}</b>
                <small class="brow__extra">{{ $t('carrier.parking.stats.at_least', { n: fmt(atLeast(l)) }) }}</small>
              </button>
            </li>
          </ul>
          <p class="stat__note">{{ $t('carrier.parking.stats.unrated', { n: fmt(unrated) }) }}</p>
        </template>
      </article>
    </section>

    <!-- map / table -->
    <section class="card board">
      <div class="toolbar">
        <div class="seg" role="tablist">
          <button type="button" role="tab" :aria-selected="view === 'map'" class="seg__btn" :class="{ 'seg__btn--on': view === 'map' }" @click="setQuery({ view: undefined })">
            <el-icon><MapLocation /></el-icon>{{ $t('carrier.parking.view.map') }}
          </button>
          <button type="button" role="tab" :aria-selected="view === 'list'" class="seg__btn" :class="{ 'seg__btn--on': view === 'list' }" @click="setQuery({ view: 'list' })">
            <el-icon><List /></el-icon>{{ $t('carrier.parking.view.list') }}
          </button>
        </div>
        <div class="toolbar__right">
          <el-input v-if="view === 'list'" v-model="search" :prefix-icon="Search" clearable :placeholder="$t('carrier.parking.search')" class="search" />
          <el-select :model-value="minSecurity" clearable :placeholder="$t('carrier.parking.min_security')" class="level" @update:model-value="(v: number | undefined) => setLevel(v || undefined)">
            <el-option v-for="l in LEVELS" :key="l" :value="l" :label="$t('carrier.parking.min_security_n', { n: l })" />
          </el-select>
        </div>
      </div>

      <div class="chips">
        <button type="button" class="chip" :class="{ 'chip--on': !country }" @click="setQuery({ country: undefined, page: undefined })">
          {{ $t('carrier.parking.all_countries') }}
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

      <div class="svcs">
        <button type="button" class="svc" :class="{ 'svc--on': !services.length }" @click="setQuery({ services: undefined, page: undefined })">{{ $t('carrier.parking.any_service') }}</button>
        <button v-for="s in PARKING_SERVICES" :key="s" type="button" class="svc" :class="{ 'svc--on': services.includes(s) }" :aria-pressed="services.includes(s)" @click="toggle(s)">
          <el-icon><component :is="SERVICE_ICON[s]" /></el-icon>{{ $t(`carrier.parking.services.${s}`) }}
        </button>
        <button v-if="anyFilter" type="button" class="reset" @click="resetFilters">{{ $t('carrier.parking.reset') }}</button>
      </div>

      <!-- map + what is in view -->
      <div v-if="view === 'map'" class="split">
        <ParkingsMap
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
            <span>{{ $t('carrier.parking.in_view', { n: fmt(inViewTotal) }) }}</span>
            <span v-if="mapBusy" class="side__busy" />
          </p>
          <ol v-if="inView.length" class="side__list">
            <li v-for="p in inView.slice(0, 80)" :key="p.id">
              <button type="button" class="srow" :class="{ 'srow--on': openId === p.id }" @click="open(p.id)">
                <span class="srow__icon">P</span>
                <span class="srow__main">
                  <span class="srow__name">{{ p.name }}</span>
                  <ParkingLevel :level="p.security_level" kind="security" class="srow__meta" />
                </span>
                <el-icon class="srow__go"><ArrowRight /></el-icon>
              </button>
            </li>
          </ol>
          <div v-else class="side__hint">
            <el-icon :size="26"><MapLocation /></el-icon>
            <p>{{ inViewTotal ? $t('carrier.parking.zoom_in') : $t('carrier.parking.empty') }}</p>
          </div>
        </aside>
      </div>

      <!-- parkings table -->
      <div v-else class="table-wrap">
        <div v-if="near && !me" class="pad muted">{{ $t('carrier.parking.near.waiting') }}</div>
        <el-skeleton v-else-if="listLoading && !list" :rows="8" animated class="pad" />
        <div v-else-if="listFailed" class="failed">
          <b>{{ $t('carrier.parking.error') }}</b>
          <el-button :icon="RefreshRight" @click="loadList">{{ $t('carrier.parking.retry') }}</el-button>
        </div>
        <template v-else-if="list">
          <table v-if="list.items.length" class="tbl" :class="{ busy: listLoading }">
            <thead>
              <tr>
                <th>{{ $t('carrier.parking.col.parking') }}</th>
                <th class="c-hide-sm">{{ $t('carrier.parking.col.country') }}</th>
                <th>{{ $t('carrier.parking.col.services') }}</th>
                <th class="c-hide-sm">{{ $t('carrier.parking.col.security') }}</th>
                <th class="c-hide-md c-num">{{ $t('carrier.parking.col.slots') }}</th>
                <th class="c-hide-md">{{ $t('carrier.parking.col.place') }}</th>
                <th v-if="near" class="c-num">{{ $t('carrier.parking.col.distance') }}</th>
                <th class="c-go" />
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in list.items" :key="row.id" :class="{ on: openId === row.id }" tabindex="0" @click="open(row.id)" @keydown.enter="open(row.id)">
                <td>
                  <span class="st">
                    <span class="st__icon">P</span>
                    <span class="st__text">
                      <b>{{ row.name }}</b>
                      <small v-if="row.company">{{ row.company }}</small>
                    </span>
                  </span>
                </td>
                <td class="c-hide-sm">
                  <span class="ctry"><img v-if="row.country?.flag" :src="row.country.flag" alt="" class="flag flag--sm" />{{ nameOf(row.country?.code, row.country?.name) }}</span>
                </td>
                <td><ParkingServices :services="row.services" compact /></td>
                <td class="c-hide-sm"><ParkingLevel :level="row.security_level" kind="security" /></td>
                <td class="c-hide-md c-num">{{ row.slots ?? '—' }}</td>
                <td class="c-hide-md muted addr">{{ [row.road, row.nearest_town ?? row.address].filter(Boolean).join(' · ') || '—' }}</td>
                <td v-if="near" class="c-num"><b>{{ formatKm(row.distance_km) }}</b></td>
                <td class="c-go"><el-icon><ArrowRight /></el-icon></td>
              </tr>
            </tbody>
          </table>
          <p v-else class="empty">{{ near ? $t('carrier.parking.near.none', { n: radius }) : $t('carrier.parking.empty') }}</p>
          <footer v-if="list.items.length" class="pager">
            <span class="muted">{{ $t('carrier.parking.found', { n: fmt(list.pagination.total) }) }}</span>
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

    <p class="source">{{ $t('carrier.parking.source', { source: summary?.source ?? 'IRU TRANSPark' }) }}</p>

    <ParkingDrawer :id="openId" @close="setQuery({ open: undefined })" @open="open" @show="showOnMap" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, accent bars. */
.pkv {
  --pk-c1: var(--chart-1);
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
.kpi .kpi__icon {
  grid-column: 1;
  grid-row: 1 / span 4;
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
  background: var(--pk-c1);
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
  background: var(--pk-c1);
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
.brow--one {
  grid-template-areas: 'label bar num';
}
.brow--svc {
  grid-template-columns: minmax(120px, 160px) minmax(0, 1fr) auto;
  padding-top: 4px;
  padding-bottom: 4px;
}
.brow__ico {
  flex: none;
  color: var(--text-muted);
}
.brow__bar--sec i {
  background: var(--tone-blue-ico-fg);
}
.stat__note {
  margin: 10px 0 0;
  font-size: 12px;
  color: var(--text-soft);
}
.source {
  margin: 0;
  font-size: 12px;
  color: var(--text-soft);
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
.level {
  width: 200px;
}
.search :deep(.el-input__wrapper),
.level :deep(.el-select__wrapper) {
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
.svcs {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 6px;
  padding: 8px 16px;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: var(--nested-bg);
}
.svc {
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
.svc .el-icon {
  font-size: 13px;
  color: var(--text-muted);
}
.svc--on .el-icon {
  color: inherit;
}
.svc:hover {
  background: var(--nested-hover);
}
.svc--on,
.svc--on:hover {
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
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
  font: 800 13px/1 var(--font-sans);
}
.kpi__p {
  font: 800 18px/1 var(--font-sans);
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
  margin-top: 3px;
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
  .source {
    order: 3;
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
  .level {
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
