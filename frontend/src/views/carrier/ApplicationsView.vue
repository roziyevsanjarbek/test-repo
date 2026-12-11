<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Refresh, Search, User } from '@element-plus/icons-vue'
import CandidateDrawer from '@/components/carrier/CandidateDrawer.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import ApplicationCard from '@/components/carrier/hiring/ApplicationCard.vue'
import ApplicationOfferDialog from '@/components/carrier/hiring/ApplicationOfferDialog.vue'
import InterviewDialog from '@/components/carrier/hiring/InterviewDialog.vue'
import RejectApplicationDialog from '@/components/carrier/hiring/RejectApplicationDialog.vue'
import { applicationsApi, lookupApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useCarrierCounters } from '@/composables/useCarrierCounters'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import {
  APPLICATION_STATUSES,
  CLOSED_STATUSES,
  FINAL_STATUSES,
  MOVE_STATUSES,
  PIPELINE_STATUSES,
  type ApplicationBoard,
  type ApplicationStatus,
  type Page,
  type Vacancy,
  type VacancyApplication,
} from '@/types/carrier'
import { formatMoney, formatRelative } from '@/utils/date'
import { age, initials } from '@/utils/carrier'

/** Cards loaded per board column; the rest is reached through the list view. */
const COLUMN_SIZE = 50

const { t } = useI18n()
const { get: q, set: setQuery } = useQueryState()
const counters = useCarrierCounters()

/* ---------- query state ---------- */
const vacancyId = computed(() => Number(q('vacancy')) || undefined)
const status = computed<ApplicationStatus | undefined>(() => {
  const s = q('status') === 'invited' ? 'interview' : q('status')
  return APPLICATION_STATUSES.includes(s as ApplicationStatus) ? (s as ApplicationStatus) : undefined
})
const lateOnly = computed(() => q('late') === '1')
const showClosed = computed(() => q('closed') === '1')
/** A status filter (e.g. from a vacancy's funnel) opens the list; otherwise the board. */
const view = computed<'board' | 'list'>(() => (q('view') === 'list' || (!q('view') && status.value) ? 'list' : 'board'))
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
const openId = computed(() => Number(q('open')) || null)
const search = ref(q('search') ?? '')

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: search.value.trim() || undefined, page: undefined }), 350)
})

/* ---------- data ---------- */
const board = ref<ApplicationBoard | null>(null)
const columns = reactive<Record<string, VacancyApplication[]>>({})
const result = ref<Page<VacancyApplication> | null>(null)
const vacancies = ref<Vacancy[]>([])
const currencies = ref<string[]>(['UZS', 'USD', 'RUB', 'KZT', 'EUR'])
const loading = ref(false)
const error = ref('')

const boardStatuses = computed<ApplicationStatus[]>(() => (showClosed.value ? [...PIPELINE_STATUSES, ...CLOSED_STATUSES] : PIPELINE_STATUSES))
const countOf = (s: ApplicationStatus) => board.value?.statuses.find((x) => x.status === s)?.count ?? 0
const lateOf = (s: ApplicationStatus) => board.value?.statuses.find((x) => x.status === s)?.late ?? 0
const slaOf = (s: ApplicationStatus) => board.value?.statuses.find((x) => x.status === s)?.sla_hours ?? null

const filters = () => ({ vacancy_id: vacancyId.value, search: q('search'), late: lateOnly.value ? (1 as const) : undefined })

async function loadBoard(): Promise<void> {
  board.value = await applicationsApi.board(vacancyId.value).catch(() => board.value)
}
async function loadColumns(): Promise<void> {
  const pages = await Promise.all(
    boardStatuses.value.map((s) => applicationsApi.list({ ...filters(), status: s, per_page: COLUMN_SIZE })),
  )
  boardStatuses.value.forEach((s, i) => (columns[s] = pages[i]!.items))
}
async function loadList(): Promise<void> {
  result.value = await applicationsApi.list({ ...filters(), status: status.value, page: pageNo.value })
}
async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    await Promise.all([loadBoard(), view.value === 'board' ? loadColumns() : loadList()])
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
/** All of the carrier's vacancies, for the filter. */
async function loadVacancies(): Promise<void> {
  const all: Vacancy[] = []
  for (let page = 1; page <= 10; page++) {
    const res = await vacanciesApi.list({ page }).catch(() => null)
    if (!res) break
    all.push(...res.items)
    if (page >= res.pagination.last_page) break
  }
  vacancies.value = all
}

