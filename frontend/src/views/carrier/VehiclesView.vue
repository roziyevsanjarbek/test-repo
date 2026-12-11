<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Clock, MoreFilled, Plus, Refresh, Search, User, Van } from '@element-plus/icons-vue'
import AssignVehicleDialog from '@/components/carrier/AssignVehicleDialog.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import VehicleDialog from '@/components/carrier/VehicleDialog.vue'
import VehicleSheet from '@/components/carrier/VehicleSheet.vue'
import ServiceStrip from '@/components/carrier/service/ServiceStrip.vue'
import { lookupApi, rentalsApi, serviceApi, vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { VEHICLE_STATUSES, type AssignTarget, type Page, type TransportType, type Vehicle, type VehicleStatus } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { initials, transportName } from '@/utils/carrier'

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()

const status = computed<VehicleStatus | undefined>(() =>
  VEHICLE_STATUSES.includes(q('status') as VehicleStatus) ? (q('status') as VehicleStatus) : undefined,
)
const assigned = computed<0 | 1 | undefined>(() => (q('assigned') === '1' ? 1 : q('assigned') === '0' ? 0 : undefined))
const typeId = computed(() => Number(q('type')) || undefined)
const serviceDue = computed(() => q('service_due') === '1')
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const search = ref(q('search') ?? '')

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: search.value.trim() || undefined, page: undefined }), 350)
})

/* ---------- data ---------- */
const result = ref<Page<Vehicle> | null>(null)
const counts = reactive<Record<string, number>>({ all: 0, active: 0, repair: 0, inactive: 0, sold: 0 })
const types = ref<TransportType[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await vehiclesApi.list({
      status: status.value,
      assigned: assigned.value,
      transport_type_id: typeId.value,
      service_due: serviceDue.value ? 1 : undefined,
      search: q('search'),
      page: pageNo.value,
      per_page: 24,
    })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...VEHICLE_STATUSES] as const
  const totals = await Promise.allSettled(keys.map((k) => vehiclesApi.count({ status: k === 'all' ? undefined : k })))
  totals.forEach((r, i) => r.status === 'fulfilled' && (counts[keys[i]!] = r.value))
}
/** Bumped on every change, so the open sheet reads its vehicle again. */
const version = ref(0)
function refresh(): void {
  load()
  loadCounts()
  version.value++
}

watch([status, assigned, typeId, serviceDue, pageNo, () => q('search')], load)
onMounted(() => {
  refresh()
  lookupApi.transportTypes().then((list) => (types.value = list)).catch(() => {})
  // From a service reminder: open that record's vehicle log.
  const recordId = Number(q('service_record'))
  if (recordId) {
    serviceApi
      .get(recordId)
      .then((r) => setQuery({ open: r.vehicle_id, sec: 'service', service_record: undefined }))
      .catch(() => setQuery({ service_record: undefined }))
  }
  if (q('new')) {
    dialogTarget.value = 'new'
    setQuery({ new: undefined })
  }
})

const meta = (v: Vehicle) =>
  [v.year, v.mileage != null && Number(v.mileage) > 0 ? t('carrier.vehicles.km', { n: formatMoney(Math.round(Number(v.mileage))) }) : null]
    .filter(Boolean)
    .join(' · ')

/* ---------- actions ---------- */
const dialogTarget = ref<Vehicle | 'new' | null>(null)
const assignTarget = ref<AssignTarget | null>(null)
const busy = ref<number | null>(null)

function onSaved(): void {
  dialogTarget.value = null
  refresh()
}

async function release(v: Vehicle): Promise<void> {
  const r = v.active_rental
  if (!r) return
  try {
    await ElMessageBox.confirm(
      t('carrier.vehicles.release_confirm.text', { driver: r.driver?.fio ?? '', plate: v.plate_number }),
      t('carrier.vehicles.release_confirm.title'),
      { confirmButtonText: t('carrier.vehicles.release_confirm.submit'), cancelButtonText: t('common.cancel'), type: 'warning' },
    )
  } catch {
    return
  }
  await run(v, () => rentalsApi.finish(r.id, 'completed'), 'carrier.vehicles.done.released')
}

async function remove(v: Vehicle): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier.vehicles.delete_confirm.text', { plate: v.plate_number }), t('carrier.vehicles.delete_confirm.title'), {
      confirmButtonText: t('carrier.vehicles.actions.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  if ((await run(v, () => vehiclesApi.remove(v.id), 'carrier.vehicles.done.deleted')) && openId.value === v.id) closeSheet()
}

async function run(v: Vehicle, action: () => Promise<unknown>, doneKey: string): Promise<boolean> {
  busy.value = v.id
  try {
    await action()
    ElMessage.success(t(doneKey))
    refresh()
    return true
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
    return false
  } finally {
    busy.value = null
  }
}

