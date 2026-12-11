<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Box, Close, Delete, EditPen, Filter, Picture, Plus, Promotion, Refresh, Search, Sell, SoldOut } from '@element-plus/icons-vue'
import TruckCard from '@/components/carrier/TruckCard.vue'
import TruckFilterPanel from '@/components/carrier/TruckFilterPanel.vue'
import TruckFilesDialog from '@/components/carrier/TruckFilesDialog.vue'
import TruckListingDialog from '@/components/carrier/TruckListingDialog.vue'
import TruckListingDrawer from '@/components/carrier/TruckListingDrawer.vue'
import { truckMarketApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useTruckMarketFilters } from '@/composables/useTruckMarketFilters'
import { TRUCK_LISTING_STATUSES, TRUCK_SORTS, type Page, type TruckListing, type TruckListingStatus, type TruckSort } from '@/types/carrier'

const { t } = useI18n()
const fs = useTruckMarketFilters()
const { q, setQuery, filters, sort, pageNo, types, currencies } = fs

const tab = computed(() => (q('tab') === 'mine' ? 'mine' : 'market'))
const myStatus = computed<TruckListingStatus | undefined>(() =>
  TRUCK_LISTING_STATUSES.includes(q('status') as TruckListingStatus) ? (q('status') as TruckListingStatus) : undefined,
)

/* ---------- data ---------- */
const listings = ref<Page<TruckListing> | null>(null)
const mine = ref<Page<TruckListing> | null>(null)
const counts = ref<Record<string, number>>({})
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    if (tab.value === 'market') listings.value = await truckMarketApi.browse(filters.value)
    else mine.value = await truckMarketApi.mine({ status: myStatus.value, page: pageNo.value, per_page: 24 })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...TRUCK_LISTING_STATUSES] as const
  const totals = await Promise.allSettled(keys.map((k) => truckMarketApi.countMine(k === 'all' ? undefined : k)))
  const next: Record<string, number> = {}
  totals.forEach((r, i) => (next[keys[i]!] = r.status === 'fulfilled' ? r.value : 0))
  counts.value = next
}
function refresh(): void {
  load()
  loadCounts()
}
watch([tab, () => (tab.value === 'market' ? JSON.stringify(filters.value) : `${myStatus.value}|${pageNo.value}`)], load)
onMounted(() => {
  refresh()
  fs.loadLookups()
})

/* ---------- filter inputs (applied on change, search debounced) ---------- */
const search = ref(q('search') ?? '')
let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => setQuery({ search: v.trim() || undefined, page: undefined }), 350)
})
const filtersDrawer = ref(false)
/** The listings scroll inside their own box — a new page starts from its top. */
const list = ref<HTMLElement | null>(null)
watch(pageNo, () => list.value?.scrollTo({ top: 0 }))
function resetAll(): void {
  search.value = ''
  fs.reset()
}

/* ---------- detail ---------- */
const openId = computed(() => Number(q('open')) || null)
const drawer = ref<InstanceType<typeof TruckListingDrawer> | null>(null)

/* ---------- my listings ---------- */
const dialogTarget = ref<TruckListing | 'new' | null>(null)
const filesFor = ref<TruckListing | null>(null)
const filesTab = ref<'media' | 'documents'>('media')
const busy = ref<number | null>(null)
/** The phone used on our latest listing, to pre-fill a new one. */
const lastPhone = computed(() => mine.value?.items.find((l) => l.contact_phone)?.contact_phone ?? null)

function onSaved(listing: TruckListing, created: boolean): void {
  dialogTarget.value = null
  refresh()
  if (created) {
    // Straight to the photos — a listing without them hardly sells.
    setQuery({ tab: 'mine', status: undefined, page: undefined, open: listing.id })
    openFiles(listing, 'media')
  } else drawer.value?.reload()
}