function refresh(): void {
  load()
  counters.refresh()
}

watch([view, status, vacancyId, lateOnly, showClosed, pageNo, () => q('search')], load)
onMounted(() => {
  load()
  loadVacancies()
  lookupApi
    .currencies()
    .then((list) => list.length && (currencies.value = list.map((c) => c.code)))
    .catch(() => {})
})
// A driver applied, uploaded a document or answered an offer.
useLiveRefresh('vacancy', refresh)

/* ---------- moving cards ---------- */
const PIPELINE_INDEX = Object.fromEntries(PIPELINE_STATUSES.map((s, i) => [s, i])) as Record<string, number>

/** Mirrors the backend rules; returns a reason key when the move is not allowed. */
function blockedReason(a: VacancyApplication, to: ApplicationStatus): string | null {
  if (a.status === to) return null
  if (FINAL_STATUSES.includes(a.status)) return 'closed'
  if (to === 'hired') return 'hired_by_driver'
  if (to === 'withdrawn') return 'withdrawn_by_driver'
  if (to === 'pending') return 'backwards'
  if (to === 'rejected' || to === 'reserve' || a.status === 'reserve') return null
  return PIPELINE_INDEX[to]! > PIPELINE_INDEX[a.status]! ? null : 'backwards'
}

const interviewFor = ref<VacancyApplication | null>(null)
const offerFor = ref<VacancyApplication | null>(null)
const rejectFor = ref<VacancyApplication | null>(null)
const moving = ref<number | null>(null)

async function moveTo(a: VacancyApplication, to: ApplicationStatus): Promise<void> {
  if (a.status === to) return
  const blocked = blockedReason(a, to)
  if (blocked) {
    ElMessage.warning(t(`carrier.hiring.blocked.${blocked}`))
    return
  }
  if (to === 'interview') return void (interviewFor.value = a)
  if (to === 'offer') return void (offerFor.value = a)
  if (to === 'rejected') return void (rejectFor.value = a)
  if (!MOVE_STATUSES.includes(to)) return
  // Move the card right away; the reload below confirms it (or puts it back on error).
  const from = a.status
  if (view.value === 'board' && columns[from] && columns[to]) {
    columns[from] = columns[from]!.filter((x) => x.id !== a.id)
    columns[to] = [{ ...a, status: to, status_changed_at: new Date().toISOString(), is_late: false }, ...columns[to]!]
  }
  moving.value = a.id
  try {
    await applicationsApi.move(a.id, to)
    ElMessage.success(t('carrier.hiring.moved', { name: a.driver?.fio || '', stage: t(`carrier.application.status.${to}`) }))
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    moving.value = null
    refresh()
  }
}

function onDialogSaved(): void {
  interviewFor.value = offerFor.value = rejectFor.value = null
  refresh()
}

/* drag & drop between columns */
const dragging = ref<VacancyApplication | null>(null)
const dropTarget = ref<ApplicationStatus | null>(null)
function onDragStart(e: DragEvent, a: VacancyApplication): void {
  dragging.value = a
  e.dataTransfer?.setData('text/plain', String(a.id))
  if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move'
}
function onDragEnd(): void {
  dragging.value = null
  dropTarget.value = null
}
const canDropOn = (s: ApplicationStatus) => !dragging.value || dragging.value.status === s || blockedReason(dragging.value, s) === null
function onDrop(s: ApplicationStatus): void {
  const a = dragging.value
  onDragEnd()
  if (a) moveTo(a, s)
}

