<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  ArrowRight,
  CaretBottom,
  CaretTop,
  CircleCheck,
  Clock,
  Flag,
  List,
  MapLocation,
  RefreshRight,
  Search,
  Van,
  Warning,
} from '@element-plus/icons-vue'
import { checkpointsApi } from '@/api/carrier'
import { useQueryState } from '@/composables/useQueryState'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import Sparkline from '@/components/charts/Sparkline.vue'
import CheckpointDrawer from '@/components/carrier/checkpoints/CheckpointDrawer.vue'
import CheckpointsMap from '@/components/carrier/checkpoints/CheckpointsMap.vue'
import { countryName, LOAD_LEVELS, loadLevel, searchKey, type LoadLevel } from '@/components/carrier/checkpoints/load'
import type { CheckpointOverview, CheckpointOverviewRow } from '@/types/carrier'
import { formatDate, formatLongDay, formatRelative } from '@/utils/date'

const { locale } = useI18n()
const { get: q, set: setQuery } = useQueryState()

/* ---------- URL state ---------- */
const view = computed(() => (q('view') === 'list' ? 'list' : 'map'))
const date = computed(() => q('date'))
const country = computed(() => q('country') ?? null)
const level = computed(() => (LOAD_LEVELS.includes(q('level') as LoadLevel) ? (q('level') as LoadLevel) : null))
const openId = computed(() => (q('open') ? Number(q('open')) : null))
const search = ref(q('q') ?? '')
watch(search, (v) => setQuery({ q: v.trim() || undefined }))

/* ---------- data ---------- */
const d = ref<CheckpointOverview | null>(null)
const loading = ref(true)
const failed = ref(false)

