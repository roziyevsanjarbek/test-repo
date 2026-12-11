<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowRight, Refresh, Search } from '@element-plus/icons-vue'
import CarrierDrawer from '@/components/users/CarrierDrawer.vue'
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
 * The filters and the open card live in the URL, so a link can point at one.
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

function setQuery(patch: Record<string, string | number | undefined>): void {
  const query = { ...route.query, ...patch }
  for (const key of Object.keys(query)) if (query[key] === undefined || query[key] === '') delete query[key]
  router.replace({ query: query as Record<string, string> })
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
const openRow = (row: unknown) => setQuery({ open: (row as Carrier).id })
const closeDrawer = () => setQuery({ open: undefined })

function onChanged(carrier: Carrier): void {
  const index = items.value.findIndex((c) => c.id === carrier.id)
  if (index >= 0) items.value[index] = carrier
  carrierAdminDesk.carriers.statistics(q('search')).then((counts) => (stats.value = counts)).catch(() => {})
}

const asCarrier = (row: unknown) => row as Carrier
</script>

<template>
  <div class="page">
    <el-alert
      v-if="!standalone"
      type="info"
      :title="$t('carrier_admin.carriers.connected_note')"
      show-icon
      :closable="false"
      class="block"
    />

    <section class="stats">
      <button
        v-for="s in ACCOUNT_STATUSES"
        :key="s"
        type="button"
        class="stat"
        :class="[`stat--${s}`, { 'stat--on': status === s }]"
        @click="selectStatus(s)"
      >
        <span class="stat__label">{{ $t(`users.account_statuses.${s}`) }}</span>
        <span class="stat__value">{{ stats[s] ?? 0 }}</span>
      </button>
      <button type="button" class="stat" :class="{ 'stat--on': !status }" @click="selectStatus()">
        <span class="stat__label">{{ $t('users.all') }}</span>
        <span class="stat__value">{{ stats.total ?? 0 }}</span>
      </button>
    </section>

    <section class="head">
      <div class="head__count">
        <b>{{ pagination?.total ?? '—' }}</b>
        <span>{{ $t('carrier_admin.carriers.count') }}</span>
      </div>
      <div class="head__tools">
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('users.search.carriers')" clearable class="search" />
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="items" row-key="id" class="rows" @row-click="openRow">
        <el-table-column :label="$t('users.columns.carriers')" min-width="260">
          <template #default="{ row }">
            <div class="company">
              <span class="company__logo">
                <img v-if="asCarrier(row).logo?.url" :src="asCarrier(row).logo!.url" alt="" />
                <template v-else>{{ (asCarrier(row).company_name ?? '#').slice(0, 1) }}</template>
              </span>
              <div class="who">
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
            <div class="who">
              <b class="plain">{{ asCarrier(row).email ?? '—' }}</b>
              <span v-if="asCarrier(row).username">@{{ asCarrier(row).username }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('users.columns.status')" min-width="150">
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
          <template #default><el-icon class="muted"><ArrowRight /></el-icon></template>
        </el-table-column>
        <template #empty>
          <span class="muted">{{ q('search') ? $t('users.empty.filtered') : $t('users.empty.none') }}</span>
        </template>
      </el-table>

      <footer v-if="pagination && pagination.last_page > 1" class="pager">
        <el-pagination
          :current-page="pagination.current_page"
          :page-size="pagination.per_page"
          :total="pagination.total"
          layout="prev, pager, next"
          background
          @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
        />
      </footer>
    </section>

    <CarrierDrawer
      :id="openId"
      :desk="carrierAdminDesk"
      :can-verify="canDecide"
      :can-edit-access="canDecide"
      @close="closeDrawer"
      @changed="onChanged"
    />
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 12px;
}
.stat {
  display: grid;
  gap: 4px;
  padding: 14px 16px;
  text-align: left;
  font: inherit;
  color: inherit;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  cursor: pointer;
  transition: border-color 0.15s;
}
.stat:hover,
.stat--on {
  border-color: var(--c, var(--el-color-primary));
}
.stat--on {
  box-shadow: 0 0 0 1px var(--c, var(--el-color-primary));
}
.stat--pending {
  --c: #d97706;
}
.stat--approved {
  --c: #059669;
}
.stat--rejected {
  --c: #dc2626;
}
.stat__label {
  font-size: 13px;
  color: var(--text-muted);
}
.stat__value {
  font: 800 24px var(--font-display);
  color: var(--c, var(--text));
}
.rows :deep(.el-table__row) {
  cursor: pointer;
}
.company {
  display: flex;
  align-items: center;
  gap: 12px;
}
.company__logo {
  display: grid;
  place-items: center;
  flex: none;
  width: 36px;
  height: 36px;
  overflow: hidden;
  border-radius: 10px;
  background: var(--surface-muted);
  font-weight: 700;
  color: var(--text-muted);
}
.company__logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.plain {
  font-weight: 500;
}
.mono {
  font-family: var(--font-mono, monospace);
  font-size: 13px;
}
</style>