/* ---------- list view helpers ---------- */
const driverAge = (a: VacancyApplication) => age(a.driver?.resume?.birth_date)
const wants = (a: VacancyApplication) => {
  const r = a.driver?.resume
  return r?.desired_salary_from ? formatMoney(r.desired_salary_from, r.salary_currency) : null
}
const avatar = (a: VacancyApplication) => a.avatar?.url || a.driver?.avatar?.url || null
const listTabs = computed(() => ['all', ...APPLICATION_STATUSES] as const)
const tabCount = (key: string) =>
  key === 'all' ? (board.value?.statuses.reduce((n, s) => n + s.count, 0) ?? 0) : countOf(key as ApplicationStatus)

/** The next step offered as a quick action in the list. */
const NEXT_STEP: Partial<Record<ApplicationStatus, ApplicationStatus>> = {
  pending: 'screening',
  screening: 'interview',
  interview: 'documents',
  documents: 'offer',
  trial: 'offer',
}
const nextAction = (a: VacancyApplication): ApplicationStatus | null => NEXT_STEP[a.status] ?? null

const openDrawer = (id: number) => setQuery({ open: id, sec: undefined }, true)
// The application opens in the wide sheet, on the section in ?sec=.
const sheetSection = computed(() => q('sec') ?? 'overview')
const setSheetSection = (key: string) => setQuery({ sec: key === 'overview' ? undefined : key })
const closeDrawer = () => setQuery({ open: undefined, sec: undefined })
</script>