/* ---------- the vehicle sheet (?open=, ?sec=) ---------- */
const openId = computed(() => Number(q('open')) || null)
const sheetSection = computed(() => q('sec') ?? 'overview')
const openVehicle = (v: Vehicle, sec?: string) => setQuery({ open: v.id, sec }, true)
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
const closeSheet = () => setQuery({ open: undefined, sec: undefined })
const openService = (v: Vehicle) => openVehicle(v, 'service')

function onCommand(v: Vehicle, cmd: string): void {
  if (cmd === 'service') openService(v)
  else if (cmd === 'edit') dialogTarget.value = v
  else if (cmd === 'history') openVehicle(v, 'drivers')
  else if (cmd === 'assign') assignTarget.value = { vehicle: v }
  else if (cmd === 'release') release(v)
  else if (cmd === 'delete') remove(v)
}
</script>

<template>
  <div class="page">
    <section class="head">
      <nav class="tabs">
        <button
          v-for="key in ['all', ...VEHICLE_STATUSES]"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': (status ?? 'all') === key }"
          @click="setQuery({ status: key === 'all' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.vehicles.tabs.${key}`) }}
          <span class="tabs__count">{{ counts[key] }}</span>
        </button>
      </nav>
      <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.vehicles.add') }}</el-button>
    </section>

    <section class="filters">
      <el-radio-group
        :model-value="assigned === undefined ? 'all' : assigned ? 'busy' : 'free'"
        @update:model-value="(v) => setQuery({ assigned: v === 'busy' ? 1 : v === 'free' ? 0 : undefined, page: undefined })"
      >
        <el-radio-button v-for="k in ['all', 'busy', 'free']" :key="k" :value="k">{{ $t(`carrier.vehicles.assigned.${k}`) }}</el-radio-button>
      </el-radio-group>
      <el-select
        :model-value="typeId ?? 0"
        filterable
        class="type-select"
        @update:model-value="(v: number) => setQuery({ type: v || undefined, page: undefined })"
      >
        <el-option :value="0" :label="$t('carrier.vehicles.all_types')" />
        <el-option v-for="tt in types" :key="tt.id" :value="tt.id" :label="transportName(tt)" />
      </el-select>
      <el-check-tag :checked="serviceDue" class="due-tag" @change="setQuery({ service_due: serviceDue ? undefined : 1, page: undefined })">
        {{ $t('carrier.vehicles.service_due') }}
      </el-check-tag>
      <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier.vehicles.search')" clearable class="search" />
      <el-tooltip :content="$t('common.refresh')">
        <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
      </el-tooltip>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !result" class="grid">
      <div v-for="i in 6" :key="i" class="card"><el-skeleton :rows="4" animated /></div>
    </div>

    <div v-else-if="result && result.items.length" v-loading="loading" class="grid">
      <article
        v-for="v in result.items"
        :key="v.id"
        class="card veh"
        :class="`veh--${v.status}`"
        tabindex="0"
        @click="openVehicle(v)"
        @keydown.enter.self="openVehicle(v)"
      >
        <header class="veh__head">
          <span class="veh__type">
            <img v-if="v.transport_type?.image_url" :src="v.transport_type.image_url" alt="" @error="($event.target as HTMLImageElement).style.display = 'none'" />
            <el-icon v-else :size="22"><Van /></el-icon>
          </span>
          <div class="veh__title">
            <b>{{ [v.brand, v.model].filter(Boolean).join(' ') || transportName(v.transport_type) }}</b>
            <span>{{ transportName(v.transport_type) }}<template v-if="meta(v)"> · {{ meta(v) }}</template></span>
          </div>
          <el-dropdown trigger="click" @command="(c: string) => onCommand(v, c)">
            <el-button :icon="MoreFilled" circle text :loading="busy === v.id" @click.stop />
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="service">{{ $t('carrier.vehicles.actions.service') }}</el-dropdown-item>
                <el-dropdown-item command="edit">{{ $t('carrier.vehicles.actions.edit') }}</el-dropdown-item>
                <el-dropdown-item command="history">{{ $t('carrier.vehicles.actions.history') }}</el-dropdown-item>
                <el-dropdown-item v-if="v.active_rental" command="release">{{ $t('carrier.vehicles.actions.release') }}</el-dropdown-item>
                <el-dropdown-item v-else-if="v.status === 'active'" command="assign">{{ $t('carrier.vehicles.actions.assign') }}</el-dropdown-item>
                <el-dropdown-item command="delete" divided class="danger-item">{{ $t('carrier.vehicles.actions.delete') }}</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </header>

        <div class="veh__plate">
          <PlateBadge :plate="v.plate_number" size="lg" />
          <span class="pill" :class="`pill--${v.status}`"><i />{{ $t(`carrier.vehicles.status.${v.status}`) }}</span>
        </div>
        <p v-if="!v.is_available && v.status === 'active'" class="unavailable">{{ $t('carrier.vehicles.unavailable') }}</p>

        <button v-if="v.service" type="button" class="veh__service" :aria-label="$t('carrier.vehicles.actions.service')" @click.stop="openService(v)">
          <ServiceStrip :service="v.service" compact />
        </button>

        <footer class="veh__driver" :class="{ 'veh__driver--free': !v.active_rental }">
          <template v-if="v.active_rental">
            <span class="avatar">
              <img v-if="v.active_rental.driver?.avatar?.url" :src="v.active_rental.driver.avatar.url" alt="" />
              <template v-else>{{ initials(v.active_rental.driver?.fio) }}</template>
            </span>
            <div class="veh__who">
              <b>{{ v.active_rental.driver?.fio }}</b>
              <span>{{ $t('carrier.vehicles.driver_since', { date: formatDate(v.active_rental.started_at) }) }}</span>
            </div>
            <el-tooltip :content="$t('carrier.vehicles.actions.history')">
              <el-button :icon="Clock" circle text @click.stop="openVehicle(v, 'drivers')" />
            </el-tooltip>
          </template>
          <template v-else>
            <span class="avatar avatar--empty"><el-icon><User /></el-icon></span>
            <div class="veh__who"><span>{{ $t('carrier.vehicles.free') }}</span></div>
            <el-button v-if="v.status === 'active'" type="primary" plain size="small" @click.stop="assignTarget = { vehicle: v }">
              {{ $t('carrier.vehicles.actions.assign') }}
            </el-button>
          </template>
        </footer>
      </article>
    </div>

    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><Van /></el-icon></div>
      <b>{{ q('search') || status || assigned !== undefined || typeId || serviceDue ? $t('carrier.vehicles.empty_filtered') : $t('carrier.vehicles.empty_title') }}</b>
      <span v-if="!q('search') && !status">{{ $t('carrier.vehicles.empty_text') }}</span>
      <el-button v-if="!q('search') && !status" type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.vehicles.add') }}</el-button>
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

    <VehicleDialog :target="dialogTarget" :types="types" @close="dialogTarget = null" @saved="onSaved" />
    <AssignVehicleDialog :target="assignTarget" @close="assignTarget = null" @done="assignTarget = null; refresh()" />
    <VehicleSheet
      :id="openId"
      :section="sheetSection"
      :version="version"
      :busy="busy !== null && busy === openId"
      @update:section="setSheetSection"
      @close="closeSheet"
      @changed="refresh"
      @command="onCommand"
    />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, nested rows. */
