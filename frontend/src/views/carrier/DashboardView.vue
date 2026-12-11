<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  ArrowRight,
  Bell,
  Box,
  ChatLineSquare,
  CircleCheck,
  Clock,
  Guide,
  Location,
  Promotion,
  RefreshRight,
  Right,
  Sell,
  Star,
  Timer,
  Tools,
  User,
  UserFilled,
  Van,
  Warning,
} from '@element-plus/icons-vue'
import { dashboardApi } from '@/api/carrier'
import { useAuthStore } from '@/stores/auth'
import { carrierCan } from '@/config/carrierFeatures'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import { useQueryState } from '@/composables/useQueryState'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import DonutRing from '@/components/charts/DonutRing.vue'
import TrendChart from '@/components/charts/TrendChart.vue'
import type { CarrierDashboard, DashboardActiveTrip, DashboardPeriod, DashboardPlace } from '@/types/carrier'
import { formatDate, formatLongDay, formatMoney, formatRelative } from '@/utils/date'

const { t, te, locale } = useI18n()
const auth = useAuthStore()
// Standalone IziCarrier has no applications page until the driver app is connected.
const canApplications = computed(() => carrierCan(auth.user('carrier'), 'applications'))
const { get: q, set: setQuery } = useQueryState()

const PERIODS: DashboardPeriod[] = [7, 30, 90]
const days = computed<DashboardPeriod>(() => (PERIODS.find((p) => String(p) === q('days')) ?? 30) as DashboardPeriod)

const d = ref<CarrierDashboard | null>(null)
const loading = ref(true)
const failed = ref(false)