<template>
  <div class="page">
    <section class="kpis">
      <div class="kpi">
        <b>{{ board?.active ?? '—' }}</b>
        <span>{{ $t('carrier.hiring.kpi.active') }}</span>
      </div>
      <button type="button" class="kpi kpi--btn" :class="{ 'kpi--on': lateOnly, 'kpi--alert': (board?.late ?? 0) > 0 }" @click="setQuery({ late: lateOnly ? undefined : '1', page: undefined })">
        <b>{{ board?.late ?? '—' }}</b>
        <span>{{ $t('carrier.hiring.kpi.late') }}</span>
      </button>
      <div class="kpi">
        <b>{{ board ? countOf('pending') : '—' }}</b>
        <span>{{ $t('carrier.hiring.kpi.new') }}</span>
      </div>
      <div class="kpi">
        <b>{{ board ? countOf('hired') : '—' }}</b>
        <span>{{ $t('carrier.hiring.kpi.hired') }}</span>
      </div>
    </section>

    <section class="head">
      <div class="head__tools">
        <el-select
          :model-value="vacancyId ?? 0"
          filterable
          class="vac-select"
          @update:model-value="(v: number) => setQuery({ vacancy: v || undefined, page: undefined })"
        >
          <el-option :value="0" :label="$t('carrier.application.all_vacancies')" />
          <el-option v-for="v in vacancies" :key="v.id" :value="v.id" :label="v.title">
            <span class="opt">
              <span class="opt__title">{{ v.title }}</span>
              <span class="opt__count">{{ v.application_count }}</span>
            </span>
          </el-option>
        </el-select>
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier.application.search')" clearable class="search" />
      </div>
      <div class="head__tools">
        <el-button v-if="view === 'board'" :type="showClosed ? 'primary' : 'default'" plain @click="setQuery({ closed: showClosed ? undefined : '1' })">
          {{ showClosed ? $t('carrier.hiring.hide_closed') : $t('carrier.hiring.show_closed') }}
        </el-button>
        <el-radio-group :model-value="view" @update:model-value="(v: string | number | boolean | undefined) => setQuery({ view: v === 'list' ? 'list' : 'board', status: v === 'list' ? q('status') : undefined, page: undefined })">
          <el-radio-button value="board">{{ $t('carrier.hiring.view.board') }}</el-radio-button>
          <el-radio-button value="list">{{ $t('carrier.hiring.view.list') }}</el-radio-button>
        </el-radio-group>
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />
    <el-alert v-if="lateOnly" type="warning" :title="$t('carrier.hiring.late_filter')" show-icon :closable="true" class="block" @close="setQuery({ late: undefined })" />

    <!-- ---------- board ---------- -->
    <div v-if="view === 'board'" v-loading="loading && !board" class="board-wrap">
      <div class="board">
        <section
          v-for="(s, i) in boardStatuses"
          :key="s"
          class="col"
          :class="{
            'col--closed': FINAL_STATUSES.includes(s) || s === 'reserve',
            'col--drop': dropTarget === s && canDropOn(s),
            'col--nodrop': dragging && !canDropOn(s),
          }"
          @dragover.prevent="dropTarget = s"
          @dragleave="dropTarget === s && (dropTarget = null)"
          @drop.prevent="onDrop(s)"
        >
          <header class="col__head">
            <span v-if="PIPELINE_STATUSES.includes(s)" class="col__num">{{ String(i + 1).padStart(2, '0') }}</span>
            <h3>{{ $t(`carrier.application.status.${s}`) }}</h3>
            <span v-if="s === 'trial'" class="col__opt">{{ $t('carrier.hiring.optional') }}</span>
            <span class="col__count crm-badge" :class="`st--${s}`">{{ countOf(s) }}</span>
          </header>
          <p class="col__sla">
            <template v-if="slaOf(s)">{{ $t('carrier.hiring.sla', { n: slaOf(s)! >= 24 ? $t('carrier.hiring.age.days', { n: slaOf(s)! / 24 }) : $t('carrier.hiring.age.hours', { n: slaOf(s) }) }) }}</template>
            <template v-else>{{ $t('carrier.hiring.final') }}</template>
            <span v-if="lateOf(s)" class="col__late">· {{ $t('carrier.hiring.late_n', { n: lateOf(s) }) }}</span>
          </p>
          <div class="col__cards">
            <ApplicationCard
              v-for="a in columns[s] ?? []"
              :key="a.id"
              :application="a"
              :draggable="!FINAL_STATUSES.includes(a.status) && moving !== a.id"
              :class="{ 'card--dragging': dragging?.id === a.id }"
              @open="openDrawer"
              @dragstart="onDragStart($event, a)"
              @dragend="onDragEnd"
            />
            <div v-if="!(columns[s] ?? []).length" class="col__empty">{{ $t('carrier.hiring.empty_column') }}</div>
            <router-link
              v-if="countOf(s) > (columns[s]?.length ?? 0) && !lateOnly && !q('search')"
              :to="{ query: { ...$route.query, view: 'list', status: s, closed: undefined } }"
              class="col__more"
            >
              {{ $t('carrier.hiring.more', { n: countOf(s) - (columns[s]?.length ?? 0) }) }} →
            </router-link>
          </div>
        </section>
      </div>
      <p class="hint">{{ $t('carrier.hiring.drag_hint') }}</p>
    </div>

    <!-- ---------- list ---------- -->
    <template v-else>
      <nav class="tabs">
        <button
          v-for="key in listTabs"
          :key="key"
          type="button"
          class="tabs__tab"
          :class="[{ 'tabs__tab--on': (status ?? 'all') === key, 'tabs__tab--hot': key === 'pending' && countOf('pending') > 0 }]"
          @click="setQuery({ status: key === 'all' ? undefined : key, view: 'list', page: undefined })"
        >
          {{ key === 'all' ? $t('carrier.vacancy.tabs.all') : $t(`carrier.application.status.${key}`) }}
          <span class="tabs__count">{{ tabCount(key) }}</span>
        </button>
      </nav>

      <div v-if="loading && !result" class="list">
        <div v-for="i in 4" :key="i" class="card"><el-skeleton :rows="3" animated avatar /></div>
      </div>

      <div v-else-if="result && result.items.length" v-loading="loading" class="list">
        <article
          v-for="a in result.items"
          :key="a.id"
          class="card cand"
          :class="`cand--${a.status}`"
          tabindex="0"
          @click="openDrawer(a.id)"
          @keydown.enter="openDrawer(a.id)"
        >
          <span class="avatar">
            <img v-if="avatar(a)" :src="avatar(a)!" alt="" />
            <template v-else>{{ initials(a.driver?.fio) }}</template>
          </span>

          <div class="cand__main">
            <div class="cand__line">
              <h3>{{ a.driver?.fio || $t('carrier.application.no_name') }}</h3>
              <span class="pill" :class="`pill--${a.status}`"><i />{{ $t(`carrier.application.status.${a.status}`) }}</span>
              <span v-if="a.is_late" class="pill pill--late">{{ $t('carrier.hiring.late') }}</span>
              <span v-if="a.match?.score != null" class="pill pill--match">{{ $t('carrier.hiring.match', { n: a.match.score }) }}</span>
              <StarRating v-if="a.driver?.rating" :value="a.driver.rating" :count="a.driver.rating_count" :size="13" />
            </div>
            <p class="cand__vac">
              {{ $t('carrier.application.for_vacancy') }}: <b>{{ a.vacancy?.title }}</b>
            </p>
            <div class="cand__facts">
              <span v-for="l in a.driver?.resume?.license_categories ?? []" :key="l" class="fact fact--lic">{{ l }}</span>
              <span class="fact fact--strong">
                {{ a.driver?.resume?.experience_years != null ? $t('carrier.application.experience', { n: a.driver.resume.experience_years }) : $t('carrier.application.no_experience') }}
              </span>
              <span v-if="driverAge(a)" class="fact">{{ $t('carrier.application.years', { n: driverAge(a) }) }}</span>
              <span v-if="wants(a)" class="fact">{{ $t('carrier.application.wants') }}: <b>{{ wants(a) }}</b></span>
              <span v-if="a.documents_summary?.total" class="fact">
                {{ $t('carrier.hiring.card.documents', { ok: a.documents_summary.approved, total: a.documents_summary.total }) }}
              </span>
            </div>
            <p v-if="a.message" class="cand__msg">“{{ a.message }}”</p>
            <p v-if="(a.status === 'rejected' || a.status === 'withdrawn') && a.rejection_reason" class="cand__reason">{{ a.rejection_reason }}</p>
          </div>

          <div class="cand__side" @click.stop>
            <span class="cand__when">{{ $t('carrier.application.applied', { when: formatRelative(a.applied_at || a.created_at) }) }}</span>
            <div class="cand__actions">
              <el-button v-if="nextAction(a)" type="primary" size="small" :loading="moving === a.id" @click="moveTo(a, nextAction(a)!)">
                {{ $t(`carrier.hiring.next.${nextAction(a)}`) }}
              </el-button>
              <el-button v-if="!FINAL_STATUSES.includes(a.status)" size="small" class="danger-soft" @click="rejectFor = a">
                {{ $t('carrier.application.actions.reject') }}
              </el-button>
              <el-button size="small" @click="openDrawer(a.id)">{{ $t('carrier.application.open') }} →</el-button>
            </div>
          </div>
        </article>
      </div>

      <section v-else-if="!error" class="card empty">
        <div class="empty__icon"><el-icon :size="30"><User /></el-icon></div>
        <b>{{ $t('carrier.application.empty_title') }}</b>
        <span>{{ q('search') || status || vacancyId || lateOnly ? $t('carrier.application.empty_filtered') : $t('carrier.application.empty_text') }}</span>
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
    </template>

    <CandidateDrawer
      :id="openId"
      :currencies="currencies"
      :section="sheetSection"
      @update:section="setSheetSection"
      @close="closeDrawer"
      @changed="refresh"
    />
    <InterviewDialog :application="interviewFor" @close="interviewFor = null" @saved="onDialogSaved" />
    <ApplicationOfferDialog :application="offerFor" :currencies="currencies" @close="offerFor = null" @saved="onDialogSaved" />
    <RejectApplicationDialog :application="rejectFor" @close="rejectFor = null" @saved="onDialogSaved" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, kanban wells, soft stage badges. */
