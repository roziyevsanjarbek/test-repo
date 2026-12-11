<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Briefcase, Clock, OfficeBuilding, Star, Warning } from '@element-plus/icons-vue'
import StarRating from '@/components/carrier/StarRating.vue'
import { driversApi } from '@/api/carrier'
import type { DriverHistory } from '@/types/carrier'
import {
  TERMINATION_TONE,
  employmentTimeline,
  formatMonths,
  historySummary,
  initials,
  monthYear,
} from '@/utils/carrier'

const props = defineProps<{ driverId: number; myCarrierId?: number }>()
/** The loaded history, for parents that need more of it (e.g. the carrier's own review). */
const emit = defineEmits<{ loaded: [history: DriverHistory] }>()

const { t, te } = useI18n()

const data = ref<DriverHistory | null>(null)
const loading = ref(false)
const failed = ref(false)

watch(
  () => props.driverId,
  async (id) => {
    loading.value = true
    failed.value = false
    try {
      data.value = await driversApi.history(id)
      emit('loaded', data.value)
    } catch {
      data.value = null
      failed.value = true
    } finally {
      loading.value = false
    }
  },
  { immediate: true },
)

const items = computed(() =>
  data.value ? employmentTimeline(data.value.employment_history, data.value.employment_reviews ?? [], props.myCarrierId) : [],
)
const summary = computed(() => historySummary(items.value))
const typeLabel = (type: string | null) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : null
</script>

