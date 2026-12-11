<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Calendar, Document, EditPen, Location, MoreFilled, Plus, Refresh, Search, User } from '@element-plus/icons-vue'
import VacancyDialog from '@/components/carrier/VacancyDialog.vue'
import VacancySheet from '@/components/carrier/VacancySheet.vue'
import { lookupApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import { carrierCan } from '@/config/carrierFeatures'
import { useAuthStore } from '@/stores/auth'
import { VACANCY_STATUSES, type Page, type Vacancy, type VacancyStatus } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'

const { t, te } = useI18n()
// Standalone IziCarrier: vacancies are posted, applications come once the driver app is connected.
const canApplications = computed(() => carrierCan(useAuthStore().user('carrier'), 'applications'))
const { get: q, set: setQuery } = useQueryState()

const status = computed<VacancyStatus | undefined>(() =>
  VACANCY_STATUSES.includes(q('status') as VacancyStatus) ? (q('status') as VacancyStatus) : undefined,
)
const sort = computed(() => q('sort') ?? 'latest')
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const search = ref(q('search') ?? '')

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: search.value.trim() || undefined, page: undefined }), 350)
})

/* ---------- data ---------- */
const result = ref<Page<Vacancy> | null>(null)
const counts = reactive<Record<string, number>>({ all: 0, published: 0, draft: 0, closed: 0 })
const loading = ref(false)
const error = ref('')
const currencies = ref<string[]>(['UZS', 'USD', 'RUB', 'KZT', 'EUR'])

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await vacanciesApi.list({ status: status.value, search: q('search'), sort_by: sort.value, page: pageNo.value })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadCounts(): Promise<void> {
  const keys = ['all', ...VACANCY_STATUSES] as const
  const totals = await Promise.allSettled(
    keys.map((k) => vacanciesApi.list({ status: k === 'all' ? undefined : k }).then((p) => p.pagination.total)),
  )
  totals.forEach((r, i) => r.status === 'fulfilled' && (counts[keys[i]!] = r.value))
}

watch([status, sort, pageNo, () => q('search')], load)
onMounted(async () => {
  load()
  loadCounts()
  lookupApi
    .currencies()
    .then((list) => list.length && (currencies.value = list.map((c) => c.code)))
    .catch(() => {})
  // Dashboard "Add vacancy" lands here with ?new=1.
  if (q('new')) {
    dialogTarget.value = 'new'
    setQuery({ new: undefined })
  }
})

/** Bumped on every change, so the open sheet reads its vacancy again. */
const version = ref(0)
function refresh(): void {
  load()
  loadCounts()
  version.value++
}

/* ---------- the vacancy sheet (?open=, ?sec=) ---------- */
const openId = computed(() => Number(q('open')) || null)
const sheetSection = computed(() => q('sec') ?? 'overview')
const openVacancy = (v: Vacancy) => setQuery({ open: v.id, sec: undefined }, true)
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
const closeSheet = () => setQuery({ open: undefined, sec: undefined })
function onSheetCommand(v: Vacancy, cmd: 'edit' | 'publish' | 'close' | 'delete'): void {
  if (cmd === 'edit') dialogTarget.value = v
  else act(v, cmd)
}

/* ---------- formatting ---------- */
const typeLabel = (type: string | null) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : null

function salary(v: Vacancy): string {
  const cur = v.salary_currency ?? ''
  if (v.salary_from && v.salary_to) return `${formatMoney(v.salary_from)} – ${formatMoney(v.salary_to, cur)}`
  if (v.salary_from) return `${t('carrier.vacancy.from_')} ${formatMoney(v.salary_from, cur)}`
  if (v.salary_to) return `${t('carrier.vacancy.to_')} ${formatMoney(v.salary_to, cur)}`
  return t('carrier.vacancy.salary_any')
}
const expired = (v: Vacancy) => !!v.expires_at && new Date(v.expires_at).getTime() < Date.now()

/** Share of the previous funnel step, e.g. "12%"; a dash when nothing came in. */
const pct = (part: number, whole: number) => (whole ? `${Math.round((part / whole) * 100)}%` : '—')

/** Funnel cells; each opens the applications already narrowed to it. */
function funnel(v: Vacancy) {
  const f = v.funnel
  if (!f) return []
  return [
    { key: 'views', value: f.views, share: null, to: null },
    { key: 'applications', value: f.applications, share: pct(f.applications, f.views), to: { vacancy: v.id } },
    { key: 'interviewed', value: f.interviewed, share: pct(f.interviewed, f.applications), to: { vacancy: v.id, status: 'interview' } },
    { key: 'hired', value: f.hired, share: pct(f.hired, f.interviewed), to: { vacancy: v.id, status: 'hired' } },
  ]
}

