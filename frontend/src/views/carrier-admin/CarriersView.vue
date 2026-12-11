<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowRight, Refresh, Search } from '@element-plus/icons-vue'
import CarrierSheet from '@/components/users/CarrierSheet.vue'
import UserStatusTag from '@/components/users/UserStatusTag.vue'
import { carrierAdminDesk } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { tr } from '@/i18n'
import type { Pagination } from '@/types/service'
import { ACCOUNT_STATUSES, type AccountStatistics, type AccountStatus, type Carrier } from '@/types/users'
import { formatDate } from '@/utils/date'

/**
 * Section 2: the carriers. Everyone with carriers.view sees the list and the
 * card; approving, rejecting and page access are changed here only when
 * IziCarrier runs standalone — connected, IziDriver's admins decide them.
 * The filters and the open carrier (?open=, ?sec=) live in the URL, so a link
 * can point at one.
 */
const route = useRoute()
const router = useRouter()
const { can, standalone } = useCarrierAdminPermissions()
const canDecide = computed(() => standalone.value && can('carriers.manage'))

const q = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : undefined)
const status = computed(() => {
  const value = q('status')
  return ACCOUNT_STATUSES.includes(value as AccountStatus) ? (value as AccountStatus) : undefined
})
const openId = computed(() => (q('open') ? Number(q('open')) || null : null))

function setQuery(patch: Record<string, string | number | undefined>, push = false): void {
  const query = { ...route.query, ...patch }
  for (const key of Object.keys(query)) if (query[key] === undefined || query[key] === '') delete query[key]
  ;(push ? router.push : router.replace)({ query: query as Record<string, string> })
}

const items = ref<Carrier[]>([])
const pagination = ref<Pagination | null>(null)
const stats = ref<Partial<AccountStatistics>>({})
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const [list, counts] = await Promise.all([
      carrierAdminDesk.carriers.list({ status: status.value, search: q('search'), page: Number(q('page')) || 1, per_page: 25 }),
      carrierAdminDesk.carriers.statistics(q('search')),
    ])
    items.value = list.items
    pagination.value = list.pagination
    stats.value = counts
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => [q('status'), q('search'), q('page')], load)

// The search box writes to the URL a moment after typing stops.
const search = ref(q('search') ?? '')
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (value) => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: value.trim() || undefined, page: undefined }), 350)
})

const selectStatus = (value?: AccountStatus) => setQuery({ status: value, page: undefined })
// The carrier opens in the sheet beside the list, on the section in ?sec=.
const openRow = (row: unknown) => setQuery({ open: (row as Carrier).id, sec: undefined }, true)
const sheetSection = computed(() => q('sec') ?? 'overview')
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
const closeDrawer = () => setQuery({ open: undefined, sec: undefined })

function onChanged(carrier: Carrier): void {
  const index = items.value.findIndex((c) => c.id === carrier.id)
  if (index >= 0) items.value[index] = carrier
  carrierAdminDesk.carriers.statistics(q('search')).then((counts) => (stats.value = counts)).catch(() => {})
}

const asCarrier = (row: unknown) => row as Carrier
// each carrier keeps one colour, so the list reads at a glance
const AVATAR_COLORS = ['#0f6575', '#e0951b', '#7c3aed', '#12a160', '#2f6fde', '#e0457b', '#0e9aa7']
const avatarColor = (row: unknown) => AVATAR_COLORS[asCarrier(row).id % AVATAR_COLORS.length]
</script>

