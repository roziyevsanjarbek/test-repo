<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Close, Location, RefreshRight } from '@element-plus/icons-vue'
import { checkpointsApi } from '@/api/carrier'
import TrendChart from '@/components/charts/TrendChart.vue'
import type { CheckpointDetail } from '@/types/carrier'
import { formatDate, formatLongDay, formatRelative } from '@/utils/date'
import { countryName, loadLevel } from './load'

/** One checkpoint: the day hour by hour and the two weeks before it. */
const props = defineProps<{ id: number | null; date: string }>()
const emit = defineEmits<{ close: [] }>()
const { t, locale } = useI18n()

const d = ref<CheckpointDetail | null>(null)
const loading = ref(false)
const failed = ref(false)

async function load(): Promise<void> {
  if (props.id === null) return
  loading.value = true
  failed.value = false
  try {
    d.value = await checkpointsApi.detail(props.id, props.date)
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
watch(() => [props.id, props.date], () => {
  if (props.id !== null && d.value?.checkpoint.id !== props.id) d.value = null
  load()
}, { immediate: true })

const cp = computed(() => d.value?.checkpoint ?? null)
const level = computed(() => loadLevel(cp.value?.in_queue ?? 0))
const country = computed(() => countryName(cp.value?.country?.code, locale.value, cp.value?.country?.name))

const pad = (n: number) => String(n).padStart(2, '0')
const hourKeys = computed(() => (d.value?.hours ?? []).map((h) => pad(h.hour)))
const hourSeries = computed(() => [
  { key: 'in_queue', label: t('carrier.checkpoints.in_queue'), color: 'var(--cp-c1)', values: (d.value?.hours ?? []).map((h) => h.in_queue) },
  { key: 'passed', label: t('carrier.checkpoints.passed'), color: 'var(--cp-c2)', values: (d.value?.hours ?? []).map((h) => h.passed) },
])
const dayKeys = computed(() => (d.value?.days ?? []).map((x) => x.date))
const daySeries = computed(() => [
  { key: 'in_queue', label: t('carrier.checkpoints.in_queue'), color: 'var(--cp-c1)', values: (d.value?.days ?? []).map((x) => x.in_queue) },
  { key: 'passed', label: t('carrier.checkpoints.passed'), color: 'var(--cp-c2)', values: (d.value?.days ?? []).map((x) => x.passed) },
])

/** The hour slot with the longest queue — when not to arrive. */
const peak = computed(() => {
  const hours = d.value?.hours ?? []
  const top = hours.reduce<(typeof hours)[number] | null>((best, h) => (h.in_queue > (best?.in_queue ?? 0) ? h : best), null)
  return top ? { from: `${pad(top.hour)}:00`, to: `${pad((top.hour + 1) % 24)}:00`, n: top.in_queue } : null
})
/** The quietest hour that still had traffic. */
const calm = computed(() => {
  const hours = (d.value?.hours ?? []).filter((h) => h.in_queue + h.passed > 0)
  const low = hours.reduce<(typeof hours)[number] | null>((best, h) => (best === null || h.in_queue < best.in_queue ? h : best), null)
  return low && peak.value && low.in_queue < peak.value.n ? { from: `${pad(low.hour)}:00`, to: `${pad((low.hour + 1) % 24)}:00`, n: low.in_queue } : null
})
const twoWeeks = computed(() => (d.value?.days ?? []).reduce((s, x) => s + x.passed, 0))

const fmt = (n: number) => n.toLocaleString('ru-RU')
const dayLabel = (date: string) => String(Number(date.slice(8, 10)))
const mapsUrl = computed(() =>
  cp.value?.latitude != null && cp.value.longitude != null ? `https://www.google.com/maps/search/?api=1&query=${cp.value.latitude},${cp.value.longitude}` : null,
)
</script>

<template>
  <el-drawer :model-value="id !== null" size="640px" :with-header="false" class="cp-drawer" @close="emit('close')">
    <div class="cpd">
      <header class="head">
        <div class="head__main">
          <p class="head__country">
            <img v-if="cp?.country?.flag" :src="cp.country.flag" alt="" class="flag" />
            <span>{{ $t('carrier.checkpoints.border_with', { country: country ?? '—' }) }}</span>
          </p>
          <h2>{{ cp?.name ?? '…' }}</h2>
          <p class="head__sub">
            {{ formatLongDay(new Date(`${date}T00:00:00`)) }}
            <template v-if="cp?.updated_at"> · {{ $t('carrier.checkpoints.updated', { at: formatRelative(cp.updated_at) }) }}</template>
          </p>
        </div>
        <button type="button" class="close" :aria-label="$t('carrier.checkpoints.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
      </header>

      <el-skeleton v-if="loading && !d" :rows="10" animated class="body" />
      <div v-else-if="failed" class="body failed">
        <p>{{ $t('carrier.checkpoints.error') }}</p>
        <el-button :icon="RefreshRight" @click="load">{{ $t('carrier.checkpoints.retry') }}</el-button>
      </div>

      <div v-else-if="d && cp" class="body">
        <section class="stats">
          <div class="stat">
            <span class="stat__label">{{ $t('carrier.checkpoints.in_queue') }}</span>
            <b class="stat__value">{{ fmt(cp.in_queue) }}</b>
            <span class="lvl" :class="`lvl--${level}`"><i />{{ $t(`carrier.checkpoints.level.${level}`) }}</span>
          </div>
          <div class="stat">
            <span class="stat__label">{{ $t('carrier.checkpoints.passed') }}</span>
            <b class="stat__value">{{ fmt(cp.passed) }}</b>
            <span class="stat__sub">{{ $t('carrier.checkpoints.drawer.two_weeks', { n: fmt(twoWeeks) }) }}</span>
          </div>
          <div class="stat">
            <span class="stat__label">{{ $t('carrier.checkpoints.drawer.peak') }}</span>
            <b class="stat__value stat__value--sm">{{ peak ? `${peak.from}–${peak.to}` : '—' }}</b>
            <span class="stat__sub">
              <template v-if="peak">{{ $t('carrier.checkpoints.drawer.trucks', { n: peak.n }) }}</template>
              <template v-if="calm"> · {{ $t('carrier.checkpoints.drawer.calm', { at: calm.from }) }}</template>
            </span>
          </div>
        </section>

        <section class="block">
          <div class="block__head">
            <div>
              <h3>{{ $t('carrier.checkpoints.drawer.by_hour') }}</h3>
              <p>{{ $t('carrier.checkpoints.drawer.by_hour_sub') }}</p>
            </div>
            <ul class="legend">
              <li v-for="s in hourSeries" :key="s.key"><i :style="{ background: s.color }" />{{ s.label }}</li>
            </ul>
          </div>
          <TrendChart
            :weeks="hourKeys"
            :series="hourSeries"
            :format="fmt"
            :week-label="(h) => h"
            :tooltip-label="(h) => `${h}:00 – ${pad((Number(h) + 1) % 24)}:00`"
            :height="220"
          />
        </section>

        <section class="block">
          <div class="block__head">
            <div>
              <h3>{{ $t('carrier.checkpoints.drawer.by_day') }}</h3>
              <p>{{ formatDate(d.days[0]?.date) }} – {{ formatDate(d.date) }}</p>
            </div>
            <ul class="legend">
              <li v-for="s in daySeries" :key="s.key"><i :style="{ background: s.color }" />{{ s.label }}</li>
            </ul>
          </div>
          <TrendChart :weeks="dayKeys" :series="daySeries" :format="fmt" :week-label="dayLabel" :tooltip-label="(x) => formatDate(x)" :height="200" />
        </section>

        <a v-if="mapsUrl" :href="mapsUrl" target="_blank" rel="noopener" class="maps">
          <el-icon><Location /></el-icon>{{ $t('carrier.checkpoints.drawer.open_maps') }}
        </a>
      </div>
    </div>
  </el-drawer>
</template>

<style scoped>
.cpd {
  --cp-c1: var(--chart-1);
  --cp-c2: var(--chart-2);
  display: flex;
  flex-direction: column;
  min-height: 100%;
}
.head {
  position: sticky;
  top: 0;
  z-index: 2;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--border);
  background: var(--el-drawer-bg-color, var(--surface));
}
.head__main {
  flex: 1;
  min-width: 0;
}
.head__country {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.flag {
  width: 22px;
  height: 15px;
  border-radius: 3px;
  object-fit: cover;
  box-shadow: 0 0 0 1px var(--border);
}
.head h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 500;
  line-height: 1.25;
}
.head__sub {
  margin: 4px 0 0;
  font-size: 12px;
  color: var(--text-soft);
}
.head__sub::first-letter {
  text-transform: uppercase;
}
.close {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
.close:hover {
  color: var(--text);
  background: var(--nested-hover);
}
html.dark .close:hover {
  background: rgba(255, 255, 255, 0.2);
}
.body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 20px 24px 28px;
}
.failed {
  align-items: center;
  color: var(--text-muted);
}
.stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}
.stat {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.stat__label {
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.stat__value {
  font: 500 24px/1.15 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .stat__value {
  color: #fff;
}
.stat__value--sm {
  font-size: 18px;
  line-height: 1.5;
}
.stat__sub {
  font-size: 11px;
  color: var(--text-muted);
}
.block {
  padding: 16px 16px 10px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.block__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 8px;
}
.block h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.block__head p {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--text-muted);
}
.legend {
  display: flex;
  gap: 16px;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: 12px;
  color: var(--text-muted);
}
.legend li {
  display: flex;
  align-items: center;
  gap: 6px;
}
.legend i {
  width: 10px;
  height: 10px;
  border-radius: 3px;
}
.lvl {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.lvl i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--lvl);
}
.lvl--none {
  --lvl: var(--tone-neutral-ico-fg);
}
.lvl--low {
  --lvl: var(--tone-green-ico-fg);
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.lvl--mid {
  --lvl: var(--tone-amber-ico-fg);
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.lvl--high {
  --lvl: var(--tone-red-ico-fg);
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.maps {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 8px;
  font-weight: 500;
  color: var(--accent-text);
}
@media (max-width: 560px) {
  .stats {
    grid-template-columns: 1fr 1fr;
  }
  .stats .stat:last-child {
    grid-column: 1 / -1;
  }
}
</style>

<style>
.cp-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 700px) {
  .cp-drawer {
    width: 100% !important;
  }
}
</style>
