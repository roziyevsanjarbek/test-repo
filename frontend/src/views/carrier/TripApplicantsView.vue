<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowLeft, Phone, Refresh, Right, Search } from '@element-plus/icons-vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import EmploymentHistory from '@/components/carrier/EmploymentHistory.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import { tripJobsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import type { TripApplication, TripJob } from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { formatMonths, initials, placeName, tripView, weightLabel } from '@/utils/carrier'

type Tab = 'pending' | 'accepted' | 'rejected' | 'all'
type Sort = 'newest' | 'rating' | 'experience' | 'reliable'
const TABS: Tab[] = ['pending', 'accepted', 'rejected', 'all']
const SORTS: Sort[] = ['newest', 'reliable', 'rating', 'experience']

const route = useRoute()
const { t } = useI18n()
const auth = useAuthStore()
const { get: q, set: setQuery } = useQueryState()
const myCarrierId = computed(() => auth.user('carrier')?.id)

const jobId = computed(() => Number(route.params.id))
const tab = computed<Tab>(() => (TABS.includes(q('status') as Tab) ? (q('status') as Tab) : 'pending'))
const sort = computed<Sort>(() => (SORTS.includes(q('sort') as Sort) ? (q('sort') as Sort) : 'newest'))
const selectedId = computed(() => Number(q('sel')) || null)
const search = ref(q('search') ?? '')

/* ---------- data ---------- */
const job = ref<TripJob | null>(null)
const all = ref<TripApplication[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const [j, apps] = await Promise.all([tripJobsApi.show(jobId.value), tripJobsApi.applications(jobId.value, { per_page: 100 })])
    job.value = j
    all.value = apps.items
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
onMounted(load)
watch(jobId, load)
useLiveRefresh('cargo_trip_job', (e) => {
  if (Number(e.model_id) === jobId.value) load()
})

const view = computed(() => (job.value ? tripView(job.value) : null))
const open = computed(() => job.value?.status === 'published')

const counts = computed(() => ({
  pending: all.value.filter((a) => a.status === 'pending').length,
  accepted: all.value.filter((a) => a.status === 'accepted').length,
  rejected: all.value.filter((a) => a.status === 'rejected' || a.status === 'withdrawn').length,
  all: all.value.length,
}))

/** Higher is safer: employer rating, minus dismissals, plus a little for long service. */
function reliability(a: TripApplication): number {
  const h = a.history_summary
  if (!h || !h.workplaces) return 2.5
  return (h.employer_rating ?? 3) - h.fired * 1.2 + Math.min(h.months, 120) / 60
}

const list = computed(() => {
  const term = search.value.trim().toLowerCase()
  const rows = all.value.filter((a) => {
    if (tab.value === 'pending' && a.status !== 'pending') return false
    if (tab.value === 'accepted' && a.status !== 'accepted') return false
    if (tab.value === 'rejected' && a.status !== 'rejected' && a.status !== 'withdrawn') return false
    if (!term) return true
    return (a.driver?.name ?? '').toLowerCase().includes(term) || (a.driver?.phone_number ?? '').includes(term)
  })
  const by: Record<Sort, (a: TripApplication, b: TripApplication) => number> = {
    newest: (a, b) => b.id - a.id,
    rating: (a, b) => (b.driver?.rating ?? 0) - (a.driver?.rating ?? 0),
    experience: (a, b) => (b.driver?.experience_years ?? -1) - (a.driver?.experience_years ?? -1),
    reliable: (a, b) => reliability(b) - reliability(a),
  }
  return [...rows].sort(by[sort.value])
})

const selected = computed(() => all.value.find((a) => a.id === selectedId.value) ?? null)

// Keep something selected on wide screens: the first row of the current list.
watch(
  list,
  (rows) => {
    if (window.innerWidth < 980) return
    if (!rows.length) return
    if (!selectedId.value || !rows.some((r) => r.id === selectedId.value)) setQuery({ sel: rows[0]!.id })
  },
  { immediate: true },
)

const select = (id: number | null) => setQuery({ sel: id ?? undefined })

function move(step: number): void {
  const rows = list.value
  if (!rows.length) return
  const i = rows.findIndex((r) => r.id === selectedId.value)
  const next = rows[Math.min(rows.length - 1, Math.max(0, (i < 0 ? -1 : i) + step))]
  if (next) {
    select(next.id)
    document.getElementById(`cand-${next.id}`)?.scrollIntoView({ block: 'nearest' })
  }
}
function onKey(e: KeyboardEvent): void {
  const tag = (e.target as HTMLElement)?.tagName
  if (tag === 'INPUT' || tag === 'TEXTAREA' || document.querySelector('.el-overlay-message-box, .el-overlay-dialog')) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    move(1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    move(-1)
  }
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ search: search.value.trim() || undefined }), 300)
})

