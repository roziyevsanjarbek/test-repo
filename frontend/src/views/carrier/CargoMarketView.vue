<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Box, List, MapLocation, Phone, Refresh, Search } from '@element-plus/icons-vue'
import EgsLoadDrawer from '@/components/carrier/EgsLoadDrawer.vue'
import MarketMap, { type Bbox, type MapPoint } from '@/components/carrier/market/MarketMap.vue'
import { egsLoadsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import type { EgsLoad, Page } from '@/types/carrier'
import { formatDate } from '@/utils/date'

/**
 * Loads: only EGS loads from the Zanjeer CRM — nobody posts cargo on the
 * platform. Read-only; a load is taken by calling the EGS operator.
 */
const { get: q, set: setQuery } = useQueryState()

const page = computed(() => Math.max(1, Number(q('page')) || 1))
const view = computed(() => (q('view') === 'map' ? 'map' : 'list'))

/* ---------- map ---------- */
/** The newest CRM loads with a loading point, fetched once per search and filtered by the visible area here. */
const egsMap = ref<{ search: string; loads: EgsLoad[]; scanned: number } | null>(null)
async function egsMapData(): Promise<{ loads: EgsLoad[]; scanned: number }> {
  const search = q('esearch') ?? ''
  if (egsMap.value?.search !== search) egsMap.value = { search, ...(await egsLoadsApi.map(search || undefined)) }
  return egsMap.value
}
async function fetchEgsPoints(bbox: Bbox): Promise<MapPoint[]> {
  const { loads } = await egsMapData()
  return loads
    .filter((l) => l.from_lat! >= bbox.min_lat && l.from_lat! <= bbox.max_lat && l.from_lng! >= bbox.min_lng && l.from_lng! <= bbox.max_lng)
    .map((l) => ({
      type: 'pin' as const,
      id: l.id,
      lat: l.from_lat!,
      lng: l.from_lng!,
      title: l.title || `#${l.id}`,
      subtitle: [l.from_address, l.to_address].filter(Boolean).join(' → '),
      price: l.loading_at ? formatDate(l.loading_at) : null,
    }))
}
function openEgs(id: number): void {
  egsOpen.value = egsMap.value?.loads.find((l) => l.id === id) ?? null
}

/* ---------- list ---------- */
const egs = ref<Page<EgsLoad> | null>(null)
/** The CRM has no single-load endpoint: the drawer shows the row we already have. */
const egsOpen = ref<EgsLoad | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    egs.value = await egsLoadsApi.list({ search: q('esearch'), page: page.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch([page, () => q('esearch')], load)
onMounted(load)

/** EGS loads are searched by cargo name — all the CRM can filter on. */
const egsSearch = ref(q('esearch') ?? '')
let egsTimer: ReturnType<typeof setTimeout> | undefined
watch(egsSearch, () => {
  clearTimeout(egsTimer)
  egsTimer = setTimeout(() => setQuery({ esearch: egsSearch.value.trim() || undefined, page: undefined }), 400)
})
/** The loads scroll inside their own box — a new page starts from its top. */
const list = ref<HTMLElement | null>(null)
watch(() => q('page'), () => list.value?.scrollTo({ top: 0 }))
</script>

<template>
  <div class="page page--market">
    <section class="head">
      <h2 class="head__title">{{ $t('carrier.market.tabs.egs') }}</h2>
      <el-tooltip :content="$t('common.refresh')">
        <el-button :icon="Refresh" circle :loading="loading" @click="load" />
      </el-tooltip>
    </section>

    <!-- EGS loads: read-only, taken by calling the EGS operator -->
    <div class="results">
      <section class="filters">
        <el-input v-model="egsSearch" :placeholder="$t('carrier.market.egs.search_ph')" clearable size="large" class="f-search">
          <template #prefix><el-icon :size="18"><Search /></el-icon></template>
        </el-input>
        <div class="f-view" role="tablist">
          <button type="button" role="tab" :aria-selected="view === 'list'" class="f-view__btn" :class="{ 'f-view__btn--on': view === 'list' }" @click="setQuery({ view: undefined })">
            <el-icon><List /></el-icon>{{ $t('carrier.market_map.list') }}
          </button>
          <button type="button" role="tab" :aria-selected="view === 'map'" class="f-view__btn" :class="{ 'f-view__btn--on': view === 'map' }" @click="setQuery({ view: 'map', page: undefined })">
            <el-icon><MapLocation /></el-icon>{{ $t('carrier.market_map.map') }}
          </button>
        </div>
      </section>
      <div class="summary">
        <span v-if="view === 'map' && egsMap" class="found">{{ $t('carrier.market_map.egs_found', { n: egsMap.loads.length, m: egsMap.scanned }) }}</span>
        <span v-else-if="egs && view === 'list'" class="found">{{ $t('carrier.market.egs.found', { n: egs.pagination.total }) }}</span>
        <span class="spacer" />
        <span class="hint">{{ $t('carrier.market.egs.hint') }}</span>
      </div>

      <MarketMap
        v-if="view === 'map'"
        kind="cargo"
        :fetcher="fetchEgsPoints"
        :refresh-key="`egs:${q('esearch') ?? ''}`"
        :selected="egsOpen?.id ?? null"
        :legend="$t('carrier.market_map.legend.egs')"
        class="mapbox"
        @select="openEgs"
      />
      <div v-else ref="list" class="list">
        <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

        <div v-if="loading && !egs" class="grid">
          <div v-for="i in 6" :key="i" class="card"><el-skeleton :rows="4" animated /></div>
        </div>

        <div v-else-if="egs && egs.items.length" v-loading="loading" class="grid">
          <article v-for="l in egs.items" :key="l.id" class="card cargo cargo--egs" @click="egsOpen = l">
            <span class="egs-badge">EGS</span>
            <div class="cargo__route">
              <div class="end">
                <span class="dot dot--from" />
                <div>
                  <b>{{ l.from_address ?? '—' }}</b>
                  <span v-if="l.loading_at">{{ $t('carrier.trips.loading') }}: {{ formatDate(l.loading_at) }}</span>
                </div>
              </div>
              <div class="end">
                <span class="dot dot--to" />
                <div>
                  <b>{{ l.to_address ?? '—' }}</b>
                </div>
              </div>
            </div>
            <h3 v-if="l.title" class="cargo__name">{{ l.title }}</h3>
            <p class="cargo__what">
              {{ [l.transport_type_name, l.count_of_cars ? $t('carrier.market.egs.cars', { n: l.count_of_cars }) : null].filter(Boolean).join(' · ') }}
            </p>
            <footer class="cargo__foot">
              <span class="operator">
                <small>{{ $t('carrier.market.egs.operator') }}</small>
                <b>{{ l.operator.name ?? '—' }}</b>
              </span>
              <a v-if="l.operator.phone" :href="`tel:${l.operator.phone}`" class="call" @click.stop>
                <el-icon><Phone /></el-icon>{{ l.operator.phone }}
              </a>
            </footer>
          </article>
        </div>

        <section v-else-if="!error" class="card empty">
          <div class="empty__icon"><el-icon :size="30"><Box /></el-icon></div>
          <b>{{ q('esearch') ? $t('carrier.market.empty_title') : $t('carrier.market.egs.empty_title') }}</b>
          <span v-if="!q('esearch')">{{ $t('carrier.market.egs.empty_text') }}</span>
          <el-button v-else @click="egsSearch = ''">{{ $t('carrier.market.filters.reset') }}</el-button>
        </section>

        <footer v-if="egs && egs.pagination.last_page > 1" class="pager">
          <el-pagination
            :current-page="egs.pagination.current_page"
            :page-size="egs.pagination.per_page"
            :total="egs.pagination.total"
            layout="prev, pager, next"
            background
            @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
          />
        </footer>
      </div>
    </div>


    <EgsLoadDrawer :load="egsOpen" @close="egsOpen = null" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges. */
.page {
  margin: 0 auto;
}
/* The page fills the viewport, so the title and search bar stay put
   and only the listings scroll beneath the search. 68px = panel top bar, 56px = content padding. */
.page--market {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 124px);
  height: calc(100dvh - 124px);
  min-height: 420px;
}
.results {
  display: flex;
  flex-direction: column;
  min-height: 0;
}
.mapbox {
  flex: 1;
  min-height: 460px;
  margin-bottom: 16px;
}
/* list / map: segmented control */
.f-view {
  display: inline-flex;
  flex: none;
  gap: 2px;
  height: var(--ctl-h);
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
}
html.dark .f-view {
  background: rgba(255, 255, 255, 0.1);
}
.f-view__btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 100%;
  padding: 0 14px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}
.f-view__btn .el-icon {
  font-size: 15px;
}
.f-view__btn:hover:not(.f-view__btn--on) {
  color: var(--text);
}
.f-view__btn--on {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 2px rgba(17, 24, 39, 0.08);
}
html.dark .f-view__btn--on {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  box-shadow: none;
}
.list {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  margin: 0 -6px;
  padding: 2px 6px 16px;
  scrollbar-width: thin;
}
.head__title {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
}
.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}
.filters {
  /* Search, sort, view switch and the filters button share one height. */
  --ctl-h: 40px;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
}
.f-search {
  flex: 1;
  min-width: 0;
}
.f-search :deep(.el-input__wrapper) {
  box-sizing: border-box;
  height: var(--ctl-h);
  min-height: var(--ctl-h);
  border-radius: 8px;
}
.summary {
  display: flex;
  align-items: center;
  min-height: 28px;
  margin-bottom: 12px;
}
.found {
  font-size: 13px;
  font-weight: 500;
  color: var(--text-muted);
}
.spacer {
  flex: 1;
}
.block {
  margin-bottom: 16px;
}
.grid {
  --cols: 3;
  display: grid;
  grid-template-columns: repeat(var(--cols), minmax(0, 1fr));
  gap: 12px;
  container-type: inline-size;
}
.card {
  padding: 18px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
/* As tall as a truck market card of the same width: its 16:10 photo plus ~150px of text. */
.cargo {
  min-height: calc((100cqw - (var(--cols) - 1) * 12px) / var(--cols) * 0.625 + 150px);
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 18px 20px;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.cargo:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.cargo__route {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.cargo__route::before {
  content: '';
  position: absolute;
  top: 16px;
  bottom: 30px;
  left: 6px;
  border-left: 2px dashed var(--border-strong);
}
.end {
  display: flex;
  gap: 12px;
}
.end div {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.end b {
  font-size: 16px;
  font-weight: 500;
  color: var(--text);
}
html.dark .end b {
  color: #fff;
}
.end span {
  font-size: 12px;
  color: var(--text-muted);
}
.dot {
  position: relative;
  flex: none;
  width: 14px;
  height: 14px;
  margin-top: 4px;
  border-radius: 50%;
  border: 3px solid;
  background: var(--surface);
}
.dot--from {
  border-color: var(--tone-blue-ico-fg);
}
.dot--to {
  border-color: var(--tone-green-ico-fg);
}
.cargo--egs {
  position: relative;
}
.egs-badge {
  position: absolute;
  top: 14px;
  right: 14px;
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-cyan-bg);
  color: var(--tone-cyan-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.cargo--egs .cargo__route {
  padding-right: 48px;
}
.operator {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.3;
}
.operator small {
  font-size: 11px;
  color: var(--text-soft);
}
.operator b {
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.call {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-left: auto;
  height: 32px;
  padding: 0 12px;
  border-radius: 6px;
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
  white-space: nowrap;
}
.call:hover {
  color: var(--tone-green-fg);
  opacity: 0.85;
}
.hint {
  font-size: 12px;
  color: var(--text-soft);
}
.cargo__name {
  margin: 8px 0 -6px;
  padding-top: 14px;
  border-top: 1px dashed var(--border);
  overflow: hidden;
  font-size: 15px;
  font-weight: 500;
  color: var(--text);
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cargo__what {
  margin: 0;
  font-size: 13px;
  color: var(--text-muted);
}
.cargo__foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: auto;
  padding-top: 14px;
  border-top: 1px solid var(--border);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 56px 20px;
  text-align: center;
  font-size: 13px;
  color: var(--text-muted);
}
.empty b {
  color: var(--text);
  font-size: 15px;
  font-weight: 500;
}
.empty__icon {
  display: grid;
  place-items: center;
  width: 56px;
  height: 56px;
  margin-bottom: 6px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.empty__icon .el-icon {
  font-size: 26px !important;
}
.pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}
/* wide screens: more columns (kept in step with the truck market grid, whose card height this mirrors) */
@media (min-width: 1700px) {
  .grid {
    --cols: 4;
  }
}
@media (min-width: 2200px) {
  .grid {
    --cols: 5;
  }
}
@media (max-width: 1200px) {
  .grid {
    --cols: 2;
  }
}
@media (max-width: 1024px) {
  .page--market {
    height: calc(100vh - 108px);
    height: calc(100dvh - 108px);
  }
}
@media (max-width: 560px) {
  .grid {
    --cols: 1;
  }
}
@media (max-width: 700px) {
  .filters {
    flex-wrap: wrap;
  }
  .f-search {
    flex-basis: 100%;
  }
}
</style>

