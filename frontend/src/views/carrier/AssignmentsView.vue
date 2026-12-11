<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { Location, Phone, Refresh, Right } from '@element-plus/icons-vue'
import AssignmentDrawer from '@/components/carrier/AssignmentDrawer.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import { assignmentsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import type { CargoAssignment, Page } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { assignmentView, initials, placeName, weightLabel } from '@/utils/carrier'

const { get: q, set: setQuery } = useQueryState()

const tab = computed<'active' | 'finished'>(() => (q('tab') === 'finished' ? 'finished' : 'active'))
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const openId = computed(() => Number(q('open')) || null)

const result = ref<Page<CargoAssignment> | null>(null)
const counts = reactive({ active: 0, finished: 0 })
const loading = ref(false)
const error = ref('')
const drawer = ref<InstanceType<typeof AssignmentDrawer> | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await assignmentsApi.list({ active: tab.value === 'active' ? 1 : 0, page: pageNo.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const [a, f] = await Promise.allSettled([assignmentsApi.count(1), assignmentsApi.count(0)])
  if (a.status === 'fulfilled') counts.active = a.value
  if (f.status === 'fulfilled') counts.finished = f.value
}
function refresh(): void {
  load()
  loadCounts()
}
watch([tab, pageNo], load)
onMounted(refresh)
// Drivers move a trip through its steps from the app.
useLiveRefresh('cargo_assignment', () => {
  refresh()
  drawer.value?.reload()
})
useLiveRefresh('cargo', () => {
  refresh()
  drawer.value?.reload()
})

const price = (a: CargoAssignment) => (a.price ? formatMoney(a.price.amount, a.price.currency) : null)
</script>

<template>
  <div class="page">
    <section class="head">
      <nav class="tabs">
        <button
          v-for="key in (['active', 'finished'] as const)"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': tab === key }"
          @click="setQuery({ tab: key === 'active' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.assignments.tabs.${key}`) }}
          <span class="tabs__count" :class="{ 'tabs__count--hot': key === 'active' && counts.active }">{{ counts[key] }}</span>
        </button>
      </nav>
      <el-tooltip :content="$t('common.refresh')">
        <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
      </el-tooltip>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !result" class="list">
      <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="2" animated /></div>
    </div>

    <div v-else-if="result && result.items.length" v-loading="loading" class="list">
      <article v-for="a in result.items" :key="a.id" class="card row" :class="`row--${a.status}`" @click="setQuery({ open: a.id }, true)">
        <div class="row__route">
          <div class="row__line">
            <span class="pill" :class="`pill--${a.status}`"><i />{{ $t(`carrier.assignments.status.${a.status}`) }}</span>
          </div>
          <h3 v-if="assignmentView(a)">
            {{ placeName(assignmentView(a)!.from) }} <el-icon class="arrow"><Right /></el-icon> {{ placeName(assignmentView(a)!.to) }}
          </h3>
          <p v-if="assignmentView(a)" class="sub">
            {{ [assignmentView(a)!.name, weightLabel(assignmentView(a)!.weightKg)].filter(Boolean).join(' · ') }}
            · {{ $t('carrier.trips.loading') }}: {{ formatDate(assignmentView(a)!.loadingAt) }}
          </p>
        </div>

        <div class="row__driver">
          <span class="avatar">{{ initials(a.driver?.name) }}</span>
          <div>
            <b>{{ a.driver?.name ?? $t('carrier.assignments.no_driver') }}</b>
            <a v-if="a.driver?.phone_number" :href="`tel:${a.driver.phone_number}`" class="phone" @click.stop><el-icon><Phone /></el-icon>{{ a.driver.phone_number }}</a>
          </div>
        </div>

        <div class="row__vehicle">
          <PlateBadge v-if="a.vehicle" :plate="a.vehicle.plate_number" size="sm" />
        </div>

        <div class="row__price">
          <b v-if="price(a)">{{ price(a) }}</b>
          <span class="track"><el-icon><Location /></el-icon>{{ $t('carrier.assignments.track') }}</span>
        </div>
      </article>
    </div>

    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><Location /></el-icon></div>
      <b>{{ $t('carrier.assignments.empty_title') }}</b>
      <span>{{ tab === 'active' ? $t('carrier.assignments.empty_active') : $t('carrier.assignments.empty_finished') }}</span>
      <div v-if="tab === 'active'" class="empty__actions">
        <router-link :to="{ name: 'carrier-trip-jobs' }" class="el-button el-button--primary">{{ $t('carrier.menu.trip_jobs') }}</router-link>
        <router-link :to="{ name: 'carrier-cargos' }" class="el-button">{{ $t('carrier.market.tabs.egs') }}</router-link>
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

    <AssignmentDrawer ref="drawer" :id="openId" @close="setQuery({ open: undefined })" @changed="refresh" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat rows, soft badges, segmented tabs. */
.page {
  margin: 0 auto;
}
.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}
/* segmented tabs */
.tabs {
  display: flex;
  gap: 2px;
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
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
.tabs__tab--on .tabs__count,
.tabs__count--hot {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.block {
  margin-bottom: 16px;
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
  --c: var(--border-strong);
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1.2fr) 130px 160px;
  align-items: center;
  gap: 18px;
  border-left: 4px solid var(--c);
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.row:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.row--assigned {
  --c: var(--tone-amber-ico-fg);
}
.row--accepted {
  --c: var(--tone-blue-ico-fg);
}
.row--started {
  --c: var(--tone-cyan-ico-fg);
}
.row--completed {
  --c: var(--tone-green-ico-fg);
}
.row--cancelled {
  --c: var(--tone-red-ico-fg);
  opacity: 0.8;
}
.row__line {
  display: flex;
  align-items: center;
  gap: 8px;
}
.row__route h3 {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 8px 0 0;
  font-size: 16px;
  font-weight: 500;
}
.arrow {
  color: var(--accent-text);
}
.sub {
  margin: 3px 0 0;
  font-size: 12px;
  color: var(--text-muted);
}
.row__driver {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.row__driver div {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.row__driver b {
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 12px var(--font-sans);
}
.phone {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--accent-text);
}
.row__price {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}
.row__price b {
  font: 700 16px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .row__price b {
  color: #fff;
}
.track {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--accent-text);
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
.pill--assigned {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.pill--accepted {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.pill--started {
  background: var(--tone-cyan-bg);
  color: var(--tone-cyan-fg);
}
.pill--completed {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--cancelled {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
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
.empty__actions {
  display: flex;
  gap: 10px;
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
@media (max-width: 1000px) {
  .row {
    grid-template-columns: minmax(0, 1fr) auto;
  }
  .row__route {
    grid-column: 1 / -1;
  }
  .row__vehicle {
    display: none;
  }
}
</style>