/* ---------- answering ---------- */
const busy = ref<number | null>(null)

async function accept(a: TripApplication): Promise<void> {
  try {
    await ElMessageBox.confirm(
      t('carrier.trips.applicant.accept_text', { name: a.driver?.name ?? '' }),
      t('carrier.trips.applicant.accept_title'),
      { confirmButtonText: t('carrier.trips.applicant.accept_submit'), cancelButtonText: t('common.cancel'), type: 'warning' },
    )
  } catch {
    return
  }
  await answer(a, () => tripJobsApi.accept(jobId.value, a.id), 'carrier.trips.done.accepted')
}

async function reject(a: TripApplication): Promise<void> {
  let reason: string | null = null
  try {
    const res = await ElMessageBox.prompt(t('carrier.trips.applicant.reject_reason'), t('carrier.trips.applicant.reject_title'), {
      confirmButtonText: t('carrier.trips.applicant.reject_submit'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      inputType: 'textarea',
      inputValidator: (v: string) => !v || v.length <= 500,
    })
    reason = (res as { value: string }).value?.trim() || null
  } catch {
    return
  }
  // Move on to the next waiting candidate after a rejection.
  const rows = list.value
  const next = rows[rows.findIndex((r) => r.id === a.id) + 1] ?? null
  await answer(a, () => tripJobsApi.reject(jobId.value, a.id, reason), 'carrier.trips.done.rejected')
  if (next) select(next.id)
}

async function answer(a: TripApplication, action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = a.id
  try {
    await action()
    ElMessage.success(t(doneKey))
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

const pay = (amount: number | null) => (amount != null ? formatMoney(amount, job.value?.pay_currency?.code) : '—')
</script>

<template>
  <div class="page">
    <!-- trip summary -->
    <section v-if="job && view" class="trip">
      <router-link :to="{ name: 'carrier-trip-jobs', query: { open: job.id } }" class="back">
        <el-icon><ArrowLeft /></el-icon>{{ $t('carrier.trips.applicants_page.back') }}
      </router-link>
      <div class="trip__main">
        <h2>
          {{ placeName(view.from) }} <el-icon class="arrow"><Right /></el-icon> {{ placeName(view.to) }}
          <span class="pill" :class="`pill--${job.status}`"><i />{{ $t(`carrier.trips.status.${job.status}`) }}</span>
        </h2>
        <p>
          {{ [view.name, weightLabel(view.weightKg), view.transport].filter(Boolean).join(' · ') }}
          · {{ $t('carrier.trips.loading') }}: {{ formatDate(view.loadingAt, true) }}
        </p>
      </div>
      <div class="trip__pay">
        <b>{{ pay(job.pay_amount) }}</b>
        <span v-if="job.advance_amount">{{ $t('carrier.trips.advance', { amount: pay(job.advance_amount) }) }}</span>
      </div>
    </section>
    <el-skeleton v-else-if="loading" :rows="2" animated class="trip" />
    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />
    <el-alert v-if="job && job.status === 'closed'" type="success" :title="$t('carrier.trips.applicants_page.decided')" show-icon :closable="false" class="block" />
    <el-alert v-else-if="job && !open" type="warning" :title="$t('carrier.trips.applicants_page.not_open')" show-icon :closable="false" class="block" />

    <div class="split" :class="{ 'split--detail': selected }">
      <!-- list -->
      <section class="list">
        <div class="list__tools">
          <nav class="tabs">
            <button
              v-for="key in TABS"
              :key="key"
              type="button"
              class="tabs__tab"
              :class="{ 'tabs__tab--on': tab === key }"
              @click="setQuery({ status: key === 'pending' ? undefined : key, sel: undefined })"
            >
              {{ key === 'all' ? $t('carrier.trips.applicants_page.all') : key === 'rejected' ? $t('carrier.trips.applicant.status.rejected') : $t(`carrier.trips.applicant.status.${key}`) }}
              <span class="tabs__count" :class="{ 'tabs__count--hot': key === 'pending' && counts.pending }">{{ counts[key] }}</span>
            </button>
          </nav>
          <div class="list__row">
            <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier.trips.applicants_page.search')" clearable />
            <el-select :model-value="sort" class="sort" @update:model-value="(v: Sort) => setQuery({ sort: v === 'newest' ? undefined : v })">
              <el-option v-for="s in SORTS" :key="s" :value="s" :label="$t(`carrier.trips.applicants_page.sort.${s}`)" />
            </el-select>
            <el-button :icon="Refresh" circle :loading="loading" @click="load" />
          </div>
        </div>

        <div v-if="!list.length && !loading" class="list__empty">{{ $t('carrier.trips.applicants_page.empty') }}</div>
        <ul class="rows">
          <li
            v-for="a in list"
            :id="`cand-${a.id}`"
            :key="a.id"
            class="row"
            :class="[`row--${a.status}`, { 'row--on': a.id === selectedId }]"
            tabindex="0"
            @click="select(a.id)"
            @keydown.enter="select(a.id)"
          >
            <span class="avatar">
              <img v-if="a.driver?.avatar?.url" :src="a.driver.avatar.url" alt="" />
              <template v-else>{{ initials(a.driver?.name) }}</template>
            </span>
            <div class="row__main">
              <div class="row__line">
                <b>{{ a.driver?.name || $t('carrier.application.no_name') }}</b>
                <span v-if="a.status !== 'pending'" class="tag" :class="`tag--${a.status}`">{{ $t(`carrier.trips.applicant.status.${a.status}`) }}</span>
                <span class="when">{{ formatRelative(a.created_at) }}</span>
              </div>
              <div class="row__facts">
                <StarRating v-if="a.driver?.rating" :value="a.driver.rating" :count="a.driver.rating_count" :size="11" />
                <span>{{ a.driver?.experience_years != null ? $t('carrier.trips.applicant.experience', { n: a.driver.experience_years }) : $t('carrier.trips.applicant.no_experience') }}</span>
              </div>
              <div v-if="a.history_summary" class="row__history">
                <template v-if="a.history_summary.workplaces">
                  <span class="chip">{{ $t('carrier.trips.applicants_page.workplaces', { n: a.history_summary.workplaces }) }} · {{ formatMonths(a.history_summary.months) }}</span>
                  <span v-if="a.history_summary.fired" class="chip chip--bad">{{ $t('carrier.trips.applicants_page.fired', { n: a.history_summary.fired }) }}</span>
                  <span v-else class="chip chip--good">{{ $t('carrier.trips.applicants_page.never_fired') }}</span>
                  <span v-if="a.history_summary.employer_rating" class="chip" :class="a.history_summary.employer_rating >= 4 ? 'chip--good' : a.history_summary.employer_rating < 3 ? 'chip--bad' : ''">
                    ★ {{ a.history_summary.employer_rating.toFixed(1) }}
                  </span>
                </template>
                <span v-else class="chip chip--muted">{{ $t('carrier.trips.applicants_page.no_history') }}</span>
                <span v-if="a.history_summary.employed_now" class="chip chip--warn">{{ $t('carrier.trips.applicants_page.employed_now') }}</span>
              </div>
            </div>
          </li>
        </ul>
        <p v-if="list.length > 1" class="keys">{{ $t('carrier.trips.applicants_page.keys') }}</p>
      </section>

      <!-- detail -->
      <section class="detail">
        <template v-if="selected && selected.driver">
          <header class="detail__head">
            <button type="button" class="detail__back" @click="select(null)"><el-icon><ArrowLeft /></el-icon></button>
            <span class="avatar avatar--lg">
              <img v-if="selected.driver.avatar?.url" :src="selected.driver.avatar.url" alt="" />
              <template v-else>{{ initials(selected.driver.name) }}</template>
            </span>
            <div class="detail__who">
              <h3>
                {{ selected.driver.name || $t('carrier.application.no_name') }}
                <span class="tag" :class="`tag--${selected.status}`">{{ $t(`carrier.trips.applicant.status.${selected.status}`) }}</span>
              </h3>
              <div class="detail__meta">
                <StarRating v-if="selected.driver.rating" :value="selected.driver.rating" :count="selected.driver.rating_count" />
                <span>{{ selected.driver.experience_years != null ? $t('carrier.trips.applicant.experience', { n: selected.driver.experience_years }) : $t('carrier.trips.applicant.no_experience') }}</span>
                <a :href="`tel:${selected.driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ selected.driver.phone_number }}</a>
                <ChatButton type="driver" :id="selected.driver.id" size="small" />
              </div>
              <p class="detail__when">{{ $t('carrier.trips.applicant.applied', { when: formatRelative(selected.created_at) }) }}</p>
            </div>
          </header>

          <div v-if="selected.status === 'pending' && open" class="detail__actions">
            <el-button type="primary" size="large" :loading="busy === selected.id" :disabled="busy !== null" @click="accept(selected)">
              {{ $t('carrier.trips.applicant.accept') }}
            </el-button>
            <el-button size="large" class="danger-soft" :disabled="busy !== null" @click="reject(selected)">{{ $t('carrier.trips.applicant.reject') }}</el-button>
          </div>
          <p v-if="selected.status === 'rejected' && selected.rejection_reason" class="reason">{{ selected.rejection_reason }}</p>

          <div class="detail__body">
            <h4>{{ $t('carrier.trips.applicants_page.message') }}</h4>
            <blockquote v-if="selected.message" class="message">{{ selected.message }}</blockquote>
            <p v-else class="muted">{{ $t('carrier.trips.applicants_page.no_message') }}</p>

            <h4>{{ $t('carrier.trips.applicant.history') }}</h4>
            <EmploymentHistory :key="selected.driver.id" :driver-id="selected.driver.id" :my-carrier-id="myCarrierId" />
          </div>
        </template>
        <div v-else class="detail__empty">{{ $t('carrier.trips.applicants_page.select_hint') }}</div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.page {
  margin: 0 auto;
}
.trip {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px 24px;
  margin-bottom: 12px;
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 32px;
  padding: 0 10px;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-weight: 500;
  font-size: 13px;
}
html.dark .back {
  background: rgba(255, 255, 255, 0.1);
}
.back:hover {
  color: var(--text);
  opacity: 1;
  background: var(--nested-hover);
}
html.dark .back:hover {
  background: rgba(255, 255, 255, 0.2);
}
.trip__main {
  flex: 1;
  min-width: 0;
}
.trip__main h2 {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 18px;
  font-weight: 500;
}
.arrow {
  color: var(--accent-text);
}
.trip__main p {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.trip__pay {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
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
.block {
  margin-bottom: 12px;
}
.split {
  display: grid;
  grid-template-columns: minmax(340px, 420px) minmax(0, 1fr);
  gap: 12px;
  align-items: start;
}
.list,
.detail {
  min-width: 0;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.list {
  position: sticky;
  top: 84px;
  display: flex;
  flex-direction: column;
  max-height: calc(100vh - 110px);
}
.list__tools {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px;
  border-bottom: 1px solid var(--border);
}
.list__row {
  display: flex;
  gap: 8px;
}
.sort {
  width: 170px;
  flex: none;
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
  flex: 1;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 30px;
  padding: 0 8px;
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
  min-width: 18px;
  padding: 0 5px;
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
.list__empty {
  padding: 32px 16px;
  text-align: center;
  color: var(--text-muted);
}
.rows {
  flex: 1;
  margin: 0;
  padding: 8px;
  overflow-y: auto;
  list-style: none;
}
.row {
  display: flex;
  gap: 12px;
  padding: 10px;
  border-radius: 8px;
  border: 1px solid transparent;
  cursor: pointer;
}
.row + .row {
  margin-top: 4px;
}
.row:hover {
  background: var(--nested-hover);
}
.row:focus-visible {
  outline: none;
  border-color: var(--accent-text);
}
.row--on,
.row--on:hover {
  background: var(--brand-50);
  border-color: transparent;
}
.row--rejected,
.row--withdrawn {
  opacity: 0.7;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 40px;
  height: 40px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 14px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.avatar--lg {
  width: 56px;
  height: 56px;
  font-size: 18px;
}
.row__main {
  flex: 1;
  min-width: 0;
}
.row__line {
  display: flex;
  align-items: center;
  gap: 6px;
}
.row__line b {
  overflow: hidden;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
  text-overflow: ellipsis;
  white-space: nowrap;
}
html.dark .row__line b {
  color: #fff;
}
.when {
  margin-left: auto;
  flex: none;
  font-size: 11px;
  color: var(--text-soft);
}
.row__facts {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 2px;
  font-size: 12px;
  color: var(--text-muted);
}
.row__history {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 6px;
}
.chip {
  padding: 0 6px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.chip--good {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.chip--bad {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.chip--warn {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.chip--muted {
  color: var(--text-muted);
}
.keys {
  margin: 0;
  padding: 8px 12px;
  border-top: 1px solid var(--border);
  font-size: 11px;
  color: var(--text-soft);
}
.tag {
  padding: 0 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.tag--pending {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.tag--accepted {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.tag--rejected {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.detail {
  min-height: 420px;
}
.detail__head {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 20px 20px 16px;
  border-bottom: 1px solid var(--border);
}
.detail__back {
  display: none;
}
.detail__who {
  flex: 1;
  min-width: 0;
}
.detail__who h3 {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 18px;
  font-weight: 500;
}
.detail__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
  margin-top: 6px;
  font-size: 13px;
  color: var(--text-muted);
}
.phone {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  color: var(--accent-text);
}
.detail__when {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--text-soft);
}
.detail__actions {
  display: flex;
  gap: 10px;
  padding: 14px 20px;
  border-bottom: 1px solid var(--border);
  background: var(--nested-bg);
}
.detail__actions .el-button {
  margin: 0;
}
.reason {
  margin: 14px 20px 0;
  padding: 8px 12px;
  border-radius: 8px;
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  font-size: 13px;
}
.detail__body {
  padding: 18px 20px 24px;
}
.detail__body h4 {
  margin: 0 0 10px;
  font: 500 15px var(--font-sans);
  color: var(--text);
}
.detail__body h4 + * + h4,
.detail__body .muted + h4,
.detail__body .message + h4 {
  margin-top: 20px;
}
.message {
  margin: 0;
  padding: 12px 16px;
  border: 1px solid var(--nested-border);
  border-left: 3px solid var(--el-color-primary);
  border-radius: 0 8px 8px 0;
  background: var(--nested-bg);
  font-size: 14px;
  white-space: pre-line;
}
.muted {
  margin: 0;
  color: var(--text-muted);
}
.detail__empty {
  display: grid;
  place-items: center;
  min-height: 420px;
  color: var(--text-muted);
}
.danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.danger-soft:hover {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  border-color: transparent;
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
@media (max-width: 640px) {
  .trip {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .back {
    align-self: flex-start;
  }
  .trip__main h2 {
    font-size: 16px;
  }
  .trip__pay {
    flex-direction: row;
    align-items: baseline;
    gap: 10px;
  }
}
/* Narrow screens: list or detail, one at a time. */
@media (max-width: 979px) {
  .split {
    grid-template-columns: 1fr;
  }
  .list {
    position: static;
    max-height: none;
  }
  .split--detail .list,
  .split:not(.split--detail) .detail {
    display: none;
  }
  .detail__back {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--surface);
    color: var(--text-muted);
    cursor: pointer;
  }
  html.dark .detail__back {
    background: rgba(255, 255, 255, 0.1);
  }
  .keys {
    display: none;
  }
  .sort {
    width: 140px;
  }
}
</style>
