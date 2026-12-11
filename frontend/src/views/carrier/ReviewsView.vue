<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Refresh, Star } from '@element-plus/icons-vue'
import ReportReviewDialog from '@/components/carrier/ReportReviewDialog.vue'
import ReviewCard from '@/components/carrier/ReviewCard.vue'
import { reviewsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useQueryState } from '@/composables/useQueryState'
import type { Page, ReviewDirection, ReviewItem, ReviewSummary } from '@/types/carrier'

const { get: q, set: setQuery } = useQueryState()

const direction = computed<ReviewDirection>(() => (q('tab') === 'given' ? 'given' : 'received'))
const rating = computed(() => {
  const n = Number(q('rating'))
  return n >= 1 && n <= 5 ? n : undefined
})
const unansweredOnly = computed(() => q('replied') === '0')
const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))

/* ---------- data ---------- */
const summary = ref<ReviewSummary | null>(null)
const page = ref<Page<ReviewItem> | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    page.value = await reviewsApi.mine({
      direction: direction.value,
      rating: rating.value,
      replied: direction.value === 'received' && unansweredOnly.value ? 0 : undefined,
      page: pageNo.value,
      per_page: 15,
    })
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
async function loadSummary(): Promise<void> {
  summary.value = await reviewsApi.summary().catch(() => summary.value)
}
function refresh(): void {
  load()
  loadSummary()
}
watch([direction, rating, unansweredOnly, pageNo], load)
onMounted(refresh)

/* ---------- summary helpers ---------- */
const STARS = [5, 4, 3, 2, 1] as const
const share = (n: number) => (summary.value?.count ? Math.round((n / summary.value.count) * 100) : 0)
const categories = computed(() => Object.entries(summary.value?.categories ?? {}))
const avg = computed(() => summary.value?.average ?? null)
/** Positive share: 4 and 5 stars. */
const positive = computed(() => (summary.value?.count ? share((summary.value.distribution['5'] ?? 0) + (summary.value.distribution['4'] ?? 0)) : 0))

function pickRating(n: number): void {
  setQuery({ tab: undefined, rating: rating.value === n ? undefined : n, page: undefined })
}

/* ---------- card events ---------- */
const reporting = ref<ReviewItem | null>(null)
function onChanged(updated: ReviewItem): void {
  if (!page.value) return
  page.value.items = page.value.items.map((r) => (r.id === updated.id ? updated : r))
  loadSummary()
  // An answered review drops out of the "unanswered" filter.
  if (unansweredOnly.value && updated.reply) page.value.items = page.value.items.filter((r) => r.id !== updated.id)
}
function onReported(): void {
  reporting.value = null
  load()
}
</script>

<template>
  <div class="page">
    <!-- the numbers -->
    <section class="summary">
      <div class="card score">
        <span class="score__label">{{ $t('carrier.reviews.your_rating') }}</span>
        <b class="score__big">{{ avg != null ? avg.toFixed(1) : '—' }}</b>
        <span class="score__stars" :style="{ '--p': `${((avg ?? 0) / 5) * 100}%` }">★★★★★</span>
        <span class="score__count">{{ $t('carrier.reviews.count', { n: summary?.count ?? 0 }) }}</span>
        <span v-if="summary?.count" class="score__pos">{{ $t('carrier.reviews.positive', { p: positive }) }}</span>
      </div>

      <div class="card dist">
        <h3>{{ $t('carrier.reviews.distribution') }}</h3>
        <button
          v-for="s in STARS"
          :key="s"
          type="button"
          class="dist__row"
          :class="{ 'dist__row--on': rating === s }"
          :disabled="!summary?.distribution[String(s) as '5']"
          @click="pickRating(s)"
        >
          <span class="dist__label">{{ s }} <el-icon><Star /></el-icon></span>
          <span class="dist__bar"><i :style="{ width: `${share(summary?.distribution[String(s) as '5'] ?? 0)}%` }" :class="`s${s}`" /></span>
          <span class="dist__n">{{ summary?.distribution[String(s) as '5'] ?? 0 }}</span>
        </button>
      </div>

      <div class="card cats">
        <h3>{{ $t('carrier.reviews.by_category') }}</h3>
        <div v-for="[k, v] in categories" :key="k" class="cat">
          <div class="cat__top">
            <span>{{ $t(`carrier.reviews.categories.${k}`) }}</span>
            <b>{{ v != null ? v.toFixed(1) : '—' }}</b>
          </div>
          <span class="cat__bar"><i :style="{ width: `${((v ?? 0) / 5) * 100}%` }" /></span>
        </div>
        <p v-if="!categories.length" class="muted">—</p>
        <button v-if="summary?.unanswered" type="button" class="todo" @click="setQuery({ tab: undefined, replied: '0', rating: undefined, page: undefined })">
          {{ $t('carrier.reviews.unanswered', { n: summary.unanswered }) }} →
        </button>
      </div>
    </section>

    <!-- tabs + filters -->
    <section class="bar">
      <nav class="tabs">
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': direction === 'received' }" @click="setQuery({ tab: undefined, page: undefined })">
          {{ $t('carrier.reviews.tabs.received') }} <span class="tabs__count">{{ summary?.count ?? 0 }}</span>
        </button>
        <button type="button" class="tabs__tab" :class="{ 'tabs__tab--on': direction === 'given' }" @click="setQuery({ tab: 'given', rating: undefined, replied: undefined, page: undefined })">
          {{ $t('carrier.reviews.tabs.given') }} <span class="tabs__count">{{ summary?.given ?? 0 }}</span>
        </button>
      </nav>
      <div class="filters">
        <el-select :model-value="rating ?? 0" class="filters__rating" @update:model-value="(v: number) => setQuery({ rating: v || undefined, page: undefined })">
          <el-option :value="0" :label="$t('carrier.reviews.any_rating')" />
          <el-option v-for="s in STARS" :key="s" :value="s" :label="$t('carrier.reviews.n_stars', { n: s })" />
        </el-select>
        <el-checkbox
          v-if="direction === 'received'"
          :model-value="unansweredOnly"
          border
          @update:model-value="(v) => setQuery({ replied: v ? '0' : undefined, page: undefined })"
        >
          {{ $t('carrier.reviews.only_unanswered') }}
        </el-checkbox>
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="refresh" />
        </el-tooltip>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-if="loading && !page" class="list">
      <div v-for="i in 3" :key="i" class="card"><el-skeleton :rows="3" animated avatar /></div>
    </div>
    <div v-else-if="page && page.items.length" v-loading="loading" class="list">
      <ReviewCard v-for="r in page.items" :key="r.id" :review="r" :direction="direction" @changed="onChanged" @report="(x) => (reporting = x)" />
    </div>
    <section v-else-if="!error" class="card empty">
      <div class="empty__icon"><el-icon :size="30"><Star /></el-icon></div>
      <b>{{ rating || unansweredOnly ? $t('carrier.reviews.empty_filtered') : direction === 'given' ? $t('carrier.reviews.empty_given') : $t('carrier.reviews.empty_received') }}</b>
      <span v-if="!rating && !unansweredOnly">{{ direction === 'given' ? $t('carrier.reviews.empty_given_text') : $t('carrier.reviews.empty_received_text') }}</span>
      <el-button v-else @click="setQuery({ rating: undefined, replied: undefined, page: undefined })">{{ $t('carrier.reviews.clear') }}</el-button>
    </section>

    <footer v-if="(page?.pagination.last_page ?? 0) > 1" class="pager">
      <el-pagination
        :current-page="page!.pagination.current_page"
        :page-size="page!.pagination.per_page"
        :total="page!.pagination.total"
        layout="prev, pager, next"
        background
        @current-change="(p: number) => setQuery({ page: p > 1 ? p : undefined })"
      />
    </footer>

    <ReportReviewDialog :review="reporting" @close="reporting = null" @done="onReported" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, segmented tabs, 6px bars. */