.page {
  margin: 0 auto;
}

/* Pipeline stage tones — the same map in ApplicationCard and CandidateDrawer:
   pending amber · screening cyan · interview violet · documents orange · trial neutral ·
   offer blue · hired green · reserve neutral · rejected/withdrawn red. */
.st--pending,
.pill--pending { --st-bg: var(--tone-amber-bg); --st-fg: var(--tone-amber-fg); --st-ico: var(--tone-amber-ico-fg); }
.st--screening,
.pill--screening { --st-bg: var(--tone-cyan-bg); --st-fg: var(--tone-cyan-fg); --st-ico: var(--tone-cyan-ico-fg); }
.st--interview,
.pill--interview { --st-bg: var(--tone-violet-bg); --st-fg: var(--tone-violet-fg); --st-ico: var(--tone-violet-ico-fg); }
.st--documents,
.pill--documents { --st-bg: var(--tone-orange-bg); --st-fg: var(--tone-orange-fg); --st-ico: var(--tone-orange-ico-fg); }
.st--trial,
.pill--trial,
.st--reserve,
.pill--reserve { --st-bg: var(--tone-neutral-bg); --st-fg: var(--tone-neutral-fg); --st-ico: var(--tone-neutral-ico-fg); }
.st--offer,
.pill--offer { --st-bg: var(--tone-blue-bg); --st-fg: var(--tone-blue-fg); --st-ico: var(--tone-blue-ico-fg); }
.st--hired,
.pill--hired { --st-bg: var(--tone-green-bg); --st-fg: var(--tone-green-fg); --st-ico: var(--tone-green-ico-fg); }
.st--rejected,
.pill--rejected,
.st--withdrawn,
.pill--withdrawn,
.pill--late { --st-bg: var(--tone-red-bg); --st-fg: var(--tone-red-fg); --st-ico: var(--tone-red-ico-fg); }
.pill--match { --st-bg: var(--tone-cyan-bg); --st-fg: var(--tone-cyan-fg); }