.page {
  margin: 0 auto;
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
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
.filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
}
.type-select {
  width: 200px;
}
.search {
  width: 280px;
}
.block {
  margin-bottom: 16px;
}
.grid {
  display: grid;
  /* as many 340px columns as the width allows, so wide screens get more cards, not wider ones */
  grid-template-columns: repeat(auto-fill, minmax(min(340px, 100%), 1fr));
  gap: 12px;
}
.card {
  padding: 16px 18px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.veh {
  display: flex;
  flex-direction: column;
  gap: 14px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.veh {
  cursor: pointer;
}
.veh:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.veh--sold,
.veh--inactive {
  opacity: 0.78;
}
.veh__head {
  display: flex;
  align-items: center;
  gap: 12px;
}
.veh__type {
  display: grid;
  place-items: center;
  flex: none;
  width: 56px;
  height: 42px;
  overflow: hidden;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
  color: var(--text-soft);
}
.veh__type img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.veh__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.veh__title b {
  font-size: 16px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
html.dark .veh__title b {
  color: #fff;
}
.veh__title span {
  font-size: 12px;
  color: var(--text-muted);
}
.veh__plate {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.unavailable {
  margin: -6px 0 0;
  font-size: 12px;
  color: var(--warn-text);
}
.veh__driver {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: auto;
  padding: 8px 12px;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
}
.veh__driver--free {
  border-style: dashed;
}
.veh__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.veh__who b {
  font-size: 13px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.veh__who span {
  font-size: 12px;
  color: var(--text-muted);
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 34px;
  height: 34px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 12px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.avatar--empty {
  background: var(--surface);
  border: 1px dashed var(--border-strong);
  color: var(--text-soft);
}
/* status: soft badge */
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
.pill--repair {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.pill--sold {
  background: var(--tone-violet-bg);
  color: var(--tone-violet-fg);
}
.due-tag {
  display: inline-flex;
  align-items: center;
  height: 32px;
  border-radius: 6px;
  font-weight: 500;
}
.veh__service {
  display: block;
  width: 100%;
  margin: 0 0 12px;
  padding: 0;
  border: 0;
  background: none;
  text-align: left;
  cursor: pointer;
  font: inherit;
}
.veh__service:hover :deep(.cell) {
  background: var(--nested-hover);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 48px 20px;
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
@media (max-width: 700px) {
  .search,
  .type-select {
    width: 100%;
  }
}
</style>