<template>
  <div class="history">
    <el-skeleton v-if="loading" :rows="6" animated />
    <el-alert v-else-if="failed" type="error" :title="$t('carrier.application.history.error')" show-icon :closable="false" />

    <template v-else-if="data">
      <!-- at a glance -->
      <div class="summary">
        <div class="metric">
          <span class="metric__icon"><el-icon><OfficeBuilding /></el-icon></span>
          <span class="metric__label">{{ $t('carrier.application.summary.workplaces') }}</span>
          <b>{{ summary.workplaces }}</b>
        </div>
        <div class="metric">
          <span class="metric__icon"><el-icon><Clock /></el-icon></span>
          <span class="metric__label">{{ $t('carrier.application.summary.total') }}</span>
          <b>{{ items.length ? formatMonths(summary.totalMonths) : '—' }}</b>
        </div>
        <div class="metric">
          <span class="metric__icon"><el-icon><Briefcase /></el-icon></span>
          <span class="metric__label">{{ $t('carrier.application.summary.average') }}</span>
          <b>{{ summary.averageMonths !== null ? formatMonths(summary.averageMonths) : '—' }}</b>
        </div>
        <div class="metric" :class="{ 'metric--bad': summary.fired > 0, 'metric--good': items.length && !summary.fired }">
          <span class="metric__icon"><el-icon><Warning /></el-icon></span>
          <span class="metric__label">{{ $t('carrier.application.summary.fired') }}</span>
          <b>{{ summary.fired ? $t('carrier.application.summary.times', { n: summary.fired }) : $t('carrier.application.summary.never') }}</b>
        </div>
        <div class="metric">
          <span class="metric__icon"><el-icon><Star /></el-icon></span>
          <span class="metric__label">{{ $t('carrier.application.summary.rating') }}</span>
          <b v-if="summary.rating !== null"><StarRating :value="summary.rating" :count="summary.ratingCount" /></b>
          <b v-else class="muted">{{ $t('carrier.application.summary.no_reviews') }}</b>
        </div>
      </div>

      <!-- timeline -->
      <ol v-if="items.length" class="timeline">
        <li v-for="e in items" :key="e.id" class="job" :class="{ 'job--mine': e.mine, 'job--ongoing': e.ongoing }">
          <span class="job__dot" :class="e.termination_type ? `job__dot--${TERMINATION_TONE[e.termination_type]}` : e.ongoing ? 'job__dot--green' : ''" />
          <div class="job__card">
            <header class="job__head">
              <span class="logo">
                <img v-if="e.carrier?.logo?.url" :src="e.carrier.logo.url" alt="" />
                <template v-else>{{ initials(e.carrier?.company_name) }}</template>
              </span>
              <div class="job__who">
                <b>{{ e.carrier?.company_name ?? '—' }}</b>
                <span>
                  {{ e.position || $t('carrier.application.history.position_unknown') }}
                  <template v-if="typeLabel(e.employment_type)"> · {{ typeLabel(e.employment_type) }}</template>
                </span>
              </div>
              <span v-if="e.mine" class="tag tag--blue">{{ $t('carrier.application.history.your_company') }}</span>
            </header>

            <div class="job__period">
              <span>{{ e.start ? monthYear(e.start) : $t('carrier.application.history.unknown_start') }}</span>
              <span class="arrow">→</span>
              <span>{{ e.ongoing ? $t('carrier.application.history.present') : monthYear(e.end) }}</span>
              <span v-if="e.months !== null" class="job__length">{{ formatMonths(e.months) }}</span>
            </div>

            <div v-if="e.ongoing" class="outcome outcome--green">
              <b>{{ $t('carrier.application.history.current') }}</b>
            </div>
            <div v-else-if="e.termination_type" class="outcome" :class="`outcome--${TERMINATION_TONE[e.termination_type]}`">
              <b>{{ $t(`carrier.termination.${e.termination_type}`) }}</b>
              <q v-if="e.termination_reason">{{ e.termination_reason }}</q>
              <span v-else class="muted">{{ $t('carrier.application.history.no_reason') }}</span>
            </div>
            <div v-else-if="e.status" class="outcome outcome--gray">
              <b>{{ $t(`carrier.employee_status.${e.status}`) }}</b>
            </div>

            <div v-if="e.review" class="review">
              <div class="review__head">
                <span class="muted">{{ $t('carrier.application.history.review_from') }}</span>
                <StarRating :value="e.review.rating" />
              </div>
              <p v-if="e.review.comment">{{ e.review.comment }}</p>
            </div>
          </div>
        </li>
      </ol>

      <div v-else class="empty">
        <span class="empty__icon"><el-icon :size="24"><Briefcase /></el-icon></span>
        <b>{{ $t('carrier.application.history.empty_title') }}</b>
        <span>{{ $t('carrier.application.history.empty_text') }}</span>
      </div>
    </template>
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): nested metric blocks, surface job cards, tone accents. */
.summary {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 8px;
  margin-bottom: 20px;
}
.metric {
  --c: var(--text-muted);
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
  min-width: 0;
}
.metric__icon {
  color: var(--c);
}
.metric__label {
  font-size: 11px;
  color: var(--text-muted);
  line-height: 1.3;
}
.metric b {
  font: 500 14px var(--font-sans);
  color: var(--text);
}
html.dark .metric b {
  color: #fff;
}
.metric--bad {
  --c: var(--tone-red-ico-fg);
  border-color: transparent;
  background: var(--tone-red-ico-bg);
}
.metric--bad b,
html.dark .metric--bad b {
  color: var(--tone-red-ico-fg);
}
.metric--good {
  --c: var(--tone-green-ico-fg);
}
.metric b.muted,
html.dark .metric b.muted {
  color: var(--text-soft);
}
.timeline {
  position: relative;
  list-style: none;
  margin: 0;
  padding: 0 0 0 22px;
}
.timeline::before {
  content: '';
  position: absolute;
  left: 6px;
  top: 8px;
  bottom: 8px;
  width: 2px;
  border-radius: 2px;
  background: var(--border);
}
.job {
  position: relative;
}
.job + .job {
  margin-top: 12px;
}
.job__dot {
  --c: var(--status-muted);
  position: absolute;
  left: -22px;
  top: 18px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: var(--surface);
  border: 3px solid var(--c);
}
html.dark .job__dot {
  background: var(--bg);
}
.job__dot--red {
  --c: var(--tone-red-ico-fg);
}
.job__dot--amber {
  --c: var(--tone-amber-ico-fg);
}
.job__dot--green {
  --c: var(--tone-green-ico-fg);
}
.job__dot--blue {
  --c: var(--tone-blue-ico-fg);
}
.job__dot--slate {
  --c: var(--tone-neutral-ico-fg);
}
.job__card {
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
}
.job--mine .job__card {
  border-color: var(--el-color-primary);
}
.job__head {
  display: flex;
  align-items: center;
  gap: 12px;
}
.logo {
  display: grid;
  place-items: center;
  flex: none;
  width: 38px;
  height: 38px;
  overflow: hidden;
  border-radius: 6px;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 12px var(--font-sans);
}
.logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.job__who {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.job__who b {
  font-size: 14px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
html.dark .job__who b {
  color: #fff;
}
.job__who span {
  font-size: 12px;
  color: var(--text-muted);
}
.tag {
  flex: none;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.tag--blue {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.job__period {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  margin-top: 10px;
  font-size: 13px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
}
.arrow {
  color: var(--text-soft);
}
.job__length {
  margin-left: 6px;
  padding: 1px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
}
/* outcome: nested block with a tone accent bar */
.outcome {
  --c: var(--tone-neutral-ico-fg);
  display: flex;
  flex-direction: column;
  gap: 3px;
  margin-top: 10px;
  padding: 8px 12px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  border-left: 3px solid var(--c);
  background: var(--nested-bg);
  font-size: 13px;
}
.outcome b {
  font-weight: 500;
  color: var(--c);
}
.outcome q {
  color: var(--text);
}
.outcome--red {
  --c: var(--tone-red-ico-fg);
}
.outcome--amber {
  --c: var(--tone-amber-ico-fg);
}
.outcome--green {
  --c: var(--tone-green-ico-fg);
}
.outcome--blue {
  --c: var(--tone-blue-ico-fg);
}
.outcome--slate {
  --c: var(--tone-neutral-ico-fg);
}
.outcome--gray {
  --c: var(--status-muted);
}
.review {
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--border);
}
.review__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-size: 12px;
}
.review p {
  margin: 6px 0 0;
  font-size: 13px;
  font-style: italic;
}
.muted {
  color: var(--text-soft);
  font-weight: 500;
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 28px 16px;
  border: 1px dashed var(--border-strong);
  border-radius: 8px;
  text-align: center;
  font-size: 13px;
  color: var(--text-muted);
}
.empty b {
  color: var(--text);
  font-size: 14px;
  font-weight: 500;
}
.empty__icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  margin-bottom: 6px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
@media (max-width: 760px) {
  .summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
