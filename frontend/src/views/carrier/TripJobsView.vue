<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Calendar, Guide, MoreFilled, Plus, Refresh, Right, User } from '@element-plus/icons-vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import TripJobDialog from '@/components/carrier/TripJobDialog.vue'
import TripJobDrawer from '@/components/carrier/TripJobDrawer.vue'
import { lookupApi, tripJobsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import { TRIP_JOB_STATUSES, type Currency, type Page, type TransportType, type TripJob, type TripJobStatus } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { placeName, tripView, weightLabel } from '@/utils/carrier'

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()

const status = computed<TripJobStatus | undefined>(() =>
  TRIP_JOB_STATUSES.includes(q('status') as TripJobStatus) ? (q('status') as TripJobStatus) : undefined,
)
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const openId = computed(() => Number(q('open')) || null)

/* ---------- data ---------- */
const result = ref<Page<TripJob> | null>(null)
const counts = reactive<Record<string, number>>({ all: 0, published: 0, draft: 0, closed: 0, cancelled: 0 })
const types = ref<TransportType[]>([])
const currencies = ref<Currency[]>([])
const loading = ref(false)
const error = ref('')
const drawer = ref<InstanceType<typeof TripJobDrawer> | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await tripJobsApi.list({ status: status.value, page: pageNo.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...TRIP_JOB_STATUSES] as const
  const totals = await Promise.allSettled(keys.map((k) => tripJobsApi.count(k === 'all' ? undefined : k)))
  totals.forEach((r, i) => r.status === 'fulfilled' && (counts[keys[i]!] = r.value))
}
function refresh(): void {
  load()
  loadCounts()
}

watch([status, pageNo], load)
onMounted(() => {
  refresh()
  lookupApi.transportTypes().then((l) => (types.value = l)).catch(() => {})
  lookupApi.currencyList().then((l) => (currencies.value = l)).catch(() => {})
  if (q('new')) {
    dialogTarget.value = 'new'
    setQuery({ new: undefined })
  }
})
// A driver applied to (or withdrew from) one of our trips.
useLiveRefresh('cargo_trip_job', () => {
  refresh()
  drawer.value?.reload()
})

const pay = (j: TripJob, amount: number | null) => (amount != null ? formatMoney(amount, j.pay_currency?.code) : '—')
const expired = (j: TripJob) => j.status === 'published' && !!j.expires_at && new Date(j.expires_at.replace(' ', 'T')).getTime() < Date.now()

/* ---------- actions ---------- */
const dialogTarget = ref<TripJob | 'new' | null>(null)
const cancelTarget = ref<TripJob | null>(null)
const cancelReason = ref('')
const busy = ref<number | null>(null)

function onSaved(job: TripJob): void {
  const isNew = dialogTarget.value === 'new'
  dialogTarget.value = null
  refresh()
  drawer.value?.reload()
  if (isNew) setQuery({ open: job.id }, true)
}

async function publish(j: TripJob): Promise<void> {
  busy.value = j.id
  try {
    await tripJobsApi.publish(j.id)
    ElMessage.success(t('carrier.trips.done.published'))
    refresh()
    drawer.value?.reload()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

function askCancel(j: TripJob): void {
  cancelReason.value = ''
  cancelTarget.value = j
}
async function confirmCancel(): Promise<void> {
  const j = cancelTarget.value
  if (!j) return
  busy.value = j.id
  try {
    await tripJobsApi.cancel(j.id, cancelReason.value.trim() || null)
    ElMessage.success(t('carrier.trips.done.cancelled'))
    cancelTarget.value = null
    refresh()
    drawer.value?.reload()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

function onCommand(j: TripJob, cmd: string): void {
  if (cmd === 'publish') publish(j)
  else if (cmd === 'edit') dialogTarget.value = j
  else if (cmd === 'cancel') askCancel(j)
}
const openDrawer = (id: number) => setQuery({ open: id, sec: undefined }, true)
// The trip opens in the wide sheet, on the section in ?sec=.
const sheetSection = computed(() => q('sec') ?? 'overview')
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
</script>

<template>
  <div class="page">
    <section class="head">
      <nav class="tabs">
        <button
          v-for="key in ['all', ...TRIP_JOB_STATUSES]"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': (status ?? 'all') === key }"
          @click="setQuery({ status: key === 'all' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.trips.tabs.${key}`) }}
          <span class="tabs__count">{{ counts[key] }}</span>
        </button>
      </nav>
      <div class="head__tools">
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.trips.add') }}</el-button>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !result" class="grid">
      <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="4" animated /></div>
    </div>

    <div v-else-if="result && result.items.length" v-loading="loading" class="grid">
      <article v-for="j in result.items" :key="j.id" class="card trip" :class="`trip--${j.status}`" @click="openDrawer(j.id)">
        <header class="trip__head">
          <span class="pill" :class="`pill--${j.status}`"><i />{{ $t(`carrier.trips.status.${j.status}`) }}</span>
          <span class="spacer" />
          <el-dropdown v-if="j.status === 'draft' || j.status === 'published'" trigger="click" @click.stop @command="(c: string) => onCommand(j, c)">
            <el-button :icon="MoreFilled" circle text :loading="busy === j.id" @click.stop />
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item v-if="j.status === 'draft'" command="publish">{{ $t('carrier.trips.actions.publish') }}</el-dropdown-item>
                <el-dropdown-item command="edit">{{ $t('carrier.trips.actions.edit') }}</el-dropdown-item>
                <el-dropdown-item command="cancel" divided class="danger-item">{{ $t('carrier.trips.actions.cancel') }}</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </header>

        <div class="trip__route">
          <div class="end">
            <span class="dot dot--from" />
            <div>
              <b>{{ placeName(tripView(j).from) }}</b>
              <span>{{ $t('carrier.trips.loading') }}: {{ formatDate(tripView(j).loadingAt, true) }}</span>
            </div>
          </div>
          <div class="end">
            <span class="dot dot--to" />
            <div>
              <b>{{ placeName(tripView(j).to) }}</b>
              <span v-if="tripView(j).unloadingAt">{{ $t('carrier.trips.unloading') }}: {{ formatDate(tripView(j).unloadingAt, true) }}</span>
            </div>
          </div>
        </div>

        <p class="trip__cargo">{{ [tripView(j).name, weightLabel(tripView(j).weightKg), tripView(j).transport].filter(Boolean).join(' · ') }}</p>

        <div class="trip__pay">
          <b>{{ pay(j, j.pay_amount) }}</b>
          <span v-if="j.advance_amount">{{ $t('carrier.trips.advance', { amount: pay(j, j.advance_amount) }) }}</span>
          <span class="spacer" />
          <PlateBadge v-if="j.vehicle" :plate="j.vehicle.plate_number" size="sm" />
        </div>

        <footer class="trip__foot">
          <router-link
            v-if="j.applications_count"
            :to="{ name: 'carrier-trip-jobs', query: { ...$route.query, open: j.id, sec: 'applicants' } }"
            class="apps apps--link"
            :class="{ 'apps--new': j.pending_applications_count }"
            @click.stop
          >
            <el-icon><User /></el-icon>
            {{ $t('carrier.trips.applications', { n: j.applications_count }) }}
            <b v-if="j.pending_applications_count">· {{ $t('carrier.trips.new_applications', { n: j.pending_applications_count }) }}</b>
          </router-link>
          <span v-else class="apps">
            <el-icon><User /></el-icon>{{ $t('carrier.trips.no_applications') }}
          </span>
          <span class="meta" :class="{ 'meta--warn': expired(j) }">
            <el-icon><Calendar /></el-icon>
            <template v-if="expired(j)">{{ $t('carrier.trips.expired') }}</template>
            <template v-else-if="j.expires_at && j.status === 'published'">{{ $t('carrier.trips.expires', { date: formatDate(j.expires_at) }) }}</template>
            <template v-else>{{ formatDate(j.created_at) }}</template>
          </span>
          <el-icon class="go"><Right /></el-icon>
        </footer>
      </article>
    </div>

    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><Guide /></el-icon></div>
      <b>{{ status ? $t('carrier.trips.empty_filtered') : $t('carrier.trips.empty_title') }}</b>
      <span v-if="!status">{{ $t('carrier.trips.empty_text') }}</span>
      <el-button v-if="!status" type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.trips.add') }}</el-button>
    </section>

    <footer v-if="result && result.pagination.last_page > 1" class="pager">
      <el-pagination
        :current-page="result.pagination.current_page"
        :page-size="result.pagination.per_page"
        :total="result.pagination.total"
        layout="prev, pager, next"
        background
        @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
      />
    </footer>

    <TripJobDialog :target="dialogTarget" :types="types" :currencies="currencies" @close="dialogTarget = null" @saved="onSaved" />
    <TripJobDrawer
      ref="drawer"
      :id="openId"
      :section="sheetSection"
      @update:section="setSheetSection"
      @close="setQuery({ open: undefined, sec: undefined })"
      @changed="refresh"
      @edit="(j) => (dialogTarget = j)"
      @publish="publish"
      @cancel="askCancel"
    />

    <el-dialog :model-value="cancelTarget !== null" :title="$t('carrier.trips.cancel_dialog.title')" width="480px" align-center append-to-body @close="cancelTarget = null">
      <p class="lead">{{ $t('carrier.trips.cancel_dialog.text') }}</p>
      <el-input v-model="cancelReason" type="textarea" :rows="3" maxlength="500" show-word-limit :placeholder="$t('carrier.trips.cancel_dialog.reason_ph')" />
      <template #footer>
        <el-button @click="cancelTarget = null">{{ $t('common.back') }}</el-button>
        <el-button type="danger" :loading="busy === cancelTarget?.id" @click="confirmCancel">{{ $t('carrier.trips.cancel_dialog.submit') }}</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.page {
  margin: 0 auto;
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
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
.head__tools {
  display: flex;
  align-items: center;
  gap: 10px;
}
.head__tools .el-button + .el-button {
  margin-left: 0;
}
.block {
  margin-bottom: 16px;
}
.grid {
  display: grid;
  /* as many 460px columns as the width allows, so wide screens get more cards, not wider ones */
  grid-template-columns: repeat(auto-fill, minmax(min(460px, 100%), 1fr));
  gap: 12px;
}
.card {
  padding: 18px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.trip {
  display: flex;
  flex-direction: column;
  gap: 12px;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.trip:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.trip--cancelled {
  opacity: 0.75;
}
.trip__head {
  display: flex;
  align-items: center;
  gap: 8px;
}
.spacer {
  flex: 1;
}
.trip__route {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-left: 4px;
}
.trip__route::before {
  content: '';
  position: absolute;
  top: 12px;
  bottom: 18px;
  left: 9px;
  border-left: 2px dashed var(--border);
}
.end {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}
.end div {
  display: flex;
  flex-direction: column;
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
  color: var(--text-soft);
}
.dot {
  position: relative;
  flex: none;
  width: 12px;
  height: 12px;
  margin-top: 5px;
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
.trip__cargo {
  margin: 0;
  font-size: 13px;
  color: var(--text-muted);
}
.trip__pay {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}
.trip__pay b {
  font: 700 18px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .trip__pay b {
  color: #fff;
}
.trip__pay span {
  font-size: 12px;
  color: var(--text-muted);
}
.trip__foot {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid var(--border);
  font-size: 13px;
}
.apps {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--text-muted);
}
.apps--link {
  padding: 4px 10px;
  margin: -4px 0 -4px -10px;
  border-radius: 6px;
}
.apps--link:hover {
  opacity: 1;
  background: var(--brand-50);
  color: var(--accent-text);
}
.apps--new {
  color: var(--text);
  font-weight: 500;
}
.apps--new b {
  font-weight: 600;
  color: var(--warn-text);
}
.meta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--text-soft);
}
.meta--warn {
  color: var(--el-color-danger);
}
.go {
  margin-left: auto;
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
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--published {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.pill--draft {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.pill--closed {
  color: var(--tone-blue-fg);
  background: var(--tone-blue-bg);
}
.pill--cancelled {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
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
.lead {
  margin: 0 0 12px;
  color: var(--text-muted);
}
</style>