async function load(quiet = false): Promise<void> {
  if (!quiet) loading.value = true
  try {
    d.value = await checkpointsApi.overview(date.value)
    failed.value = false
  } catch {
    if (!quiet) failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(() => load())
watch(date, () => load())

// The scraper fills today's queue through the day; follow it while the page is open.
let timer: number | undefined
onMounted(() => (timer = window.setInterval(() => !date.value && load(true), 5 * 60_000)))
onBeforeUnmount(() => window.clearInterval(timer))

const shownDate = computed(() => d.value?.date ?? date.value ?? '')
const todayStr = (() => {
  const n = new Date()
  return `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}-${String(n.getDate()).padStart(2, '0')}`
})()
/** Nothing scraped for today yet, so the latest day is shown instead. */
const behind = computed(() => !date.value && !!d.value && d.value.date !== todayStr)

function pickDate(v: string | null): void {
  setQuery({ date: v && v !== d.value?.dates[0] ? v : undefined, open: undefined })
}
const disabledDate = (day: Date) => {
  const key = `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, '0')}-${String(day.getDate()).padStart(2, '0')}`
  return !(d.value?.dates ?? []).includes(key)
}

/* ---------- filters ---------- */
const label = (row: CheckpointOverviewRow) => row.name
const nameOf = (row: CheckpointOverviewRow) => countryName(row.country?.code, locale.value, row.country?.name)

const countries = computed(() => {
  const map = new Map<string, { code: string; flag: string | null; count: number; queue: number }>()
  for (const row of d.value?.checkpoints ?? []) {
    if (!row.country) continue
    const c = map.get(row.country.code) ?? { code: row.country.code, flag: row.country.flag, count: 0, queue: 0 }
    c.count++
    c.queue += row.in_queue
    map.set(row.country.code, c)
  }
  return [...map.values()].sort((a, b) => b.count - a.count)
})

/** Country + search narrow everything; the load level narrows only the list/table (the legend shows counts for all). */
const scoped = computed(() => {
  const needle = searchKey(search.value)
  return (d.value?.checkpoints ?? []).filter(
    (row) =>
      (!country.value || row.country?.code === country.value) &&
      (!needle || searchKey(`${row.name} ${nameOf(row)}`).includes(needle)),
  )
})
const levelCounts = computed(() => {
  const counts: Record<LoadLevel, number> = { none: 0, low: 0, mid: 0, high: 0 }
  for (const row of scoped.value) counts[loadLevel(row.in_queue)]++
  return counts
})
const rows = computed(() => scoped.value.filter((row) => !level.value || loadLevel(row.in_queue) === level.value))
const maxQueue = computed(() => Math.max(1, ...rows.value.map((r) => r.in_queue)))
const fitKey = computed(() => `${country.value ?? ''}|${level.value ?? ''}|${searchKey(search.value)}`)
const unplaced = computed(() => rows.value.filter((r) => r.latitude === null || r.longitude === null).length)

/* ---------- table sort ---------- */
type SortKey = 'in_queue' | 'passed' | 'name' | 'updated_at'
const sortKey = ref<SortKey>('in_queue')
const sortDesc = ref(true)
function sortBy(key: SortKey): void {
  if (sortKey.value === key) sortDesc.value = !sortDesc.value
  else {
    sortKey.value = key
    sortDesc.value = key !== 'name'
  }
}
const sorted = computed(() => {
  const dir = sortDesc.value ? -1 : 1
  return [...rows.value].sort((a, b) => {
    const k = sortKey.value
    if (k === 'name') return a.name.localeCompare(b.name, 'ru') * dir
    if (k === 'updated_at') return ((a.updated_at ?? '') < (b.updated_at ?? '') ? -1 : (a.updated_at ?? '') > (b.updated_at ?? '') ? 1 : 0) * dir
    return (a[k] - b[k]) * dir || a.name.localeCompare(b.name, 'ru')
  })
})

/* ---------- selection ---------- */
const mapRef = ref<InstanceType<typeof CheckpointsMap> | null>(null)
function open(id: number): void {
  setQuery({ open: id })
  mapRef.value?.focus(id)
}
const busiestRow = computed(() => d.value?.checkpoints.find((r) => r.id === d.value?.summary.busiest?.id) ?? null)

const fmt = (n: number) => n.toLocaleString('ru-RU')
const pct = (n: number) => `${Math.max(3, Math.round((n / maxQueue.value) * 100))}%`
</script>

<template>
  <div class="cpv">
    <!-- header -->
    <section class="hello">
      <div>
        <p class="hello__date">{{ shownDate ? formatLongDay(new Date(`${shownDate}T00:00:00`)) : ' ' }}</p>
        <h2>{{ $t('carrier.checkpoints.title') }}</h2>
        <p class="hello__sub">{{ $t('carrier.checkpoints.subtitle') }}</p>
      </div>
      <div class="hello__side">
        <el-date-picker
          :model-value="shownDate"
          type="date"
          value-format="YYYY-MM-DD"
          format="DD.MM.YYYY"
          :clearable="false"
          :disabled-date="disabledDate"
          :placeholder="$t('carrier.checkpoints.date')"
          class="date"
          @update:model-value="pickDate"
        />
        <el-button :icon="RefreshRight" :loading="loading && !!d" class="refresh" @click="load()">{{ $t('carrier.checkpoints.refresh') }}</el-button>
      </div>
    </section>

    <div v-if="failed" class="card failed">
      <el-icon :size="28"><Warning /></el-icon>
      <b>{{ $t('carrier.checkpoints.error') }}</b>
      <el-button :icon="RefreshRight" @click="load()">{{ $t('carrier.checkpoints.retry') }}</el-button>
    </div>

    <template v-else>
      <div v-if="behind && d" class="note">
        <el-icon><Clock /></el-icon>
        <span>{{ $t('carrier.checkpoints.behind', { date: formatDate(d.date) }) }}</span>
      </div>

      <!-- own trucks spotted in a queue -->
      <section v-if="d?.my_vehicles.length" class="mine card">
        <div class="mine__head">
          <i class="kpi__icon crm-ico crm-ico--blue"><el-icon><Van /></el-icon></i>
          <div>
            <b>{{ $t('carrier.checkpoints.mine.title', { n: d.my_vehicles.length }) }}</b>
            <p>{{ $t('carrier.checkpoints.mine.sub') }}</p>
          </div>
        </div>
        <ul class="mine__list">
          <li v-for="v in d.my_vehicles" :key="`${v.vehicle_id}-${v.checkpoint.id}-${v.time_slot_start}`">
            <button type="button" @click="open(v.checkpoint.id)">
              <PlateBadge :plate="v.plate_number" size="sm" />
              <span class="mine__cp">{{ v.checkpoint.name }}</span>
              <span class="mine__slot">{{ v.time_slot_start }}<template v-if="v.time_slot_end">–{{ v.time_slot_end }}</template></span>
              <span class="tag" :class="`tag--${v.status}`">{{ $t(`carrier.checkpoints.status.${v.status}`) }}</span>
            </button>
          </li>
        </ul>
      </section>

      <!-- KPI tiles -->
      <section class="kpis">
        <div class="kpi">
          <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--red"><el-icon><Van /></el-icon></i>{{ $t('carrier.checkpoints.kpi.in_queue') }}</span>
          <el-skeleton v-if="loading && !d" :rows="1" animated />
          <template v-else-if="d">
            <span class="kpi__value">{{ fmt(d.summary.in_queue) }}</span>
            <span class="kpi__sub">{{ $t('carrier.checkpoints.kpi.in_queue_sub', { n: d.summary.with_queue, m: d.summary.checkpoints }) }}</span>
          </template>
        </div>
        <div class="kpi">
          <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--green"><el-icon><CircleCheck /></el-icon></i>{{ $t('carrier.checkpoints.kpi.passed') }}</span>
          <el-skeleton v-if="loading && !d" :rows="1" animated />
          <template v-else-if="d">
            <span class="kpi__value">{{ fmt(d.summary.passed) }}</span>
            <span class="kpi__sub">
              {{ d.summary.canceled ? $t('carrier.checkpoints.kpi.canceled', { n: fmt(d.summary.canceled) }) : $t('carrier.checkpoints.kpi.passed_sub') }}
            </span>
          </template>
        </div>
        <button type="button" class="kpi kpi--btn" :disabled="!busiestRow" @click="busiestRow && open(busiestRow.id)">
          <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--amber"><el-icon><Flag /></el-icon></i>{{ $t('carrier.checkpoints.kpi.busiest') }}</span>
          <el-skeleton v-if="loading && !d" :rows="1" animated />
          <template v-else-if="d">
            <template v-if="busiestRow">
              <span class="kpi__value kpi__value--name">
                <img v-if="busiestRow.country?.flag" :src="busiestRow.country.flag" alt="" class="flag" />{{ busiestRow.name }}
              </span>
              <span class="kpi__sub">{{ $t('carrier.checkpoints.kpi.busiest_sub', { n: fmt(busiestRow.in_queue) }) }}</span>
            </template>
            <span v-else class="kpi__value kpi__value--none">—</span>
          </template>
        </button>
        <div class="kpi">
          <span class="kpi__label"><i class="kpi__icon crm-ico crm-ico--violet"><el-icon><Clock /></el-icon></i>{{ $t('carrier.checkpoints.kpi.updated') }}</span>
          <el-skeleton v-if="loading && !d" :rows="1" animated />
          <template v-else-if="d">
            <span class="kpi__value kpi__value--time">{{ d.updated_at ? formatRelative(d.updated_at) : '—' }}</span>
            <span class="kpi__sub">
              <span v-if="behind" class="stale"><i />{{ $t('carrier.checkpoints.kpi.stale') }}</span>
              <template v-else-if="d.updated_at">{{ formatDate(d.updated_at, true) }}</template>
            </span>
          </template>
        </div>
      </section>

      <!-- map / table -->
      <section class="card board">
        <div class="toolbar">
          <div class="seg" role="tablist">
            <button type="button" role="tab" :aria-selected="view === 'map'" class="seg__btn" :class="{ 'seg__btn--on': view === 'map' }" @click="setQuery({ view: undefined })">
              <el-icon><MapLocation /></el-icon>{{ $t('carrier.checkpoints.view.map') }}
            </button>
            <button type="button" role="tab" :aria-selected="view === 'list'" class="seg__btn" :class="{ 'seg__btn--on': view === 'list' }" @click="setQuery({ view: 'list' })">
              <el-icon><List /></el-icon>{{ $t('carrier.checkpoints.view.list') }}
            </button>
          </div>
          <el-input v-model="search" :prefix-icon="Search" clearable :placeholder="$t('carrier.checkpoints.search')" class="search" />
        </div>

        <div class="chips">
          <button type="button" class="chip" :class="{ 'chip--on': !country }" @click="setQuery({ country: undefined })">
            {{ $t('carrier.checkpoints.all') }}<small>{{ d?.checkpoints.length ?? 0 }}</small>
          </button>
          <button
            v-for="c in countries"
            :key="c.code"
            type="button"
            class="chip"
            :class="{ 'chip--on': country === c.code }"
            @click="setQuery({ country: country === c.code ? undefined : c.code })"
          >
            <img v-if="c.flag" :src="c.flag" alt="" class="flag" />{{ countryName(c.code, locale) }}<small>{{ c.count }}</small>
          </button>
        </div>

        <!-- legend doubles as the load filter -->
        <div class="levels">
          <button
            v-for="lv in LOAD_LEVELS"
            :key="lv"
            type="button"
            class="level"
            :class="[`level--${lv}`, { 'level--on': level === lv, 'level--off': level && level !== lv }]"
            @click="setQuery({ level: level === lv ? undefined : lv })"
          >
            <i />{{ $t(`carrier.checkpoints.level.${lv}`) }}<small>{{ $t(`carrier.checkpoints.level_range.${lv}`) }}</small><b>{{ levelCounts[lv] }}</b>
          </button>
        </div>

        <el-skeleton v-if="loading && !d" :rows="8" animated class="pad" />

        <!-- map + ranked side list -->
        <div v-else-if="view === 'map'" class="split">
          <CheckpointsMap ref="mapRef" :checkpoints="rows" :selected="openId" :fit-key="fitKey" :label="label" class="split__map" />
          <aside class="side">
            <p class="side__head">
              {{ $t('carrier.checkpoints.found', { n: rows.length }) }}
              <span v-if="unplaced" class="side__note">· {{ $t('carrier.checkpoints.unplaced', { n: unplaced }) }}</span>
            </p>
            <ol v-if="rows.length" class="side__list">
              <li v-for="(row, i) in rows" :key="row.id">
                <button type="button" class="srow" :class="{ 'srow--on': openId === row.id }" @click="open(row.id)">
                  <span class="srow__rank">{{ i + 1 }}</span>
                  <span class="srow__main">
                    <span class="srow__name">{{ row.name }}</span>
                    <span class="srow__meta">
                      <img v-if="row.country?.flag" :src="row.country.flag" alt="" class="flag flag--sm" />{{ nameOf(row) }}
                      <template v-if="row.passed"> · {{ $t('carrier.checkpoints.passed_n', { n: fmt(row.passed) }) }}</template>
                    </span>
                    <span class="bar"><i :class="`bar--${loadLevel(row.in_queue)}`" :style="{ width: row.in_queue ? pct(row.in_queue) : '0' }" /></span>
                  </span>
                  <span class="srow__num" :class="{ 'srow__num--zero': !row.in_queue }">{{ fmt(row.in_queue) }}</span>
                </button>
              </li>
            </ol>
            <p v-else class="empty">{{ $t('carrier.checkpoints.empty') }}</p>
          </aside>
        </div>

        <!-- checkpoints table -->
        <div v-else class="table-wrap">
          <table v-if="sorted.length" class="tbl">
            <thead>
              <tr>
                <th class="c-rank">#</th>
                <th>
                  <button type="button" class="th" @click="sortBy('name')">
                    {{ $t('carrier.checkpoints.col.checkpoint') }}
                    <el-icon v-if="sortKey === 'name'"><CaretBottom v-if="sortDesc" /><CaretTop v-else /></el-icon>
                  </button>
                </th>
                <th class="c-num">
                  <button type="button" class="th" @click="sortBy('in_queue')">
                    {{ $t('carrier.checkpoints.in_queue') }}
                    <el-icon v-if="sortKey === 'in_queue'"><CaretBottom v-if="sortDesc" /><CaretTop v-else /></el-icon>
                  </button>
                </th>
                <th class="c-num c-hide-sm">
                  <button type="button" class="th" @click="sortBy('passed')">
                    {{ $t('carrier.checkpoints.passed') }}
                    <el-icon v-if="sortKey === 'passed'"><CaretBottom v-if="sortDesc" /><CaretTop v-else /></el-icon>
                  </button>
                </th>
                <th class="c-hide-sm">{{ $t('carrier.checkpoints.col.load') }}</th>
                <th class="c-week c-hide-md">{{ $t('carrier.checkpoints.col.week') }}</th>
                <th class="c-hide-md">
                  <button type="button" class="th" @click="sortBy('updated_at')">
                    {{ $t('carrier.checkpoints.col.updated') }}
                    <el-icon v-if="sortKey === 'updated_at'"><CaretBottom v-if="sortDesc" /><CaretTop v-else /></el-icon>
                  </button>
                </th>
                <th class="c-go" />
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, i) in sorted" :key="row.id" :class="{ on: openId === row.id }" tabindex="0" @click="open(row.id)" @keydown.enter="open(row.id)">
                <td class="c-rank">{{ i + 1 }}</td>
                <td>
                  <span class="cp">
                    <img v-if="row.country?.flag" :src="row.country.flag" alt="" class="flag" />
                    <span class="cp__text">
                      <b>{{ row.name }}</b>
                      <small>{{ nameOf(row) }}</small>
                    </span>
                  </span>
                </td>
                <td class="c-num">
                  <span class="qcell">
                    <b :class="{ zero: !row.in_queue }">{{ fmt(row.in_queue) }}</b>
                    <span class="bar"><i :class="`bar--${loadLevel(row.in_queue)}`" :style="{ width: row.in_queue ? pct(row.in_queue) : '0' }" /></span>
                  </span>
                </td>
                <td class="c-num c-hide-sm"><span :class="{ zero: !row.passed }">{{ fmt(row.passed) }}</span></td>
                <td class="c-hide-sm"><span class="lvl" :class="`lvl--${loadLevel(row.in_queue)}`"><i />{{ $t(`carrier.checkpoints.level.${loadLevel(row.in_queue)}`) }}</span></td>
                <td class="c-week c-hide-md"><Sparkline :values="row.week" color="var(--cp-c1)" /></td>
                <td class="c-hide-md muted">{{ row.updated_at ? formatRelative(row.updated_at) : '—' }}</td>
                <td class="c-go"><el-icon><ArrowRight /></el-icon></td>
              </tr>
            </tbody>
          </table>
          <p v-else class="empty">{{ $t('carrier.checkpoints.empty') }}</p>
        </div>
      </section>
    </template>

    <CheckpointDrawer :id="openId" :date="shownDate" @close="setQuery({ open: undefined })" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, tone-coloured load steps. */
.cpv {
  --cp-c1: var(--chart-1);
  --lvl-none: var(--tone-neutral-ico-fg);
  --lvl-low: var(--tone-green-ico-fg);
  --lvl-mid: var(--tone-amber-ico-fg);
  --lvl-high: var(--tone-red-ico-fg);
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
.hello__date::first-letter {
  text-transform: uppercase;
}
.hello h2 {
  margin: 0;
  font-size: 24px;
  line-height: 1.25;
  font-weight: 500;
}
.hello__sub {
  margin: 4px 0 0;
  max-width: 620px;
  font-size: 14px;
  color: var(--text-muted);
}
.hello__side {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.date {
  width: 170px;
}
.date :deep(.el-input__wrapper),
.refresh {
  height: 34px;
  border-radius: 6px;
}
.refresh {
  font-weight: 500;
}
.note {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid color-mix(in srgb, var(--tone-amber-ico-fg) 35%, transparent);
  background: color-mix(in srgb, var(--tone-amber-ico-fg) 10%, var(--surface));
  color: var(--text);
  font-size: 13px;
}
.note .el-icon {
  color: var(--tone-amber-ico-fg);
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
  padding: 48px 20px;
  color: var(--text-muted);
}
.failed b {
  font-weight: 500;
  color: var(--text);
}
.pad {
  padding: 20px;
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
  width: 16px;
  height: 11px;
  border-radius: 2px;
}

/* ---------- my trucks ---------- */
.mine {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 24px;
  padding: 14px 16px;
}
.mine__head {
  display: flex;
  align-items: center;
  gap: 12px;
}
.mine__head b {
  font-weight: 500;
}
.mine__head p {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--text-muted);
}
.mine__list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.mine__list button {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 10px 6px 6px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.mine__list button:hover {
  background: var(--nested-hover);
}
.mine__slot {
  font-variant-numeric: tabular-nums;
  color: var(--text-muted);
}
.tag {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.tag--in_queue {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.tag--passed {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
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
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kpi--btn:not(:disabled):hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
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
  grid-row: 1 / span 3;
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
.kpi__value--name {
  display: flex;
  align-items: center;
  gap: 8px;
  min-height: 28px;
  font-size: 16px;
  line-height: 1.3;
}
.kpi__value--time {
  font-size: 20px;
  line-height: 1.4;
}
.kpi__value--none,
html.dark .kpi__value--none {
  color: var(--text-muted);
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
.stale {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.stale i {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--lvl-mid);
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
  width: 300px;
  max-width: 100%;
}
.search :deep(.el-input__wrapper) {
  height: 34px;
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
.levels {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 6px;
  padding: 8px 16px;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: var(--nested-bg);
}
.level {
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
.level i {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: var(--lv);
}
.level small {
  font-weight: 400;
  color: var(--text-soft);
}
.level b {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.level:hover {
  background: var(--nested-hover);
}
.level--on,
.level--on:hover {
  border-color: var(--border);
  background: var(--surface);
}
.level--off {
  opacity: 0.5;
}
.level--none {
  --lv: var(--lvl-none);
}
.level--low {
  --lv: var(--lvl-low);
}
.level--mid {
  --lv: var(--lvl-mid);
}
.level--high {
  --lv: var(--lvl-high);
}

/* map + side list */
.split {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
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
  margin: 0;
  padding: 12px 16px 8px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.side__note {
  font-weight: 400;
  color: var(--text-soft);
}
.side__list {
  flex: 1;
  margin: 0;
  padding: 0 8px 10px;
  overflow-y: auto;
  list-style: none;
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
.srow__rank {
  flex: none;
  width: 22px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-soft);
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.srow__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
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
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--text-soft);
}
.srow__num {
  flex: none;
  min-width: 36px;
  font: 700 14px var(--font-sans);
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.srow__num--zero {
  color: var(--text-soft);
  font-weight: 500;
}
.bar {
  display: block;
  height: 6px;
  border-radius: 999px;
  background: var(--track);
  overflow: hidden;
}
.bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
}
.bar--none {
  background: var(--lvl-none);
}
.bar--low {
  background: var(--lvl-low);
}
.bar--mid {
  background: var(--lvl-mid);
}
.bar--high {
  background: var(--lvl-high);
}
.empty {
  margin: 0;
  padding: 40px 20px;
  font-size: 13px;
  color: var(--text-muted);
  text-align: center;
}

/* table */
.table-wrap {
  overflow-x: auto;
}
.tbl {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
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
.th {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  background: none;
  color: inherit;
  font: inherit;
  cursor: pointer;
}
.th:hover {
  color: var(--text);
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
.tbl tbody tr:last-child td {
  border-bottom: 0;
}
.c-rank {
  width: 44px;
  color: var(--text-soft);
  font-variant-numeric: tabular-nums;
  text-align: right !important;
}
.c-num {
  text-align: right !important;
  font-variant-numeric: tabular-nums;
}
.c-num .th {
  flex-direction: row-reverse;
}
.c-week {
  width: 130px;
}
.c-go {
  width: 36px;
  color: var(--text-soft);
}
.cp {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 220px;
}
.cp__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.cp__text b {
  font-weight: 500;
}
.cp__text small {
  font-size: 12px;
  color: var(--text-soft);
}
.qcell {
  display: inline-flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 5px;
  width: 110px;
}
.qcell b {
  font-size: 14px;
  font-weight: 700;
}
.qcell .bar {
  width: 100%;
}
.zero,
.qcell b.zero {
  color: var(--text-soft);
  font-weight: 500;
}
.muted {
  color: var(--text-muted);
  white-space: nowrap;
}
.lvl {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
  background: var(--lvl-bg);
  color: var(--lvl-fg);
}
.lvl i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--lv);
}
.lvl--none {
  --lv: var(--lvl-none);
  --lvl-bg: var(--tone-neutral-bg);
  --lvl-fg: var(--tone-neutral-fg);
}
.lvl--low {
  --lv: var(--lvl-low);
  --lvl-bg: var(--tone-green-bg);
  --lvl-fg: var(--tone-green-fg);
}
.lvl--mid {
  --lv: var(--lvl-mid);
  --lvl-bg: var(--tone-amber-bg);
  --lvl-fg: var(--tone-amber-fg);
}
.lvl--high {
  --lv: var(--lvl-high);
  --lvl-bg: var(--tone-red-bg);
  --lvl-fg: var(--tone-red-fg);
}

/* ---------- responsive ---------- */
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
    grid-template-rows: 420px auto;
    height: auto;
  }
  .side {
    max-height: 420px;
    border-left: 0;
    border-top: 1px solid var(--border);
  }
}
@media (max-width: 640px) {
  .hello__side,
  .date,
  .search {
    width: 100%;
  }
  .date {
    flex: 1;
  }
  .toolbar {
    flex-direction: column;
    align-items: stretch;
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
  .kpi__value--name {
    font-size: 15px;
  }
  .kpi__value--time {
    font-size: 18px;
  }
  .cp {
    min-width: 0;
  }
}
</style>
