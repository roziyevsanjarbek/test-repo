<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Close, Guide, Location, MapLocation, RefreshRight } from '@element-plus/icons-vue'
import { fuelStationsApi } from '@/api/carrier'
import { countryName } from '@/components/carrier/checkpoints/load'
import type { FuelStationDetail } from '@/types/carrier'
import { formatDate } from '@/utils/date'
import FuelBadges from './FuelBadges.vue'
import { formatKm, stationTitle } from './fuel'

/** One station: fuels, where it is, and the stations around it. */
const props = defineProps<{ id: number | null }>()
const emit = defineEmits<{ close: []; open: [id: number]; show: [lat: number, lng: number] }>()
const { locale } = useI18n()

const d = ref<FuelStationDetail | null>(null)
const loading = ref(false)
const failed = ref(false)

async function load(): Promise<void> {
  if (props.id === null) return
  loading.value = true
  failed.value = false
  try {
    d.value = await fuelStationsApi.get(props.id)
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
watch(() => props.id, (id) => {
  if (id !== null && d.value?.id !== id) d.value = null
  load()
}, { immediate: true })

const title = computed(() => (d.value ? stationTitle(d.value) : null))
const country = computed(() => countryName(d.value?.country?.code, locale.value, d.value?.country?.name))
const coords = computed(() => (d.value ? `${d.value.latitude.toFixed(5)}, ${d.value.longitude.toFixed(5)}` : ''))
const routeUrl = computed(() => (d.value ? `https://www.google.com/maps/dir/?api=1&destination=${d.value.latitude},${d.value.longitude}` : '#'))
</script>

<template>
  <el-drawer :model-value="id !== null" size="560px" :with-header="false" class="fs-drawer" @close="emit('close')">
    <div class="fsd">
      <header class="head">
        <span class="head__icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M5 3h8a1 1 0 0 1 1 1v7h1a2 2 0 0 1 2 2v4a1 1 0 0 0 2 0V9.4l-2.3-2.3 1.4-1.4L21 8.6V17a3 3 0 0 1-6 0v-4h-1v7H4V4a1 1 0 0 1 1-1zm1 2v5h6V5H6z" /></svg></span>
        <div class="head__main">
          <p class="head__country">
            <img v-if="d?.country?.flag" :src="d.country.flag" alt="" class="flag" />
            <span>{{ d ? country : '…' }}</span>
          </p>
          <h2 :class="{ none: d && !title }">{{ d ? title ?? $t('carrier.fuel.unnamed') : '…' }}</h2>
          <p v-if="d?.brand && d.name && d.brand !== d.name" class="head__sub">{{ d.brand }}</p>
        </div>
        <button type="button" class="close" :aria-label="$t('carrier.fuel.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
      </header>

      <el-skeleton v-if="loading && !d" :rows="8" animated class="body" />
      <div v-else-if="failed" class="body failed">
        <p>{{ $t('carrier.fuel.error') }}</p>
        <el-button :icon="RefreshRight" @click="load">{{ $t('carrier.fuel.retry') }}</el-button>
      </div>

      <div v-else-if="d" class="body">
        <div class="actions">
          <a :href="routeUrl" target="_blank" rel="noopener" class="btn btn--primary"><el-icon><Guide /></el-icon>{{ $t('carrier.fuel.drawer.route') }}</a>
          <button type="button" class="btn" @click="emit('show', d.latitude, d.longitude)"><el-icon><MapLocation /></el-icon>{{ $t('carrier.fuel.drawer.show_on_map') }}</button>
        </div>

        <section class="block">
          <h3>{{ $t('carrier.fuel.drawer.fuels') }}</h3>
          <FuelBadges :fuels="d.fuels" size="md" />
          <p v-if="d.fuel_types.length" class="raw">{{ $t('carrier.fuel.drawer.raw', { list: d.fuel_types.join(', ') }) }}</p>
        </section>

        <section class="block">
          <h3>{{ $t('carrier.fuel.drawer.place') }}</h3>
          <dl class="facts">
            <dt>{{ $t('carrier.fuel.drawer.address') }}</dt>
            <dd>{{ d.address || $t('carrier.fuel.drawer.no_address') }}</dd>
            <dt>{{ $t('carrier.fuel.drawer.coords') }}</dt>
            <dd class="mono">{{ coords }}</dd>
            <dt>{{ $t('carrier.fuel.drawer.synced') }}</dt>
            <dd>{{ formatDate(d.synced_at) }}</dd>
          </dl>
        </section>

        <section class="block">
          <h3>{{ $t('carrier.fuel.drawer.nearby') }}</h3>
          <ul v-if="d.nearby.length" class="near">
            <li v-for="n in d.nearby" :key="n.id">
              <button type="button" @click="emit('open', n.id)">
                <el-icon class="near__icon"><Location /></el-icon>
                <span class="near__main">
                  <b :class="{ none: !stationTitle(n) }">{{ stationTitle(n) ?? $t('carrier.fuel.unnamed') }}</b>
                  <FuelBadges :fuels="n.fuels" />
                </span>
                <span class="near__km">{{ formatKm(n.distance_km) }}</span>
              </button>
            </li>
          </ul>
          <p v-else class="muted">{{ $t('carrier.fuel.drawer.nearby_none') }}</p>
        </section>

        <p class="source">{{ $t('carrier.fuel.source') }}</p>
      </div>
    </div>
  </el-drawer>
</template>

<style scoped>
.fsd {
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
.head__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--tone-green-ico-bg);
  color: var(--tone-green-ico-fg);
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
  overflow-wrap: anywhere;
}
.head__sub {
  margin: 4px 0 0;
  font-size: 12px;
  color: var(--text-soft);
}
.none,
.head h2.none {
  color: var(--text-soft);
  font-weight: 500;
}
.close {
  display: grid;
  flex: none;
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
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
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
  font: 500 14px var(--font-sans);
  cursor: pointer;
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
.block {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.block h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.raw {
  margin: 0;
  font-size: 12px;
  color: var(--text-soft);
  overflow-wrap: anywhere;
}
.facts {
  display: grid;
  grid-template-columns: max-content 1fr;
  gap: 8px 16px;
  margin: 0;
  font-size: 13px;
}
.facts dt {
  color: var(--text-muted);
}
.facts dd {
  margin: 0;
  overflow-wrap: anywhere;
}
.mono {
  font-variant-numeric: tabular-nums;
}
.near {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.near button {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 8px 10px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}
.near button:hover {
  background: var(--nested-hover);
}
.near__icon {
  flex: none;
  color: var(--tone-green-ico-fg);
}
.near__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}
.near__main b {
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.near__km {
  flex: none;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.muted {
  margin: 0;
  color: var(--text-muted);
  font-size: 13px;
}
.source {
  margin: 0;
  font-size: 12px;
  color: var(--text-soft);
}
</style>

<style>
.fs-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 640px) {
  .fs-drawer {
    width: 100% !important;
  }
}
</style>