<template>
  <div class="page page--fill">
    <el-alert
      v-if="!standalone"
      type="info"
      :title="$t('carrier_admin.carriers.connected_note')"
      show-icon
      :closable="false"
      class="note"
    />

    <!-- status overview, doubles as the status filter -->
    <section class="statuses" :style="{ '--n': ACCOUNT_STATUSES.length + 1 }">
      <button
        v-for="s in ACCOUNT_STATUSES"
        :key="s"
        type="button"
        class="stat"
        :class="[`stat--account-${s}`, { 'stat--on': status === s }]"
        @click="selectStatus(s)"
      >
        <span class="stat__label"><i class="stat__dot" />{{ $t(`users.account_statuses.${s}`) }}</span>
        <span class="stat__value">{{ stats[s] ?? 0 }}</span>
      </button>
      <button type="button" class="stat" :class="{ 'stat--on': !status }" @click="selectStatus()">
        <span class="stat__label">{{ $t('users.all') }}</span>
        <span class="stat__value">{{ stats.total ?? 0 }}</span>
      </button>
    </section>

    <section class="card">
      <form class="toolbar" @submit.prevent>
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('users.search.carriers')" clearable class="toolbar__search" />
        <span class="toolbar__spacer" />
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
      </form>

      <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="alert" />

      <el-table
        v-loading="loading"
        :data="items"
        row-key="id"
        class="table"
        :row-class-name="({ row }: { row: Carrier }) => `row row--account-${row.status}`"
        @row-click="openRow"
      >
        <el-table-column :label="$t('users.columns.carriers')" min-width="260">
          <template #default="{ row }">
            <div class="who">
              <span class="who__avatar" :style="{ '--av': avatarColor(row) }">
                <img v-if="asCarrier(row).logo?.url" :src="asCarrier(row).logo!.url" alt="" />
                <template v-else>{{ (asCarrier(row).company_name ?? '#').slice(0, 1) }}</template>
              </span>
              <div class="stack">
                <b>{{ asCarrier(row).company_name || $t('users.unnamed') }}</b>
                <span>ID {{ asCarrier(row).id }}</span>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('users.fields.tin')" min-width="130">
          <template #default="{ row }"><span class="mono">{{ asCarrier(row).tin ?? '—' }}</span></template>
        </el-table-column>
        <el-table-column :label="$t('users.fields.email')" min-width="200">
          <template #default="{ row }">
            <div class="stack">
              <b class="plain">{{ asCarrier(row).email ?? '—' }}</b>
              <span v-if="asCarrier(row).username">@{{ asCarrier(row).username }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('users.columns.status')" min-width="170">
          <template #default="{ row }">
            <UserStatusTag kind="account" :status="asCarrier(row).status" size="sm" />
          </template>
        </el-table-column>
        <el-table-column :label="$t('users.columns.registered')" min-width="150">
          <template #default="{ row }">
            <span class="muted">{{ formatDate(asCarrier(row).created_at, true) }}</span>
          </template>
        </el-table-column>
        <el-table-column width="48" align="center">
          <template #default><el-icon class="chev"><ArrowRight /></el-icon></template>
        </el-table-column>
        <template #empty>
          <div class="empty">
            <b>{{ $t('users.empty.title') }}</b>
            <span>{{ q('search') ? $t('users.empty.filtered') : $t('users.empty.none') }}</span>
          </div>
        </template>
      </el-table>

      <footer v-if="pagination && pagination.total > 0" class="foot">
        <span class="muted">{{ $t('users.total', { n: pagination.total }) }}</span>
        <el-pagination
          :current-page="pagination.current_page"
          :page-size="pagination.per_page"
          :total="pagination.total"
          layout="prev, pager, next"
          background
          hide-on-single-page
          @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
        />
      </footer>
    </section>

    <CarrierSheet
      :id="openId"
      :section="sheetSection"
      :desk="carrierAdminDesk"
      :can-verify="canDecide"
      :can-edit-access="canDecide"
      @update:section="setSheetSection"
      @close="closeDrawer"
      @changed="onChanged"
    />
  </div>
</template>

<style scoped>
.note {
  margin-bottom: 16px;
}
.statuses {
  display: grid;
  grid-template-columns: repeat(var(--n), minmax(140px, 1fr));
  gap: 10px;
  margin-bottom: 20px;
  overflow-x: auto;
}
.stat {
  --c: var(--el-color-primary);
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
  padding: 14px 16px;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.stat:hover {
  border-color: var(--border-strong);
}
.stat--on {
  border-color: var(--c);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 18%, transparent);
}
.stat__label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  font-weight: 500;
  line-height: 1.3;
  color: var(--text-muted);
}
.stat__dot {
  flex: none;
}
.stat__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c);
}
.stat__value {
  font: 800 22px/1.2 var(--font-display);
}
.stat--account-pending {
  --c: #d97706;
}
.stat--account-approved {
  --c: #059669;
}
.stat--account-rejected {
  --c: #dc2626;
}
.card {
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-sm);
}
.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 16px;
  border-bottom: 1px solid var(--border);
}
.toolbar__search {
  width: 400px;
  max-width: 100%;
}
.toolbar__spacer {
  flex: 1;
}
.alert {
  width: auto;
  margin: 16px;
}
.table {
  --el-table-header-bg-color: var(--surface-muted);
  --el-table-row-hover-bg-color: var(--brand-50);
  --el-table-border-color: var(--border);
  --el-table-bg-color: var(--surface);
  --el-table-tr-bg-color: var(--surface);
  --el-table-header-text-color: var(--text-muted);
  --el-table-text-color: var(--text);
}
.table :deep(th.el-table__cell) {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}
.table :deep(.row) {
  cursor: pointer;
}
.table :deep(.el-table__cell) {
  padding: 12px 0;
}
.who {
  display: flex;
  align-items: center;
  gap: 12px;
}
.who__avatar {
  flex: none;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  overflow: hidden;
  border-radius: 10px;
  background: var(--av, var(--brand-gradient, linear-gradient(160deg, #5b8cff, #2557e6)));
  color: #fff;
  font: 700 14px var(--font-display);
  text-transform: uppercase;
}
.who__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #fff;
}
.stack {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.35;
}
.stack b {
  font-weight: 600;
}
.stack b.plain {
  font-weight: 500;
}
.stack span {
  font-size: 13.5px;
  color: var(--text-muted);
}
.mono {
  font-variant-numeric: tabular-nums;
}
.muted {
  color: var(--text-muted);
  font-size: 14px;
}
.chev {
  color: var(--text-soft);
}
.empty {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 48px 0;
  line-height: 1.4;
}
.empty b {
  color: var(--text);
  font-size: 15px;
}
.empty span {
  color: var(--text-muted);
}
.foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 16px;
  border-top: 1px solid var(--border);
}
@media (max-width: 1280px) {
  .statuses {
    grid-template-columns: repeat(3, minmax(140px, 1fr));
  }
}
@media (max-width: 720px) {
  .statuses {
    grid-template-columns: repeat(2, 1fr);
  }
  .toolbar__search {
    width: 100%;
  }
}
</style>