/** `quiet` keeps the page on screen while live events refresh it. */
async function load(quiet = false): Promise<void> {
  if (!quiet) loading.value = true
  try {
    d.value = await dashboardApi.get(days.value)
    failed.value = false
  } catch {
    if (!quiet) failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(() => load())
watch(days, () => load())
for (const model of ['cargo_assignment', 'vacancy', 'transport_offer', 'cargo_trip_job']) useLiveRefresh(model, () => load(true))

/* ---------- header ---------- */
const company = computed(() => auth.user('carrier')?.company_name ?? '')
const today = computed(() => (locale.value, formatLongDay(new Date())))
const greeting = computed(() => {
  const h = new Date().getHours()
  return t(`admin.dashboard.greeting.${h < 12 ? 'morning' : h < 18 ? 'day' : 'evening'}`, { name: company.value })
})

/* ---------- numbers ---------- */
/** Change against the previous period: `▲3`, `▼12%`, or null when there is nothing to compare. */
function delta(now: number, prev: number, asPercent: boolean): { text: string; up: boolean } | null {
  if (now === prev) return null
  if (asPercent) {
    if (prev === 0) return null
    const pct = Math.round(((now - prev) / prev) * 100)
    return pct === 0 ? null : { text: `${pct > 0 ? '▲' : '▼'}${Math.abs(pct)}%`, up: pct > 0 }
  }
  return { text: `${now > prev ? '▲' : '▼'}${Math.abs(now - prev)}`, up: now > prev }
}

const finishedDelta = computed(() => (d.value ? delta(d.value.trips.finished, d.value.trips.finished_prev, false) : null))
const weeks = computed(() => d.value?.trend.weeks ?? [])

/* ---------- trend chart ---------- */
const chartSeries = computed(() => [
  { key: 'trips', label: t('carrier.dashboard.trend.trips'), color: 'var(--chart-1)', values: weeks.value.map((x) => x.trips) },
])
const chartEmpty = computed(() => chartSeries.value.every((s) => s.values.every((v) => v === 0)))
const chartFormat = (n: number) => String(Math.round(n))
const shortWeek = (iso: string) => {
  const [, m, day] = iso.split('-')
  return `${day}.${m}`
}
const longWeek = (iso: string) => t('carrier.dashboard.trend.week', { date: formatDate(iso) })

/* ---------- needs attention ---------- */
const ATTENTION = [
  { key: 'trips_to_confirm', icon: CircleCheck, urgent: true, to: { name: 'carrier-assignments' } },
  { key: 'service_overdue', icon: Warning, urgent: true, to: { name: 'carrier-vehicles', query: { service_due: 1 } } },
  { key: 'trips_without_driver', icon: User, urgent: true, to: { name: 'carrier-assignments' } },
  { key: 'late_applications', icon: Timer, urgent: true, to: { name: 'carrier-applications', query: { late: 1 } } },
  { key: 'new_applications', icon: UserFilled, urgent: false, to: { name: 'carrier-applications', query: { status: 'pending' } } },
  { key: 'trip_applications', icon: Guide, urgent: false, to: { name: 'carrier-trip-jobs', query: { status: 'published' } } },
  { key: 'transport_requests', icon: Promotion, urgent: false, to: { name: 'carrier-transport-offers', query: { tab: 'requests' } } },
  { key: 'reviews_unanswered', icon: ChatLineSquare, urgent: false, to: { name: 'carrier-reviews', query: { replied: '0' } } },
  { key: 'service_soon', icon: Clock, urgent: false, to: { name: 'carrier-vehicles', query: { service_due: 1 } } },
  { key: 'vehicles_in_repair', icon: Tools, urgent: false, to: { name: 'carrier-vehicles', query: { status: 'repair' } } },
] as const
const attention = computed(() =>
  ATTENTION.map((a) => ({ ...a, count: d.value?.attention[a.key] ?? 0 })).filter((a) => a.count > 0),
)

/* ---------- active trips ---------- */
const STAGES = [0, 1, 2, 3, 4]
const place = (p: DashboardPlace | null) => [p?.city, p?.country].filter(Boolean).join(', ') || '—'
const tripStep = (trip: DashboardActiveTrip) => (te(`carrier.steps.${trip.step}`) ? t(`carrier.steps.${trip.step}`) : trip.step)

/* ---------- fleet, drivers, hiring ---------- */
const vehicleSegments = computed(() => {
  const v = d.value?.fleet.vehicles
  return [
    { key: 'active', value: v?.active ?? 0, color: 'var(--status-good)' },
    { key: 'repair', value: v?.repair ?? 0, color: 'var(--status-warn)' },
    { key: 'inactive', value: v?.inactive ?? 0, color: 'var(--status-muted)' },
    { key: 'sold', value: v?.sold ?? 0, color: 'var(--status-muted-2)' },
  ]
})
const pct = (part: number, whole: number) => (whole > 0 ? Math.round((part / whole) * 100) : 0)
const vehicleUse = computed(() => pct(d.value?.fleet.vehicles.on_trip ?? 0, d.value?.fleet.vehicles.active ?? 0))
const driverUse = computed(() => pct(d.value?.fleet.drivers.on_trip ?? 0, d.value?.fleet.drivers.active ?? 0))
const funnelMax = computed(() => Math.max(1, ...(d.value?.hiring.funnel.map((f) => f.count) ?? [])))
</script>

<template>
  <div class="dash">
    <!-- greeting + period -->
    <section class="hello">
      <div>
        <p class="hello__date">{{ today }}</p>
        <h2>{{ greeting }}</h2>
        <p class="hello__sub">{{ $t('carrier.dashboard.subtitle') }}</p>
      </div>
      <div class="hello__side">
        <div class="seg" role="tablist">
          <button
            v-for="p in PERIODS"
            :key="p"
            type="button"
            role="tab"
            :aria-selected="days === p"
            class="seg__btn"
            :class="{ 'seg__btn--on': days === p }"
            @click="setQuery({ days: p === 30 ? undefined : p })"
          >
            {{ $t(`carrier.dashboard.period.${p}`) }}
          </button>
        </div>
        <router-link :to="{ name: 'carrier-cargos' }" class="btn btn--primary">
          <el-icon><Box /></el-icon>{{ $t('carrier.dashboard.actions.find_cargo') }}
        </router-link>
        <router-link :to="{ name: 'carrier-assignments' }" class="btn">
          {{ $t('carrier.dashboard.actions.trips') }}<el-icon><ArrowRight /></el-icon>
        </router-link>
      </div>
    </section>

    <div v-if="failed" class="card failed">
      <el-icon :size="28"><Warning /></el-icon>
      <b>{{ $t('carrier.dashboard.error') }}</b>
      <el-button :icon="RefreshRight" @click="load()">{{ $t('carrier.dashboard.retry') }}</el-button>
    </div>

    <template v-else>
      <!-- KPI tiles -->
      <section class="kpis">
        <router-link :to="{ name: 'carrier-assignments' }" class="kpi">
          <span class="crm-ico crm-ico--blue"><el-icon><Van /></el-icon></span>
          <div class="kpi__body">
            <p class="kpi__label">{{ $t('carrier.dashboard.kpi.active') }}</p>
            <el-skeleton v-if="loading" :rows="1" animated />
            <template v-else-if="d">
              <span class="kpi__value">{{ d.trips.active }}</span>
              <span class="kpi__meta"><span class="kpi__sub">{{ $t('carrier.dashboard.kpi.active_sub', { n: d.trips.in_transit, m: d.trips.awaiting_confirmation }) }}</span></span>
            </template>
          </div>
          <el-icon class="kpi__go"><ArrowRight /></el-icon>
        </router-link>

        <router-link :to="{ name: 'carrier-assignments', query: { tab: 'finished' } }" class="kpi">
          <span class="crm-ico crm-ico--green"><el-icon><CircleCheck /></el-icon></span>
          <div class="kpi__body">
            <p class="kpi__label">{{ $t('carrier.dashboard.kpi.finished') }}</p>
            <el-skeleton v-if="loading" :rows="1" animated />
            <template v-else-if="d">
              <span class="kpi__value">{{ d.trips.finished }}</span>
              <span class="kpi__meta">
                <span v-if="finishedDelta" class="crm-badge" :class="finishedDelta.up ? 'crm-badge--green' : 'crm-badge--red'">{{ finishedDelta.text }}</span>
                <span class="kpi__sub">{{ $t('carrier.dashboard.kpi.vs_prev', { n: days }) }}</span>
              </span>
            </template>
          </div>
          <el-icon class="kpi__go"><ArrowRight /></el-icon>
        </router-link>

        <router-link :to="{ name: 'carrier-trip-jobs' }" class="kpi">
          <span class="crm-ico crm-ico--amber"><el-icon><Guide /></el-icon></span>
          <div class="kpi__body">
            <p class="kpi__label">{{ $t('carrier.dashboard.market.trip_jobs') }}</p>
            <el-skeleton v-if="loading" :rows="1" animated />
            <template v-else-if="d">
              <span class="kpi__value">{{ d.market.trip_jobs_published }}</span>
              <span class="kpi__meta"><span class="kpi__sub">{{ $t('carrier.dashboard.market.waiting', { n: d.market.trip_applications_pending }) }}</span></span>
            </template>
          </div>
          <el-icon class="kpi__go"><ArrowRight /></el-icon>
        </router-link>

        <router-link :to="{ name: 'carrier-transport-offers' }" class="kpi">
          <span class="crm-ico crm-ico--violet"><el-icon><Promotion /></el-icon></span>
          <div class="kpi__body">
            <p class="kpi__label">{{ $t('carrier.dashboard.market.transport_offers') }}</p>
            <el-skeleton v-if="loading" :rows="1" animated />
            <template v-else-if="d">
              <span class="kpi__value">{{ d.market.transport_offers_active }}</span>
              <span class="kpi__meta"><span class="kpi__sub">{{ $t('carrier.dashboard.market.waiting', { n: d.market.transport_requests_pending }) }}</span></span>
            </template>
          </div>
          <el-icon class="kpi__go"><ArrowRight /></el-icon>
        </router-link>

        <router-link :to="{ name: 'carrier-reviews' }" class="kpi">
          <span class="crm-ico crm-ico--orange"><el-icon><Star /></el-icon></span>
          <div class="kpi__body">
            <p class="kpi__label">{{ $t('carrier.dashboard.kpi.rating') }}</p>
            <el-skeleton v-if="loading" :rows="1" animated />
            <template v-else-if="d">
              <span class="kpi__value" :class="{ 'kpi__value--none': d.rating.average === null }">
                {{ d.rating.average === null ? '—' : d.rating.average.toFixed(1) }}<small v-if="d.rating.average !== null" class="star">★</small>
              </span>
              <span class="kpi__meta"><span class="kpi__sub">{{ d.rating.count ? $t('carrier.dashboard.kpi.rating_sub', { n: d.rating.count }) : $t('carrier.dashboard.kpi.no_rating') }}</span></span>
            </template>
          </div>
          <el-icon class="kpi__go"><ArrowRight /></el-icon>
        </router-link>
      </section>

      <!-- trend + needs attention -->
      <section class="row row--main">
        <article class="card">
          <header class="card__head">
            <div>
              <h3>{{ $t('carrier.dashboard.trend.title') }}</h3>
              <p class="card__sub">{{ $t('carrier.dashboard.trend.sub') }}</p>
            </div>
          </header>
          <div class="chart-wrap">
            <el-skeleton v-if="loading" :rows="6" animated />
            <template v-else>
              <div v-if="chartSeries.length > 1" class="legend">
                <span v-for="s in chartSeries" :key="s.key"><i :style="{ background: s.color }" />{{ s.label }}</span>
              </div>
              <div class="chart-box">
                <TrendChart :weeks="weeks.map((w) => w.week)" :series="chartSeries" :format="chartFormat" :week-label="shortWeek" :tooltip-label="longWeek" />
                <p v-if="chartEmpty" class="chart-empty">{{ $t('carrier.dashboard.trend.empty') }}</p>
              </div>
            </template>
          </div>
        </article>

        <article class="card attention">
          <header class="card__head">
            <h3><el-icon><Bell /></el-icon>{{ $t('carrier.dashboard.attention.title') }}</h3>
          </header>
          <el-skeleton v-if="loading" :rows="5" animated class="pad" />
          <ul v-else-if="attention.length" class="todo">
            <li v-for="a in attention" :key="a.key">
              <router-link :to="a.to" class="todo__row">
                <span class="todo__icon" :class="{ 'todo__icon--urgent': a.urgent }"><el-icon><component :is="a.icon" /></el-icon></span>
                <span class="todo__label">{{ $t(`carrier.dashboard.attention.${a.key}`) }}</span>
                <span class="todo__count crm-badge" :class="a.urgent ? 'crm-badge--red' : 'crm-badge--blue'">{{ a.count }}</span>
                <el-icon class="todo__go"><Right /></el-icon>
              </router-link>
            </li>
          </ul>
          <div v-else class="clear">
            <span class="clear__icon"><el-icon :size="26"><CircleCheck /></el-icon></span>
            <b>{{ $t('carrier.dashboard.attention.all_clear') }}</b>
            <span>{{ $t('carrier.dashboard.attention.all_clear_text') }}</span>
          </div>
        </article>
      </section>

      <!-- trips on the road -->
      <article class="card">
        <header class="card__head">
          <h3>{{ $t('carrier.dashboard.trips.title') }}<span v-if="d?.trips.active" class="crm-badge crm-badge--blue">{{ d.trips.active }}</span></h3>
          <router-link :to="{ name: 'carrier-assignments' }" class="more">{{ $t('carrier.dashboard.trips.see_all') }} →</router-link>
        </header>
        <el-skeleton v-if="loading" :rows="4" animated class="pad" />
        <ul v-else-if="d?.active_trips.length" class="trips">
          <li v-for="trip in d.active_trips" :key="trip.id">
            <router-link :to="{ name: 'carrier-assignments', query: { open: trip.id } }" class="trip">
              <div class="trip__route">
                <span class="trip__place"><i class="dot dot--from" />{{ place(trip.from) }}</span>
                <span class="trip__place"><i class="dot dot--to" />{{ place(trip.to) }}</span>
              </div>
              <div class="trip__who">
                <span :class="{ muted: !trip.driver }"><el-icon><User /></el-icon>{{ trip.driver?.name ?? $t('carrier.dashboard.trips.no_driver') }}</span>
                <PlateBadge v-if="trip.plate_number" :plate="trip.plate_number" size="sm" />
              </div>
              <div class="trip__progress">
                <div class="stages">
                  <i v-for="s in STAGES" :key="s" class="stage" :class="{ 'stage--done': s < trip.stage, 'stage--now': s === trip.stage }" />
                </div>
                <span class="trip__step">
                  <b>{{ tripStep(trip) }}</b>
                  <template v-if="trip.step_at"> · {{ formatRelative(trip.step_at) }}</template>
                  <template v-else-if="trip.loading_at"> · {{ $t('carrier.dashboard.trips.loading') }} {{ formatDate(trip.loading_at) }}</template>
                </span>
              </div>
              <span class="trip__price">{{ trip.price ? formatMoney(trip.price.amount, trip.price.currency) : '—' }}</span>
            </router-link>
          </li>
        </ul>
        <div v-else class="empty">
          <span class="empty__icon"><el-icon :size="26"><Location /></el-icon></span>
          <b>{{ $t('carrier.dashboard.trips.empty_title') }}</b>
          <span>{{ $t('carrier.dashboard.trips.empty_text') }}</span>
          <router-link :to="{ name: 'carrier-cargos' }" class="btn btn--primary btn--sm">{{ $t('carrier.dashboard.actions.find_cargo') }}</router-link>
        </div>
      </article>

      <!-- fleet · drivers · hiring · market -->
      <section class="row row--four">
        <article class="card">
          <header class="card__head">
            <h3>{{ $t('carrier.dashboard.fleet.title') }}</h3>
            <router-link :to="{ name: 'carrier-vehicles' }" class="more">→</router-link>
          </header>
          <el-skeleton v-if="loading" :rows="4" animated class="pad" />
          <div v-else-if="d && d.fleet.vehicles.total" class="fleet">
            <DonutRing :segments="vehicleSegments" :size="104">
              <b class="ring-num">{{ d.fleet.vehicles.total }}</b>
              <span class="ring-cap">{{ $t('carrier.dashboard.fleet.total') }}</span>
            </DonutRing>
            <ul class="legend legend--col">
              <li v-for="s in vehicleSegments" :key="s.key"><i :style="{ background: s.color }" />{{ $t(`carrier.vehicles.status.${s.key}`) }}<b>{{ s.value }}</b></li>
            </ul>
            <div class="use">
              <span>{{ $t('carrier.dashboard.fleet.utilization', { n: vehicleUse }) }}</span>
              <span class="meter"><i :style="{ width: `${vehicleUse}%` }" /></span>
            </div>
          </div>
          <div v-else class="empty empty--sm">
            <span>{{ $t('carrier.dashboard.fleet.empty') }}</span>
            <router-link :to="{ name: 'carrier-vehicles', query: { new: 1 } }" class="btn btn--sm">{{ $t('carrier.dashboard.fleet.add') }}</router-link>
          </div>
        </article>

        <article class="card">
          <header class="card__head">
            <h3>{{ $t('carrier.dashboard.drivers.title') }}</h3>
            <router-link :to="{ name: 'carrier-employees' }" class="more">→</router-link>
          </header>
          <el-skeleton v-if="loading" :rows="4" animated class="pad" />
          <div v-else-if="d && (d.fleet.drivers.active || d.fleet.drivers.paused)" class="drivers">
            <div class="big">
              <b>{{ d.fleet.drivers.active }}</b>
              <span>{{ $t('carrier.employee_status.active') }}</span>
            </div>
            <span class="meter meter--split"><i :style="{ width: `${driverUse}%` }" /></span>
            <ul class="legend legend--col">
              <li><i style="background: var(--chart-1)" />{{ $t('carrier.dashboard.drivers.on_trip') }}<b>{{ d.fleet.drivers.on_trip }}</b></li>
              <li><i style="background: var(--track)" />{{ $t('carrier.dashboard.drivers.free') }}<b>{{ d.fleet.drivers.active - d.fleet.drivers.on_trip }}</b></li>
              <li v-if="d.fleet.drivers.paused"><i style="background: var(--status-warn)" />{{ $t('carrier.dashboard.drivers.paused') }}<b>{{ d.fleet.drivers.paused }}</b></li>
            </ul>
          </div>
          <div v-else class="empty empty--sm">
            <span>{{ $t('carrier.dashboard.drivers.empty') }}</span>
            <router-link :to="{ name: 'carrier-employees', query: { new: 1 } }" class="btn btn--sm">{{ $t('carrier.dashboard.drivers.add') }}</router-link>
          </div>
        </article>

        <article class="card">
          <header class="card__head">
            <h3>{{ $t('carrier.dashboard.hiring.title') }}</h3>
            <router-link v-if="canApplications" :to="{ name: 'carrier-applications' }" class="more">→</router-link>
          </header>
          <el-skeleton v-if="loading" :rows="4" animated class="pad" />
          <div v-else-if="d" class="hiring">
            <div class="mini">
              <router-link :to="{ name: 'carrier-vacancies', query: { status: 'published' } }"><b>{{ d.hiring.vacancies_published }}</b><span>{{ $t('carrier.dashboard.hiring.vacancies') }}</span></router-link>
              <component :is="canApplications ? 'router-link' : 'div'" :to="canApplications ? { name: 'carrier-applications' } : undefined"><b>{{ d.hiring.received }}</b><span>{{ $t('carrier.dashboard.hiring.received', { n: days }) }}</span></component>
              <component :is="canApplications ? 'router-link' : 'div'" :to="canApplications ? { name: 'carrier-applications', query: { late: 1 } } : undefined" :class="{ late: d.hiring.late }"><b>{{ d.hiring.late }}</b><span>{{ $t('carrier.dashboard.hiring.late') }}</span></component>
            </div>
            <ul class="funnel">
              <li v-for="f in d.hiring.funnel" :key="f.status">
                <span class="funnel__label">{{ $t(`carrier.application.status.${f.status}`) }}</span>
                <span class="funnel__bar"><i :style="{ width: f.count ? `${Math.max(4, (f.count / funnelMax) * 100)}%` : '0' }" /></span>
                <b>{{ f.count }}</b>
              </li>
            </ul>
          </div>
        </article>

        <article class="card">
          <header class="card__head">
            <h3>{{ $t('carrier.dashboard.market.title') }}</h3>
          </header>
          <el-skeleton v-if="loading" :rows="4" animated class="pad" />
          <ul v-else-if="d" class="market">
            <li>
              <router-link :to="{ name: 'carrier-transport-offers' }">
                <span class="crm-ico crm-ico--cyan market__icon"><el-icon><Promotion /></el-icon></span>
                <span class="market__text">
                  {{ $t('carrier.dashboard.market.transport_offers') }}
                  <small v-if="d.market.transport_requests_pending">{{ $t('carrier.dashboard.market.waiting', { n: d.market.transport_requests_pending }) }}</small>
                </span>
                <b>{{ d.market.transport_offers_active }}</b>
              </router-link>
            </li>
            <li>
              <router-link :to="{ name: 'carrier-trip-jobs' }">
                <span class="crm-ico crm-ico--violet market__icon"><el-icon><Guide /></el-icon></span>
                <span class="market__text">
                  {{ $t('carrier.dashboard.market.trip_jobs') }}
                  <small v-if="d.market.trip_applications_pending">{{ $t('carrier.dashboard.market.waiting', { n: d.market.trip_applications_pending }) }}</small>
                </span>
                <b>{{ d.market.trip_jobs_published }}</b>
              </router-link>
            </li>
            <li>
              <router-link :to="{ name: 'carrier-truck-market', query: { tab: 'mine' } }">
                <span class="crm-ico crm-ico--orange market__icon"><el-icon><Sell /></el-icon></span>
                <span class="market__text">{{ $t('carrier.dashboard.market.truck_listings') }}</span>
                <b>{{ d.market.truck_listings_active }}</b>
              </router-link>
            </li>
          </ul>
        </article>
      </section>
    </template>
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, accent charts. */
.dash {
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

/* ---------- header ---------- */
.hello {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 4px;
}
.hello__date {
  margin: 0 0 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--accent-text);
}
.hello__date::first-letter {
  text-transform: uppercase;
}
.hello h2 {
  margin: 0;
  font-size: 24px;
  line-height: 1.25;
  font-weight: 500;
}
.hello__sub {
  margin: 4px 0 0;
  font-size: 14px;
  color: var(--text-muted);
}
.hello__side {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
/* segmented control */
.seg {
  display: inline-flex;
  padding: 3px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
}
html.dark .seg {
  background: rgba(255, 255, 255, 0.1);
}
.seg__btn {
  height: 28px;
  padding: 0 12px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
  white-space: nowrap;
}
.seg__btn:hover {
  color: var(--text);
}
.seg__btn--on {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 2px rgba(17, 24, 39, 0.08);
}
html.dark .seg__btn--on {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  box-shadow: none;
}
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
}
html.dark .btn {
  background: rgba(255, 255, 255, 0.1);
}
.btn:hover {
  color: var(--text);
  opacity: 1;
  background: var(--nested-hover);
}
html.dark .btn:hover {
  background: rgba(255, 255, 255, 0.2);
}
.btn--primary,
html.dark .btn--primary {
  border-color: transparent;
  color: #fff;
  background: var(--el-color-primary);
}
.btn--primary:hover,
html.dark .btn--primary:hover {
  color: #fff;
  background: color-mix(in srgb, var(--el-color-primary) 90%, transparent);
}
.btn--sm {
  height: 32px;
  font-size: 13px;
}

/* ---------- cards ---------- */
.card {
  min-width: 0;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 20px 6px;
}
.card__head h3 {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.card__sub {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--text-muted);
}
.more {
  font-size: 14px;
  font-weight: 500;
  color: var(--text-muted);
}
.more:hover {
  color: var(--text);
  opacity: 1;
}
.pad {
  padding: 10px 20px 20px;
}
.failed {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 48px 20px;
  color: var(--text-muted);
}

/* ---------- KPI tiles: icon circle · label / value / badge · chevron ---------- */
.kpis {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
}
.kpi {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  min-height: 92px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
a.kpi:hover {
  color: var(--text);
  opacity: 1;
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.kpi__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.kpi__label {
  margin: 0;
  font-size: 12px;
  line-height: 1.3;
  font-weight: 500;
  color: var(--text-muted);
}
.kpi__value {
  display: flex;
  align-items: baseline;
  gap: 4px;
  margin-top: 4px;
  font-size: 24px;
  font-weight: 500;
  line-height: 1;
  color: var(--text);
  font-variant-numeric: tabular-nums;
  overflow-wrap: anywhere;
}
html.dark .kpi__value {
  color: #fff;
}
.kpi__value--none,
html.dark .kpi__value--none {
  color: var(--text-muted);
}
.kpi__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  min-width: 0;
  margin-top: 6px;
}
.kpi__sub {
  min-width: 0;
  font-size: 11px;
  line-height: 1.35;
  color: var(--text-muted);
}
html.dark .kpi__sub {
  color: rgba(255, 255, 255, 0.6);
}
.kpi__go {
  flex: none;
  color: var(--text-soft);
}
a.kpi:hover .kpi__go {
  color: var(--text-muted);
}
.star {
  font-size: 16px;
  color: var(--status-warn);
}

/* ---------- rows ---------- */
.row {
  display: grid;
  gap: 12px;
}
.row--main {
  grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
}
.row--four {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

/* ---------- trend ---------- */
.chart-wrap {
  padding: 8px 16px 14px;
}
.chart-box {
  position: relative;
}
.chart-empty {
  position: absolute;
  inset: 0 0 26px 44px;
  display: grid;
  place-items: center;
  margin: 0;
  font-size: 13px;
  color: var(--text-muted);
  pointer-events: none;
}
.legend {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 16px;
  margin: 0 0 6px 44px;
  padding: 0;
  list-style: none;
  font-size: 12px;
  color: var(--text-muted);
}
.legend span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.legend li {
  display: flex;
  align-items: center;
  gap: 6px;
}
.legend i {
  flex: none;
  width: 10px;
  height: 10px;
  border-radius: 3px;
}
.legend--col {
  flex-direction: column;
  margin: 0;
  gap: 8px;
  font-size: 13px;
}
.legend--col li b {
  margin-left: auto;
  padding-left: 12px;
  color: var(--text);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

/* ---------- needs attention: nested "problem zone" rows ---------- */
.todo {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 8px 20px 20px;
}
.todo__row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px 12px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  color: var(--text);
}
.todo__row:hover {
  background: var(--nested-hover);
  color: var(--text);
  opacity: 1;
}
.todo__icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: var(--surface);
  color: var(--tone-blue-ico-fg);
}
html.dark .todo__icon {
  background: #111827;
}
.todo__icon--urgent {
  color: var(--tone-red-ico-fg);
}
.todo__label {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 13px;
  font-weight: 500;
}
.todo__count {
  justify-content: center;
  min-width: 44px;
  font-weight: 600;
}
.todo__go {
  color: var(--text-soft);
}
.clear,
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 26px 20px 30px;
  text-align: center;
  color: var(--text-muted);
  font-size: 13px;
}
.clear b,
.empty b {
  color: var(--text);
  font-size: 14px;
  font-weight: 500;
}
.clear__icon,
.empty__icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  margin-bottom: 6px;
  border-radius: 50%;
  background: var(--tone-green-ico-bg);
  color: var(--tone-green-ico-fg);
}
.empty__icon {
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.empty .btn {
  margin-top: 8px;
}
.empty--sm {
  padding: 22px 16px 26px;
}

/* ---------- trips on the road ---------- */
.trips {
  list-style: none;
  margin: 0;
  padding: 4px 8px 8px;
}
.trips li + li {
  border-top: 1px solid var(--border);
}
.trip {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) minmax(0, 1.4fr) auto;
  align-items: center;
  gap: 16px;
  padding: 12px;
  border-radius: 8px;
  color: var(--text);
}
.trip:hover {
  background: var(--nested-hover);
  color: var(--text);
  opacity: 1;
}
.trip__route {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}
.trip__route::before {
  content: '';
  position: absolute;
  top: 12px;
  bottom: 12px;
  left: 4px;
  border-left: 2px dotted var(--border-strong);
}
.trip__place {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 500;
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.dot {
  position: relative;
  flex: none;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  border: 2.5px solid;
  background: var(--surface);
}
.dot--from {
  border-color: var(--chart-1);
}
.dot--to {
  border-color: var(--status-good);
}
.trip__who {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  min-width: 0;
  font-size: 13px;
}
.trip__who > span:first-child {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--accent-text);
  font-weight: 500;
}
.trip__who > span.muted:first-child {
  color: var(--text-muted);
}
.trip__progress {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}
.stages {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 4px;
}
.stage {
  height: 6px;
  border-radius: 999px;
  background: var(--track);
}
.stage--done {
  background: var(--chart-1);
}
.stage--now {
  background: linear-gradient(90deg, var(--chart-1) 50%, var(--track) 50%);
}
.trip__step {
  font-size: 12px;
  color: var(--text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.trip__step b {
  color: var(--text);
  font-weight: 500;
}
.trip__price {
  font-weight: 700;
  font-size: 14px;
  white-space: nowrap;
  text-align: right;
  font-variant-numeric: tabular-nums;
}
html.dark .trip__price {
  color: #fff;
}

/* ---------- fleet / drivers / hiring / market ---------- */
.fleet {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: center;
  gap: 16px 14px;
  padding: 10px 20px 20px;
  font-size: 13px;
  color: var(--text-muted);
}
.ring-num {
  font-size: 24px;
  font-weight: 500;
  line-height: 1;
  color: var(--text);
}
.ring-cap {
  font-size: 11px;
  color: var(--text-muted);
}
.use {
  grid-column: 1 / -1;
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 12px;
}
.drivers {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 10px 20px 20px;
  font-size: 13px;
  color: var(--text-muted);
}
.big {
  display: flex;
  align-items: baseline;
  gap: 8px;
}
.big b {
  font-size: 32px;
  font-weight: 500;
  line-height: 1;
  color: var(--text);
}
.meter {
  display: block;
  height: 6px;
  margin-top: 8px;
  border-radius: 999px;
  background: var(--track);
  overflow: hidden;
}
.meter i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--chart-1);
}
.meter--split {
  height: 8px;
  margin: 0;
}
.hiring {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 8px 20px 20px;
}
.mini {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}
.mini a {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  color: var(--text);
  min-width: 0;
}
.mini a:hover {
  color: var(--text);
  opacity: 1;
  background: var(--nested-hover);
}
.mini b {
  font-size: 20px;
  font-weight: 500;
}
.mini span {
  font-size: 11px;
  line-height: 1.25;
  color: var(--text-muted);
}
.mini a.late b {
  color: var(--warn-text);
}
.funnel {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: 12px;
}
.funnel li {
  display: grid;
  grid-template-columns: 78px minmax(0, 1fr) 26px;
  align-items: center;
  gap: 8px;
}
.funnel__label {
  color: var(--text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.funnel__bar {
  height: 6px;
  border-radius: 999px;
  background: var(--track);
  overflow: hidden;
}
.funnel__bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--chart-1);
}
.funnel b {
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.market {
  list-style: none;
  margin: 0;
  padding: 4px 8px 12px;
}
.market li + li {
  border-top: 1px solid var(--border);
}
.market a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 8px;
  color: var(--text);
}
.market a:hover {
  background: var(--nested-hover);
  color: var(--text);
  opacity: 1;
}
.market__icon {
  width: 32px;
  height: 32px;
  font-size: 16px;
}
.market__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
  font-size: 13px;
  font-weight: 500;
}
.market__text small {
  color: var(--warn-text);
  font-size: 11px;
  font-weight: 500;
}
.market b {
  font-size: 16px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

/* ---------- responsive ---------- */
@media (max-width: 1280px) {
  .kpis {
    grid-template-columns: repeat(6, minmax(0, 1fr));
  }
  .kpi {
    grid-column: span 2;
  }
  .kpis .kpi:nth-child(n + 4) {
    grid-column: span 3;
  }
  .row--four {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 980px) {
  .row--main {
    grid-template-columns: minmax(0, 1fr);
  }
  .trip {
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 12px;
  }
  .trip__who {
    flex-direction: row;
    align-items: center;
    flex-wrap: wrap;
  }
  .trip__progress {
    grid-column: 1 / -1;
  }
  .trip__price {
    grid-row: 1;
    grid-column: 2;
  }
}
@media (max-width: 720px) {
  .kpis {
    grid-template-columns: minmax(0, 1fr);
  }
  .kpi,
  .kpis .kpi:nth-child(n + 4),
  .kpi--wide {
    grid-column: auto;
  }
  .row--four {
    grid-template-columns: minmax(0, 1fr);
  }
  .hello__side {
    width: 100%;
  }
}
</style>
