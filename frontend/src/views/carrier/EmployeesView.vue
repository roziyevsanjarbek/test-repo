<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Plus, Refresh, Search, User, Van } from '@element-plus/icons-vue'
import EmployeeDrawer from '@/components/carrier/EmployeeDrawer.vue'
import EmployeeFormDialog from '@/components/carrier/EmployeeFormDialog.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import { employeesApi, lookupApi, rentalsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { EMPLOYEE_STATUSES, type Employee, type EmployeeStatus, type Page, type VehicleRental } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { formatMonths, initials, monthsBetween } from '@/utils/carrier'
import { carrierCan } from '@/config/carrierFeatures'
import { useAuthStore } from '@/stores/auth'

const { t, te } = useI18n()
// Standalone IziCarrier has no applications page until the driver app is connected.
const canApplications = computed(() => carrierCan(useAuthStore().user('carrier'), 'applications'))
const { get: q, set: setQuery } = useQueryState()

const status = computed<EmployeeStatus | undefined>(() =>
  EMPLOYEE_STATUSES.includes(q('status') as EmployeeStatus) ? (q('status') as EmployeeStatus) : undefined,
)
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const openId = computed(() => Number(q('open')) || null)
const search = ref(q('search') ?? '')

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: search.value.trim() || undefined, page: undefined }), 350)
})

/* ---------- data ---------- */
const result = ref<Page<Employee> | null>(null)
const counts = reactive<Record<string, number>>({ all: 0, active: 0, paused: 0, ended: 0, terminated: 0 })
/** Active vehicle assignments, by driver. */
const rentals = ref<Map<number, VehicleRental>>(new Map())
const currencies = ref<string[]>(['UZS', 'USD', 'RUB', 'KZT', 'EUR'])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await employeesApi.list({ status: status.value, search: q('search'), page: pageNo.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...EMPLOYEE_STATUSES] as const
  const totals = await Promise.allSettled(
    keys.map((k) => employeesApi.count({ status: k === 'all' ? undefined : k, search: q('search') })),
  )
  totals.forEach((r, i) => r.status === 'fulfilled' && (counts[keys[i]!] = r.value))
}
async function loadRentals(): Promise<void> {
  const page = await rentalsApi.list({ status: 'active', per_page: 100 }).catch(() => null)
  if (page) rentals.value = new Map(page.items.map((r) => [r.driver_id, r]))
}

function refresh(): void {
  load()
  loadCounts()
  loadRentals()
}

watch([status, pageNo, () => q('search')], load)
watch(() => q('search'), loadCounts)
onMounted(() => {
  refresh()
  lookupApi
    .currencies()
    .then((list) => list.length && (currencies.value = list.map((c) => c.code)))
    .catch(() => {})
  if (q('new')) {
    formTarget.value = 'new'
    setQuery({ new: undefined })
  }
})

const onVehicle = computed(() => rentals.value.size)

/* ---------- row helpers ---------- */
const typeLabel = (type: string | null) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : null
function pay(e: Employee): string | null {
  if (!e.salary || Number(e.salary) === 0) return null
  return formatMoney(e.salary, e.salary_currency) + (e.pay_period ? ` / ${t(`carrier.employees.pay_short.${e.pay_period}`)}` : '')
}
function tenure(e: Employee): string | null {
  if (!e.started_at) return null
  return formatMonths(monthsBetween(new Date(e.started_at), e.ended_at ? new Date(e.ended_at) : new Date()))
}
const current = (e: Employee) => e.status === 'active' || e.status === 'paused'

/* ---------- dialogs ---------- */
const formTarget = ref<Employee | 'new' | null>(null)
function onAdded(e: Employee): void {
  formTarget.value = null
  refresh()
  setQuery({ open: e.id }, true)
}
const openDrawer = (id: number) => setQuery({ open: id, sec: undefined }, true)
// The driver opens in the wide sheet, on the section in ?sec=.
const sheetSection = computed(() => q('sec') ?? 'overview')
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
const closeDrawer = () => setQuery({ open: undefined, sec: undefined })
</script>