/* ---------- KPI tiles ---------- */
.kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 12px;
}
.kpi {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
  text-align: left;
  font: inherit;
  color: inherit;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kpi b {
  font: 500 24px/1.2 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .kpi b {
  color: #fff;
}
.kpi span {
  color: var(--text-muted);
  font-size: 13px;
}
.kpi--btn {
  cursor: pointer;
}
.kpi--btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.kpi--alert b,
html.dark .kpi--alert b {
  color: var(--neg);
}
.kpi--on {
  border-color: var(--tone-red-ico-fg);
  background: var(--tone-red-ico-bg);
}

/* ---------- toolbar ---------- */
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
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
.vac-select {
  width: 260px;
}
.search {
  width: 240px;
}
.opt {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.opt__title {
  overflow: hidden;
  text-overflow: ellipsis;
}
.opt__count {
  color: var(--text-soft);
  font-size: 12px;
}
.block {
  margin-bottom: 12px;
}

/* ---------- board: columns are nested wells, candidates are surface cards ---------- */
.board-wrap {
  min-height: 300px;
}
.board {
  display: flex;
  gap: 12px;
  padding-bottom: 8px;
  overflow-x: auto;
}
.col {
  display: flex;
  flex: 0 0 264px;
  flex-direction: column;
  max-height: calc(100vh - 290px);
  min-height: 320px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  transition: border-color 0.12s ease, opacity 0.12s ease;
}
.col--closed {
  border-style: dashed;
}
.col--drop {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 3px var(--ring);
}
.col--nodrop {
  opacity: 0.45;
}
.col__head {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 12px 2px;
}
.col__head h3 {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
}
.col__num {
  color: var(--text-soft);
  font-size: 11px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
}
.col__opt {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 500;
}
.col__count {
  margin-left: auto;
  min-width: 24px;
  justify-content: center;
  background: var(--st-bg, var(--tone-neutral-bg));
  color: var(--st-fg, var(--tone-neutral-fg));
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.col__sla {
  margin: 0;
  padding: 0 12px 8px;
  color: var(--text-soft);
  font-size: 11px;
}
.col__late {
  color: var(--neg);
  font-weight: 500;
}
.col__cards {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-height: 60px;
  padding: 0 8px 10px;
  overflow-y: auto;
}
.col__empty {
  padding: 14px;
  border: 1px dashed var(--border-strong);
  border-radius: 8px;
  color: var(--text-soft);
  font-size: 12px;
  text-align: center;
}
.col__more {
  padding: 6px;
  color: var(--accent-text);
  font-size: 13px;
  font-weight: 500;
  text-align: center;
}
.card--dragging {
  opacity: 0.4;
}
.hint {
  margin: 8px 0 0;
  color: var(--text-soft);
  font-size: 12px;
}

/* ---------- list ---------- */
.tabs {
  display: flex;
  gap: 2px;
  width: fit-content;
  max-width: 100%;
  margin-bottom: 12px;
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
.tabs__tab--hot .tabs__count {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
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
.cand {
  --st-ico: var(--el-color-primary);
  display: flex;
  align-items: flex-start;
  gap: 16px;
  border-left: 3px solid var(--st-ico);
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.cand:hover,
.cand:focus-visible {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
  outline: none;
}
.cand--pending { --st-ico: var(--tone-amber-ico-fg); }
.cand--screening { --st-ico: var(--tone-cyan-ico-fg); }
.cand--interview { --st-ico: var(--tone-violet-ico-fg); }
.cand--documents { --st-ico: var(--tone-orange-ico-fg); }
.cand--trial,
.cand--reserve { --st-ico: var(--tone-neutral-ico-fg); }
.cand--offer { --st-ico: var(--tone-blue-ico-fg); }
.cand--hired { --st-ico: var(--tone-green-ico-fg); }
.cand--rejected,
.cand--withdrawn {
  --st-ico: var(--tone-red-ico-fg);
  opacity: 0.85;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 52px;
  height: 52px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 17px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.cand__main {
  flex: 1;
  min-width: 0;
}
.cand__line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.cand__line h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.cand__vac {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.cand__vac b {
  color: var(--text);
  font-weight: 500;
}
.cand__facts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 10px;
}
.fact {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
  font-size: 12px;
  line-height: 18px;
  color: var(--text-muted);
}
.fact b,
.fact--strong {
  color: var(--text);
  font-weight: 500;
}
.fact--lic {
  border-color: transparent;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-weight: 600;
}
.cand__msg {
  margin: 10px 0 0;
  font-size: 13px;
  font-style: italic;
  color: var(--text-muted);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.cand__reason {
  margin: 8px 0 0;
  padding: 6px 10px;
  border-radius: 8px;
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  font-size: 13px;
}
.cand__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 12px;
  flex: none;
  cursor: default;
}
.cand__when {
  font-size: 12px;
  color: var(--text-soft);
  white-space: nowrap;
}
.cand__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 6px;
}
.cand__actions .el-button {
  margin: 0;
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
  color: var(--st-fg, var(--tone-blue-fg));
  background: var(--st-bg, var(--tone-blue-bg));
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.danger-soft:hover {
  background: color-mix(in srgb, var(--el-color-danger) 8%, transparent);
  color: var(--el-color-danger);
  border-color: var(--el-color-danger);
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
.pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}
@media (max-width: 1000px) {
  .kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .cand {
    flex-wrap: wrap;
  }
  .cand__side {
    width: 100%;
    align-items: flex-start;
  }
  .vac-select,
  .search {
    width: 100%;
  }
  .col {
    max-height: none;
  }
}
</style>

<style>
@media (max-width: 600px) {
  .hiring-dialog {
    width: calc(100% - 24px) !important;
  }
}
</style>