.page {
  margin: 0 auto;
}
.card {
  padding: 16px 20px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.summary {
  display: grid;
  grid-template-columns: 230px minmax(0, 1fr) minmax(0, 1fr);
  gap: 12px;
  margin-bottom: 12px;
}
.summary h3 {
  margin: 0 0 12px;
  font: 500 16px var(--font-sans);
}
.score {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  text-align: center;
}
.score__label {
  font-size: 13px;
  font-weight: 500;
  color: var(--text-muted);
}
.score__big {
  font: 500 48px/1 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .score__big {
  color: #fff;
}
.score__stars {
  font-size: 22px;
  letter-spacing: 2px;
  background: linear-gradient(90deg, var(--status-warn) var(--p), var(--status-muted-2) var(--p));
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.score__count {
  font-size: 13px;
  color: var(--text-muted);
}
.score__pos {
  margin-top: 4px;
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.dist__row {
  display: grid;
  grid-template-columns: 38px 1fr 28px;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 4px 6px;
  border: 0;
  border-radius: 6px;
  background: none;
  color: var(--text);
  font: inherit;
  cursor: pointer;
}
.dist__row:hover:not(:disabled),
.dist__row--on {
  background: var(--nested-hover);
}
.dist__row:disabled {
  cursor: default;
  opacity: 0.6;
}
.dist__label {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  font-weight: 500;
  font-size: 13px;
  font-variant-numeric: tabular-nums;
}
.dist__label .el-icon {
  color: var(--status-warn);
}
.dist__bar,
.cat__bar {
  display: block;
  height: 6px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--track);
}
.dist__bar i,
.cat__bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--status-good);
  transition: width 0.3s ease;
}
.dist__bar i.s3 {
  background: var(--status-warn);
}
.dist__bar i.s2,
.dist__bar i.s1 {
  background: var(--neg);
}
.cat__bar i {
  background: var(--chart-1);
}
.dist__n {
  font-size: 12px;
  color: var(--text-muted);
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.cat + .cat {
  margin-top: 10px;
}
.cat__top {
  display: flex;
  justify-content: space-between;
  margin-bottom: 5px;
  font-size: 13px;
  color: var(--text-muted);
}
.cat__top b {
  color: var(--text);
  font-weight: 500;
  font-variant-numeric: tabular-nums;
}
.todo {
  margin-top: 14px;
  padding: 2px 8px;
  border: 0;
  border-radius: 6px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.todo:hover {
  opacity: 0.85;
}
.muted {
  color: var(--text-soft);
}
.bar {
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
.filters {
  display: flex;
  align-items: center;
  gap: 8px;
}
.filters .el-checkbox {
  margin: 0;
}
.filters__rating {
  width: 160px;
}
.block {
  margin-bottom: 12px;
}
.list {
  display: flex;
  flex-direction: column;
  gap: 12px;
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
@media (max-width: 900px) {
  .summary {
    grid-template-columns: 1fr 1fr;
  }
  .score {
    grid-column: 1 / -1;
  }
}
@media (max-width: 600px) {
  .summary {
    grid-template-columns: 1fr;
  }
  .filters {
    flex-wrap: wrap;
  }
}
</style>