async function openFiles(listing: TruckListing, which: 'media' | 'documents' = 'media'): Promise<void> {
  filesTab.value = which
  try {
    filesFor.value = await truckMarketApi.show(listing.id)
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}
async function onFilesChanged(): Promise<void> {
  if (filesFor.value) filesFor.value = await truckMarketApi.show(filesFor.value.id).catch(() => filesFor.value)
  load()
  drawer.value?.reload()
}

type Action = 'publish' | 'sold' | 'archive' | 'delete'
const ACTIONS: Record<Action, { call: (id: number) => Promise<unknown>; done: string; confirm?: boolean }> = {
  publish: { call: truckMarketApi.publish, done: 'carrier.truck.actions.published' },
  sold: { call: truckMarketApi.markSold, done: 'carrier.truck.actions.sold_done', confirm: true },
  archive: { call: truckMarketApi.archive, done: 'carrier.truck.actions.archived', confirm: true },
  delete: { call: truckMarketApi.remove, done: 'carrier.truck.actions.deleted', confirm: true },
}

async function act(listing: TruckListing, action: Action): Promise<void> {
  const spec = ACTIONS[action]
  if (action === 'publish' && !listing.media_count && !listing.media?.length) {
    try {
      await ElMessageBox.confirm(t('carrier.truck.actions.no_photo_text'), t('carrier.truck.actions.no_photo_title'), {
        confirmButtonText: t('carrier.truck.actions.publish_anyway'),
        cancelButtonText: t('carrier.truck.actions.add_photos'),
        distinguishCancelAndClose: true,
        type: 'warning',
      })
    } catch (reason) {
      if (reason === 'cancel') openFiles(listing, 'media')
      return
    }
  }
  if (spec.confirm) {
    try {
      await ElMessageBox.confirm(t(`carrier.truck.actions.confirm.${action}`), t(`carrier.truck.actions.${action}`), {
        confirmButtonText: t(`carrier.truck.actions.${action}`),
        cancelButtonText: t('common.cancel'),
        confirmButtonClass: action === 'delete' ? 'el-button--danger' : undefined,
        type: 'warning',
      })
    } catch {
      return
    }
  }
  busy.value = listing.id
  try {
    await spec.call(listing.id)
    ElMessage.success(t(spec.done))
    refresh()
    if (action === 'delete') setQuery({ open: undefined })
    else drawer.value?.reload()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

/** What a listing in this status can do next. */
const canPublish = (l: TruckListing) => l.status === 'qoralama'
const canSell = (l: TruckListing) => l.status === 'faol'
const canArchive = (l: TruckListing) => l.status === 'faol' || l.status === 'qoralama' || l.status === 'sotilgan'
const canEdit = (l: TruckListing) => l.status !== 'arxivlangan' && l.status !== 'sotilgan'
</script>

<template>
  <div class="page" :class="{ 'page--market': tab === 'market' }">
    <section class="topbar">
      <nav class="tabs">
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': tab === 'market' }" @click="setQuery({ tab: undefined, page: undefined, open: undefined })">
          {{ $t('carrier.truck.tabs.market') }}
        </button>
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': tab === 'mine' }" @click="setQuery({ tab: 'mine', page: undefined, open: undefined })">
          {{ $t('carrier.truck.tabs.mine') }}
          <span v-if="counts.all" class="tabs__count">{{ counts.all }}</span>
        </button>
      </nav>
      <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.truck.add') }}</el-button>
    </section>

    <template v-if="tab === 'market'">
      <div class="market">
        <aside class="card sidebar">
          <TruckFilterPanel :state="fs" />
        </aside>

        <div class="results">
          <section class="head">
            <el-input v-model="search" :prefix-icon="Search" clearable :placeholder="$t('carrier.truck.search_ph')" size="large" class="head__search" />
            <el-select :model-value="sort" size="large" class="head__sort" @update:model-value="(v: TruckSort) => fs.set('sort', v === 'newest' ? undefined : v)">
              <el-option v-for="o in TRUCK_SORTS" :key="o" :value="o" :label="$t(`carrier.truck.sorts.${o}`)" />
            </el-select>
            <el-badge :value="fs.chips.value.length" :hidden="!fs.chips.value.length" class="head__filters">
              <el-button size="large" :icon="Filter" @click="filtersDrawer = true">{{ $t('carrier.truck.filters') }}</el-button>
            </el-badge>
            <el-tooltip :content="$t('common.refresh')">
              <el-button :icon="Refresh" circle size="large" :loading="loading" @click="load" />
            </el-tooltip>
          </section>

          <div class="summary">
            <span v-if="listings" class="found">{{ $t('carrier.truck.found', { n: listings.pagination.total }) }}</span>
            <button v-for="c in fs.chips.value" :key="c.key" type="button" class="fchip" @click="fs.clearChip(c.clear)">
              {{ c.label }} <el-icon><Close /></el-icon>
            </button>
            <el-button v-if="fs.chips.value.length > 1" text type="primary" size="small" @click="fs.reset()">{{ $t('carrier.truck.reset') }}</el-button>
          </div>

          <div ref="list" class="list">
            <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

            <div v-if="loading && !listings" class="grid grid--market">
              <div v-for="i in 6" :key="i" class="card"><el-skeleton :rows="4" animated /></div>
            </div>
            <div v-else-if="listings && listings.items.length" v-loading="loading" class="grid grid--market">
              <TruckCard v-for="l in listings.items" :key="l.id" :listing="l" @open="setQuery({ open: l.id }, true)">
                <template #foot>
                  <span class="seller">{{ l.seller.name }}</span>
                </template>
              </TruckCard>
            </div>
            <section v-else-if="!error" class="card empty">
              <div class="empty__icon"><el-icon :size="30"><Sell /></el-icon></div>
              <b>{{ $t('carrier.truck.empty_title') }}</b>
              <span>{{ $t('carrier.truck.empty_text') }}</span>
              <el-button v-if="fs.chips.value.length || filters.search" @click="resetAll">{{ $t('carrier.truck.reset') }}</el-button>
            </section>

            <footer v-if="(listings?.pagination.last_page ?? 0) > 1" class="pager">
              <el-pagination
                :current-page="listings!.pagination.current_page"
                :page-size="listings!.pagination.per_page"
                :total="listings!.pagination.total"
                layout="prev, pager, next"
                background
                @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
              />
            </footer>
          </div>
        </div>
      </div>

      <el-drawer v-model="filtersDrawer" direction="ltr" size="340px" :with-header="false" class="truck-filters-drawer">
        <TruckFilterPanel :state="fs" />
        <template #footer>
          <el-button type="primary" class="show-btn" @click="filtersDrawer = false">
            {{ $t('carrier.truck.show_n', { n: listings?.pagination.total ?? 0 }) }}
          </el-button>
        </template>
      </el-drawer>
    </template>

    <!-- my listings -->
    <template v-else>
      <div class="mine-tools">
        <nav class="tabs tabs--sm">
          <button
            v-for="key in ['all', ...TRUCK_LISTING_STATUSES]"
            :key="key"
            type="button"
            class="tabs__tab"
            :class="{ 'tabs__tab--on': (myStatus ?? 'all') === key }"
            @click="setQuery({ status: key === 'all' ? undefined : key, page: undefined })"
          >
            {{ key === 'all' ? $t('carrier.truck.all') : $t(`carrier.truck.statuses.${key}`) }}
            <span class="tabs__count">{{ counts[key] ?? 0 }}</span>
          </button>
        </nav>
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
      </div>

      <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

      <div v-if="loading && !mine" class="grid">
        <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="4" animated /></div>
      </div>
      <div v-else-if="mine && mine.items.length" v-loading="loading" class="grid">
        <TruckCard v-for="l in mine.items" :key="l.id" :listing="l" @open="setQuery({ open: l.id }, true)">
          <template #head>
            <span class="pill" :class="`pill--${l.status}`"><i />{{ $t(`carrier.truck.statuses.${l.status}`) }}</span>
            <span class="spacer" />
            <el-tooltip v-if="canEdit(l)" :content="$t('carrier.truck.actions.edit')">
              <el-button :icon="EditPen" circle size="small" @click="dialogTarget = l" />
            </el-tooltip>
            <el-tooltip :content="$t('carrier.truck.files.title')">
              <el-button :icon="Picture" circle size="small" @click="openFiles(l)" />
            </el-tooltip>
          </template>
          <template #foot>
            <el-button v-if="canPublish(l)" type="primary" size="small" :icon="Promotion" :loading="busy === l.id" @click.stop="act(l, 'publish')">
              {{ $t('carrier.truck.actions.publish') }}
            </el-button>
            <span v-else class="complete">{{ $t('carrier.truck.completeness') }} {{ l.completeness_percent }}%</span>
          </template>
        </TruckCard>
      </div>
      <section v-else-if="!error" class="card empty">
        <div class="empty__icon"><el-icon :size="30"><Sell /></el-icon></div>
        <b>{{ myStatus ? $t('carrier.truck.mine_empty_status') : $t('carrier.truck.mine_empty_title') }}</b>
        <span v-if="!myStatus">{{ $t('carrier.truck.mine_empty_text') }}</span>
        <el-button v-if="!myStatus" type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.truck.add') }}</el-button>
      </section>

      <footer v-if="(mine?.pagination.last_page ?? 0) > 1" class="pager">
        <el-pagination
          :current-page="mine!.pagination.current_page"
          :page-size="mine!.pagination.per_page"
          :total="mine!.pagination.total"
          layout="prev, pager, next"
          background
          @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
        />
      </footer>
    </template>

    <TruckListingDrawer
      ref="drawer"
      :id="openId"
      :owner="tab === 'mine'"
      @close="setQuery({ open: undefined })"
      @open="(id) => setQuery({ open: id })"
    >
      <template v-if="tab === 'mine'" #status="{ listing }">
        <span class="pill" :class="`pill--${listing.status}`"><i />{{ $t(`carrier.truck.statuses.${listing.status}`) }}</span>
      </template>
      <template v-if="tab === 'mine'" #top="{ listing }">
        <el-alert
          v-if="listing.rejection_reason && listing.status === 'qoralama'"
          type="error"
          :title="$t('carrier.truck.rejected_title')"
          :description="listing.rejection_reason"
          show-icon
          :closable="false"
          class="block"
        />
        <el-alert v-else-if="listing.status === 'qoralama'" type="info" :title="$t('carrier.truck.draft_hint')" show-icon :closable="false" class="block" />
        <el-alert v-else-if="listing.status === 'moderatsiyada'" type="warning" :title="$t('carrier.truck.moderation_hint')" show-icon :closable="false" class="block" />
      </template>
      <template v-if="tab === 'mine'" #side="{ listing }">
        <section class="owner-card">
          <span class="owner-card__label">{{ $t('carrier.truck.form.phone') }}</span>
          <b>{{ listing.contact_phone }}</b>
          <span class="owner-card__label">{{ $t('carrier.truck.files.title') }}</span>
          <div class="owner-card__files">
            <el-button :icon="Picture" @click="openFiles(listing, 'media')">{{ listing.media?.length ?? 0 }}</el-button>
            <el-button :icon="Box" @click="openFiles(listing, 'documents')">{{ listing.documents?.length ?? 0 }}</el-button>
          </div>
        </section>
      </template>
      <template v-if="tab === 'mine'" #actions="{ listing }">
        <footer class="actions">
          <el-button v-if="canPublish(listing)" size="large" type="primary" :icon="Promotion" :loading="busy === listing.id" @click="act(listing, 'publish')">
            {{ $t('carrier.truck.actions.publish') }}
          </el-button>
          <el-button v-if="canSell(listing)" size="large" type="success" :icon="SoldOut" :loading="busy === listing.id" @click="act(listing, 'sold')">
            {{ $t('carrier.truck.actions.sold') }}
          </el-button>
          <el-button v-if="canEdit(listing)" size="large" :icon="EditPen" @click="dialogTarget = listing">{{ $t('carrier.truck.actions.edit') }}</el-button>
          <el-button size="large" :icon="Picture" @click="openFiles(listing)">{{ $t('carrier.truck.files.title') }}</el-button>
          <span class="spacer" />
          <el-button v-if="canArchive(listing)" size="large" :loading="busy === listing.id" @click="act(listing, 'archive')">{{ $t('carrier.truck.actions.archive') }}</el-button>
          <el-button size="large" class="danger-soft" :icon="Delete" :loading="busy === listing.id" @click="act(listing, 'delete')">{{ $t('carrier.truck.actions.delete') }}</el-button>
        </footer>
      </template>
    </TruckListingDrawer>

    <TruckListingDialog :target="dialogTarget" :types="types" :currencies="currencies" :default-phone="lastPhone" @close="dialogTarget = null" @saved="onSaved" />
    <TruckFilesDialog :listing="filesFor" :tab="filesTab" @close="filesFor = null" @changed="onFilesChanged" />
  </div>
</template>

<style scoped>
.page {
  margin: 0 auto;
}
/* Market tab: the page fills the viewport, so the tabs, search bar and filter sidebar stay put
   and only the listings scroll beneath the search. 68px = panel top bar, 56px = content padding. */
.page--market {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 124px);
  height: calc(100dvh - 124px);
  min-height: 420px;
}
.page--market .market {
  flex: 1;
  min-height: 0;
  grid-template-rows: minmax(0, 1fr);
  align-items: stretch;
}
.sidebar {
  overflow-y: auto;
  padding: 16px;
}
.results {
  display: flex;
  flex-direction: column;
  min-height: 0;
}
.list {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  margin: 0 -6px;
  padding: 2px 6px 16px;
  scrollbar-width: thin;
}
.topbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}
/* segmented control */
.tabs {
  display: flex;
  gap: 2px;
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
  overflow-x: auto;
}
html.dark .tabs {
  background: rgba(255, 255, 255, 0.1);
}
.tabs__tab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 32px;
  padding: 0 14px;
  border: 0;
  border-radius: 6px;
  background: none;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  white-space: nowrap;
  cursor: pointer;
}
.tabs__tab:hover {
  color: var(--text);
}
.tabs--sm .tabs__tab {
  height: 28px;
  padding: 0 11px;
}
.tabs__tab--on {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 2px rgba(17, 24, 39, 0.08);
}
html.dark .tabs__tab--on {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  box-shadow: none;
}
.tabs__count {
  min-width: 20px;
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}
.tabs__tab--on .tabs__count {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.mine-tools {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 14px;
}
/* Soft status badge. It also sits over truck photos, so the (translucent in dark) tone is
   layered on the card surface to stay solid. */
.pill {
  --pill-bg: var(--tone-neutral-bg);
  --pill-fg: var(--tone-neutral-fg);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  color: var(--pill-fg);
  background: linear-gradient(var(--pill-bg), var(--pill-bg)), var(--surface);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--faol {
  --pill-bg: var(--tone-green-bg);
  --pill-fg: var(--tone-green-fg);
}
.pill--moderatsiyada {
  --pill-bg: var(--tone-amber-bg);
  --pill-fg: var(--tone-amber-fg);
}
.pill--sotilgan {
  --pill-bg: var(--tone-blue-bg);
  --pill-fg: var(--tone-blue-fg);
}
.spacer {
  flex: 1;
}
.complete {
  font-size: 12px;
  color: var(--text-muted);
  white-space: nowrap;
}
.owner-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.owner-card b {
  font-weight: 500;
  font-variant-numeric: tabular-nums;
}
.owner-card__label {
  margin-top: 4px;
  font-size: 12px;
  color: var(--text-muted);
}
.owner-card__files {
  display: flex;
  gap: 8px;
}
.owner-card__files .el-button {
  flex: 1;
  margin: 0;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--surface);
}
html.dark .actions {
  background: var(--bg);
}
.actions .el-button {
  margin: 0;
}
.danger-soft {

  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.market {
  display: grid;
  grid-template-columns: 270px minmax(0, 1fr);
  gap: 12px;
  align-items: start;
}
.head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}
.head__search {
  flex: 1;
  min-width: 0;
}
.head__sort {
  width: 200px;
}
.head__filters {
  display: none;
}
.summary {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  min-height: 28px;
  margin-bottom: 12px;
}
.found {
  margin-right: 6px;
  color: var(--text-muted);
  font-size: 13px;
}
.fchip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 6px 2px 8px;
  border: 1px solid transparent;
  border-radius: 6px;
  background: var(--brand-50);
  color: var(--accent-text);
  font: 500 12px/20px var(--font-sans);
  cursor: pointer;
}
.fchip:hover {
  border-color: var(--accent-text);
}
.show-btn {
  width: 100%;
}
.card {
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.block {
  margin-bottom: 14px;
}
.grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.grid--market {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.seller {
  min-width: 0;
  max-width: 45%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 12px;
  color: var(--text-muted);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 56px 20px;
  text-align: center;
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


.pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}
/* wide screens: more columns, in step with the cargo market grid */
@media (min-width: 1700px) {
  .grid {
    grid-template-columns: repeat(5, minmax(0, 1fr));
  }
  .grid--market {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (min-width: 2200px) {
  .grid {
    grid-template-columns: repeat(6, minmax(0, 1fr));
  }
  .grid--market {
    grid-template-columns: repeat(5, minmax(0, 1fr));
  }
}
@media (max-width: 1200px) {
  .grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .grid--market {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 1024px) {
  .page--market {
    height: calc(100vh - 108px);
    height: calc(100dvh - 108px);
  }
}
@media (max-width: 1000px) {
  .market {
    grid-template-columns: 1fr;
  }
  .sidebar {
    display: none;
  }
  .head__filters {
    display: inline-flex;
  }
}
@media (max-width: 900px) {
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 640px) {
  .head {
    flex-wrap: wrap;
  }
  .head__search {
    flex-basis: 100%;
  }
  .head__sort {
    flex: 1;
    width: auto;
  }
}
@media (max-width: 560px) {
  .grid,
  .grid--market {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
@media (max-width: 400px) {
  .truck-filters-drawer {
    width: 100% !important;
  }
}
</style>