<template>
  <div class="page">
    <section class="stats">
      <div class="stat">
        <span class="stat__icon stat__icon--green"><el-icon :size="22"><User /></el-icon></span>
        <div><b>{{ counts.active }}</b><span>{{ $t('carrier.employees.stats.active') }}</span></div>
      </div>
      <div class="stat">
        <span class="stat__icon stat__icon--blue"><el-icon :size="22"><Van /></el-icon></span>
        <div><b>{{ onVehicle }}</b><span>{{ $t('carrier.employees.stats.on_vehicle') }}</span></div>
      </div>
      <div class="stat">
        <span class="stat__icon stat__icon--amber"><el-icon :size="22"><Van /></el-icon></span>
        <div><b>{{ Math.max(0, counts.active - onVehicle) }}</b><span>{{ $t('carrier.employees.stats.without_vehicle') }}</span></div>
      </div>
    </section>

    <section class="head">
      <nav class="tabs">
        <button
          v-for="key in ['all', ...EMPLOYEE_STATUSES]"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': (status ?? 'all') === key }"
          @click="setQuery({ status: key === 'all' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.employees.tabs.${key}`) }}
          <span class="tabs__count">{{ counts[key] }}</span>
        </button>
      </nav>
      <div class="head__tools">
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier.employees.search')" clearable class="search" />
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="formTarget = 'new'">{{ $t('carrier.employees.add') }}</el-button>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !result" class="list">
      <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="2" animated avatar /></div>
    </div>

    <div v-else-if="result && result.items.length" v-loading="loading" class="list">
      <article
        v-for="e in result.items"
        :key="e.id"
        class="card row"
        :class="`row--${e.status}`"
        tabindex="0"
        @click="openDrawer(e.id)"
        @keydown.enter="openDrawer(e.id)"
      >
        <span class="avatar">
          <img v-if="e.driver?.avatar?.url" :src="e.driver.avatar.url" alt="" />
          <template v-else>{{ initials(e.driver?.fio) }}</template>
        </span>

        <div class="row__who">
          <div class="row__line">
            <h3>{{ e.driver?.fio || $t('carrier.application.no_name') }}</h3>
            <span class="pill" :class="`pill--${e.status}`"><i />{{ $t(`carrier.employee_status.${e.status}`) }}</span>
          </div>
          <p class="row__sub">
            <span>{{ e.driver?.phone_number }}</span>
            <StarRating v-if="e.driver?.rating" :value="e.driver.rating" :count="e.driver.rating_count" :size="12" />
          </p>
        </div>

        <div class="row__job">
          <b>{{ e.position || '—' }}</b>
          <span>{{ [typeLabel(e.employment_type), pay(e)].filter(Boolean).join(' · ') }}</span>
        </div>

        <div class="row__time">
          <b>{{ tenure(e) ?? '—' }}</b>
          <span v-if="current(e)">{{ $t('carrier.employees.since', { date: formatDate(e.started_at) }) }}</span>
          <span v-else>{{ $t('carrier.employees.worked', { from: formatDate(e.started_at), to: formatDate(e.ended_at) }) }}</span>
        </div>

        <div class="row__vehicle">
          <template v-if="current(e)">
            <PlateBadge v-if="rentals.get(e.driver_id)?.vehicle" :plate="rentals.get(e.driver_id)!.vehicle!.plate_number" size="sm" />
            <span v-else class="no-vehicle">{{ $t('carrier.employees.no_vehicle') }}</span>
          </template>
          <span v-else-if="e.termination_type" class="left">{{ $t(`carrier.termination.${e.termination_type}`) }}</span>
        </div>
      </article>
    </div>

    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><User /></el-icon></div>
      <b>{{ q('search') || status ? $t('carrier.employees.empty_filtered') : $t('carrier.employees.empty_title') }}</b>
      <span v-if="!q('search') && !status">{{ $t('carrier.employees.empty_text') }}</span>
      <div v-if="!q('search') && !status" class="empty__actions">
        <el-button type="primary" :icon="Plus" @click="formTarget = 'new'">{{ $t('carrier.employees.add') }}</el-button>
        <router-link v-if="canApplications" :to="{ name: 'carrier-applications' }" class="el-button">{{ $t('carrier.menu.applications') }}</router-link>
      </div>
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

    <EmployeeFormDialog :target="formTarget" :currencies="currencies" @close="formTarget = null" @saved="onAdded" />
    <EmployeeDrawer
      :id="openId"
      :currencies="currencies"
      :section="sheetSection"
      @update:section="setSheetSection"
      @close="closeDrawer"
      @changed="refresh"
    />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, icon circles, soft badges. */
.page {
  margin: 0 auto;
}
.stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 12px;
}
.stat {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.stat b {
  display: block;
  font: 500 24px/1.2 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .stat b {
  color: #fff;
}
.stat span {
  font-size: 13px;
  color: var(--text-muted);
}
.stat__icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  font-size: 20px;
  color: var(--tone-blue-ico-fg) !important;
  background: var(--tone-blue-ico-bg);
}
.stat__icon--green {
  color: var(--tone-green-ico-fg) !important;
  background: var(--tone-green-ico-bg);
}
.stat__icon--amber {
  color: var(--tone-amber-ico-fg) !important;
  background: var(--tone-amber-ico-bg);
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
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
  gap: 6px;
  height: 30px;
  padding: 0 12px;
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
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.head__tools .el-button + .el-button {
  margin-left: 0;
}
.search {
  width: 280px;
}
.block {
  margin-bottom: 12px;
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
.row {
  display: grid;
  grid-template-columns: 48px minmax(0, 1.4fr) minmax(0, 1.3fr) minmax(0, 1fr) 150px;
  align-items: center;
  gap: 18px;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.row:hover,
.row:focus-visible {
  outline: none;
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.row--ended,
.row--terminated {
  opacity: 0.82;
}
.avatar {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 16px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.row__line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.row__line h3 {
  margin: 0;
  font-size: 15px;
  font-weight: 500;
}
.row__sub {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.row__job,
.row__time {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.row__job b,
.row__time b {
  font-size: 14px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.row__job span,
.row__time span {
  font-size: 12px;
  color: var(--text-soft);
}
.row__vehicle {
  display: flex;
  justify-content: flex-end;
}
.no-vehicle {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 12px;
  font-weight: 500;
}
.left {
  font-size: 12px;
  color: var(--text-muted);
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--active {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.pill--paused {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.pill--terminated {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 48px 20px;
  text-align: center;
  color: var(--text-muted);
  font-size: 13px;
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
.empty__actions {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}
.empty__actions .el-button + .el-button {
  margin-left: 0;
}
.pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}
@media (max-width: 1100px) {
  .row {
    grid-template-columns: 48px minmax(0, 1fr) minmax(0, 1fr);
  }
  .row__time,
  .row__vehicle {
    grid-column: 2 / -1;
    justify-content: flex-start;
  }
  .row__time {
    flex-direction: row;
    gap: 8px;
  }
}
@media (max-width: 700px) {
  .stats {
    gap: 8px;
  }
  .stat {
    padding: 12px;
  }
  .stat__icon {
    display: none;
  }
  .stat b {
    font-size: 20px;
  }
  .stat span {
    font-size: 11px;
  }
  .row {
    grid-template-columns: 48px minmax(0, 1fr);
  }
  .row__job {
    grid-column: 2 / -1;
  }
  .search {
    width: 100%;
  }
}
</style>