/** What waits for the carrier on this vacancy. */
function alerts(v: Vacancy) {
  const f = v.funnel
  if (!f) return []
  return [
    { key: 'new', n: f.new, tone: 'info', to: { vacancy: v.id, status: 'pending' } },
    { key: 'late', n: f.late, tone: 'danger', to: { vacancy: v.id, late: 1 } },
    { key: 'documents', n: f.documents_to_review, tone: 'warn', to: { vacancy: v.id, status: 'documents' } },
  ].filter((a) => a.n > 0)
}

/* ---------- actions ---------- */
const dialogTarget = ref<Vacancy | 'new' | null>(null)
const busy = ref<number | null>(null)

function onSaved(): void {
  dialogTarget.value = null
  refresh()
}

async function act(v: Vacancy, action: 'publish' | 'close' | 'delete'): Promise<void> {
  const ok = await run(v, action)
  if (ok && action === 'delete' && openId.value === v.id) closeSheet()
}

async function run(v: Vacancy, action: 'publish' | 'close' | 'delete'): Promise<boolean> {
  if (action !== 'publish') {
    try {
      await ElMessageBox.confirm(
        t(`carrier.vacancy.confirm.${action}_text`, { title: v.title }),
        t(`carrier.vacancy.confirm.${action}_title`),
        {
          confirmButtonText: t(`carrier.vacancy.actions.${action}`),
          cancelButtonText: t('common.cancel'),
          confirmButtonClass: action === 'delete' ? 'el-button--danger' : undefined,
          type: 'warning',
        },
      )
    } catch {
      return false
    }
  }
  busy.value = v.id
  try {
    if (action === 'publish') await vacanciesApi.publish(v.id)
    else if (action === 'close') await vacanciesApi.archive(v.id)
    else await vacanciesApi.remove(v.id)
    ElMessage.success(t(`carrier.vacancy.done.${action === 'publish' ? 'published' : action === 'close' ? 'closed' : 'deleted'}`))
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
</script>

<template>
  <div class="page">
    <section class="head">
      <nav class="tabs">
        <button
          v-for="key in ['all', ...VACANCY_STATUSES]"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="{ 'tabs__tab--on': (status ?? 'all') === key }"
          @click="setQuery({ status: key === 'all' ? undefined : key, page: undefined })"
        >
          {{ $t(`carrier.vacancy.tabs.${key}`) }}
          <span class="tabs__count">{{ counts[key] }}</span>
        </button>
      </nav>
      <div class="head__tools">
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier.vacancy.search')" clearable class="search" />
        <el-select :model-value="sort" class="sort" @update:model-value="(v: string) => setQuery({ sort: v === 'latest' ? undefined : v, page: undefined })">
          <el-option v-for="s in ['latest', 'oldest', 'most_applications', 'most_viewed']" :key="s" :value="s" :label="$t(`carrier.vacancy.sort.${s}`)" />
        </el-select>
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.vacancy.add') }}</el-button>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !result" class="grid">
      <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="5" animated /></div>
    </div>

    <div v-else-if="result && result.items.length" v-loading="loading" class="grid">
      <article
        v-for="v in result.items"
        :key="v.id"
        class="card vac"
        :class="`vac--${v.status}`"
        tabindex="0"
        @click="openVacancy(v)"
        @keydown.enter.self="openVacancy(v)"
      >
        <header class="vac__head">
          <span class="pill" :class="`pill--${v.status}`"><i />{{ $t(`carrier.vacancy.status.${v.status}`) }}</span>
          <span v-if="typeLabel(v.employment_type)" class="chip">{{ typeLabel(v.employment_type) }}</span>
          <span class="vac__spacer" />
          <el-tooltip :content="$t('carrier.vacancy.actions.edit')">
            <el-button :icon="EditPen" circle text @click.stop="dialogTarget = v" />
          </el-tooltip>
          <el-dropdown trigger="click" @command="(c: 'publish' | 'close' | 'delete') => act(v, c)">
            <el-button :icon="MoreFilled" circle text :loading="busy === v.id" @click.stop />
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item v-if="v.status !== 'published'" command="publish">
                  {{ v.status === 'closed' ? $t('carrier.vacancy.actions.reopen') : $t('carrier.vacancy.actions.publish') }}
                </el-dropdown-item>
                <el-dropdown-item v-if="v.status === 'published'" command="close">{{ $t('carrier.vacancy.actions.close') }}</el-dropdown-item>
                <el-dropdown-item command="delete" divided class="danger-item">{{ $t('carrier.vacancy.actions.delete') }}</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </header>

        <h3 class="vac__title">{{ v.title }}</h3>
        <p class="vac__salary" :class="{ 'vac__salary--any': !v.salary_from && !v.salary_to }">{{ salary(v) }}</p>
        <p class="vac__desc">{{ v.description }}</p>

        <ul v-if="v.license_categories?.length || v.min_experience_years || v.states?.length" class="vac__req">
          <li v-for="c in v.license_categories" :key="c" class="lic">{{ c }}</li>
          <li v-if="v.min_experience_years" class="exp">{{ $t('carrier.vacancy.min_experience', { n: v.min_experience_years }) }}</li>
          <li v-for="s in (v.states ?? []).slice(0, 3)" :key="s.id" class="area"><el-icon><Location /></el-icon>{{ s.name }}</li>
          <li v-if="(v.states?.length ?? 0) > 3" class="more">+{{ v.states!.length - 3 }}</li>
        </ul>
        <ul v-else-if="v.requirements?.length" class="vac__req">
          <li v-for="(r, i) in v.requirements.slice(0, 3)" :key="i">{{ r }}</li>
          <li v-if="v.requirements.length > 3" class="more">+{{ v.requirements.length - 3 }}</li>
        </ul>

        <div v-if="v.status !== 'draft' && v.funnel && canApplications" class="funnel" :aria-label="$t('carrier.vacancy.funnel.title')">
          <component
            :is="cell.to ? 'router-link' : 'div'"
            v-for="cell in funnel(v)"
            :key="cell.key"
            :to="cell.to ? { name: 'carrier-applications', query: cell.to } : undefined"
            class="funnel__cell"
            @click="cell.to && $event.stopPropagation()"
            :class="[`funnel__cell--${cell.key}`, { 'funnel__cell--link': cell.to }]"
          >
            <span class="funnel__label">{{ $t(`carrier.vacancy.funnel.${cell.key}`) }}</span>
            <b class="funnel__value" :class="{ 'funnel__value--some': cell.value > 0 }">{{ cell.value }}</b>
            <span class="funnel__share">{{ cell.share ?? '' }}</span>
          </component>
        </div>
        <p v-else-if="v.status === 'draft'" class="funnel-empty">{{ $t('carrier.vacancy.funnel.draft') }}</p>

        <div v-if="canApplications && alerts(v).length" class="alerts">
          <router-link
            v-for="a in alerts(v)"
            :key="a.key"
            :to="{ name: 'carrier-applications', query: a.to }"
            class="alert"
            :class="`alert--${a.tone}`"
            @click.stop
          >
            {{ $t(`carrier.vacancy.alerts.${a.key}`, { n: a.n }) }}
          </router-link>
        </div>

        <footer class="vac__foot">
          <router-link v-if="canApplications" :to="{ name: 'carrier-applications', query: { vacancy: v.id } }" class="applicants" @click.stop :class="{ 'applicants--zero': !v.application_count }">
            <el-icon><User /></el-icon>{{ $t('carrier.vacancy.applications', { n: v.application_count }) }} →
          </router-link>
          <span v-else-if="v.status !== 'draft'" class="meta"><el-icon><User /></el-icon>{{ $t('carrier.vacancy.applications_later') }}</span>
          <el-tooltip :content="(v.required_documents ?? []).map((d) => $t(`carrier.hiring.document_types.${d}`)).join(', ') || $t('carrier.vacancy.no_documents')">
            <span class="meta"><el-icon><Document /></el-icon>{{ $t('carrier.vacancy.documents_count', { n: v.required_documents?.length ?? 0 }) }}</span>
          </el-tooltip>
          <span v-if="v.has_trial" class="meta">{{ $t('carrier.vacancy.with_trial') }}</span>
          <span class="meta" :class="{ 'meta--warn': expired(v) }">
            <el-icon><Calendar /></el-icon>
            <template v-if="expired(v)">{{ $t('carrier.vacancy.expired') }}</template>
            <template v-else-if="v.expires_at">{{ $t('carrier.vacancy.expires', { date: formatDate(v.expires_at) }) }}</template>
            <template v-else-if="v.published_at">{{ $t('carrier.vacancy.published_at', { date: formatDate(v.published_at) }) }}</template>
            <template v-else>{{ formatDate(v.created_at) }}</template>
          </span>
        </footer>
      </article>
    </div>

    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><Plus /></el-icon></div>
      <b>{{ q('search') || status ? $t('services.empty.title') : $t('carrier.vacancy.empty_title') }}</b>
      <span>{{ q('search') || status ? $t('carrier.vacancy.empty_filtered') : $t('carrier.vacancy.empty_text') }}</span>
      <el-button v-if="!q('search') && !status" type="primary" :icon="Plus" @click="dialogTarget = 'new'">{{ $t('carrier.vacancy.add') }}</el-button>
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

    <VacancyDialog :target="dialogTarget" :currencies="currencies" @close="dialogTarget = null" @saved="onSaved" />
    <VacancySheet
      :id="openId"
      :section="sheetSection"
      :version="version"
      :busy="busy !== null && busy === openId"
      :can-applications="canApplications"
      @update:section="setSheetSection"
      @close="closeSheet"
      @command="onSheetCommand"
    />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, soft badges, nested funnel. */
.page {
  margin: 0 auto;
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
  width: 240px;
}
.sort {
  width: 170px;
}
.block {
  margin-bottom: 12px;
}
.grid {
  display: grid;
  /* as many 480px columns as the width allows, so wide screens get more cards, not wider ones */
  grid-template-columns: repeat(auto-fill, minmax(min(480px, 100%), 1fr));
  gap: 12px;
}
.card {
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.vac {
  display: flex;
  flex-direction: column;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.vac:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.vac--closed {
  opacity: 0.8;
}
.vac__head {
  display: flex;
  align-items: center;
  gap: 8px;
}
.vac__head .el-button + .el-button,
.vac__head .el-dropdown {
  margin-left: 0;
}
.vac__spacer {
  flex: 1;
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
.pill--published {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.pill--draft {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.chip {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.vac {
  cursor: pointer;
}
.vac__title {
  margin: 12px 0 4px;
  font-size: 16px;
  font-weight: 500;
  line-height: 1.35;
  cursor: pointer;
}
.vac__title:hover,
html.dark .vac__title:hover {
  color: var(--accent-text);
}
.vac__salary {
  margin: 0;
  font: 700 15px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .vac__salary {
  color: #fff;
}
.vac__salary--any,
html.dark .vac__salary--any {
  color: var(--text-muted);
  font-weight: 500;
}
.vac__desc {
  margin: 10px 0 0;
  color: var(--text-muted);
  font-size: 13px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.vac__req {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 12px 0 0;
  padding: 0;
  list-style: none;
}
.vac__req li {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.vac__req li.more,
.vac__req li.exp,
.vac__req li.area {
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.vac__req li.lic {
  font-weight: 600;
}
.vac__req li.area {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
/* funnel: a nested block split into cells */
.funnel {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  margin-top: 14px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  overflow: hidden;
}
.funnel__cell {
  display: flex;
  flex-direction: column;
  gap: 1px;
  padding: 8px 12px;
  border-right: 1px solid var(--nested-border);
  color: inherit;
  text-decoration: none;
}
.funnel__cell:last-child {
  border-right: 0;
}
.funnel__cell--link:hover {
  background: var(--nested-hover);
  color: inherit;
  opacity: 1;
}
.funnel__label {
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.funnel__value {
  font: 500 18px var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .funnel__value {
  color: #fff;
}
.funnel__cell--hired .funnel__value--some,
html.dark .funnel__cell--hired .funnel__value--some {
  color: var(--pos);
}
.funnel__share {
  min-height: 16px;
  font-size: 11px;
  color: var(--text-soft);
  font-variant-numeric: tabular-nums;
}
.funnel-empty {
  margin: 14px 0 0;
  padding: 12px;
  border: 1px dashed var(--border-strong);
  border-radius: 8px;
  color: var(--text-soft);
  font-size: 12px;
  text-align: center;
}
.alerts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 12px;
}
.alert {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  color: var(--tone-blue-fg);
  background: var(--tone-blue-bg);
  text-decoration: none;
}
.alert:hover {
  color: var(--tone-blue-fg);
  opacity: 0.85;
}
.alert--danger,
.alert--danger:hover {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.alert--warn,
.alert--warn:hover {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.vac__foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
  margin-top: auto;
  padding-top: 14px;
  border-top: 1px solid var(--border);
  margin-block-start: 16px;
}
.applicants {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-right: auto;
  color: var(--accent-text);
  font-weight: 500;
  font-size: 13px;
}
.applicants--zero {
  color: var(--text-soft);
}
.meta {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  color: var(--text-muted);
}
.meta--warn {
  color: var(--neg);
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
.empty .el-button {
  margin-top: 8px;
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
:deep(.danger-item) {
  color: var(--el-color-danger);
}
@media (max-width: 960px) {
  .search,
  .sort {
    width: 100%;
  }
}
</style>
