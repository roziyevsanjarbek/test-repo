<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Calendar, Delete, EditPen, Plus, Promotion, Refresh, Right, User } from '@element-plus/icons-vue'
import TransportOfferDrawer from '@/components/carrier/TransportOfferDrawer.vue'
import TransportRequestCard from '@/components/carrier/TransportRequestCard.vue'
import TransportOfferDialog from '@/components/carrier/TransportOfferDialog.vue'
import { lookupApi, transportOffersApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import {
  TRANSPORT_REQUEST_STATUSES,
  type Currency,
  type Page,
  type TransportOffer,
  type TransportRequest,
  type TransportRequestStatus,
  type TransportType,
} from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { weightLabel } from '@/utils/carrier'

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()

const tab = computed(() => (q('tab') === 'requests' ? 'requests' : 'mine'))
const reqStatus = computed<TransportRequestStatus | undefined>(() => {
  const s = q('rstatus') ?? 'pending'
  return s === 'all' ? undefined : (TRANSPORT_REQUEST_STATUSES.includes(s as TransportRequestStatus) ? (s as TransportRequestStatus) : 'pending')
})
const offerFilter = computed(() => Number(q('offer')) || undefined)
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
/** The cards scroll inside their own box under the fixed tabs — a new tab or page starts from its top. */
const scroller = ref<HTMLElement | null>(null)
watch([tab, reqStatus, pageNo], () => scroller.value?.scrollTo({ top: 0 }))

/* ---------- data ---------- */
const offers = ref<Page<TransportOffer> | null>(null)
const requests = ref<Page<TransportRequest> | null>(null)
const counts = reactive<Record<string, number>>({ all: 0, pending: 0, accepted: 0, completed: 0, rejected: 0, withdrawn: 0 })
const types = ref<TransportType[]>([])
const currencies = ref<Currency[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    if (tab.value === 'mine') offers.value = await transportOffersApi.mine({ page: pageNo.value })
    else requests.value = await transportOffersApi.received({ status: reqStatus.value, transport_offer_id: offerFilter.value, page: pageNo.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...TRANSPORT_REQUEST_STATUSES] as const
  const totals = await Promise.allSettled(keys.map((k) => transportOffersApi.countReceived(k === 'all' ? undefined : k)))
  totals.forEach((r, i) => r.status === 'fulfilled' && (counts[keys[i]!] = r.value))
}
function refresh(): void {
  load()
  loadCounts()
}
watch([tab, reqStatus, offerFilter, pageNo], load)
onMounted(() => {
  refresh()
  lookupApi.transportTypes().then((l) => (types.value = l)).catch(() => {})
  lookupApi.currencyList().then((l) => (currencies.value = l)).catch(() => {})
})
useLiveRefresh('transport_offer', refresh)

const place = (p: TransportOffer['from']) => p.city?.name ?? '—'
const offerPrice = (o: TransportOffer) => (o.price != null && Number(o.price) > 0 ? formatMoney(o.price, o.currency?.code) : null)
const cap = (o: TransportOffer) =>
  [weightLabel(o.capacity_weight != null ? Number(o.capacity_weight) : null), o.capacity_volume ? `${Number(o.capacity_volume)} m³` : null].filter(Boolean).join(' · ')

/* ---------- my listings ---------- */
const dialogTarget = ref<TransportOffer | 'new' | null>(null)
const busy = ref<number | null>(null)

function onSaved(): void {
  dialogTarget.value = null
  refresh()
  drawer.value?.reload()
}
async function remove(o: TransportOffer): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier.tofr.delete_text'), t('carrier.tofr.delete_title'), {
      confirmButtonText: t('carrier.tofr.actions.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  await run(o.id, () => transportOffersApi.remove(o.id), 'carrier.tofr.deleted')
}

/* ---------- detail ---------- */
const openId = computed(() => Number(q('open')) || null)
const drawer = ref<InstanceType<typeof TransportOfferDrawer> | null>(null)
function onDrawerChanged(): void {
  refresh()
}

async function run(id: number, action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = id
  try {
    await action()
    ElMessage.success(t(doneKey))
    refresh()
    if (openId.value === id) setQuery({ open: undefined })
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}
</script>

<template>
  <div class="page page--fixed">
    <section class="head">
      <nav class="tabs">
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': tab === 'mine' }" @click="setQuery({ tab: undefined, page: undefined })">
          {{ $t('carrier.tofr.tabs.mine') }}
        </button>
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': tab === 'requests' }" @click="setQuery({ tab: 'requests', page: undefined })">
          {{ $t('carrier.tofr.tabs.requests') }}
          <span v-if="counts.pending" class="tabs__count tabs__count--hot">{{ counts.pending }}</span>
        </button>
      </nav>
      <div class="head__tools">
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.tofr.add') }}</el-button>
      </div>
    </section>

    <p v-if="tab === 'mine'" class="intro">{{ $t('carrier.tofr.intro') }}</p>
    <div v-else class="req-tools">
      <nav class="tabs tabs--sm">
        <button
          v-for="key in ['pending', 'accepted', 'completed', 'rejected', 'withdrawn', 'all']"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': (reqStatus ?? 'all') === key }"
          @click="setQuery({ rstatus: key === 'pending' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.tofr.req.tabs.${key}`) }}
          <span class="tabs__count">{{ counts[key] }}</span>
        </button>
      </nav>
      <el-tag v-if="offerFilter" closable type="primary" @close="setQuery({ offer: undefined })">{{ $t('carrier.tofr.req.for_offer') }} #{{ offerFilter }}</el-tag>
    </div>

    <div ref="scroller" class="scroller">
      <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

      <!-- my listings -->
      <template v-if="tab === 'mine'">
        <div v-if="loading && !offers" class="grid">
          <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="3" animated /></div>
        </div>
        <div v-else-if="offers && offers.items.length" v-loading="loading" class="grid">
          <article v-for="o in offers.items" :key="o.id" class="card offer" :class="`offer--${o.status}`" @click="setQuery({ open: o.id }, true)">
            <header class="offer__head" @click.stop>
              <span class="pill" :class="`pill--${o.status}`"><i />{{ $t(`carrier.tofr.status.${o.status}`) }}</span>
              <span class="spacer" />
              <template v-if="o.status === 'active'">
                <el-tooltip :content="$t('carrier.tofr.actions.edit')"><el-button :icon="EditPen" circle text @click="dialogTarget = o" /></el-tooltip>
                <el-tooltip :content="$t('carrier.tofr.actions.delete')"><el-button :icon="Delete" circle text :loading="busy === o.id" @click="remove(o)" /></el-tooltip>
              </template>
            </header>
            <h3 class="route">{{ place(o.from) }} <el-icon class="arrow"><Right /></el-icon> {{ place(o.to) }}</h3>
            <p class="sub">
              {{ [o.transport_type?.name, cap(o)].filter(Boolean).join(' · ') }}
              <span v-if="o.has_partial_cargo" class="chip">{{ $t('carrier.tofr.partial') }}</span>
            </p>
            <div class="offer__meta">
              <span><el-icon><Calendar /></el-icon>{{ $t('carrier.tofr.available', { date: formatDate(o.available_date) }) }}</span>
              <span v-if="o.payment_type">{{ $t(`carrier.tofr.pay_types.${o.payment_type}`) }}</span>
            </div>
            <footer class="offer__foot">
              <b v-if="offerPrice(o)" class="price">{{ offerPrice(o) }}</b>
              <span v-else class="price price--any">{{ $t('carrier.tofr.price_any') }}</span>
              <span class="spacer" />
              <button
                v-if="o.requests_count"
                type="button"
                class="reqs"
                :class="{ 'reqs--new': o.pending_requests_count }"
                @click.stop="setQuery({ open: o.id }, true)"
              >
                <el-icon><User /></el-icon>
                {{ o.pending_requests_count ? $t('carrier.tofr.requests_badge', { n: o.pending_requests_count }) : $t('carrier.tofr.requests_total', { n: o.requests_count }) }}
              </button>
              <span v-else class="reqs reqs--none">{{ $t('carrier.tofr.no_requests') }}</span>
            </footer>
          </article>
        </div>
        <section v-else-if="!error" class="card empty">
          <div class="empty__icon"><el-icon :size="30"><Promotion /></el-icon></div>
          <b>{{ $t('carrier.tofr.empty_title') }}</b>
          <span>{{ $t('carrier.tofr.empty_text') }}</span>
          <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.tofr.add') }}</el-button>
        </section>
      </template>

      <!-- incoming requests -->
      <template v-else>
        <div v-if="loading && !requests" class="list">
          <div v-for="i in 3" :key="i" class="card"><el-skeleton :rows="2" animated avatar /></div>
        </div>
        <div v-else-if="requests && requests.items.length" v-loading="loading" class="list">
          <TransportRequestCard
            v-for="r in requests.items"
            :key="r.id"
            :request="r"
            show-offer
            @changed="refresh"
          />
        </div>
        <section v-else-if="!error" class="card empty">
          <div class="empty__icon"><el-icon :size="30"><User /></el-icon></div>
          <b>{{ $t('carrier.tofr.req.empty_title') }}</b>
          <span>{{ $t('carrier.tofr.req.empty_text') }}</span>
        </section>
      </template>

      <footer v-if="((tab === 'mine' ? offers : requests)?.pagination.last_page ?? 0) > 1" class="pager">
        <el-pagination
          :current-page="(tab === 'mine' ? offers : requests)!.pagination.current_page"
          :page-size="(tab === 'mine' ? offers : requests)!.pagination.per_page"
          :total="(tab === 'mine' ? offers : requests)!.pagination.total"
          layout="prev, pager, next"
          hide-on-single-page
          background
          @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
        />
      </footer>
    </div>

    <TransportOfferDialog :target="dialogTarget" :types="types" :currencies="currencies" @close="dialogTarget = null" @saved="onSaved" />

    <TransportOfferDrawer
      ref="drawer"
      :id="openId"
      @close="setQuery({ open: undefined })"
      @changed="onDrawerChanged"
      @edit="(o) => (dialogTarget = o)"
      @remove="remove"
    />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, segmented tabs. */
.page {
  margin: 0 auto;
}
/* The page fills the viewport: tabs stay put and only the cards scroll beneath them.
   68px = panel top bar, 56px = content padding. */
.page--fixed {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 124px);
  height: calc(100dvh - 124px);
  min-height: 420px;
}
.scroller {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  margin: 0 -6px;
  padding: 2px 6px 16px;
  scrollbar-width: thin;
}
@media (max-width: 1024px) {
  .page--fixed {
    height: calc(100vh - 108px);
    height: calc(100dvh - 108px);
  }
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}
.head__tools {
  display: flex;
  gap: 8px;
}
.head__tools .el-button + .el-button {
  margin-left: 0;
}
/* segmented tabs */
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
  padding: 0 10px;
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
.tabs__count--hot,
.tabs__tab--on .tabs__count--hot {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.intro {
  margin: 0 0 14px;
  color: var(--text-muted);
  font-size: 13px;
}
.block {
  margin-bottom: 14px;
}
.grid {
  display: grid;
  /* as many 340px columns as the width allows, so wide screens get more cards, not wider ones */
  grid-template-columns: repeat(auto-fill, minmax(min(340px, 100%), 1fr));
  gap: 12px;
}
.list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.card {
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.offer {
  display: flex;
  flex-direction: column;
  gap: 8px;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.offer:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.offer--expired {
  opacity: 0.75;
}
.offer__head {
  display: flex;
  align-items: center;
  gap: 4px;
  margin: -4px -8px 0 0;
}
.offer__head .el-button + .el-button {
  margin-left: 0;
}
.spacer {
  flex: 1;
}
.route {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 2px 0 0;
  font-size: 16px;
  font-weight: 500;
  color: var(--text);
}
.arrow {
  color: var(--accent-text);
}
.sub {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 13px;
  color: var(--text-muted);
}
.chip {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.offer__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 12px;
  color: var(--text-muted);
}
.offer__meta span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.offer__foot {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid var(--border);
}
.price {
  font: 700 16px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .price {
  color: #fff;
}
.price--any {
  font: 500 13px var(--font-sans);
  color: var(--text-muted);
}
.reqs {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  border: 0;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font: 500 12px/20px var(--font-sans);
  cursor: pointer;
}
.reqs--new {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.reqs--none {
  background: none;
  cursor: default;
  color: var(--text-soft);
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--active {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--matched {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.req-tools {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 14px;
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
</style>
