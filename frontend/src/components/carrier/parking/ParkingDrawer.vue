<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Close, Guide, Link, Location, MapLocation, Message, Phone, RefreshRight } from '@element-plus/icons-vue'
import { parkingsApi } from '@/api/carrier'
import { countryName } from '@/components/carrier/checkpoints/load'
import { formatKm } from '@/components/carrier/fuel/fuel'
import type { ParkingDetail } from '@/types/carrier'
import { formatDate } from '@/utils/date'
import ParkingLevel from './ParkingLevel.vue'
import ParkingServices from './ParkingServices.vue'
import { tariffText, websiteUrl } from './parking'

/** One parking: levels, services, price, owner contacts, place and the parkings around it. */
const props = defineProps<{ id: number | null }>()
const emit = defineEmits<{ close: []; open: [id: number]; show: [lat: number, lng: number] }>()
const { locale } = useI18n()

const d = ref<ParkingDetail | null>(null)
const loading = ref(false)
const failed = ref(false)

async function load(): Promise<void> {
  if (props.id === null) return
  loading.value = true
  failed.value = false
  try {
    d.value = await parkingsApi.get(props.id)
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

const country = computed(() => countryName(d.value?.country?.code, locale.value, d.value?.country?.name))
const coords = computed(() => (d.value ? `${d.value.latitude.toFixed(5)}, ${d.value.longitude.toFixed(5)}` : ''))
const routeUrl = computed(() => (d.value ? `https://www.google.com/maps/dir/?api=1&destination=${d.value.latitude},${d.value.longitude}` : '#'))
const hourly = computed(() => (d.value ? tariffText(d.value.tariff.hour, d.value.tariff.currency) : null))
const daily = computed(() => (d.value ? tariffText(d.value.tariff.day, d.value.tariff.currency) : null))
const hasContacts = computed(() => !!(d.value && (d.value.contacts.phone || d.value.contacts.email || d.value.contacts.website)))
const telHref = (phone: string) => `tel:${phone.replace(/[^\d+]/g, '')}`
</script>

<template>
  <el-drawer :model-value="id !== null" size="560px" :with-header="false" class="pk-drawer" @close="emit('close')">
    <div class="pkd">
      <header class="head">
        <span class="head__icon" aria-hidden="true">P</span>
        <div class="head__main">
          <p class="head__country">
            <img v-if="d?.country?.flag" :src="d.country.flag" alt="" class="flag" />
            <span>{{ d ? country : '…' }}</span>
            <span v-if="d?.road" class="head__road">{{ d.road }}</span>
          </p>
          <h2>{{ d ? d.name : '…' }}</h2>
          <p v-if="d?.company" class="head__sub">{{ d.company }}</p>
        </div>
        <button type="button" class="close" :aria-label="$t('carrier.parking.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
      </header>

      <el-skeleton v-if="loading && !d" :rows="8" animated class="body" />
      <div v-else-if="failed" class="body failed">
        <p>{{ $t('carrier.parking.error') }}</p>
        <el-button :icon="RefreshRight" @click="load">{{ $t('carrier.parking.retry') }}</el-button>
      </div>

      <div v-else-if="d" class="body">
        <div class="actions">
          <a :href="routeUrl" target="_blank" rel="noopener" class="btn btn--primary"><el-icon><Guide /></el-icon>{{ $t('carrier.parking.drawer.route') }}</a>
          <button type="button" class="btn" @click="emit('show', d.latitude, d.longitude)"><el-icon><MapLocation /></el-icon>{{ $t('carrier.parking.drawer.show_on_map') }}</button>
          <a v-if="d.contacts.phone" :href="telHref(d.contacts.phone)" class="btn"><el-icon><Phone /></el-icon>{{ $t('carrier.parking.drawer.call') }}</a>
        </div>

        <!-- levels + key facts -->
        <section class="tiles">
          <div class="tile">
            <span class="tile__label">{{ $t('carrier.parking.level.security') }}</span>
            <ParkingLevel :level="d.security_level" kind="security" />
          </div>
          <div class="tile">
            <span class="tile__label">{{ $t('carrier.parking.level.comfort') }}</span>
            <ParkingLevel :level="d.comfort_level" kind="comfort" />
          </div>
          <div class="tile">
            <span class="tile__label">{{ $t('carrier.parking.drawer.slots') }}</span>
            <b class="tile__value">{{ d.slots ?? '—' }}</b>
          </div>
        </section>
        <p class="assess">
          <span class="crm-badge" :class="d.assessment === 'certified' ? 'crm-badge--green' : d.assessment ? 'crm-badge--blue' : ''">
            {{ $t(`carrier.parking.assessment.${d.assessment ?? 'none'}`) }}
          </span>
          <span>{{ $t(`carrier.parking.assessment.${d.assessment ?? 'none'}_hint`) }}</span>
        </p>

        <section class="block">
          <h3>{{ $t('carrier.parking.drawer.services') }}</h3>
          <ParkingServices :services="d.services" />
        </section>

        <section class="block">
          <h3>{{ $t('carrier.parking.drawer.price') }}</h3>
          <dl v-if="hourly || daily" class="facts">
            <template v-if="hourly">
              <dt>{{ $t('carrier.parking.drawer.per_hour') }}</dt>
              <dd>{{ hourly }}</dd>
            </template>
            <template v-if="daily">
              <dt>{{ $t('carrier.parking.drawer.per_day') }}</dt>
              <dd>{{ daily }}</dd>
            </template>
          </dl>
          <p v-else class="muted">{{ $t('carrier.parking.drawer.no_price') }}</p>
        </section>

        <section class="block">
          <h3>{{ $t('carrier.parking.drawer.contacts') }}</h3>
          <ul v-if="hasContacts" class="contacts">
            <li v-if="d.contacts.phone"><el-icon><Phone /></el-icon><a :href="telHref(d.contacts.phone)">{{ d.contacts.phone }}</a></li>
            <li v-if="d.contacts.email"><el-icon><Message /></el-icon><a :href="`mailto:${d.contacts.email}`">{{ d.contacts.email }}</a></li>
            <li v-if="d.contacts.website"><el-icon><Link /></el-icon><a :href="websiteUrl(d.contacts.website)" target="_blank" rel="noopener nofollow">{{ d.contacts.website }}</a></li>
          </ul>
          <p v-else class="muted">{{ $t('carrier.parking.drawer.no_contacts') }}</p>
        </section>

        <section class="block">
          <h3>{{ $t('carrier.parking.drawer.place') }}</h3>
          <dl class="facts">
            <dt>{{ $t('carrier.parking.drawer.address') }}</dt>
            <dd>{{ [d.address, d.zip].filter(Boolean).join(', ') || $t('carrier.parking.drawer.not_given') }}</dd>
            <template v-if="d.nearest_town">
              <dt>{{ $t('carrier.parking.drawer.town') }}</dt>
              <dd>{{ d.nearest_town }}</dd>
            </template>
            <template v-if="d.road">
              <dt>{{ $t('carrier.parking.drawer.road') }}</dt>
              <dd>{{ d.road }}</dd>
            </template>
            <dt>{{ $t('carrier.parking.drawer.coords') }}</dt>
            <dd class="mono">{{ coords }}</dd>
            <dt>{{ $t('carrier.parking.drawer.synced') }}</dt>
            <dd>{{ formatDate(d.synced_at) }}</dd>
          </dl>
        </section>

        <section class="block">
          <h3>{{ $t('carrier.parking.drawer.nearby') }}</h3>
          <ul v-if="d.nearby.length" class="near">
            <li v-for="n in d.nearby" :key="n.id">
              <button type="button" @click="emit('open', n.id)">
                <el-icon class="near__icon"><Location /></el-icon>
                <span class="near__main">
                  <b>{{ n.name }}</b>
                  <ParkingServices :services="n.services" compact :max="7" />
                </span>
                <span class="near__km">{{ formatKm(n.distance_km) }}</span>
              </button>
            </li>
          </ul>
          <p v-else class="muted">{{ $t('carrier.parking.drawer.nearby_none') }}</p>
        </section>

        <p class="source">{{ $t('carrier.parking.source', { source: d.source }) }}</p>
      </div>
    </div>
  </el-drawer>
</template>

<style scoped>
.pkd {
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
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
  font: 800 18px/1 var(--font-sans);
}
.head__main {
  flex: 1;
  min-width: 0;
}
.head__country {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 0 0 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.head__road {
  padding: 0 6px;
  border-radius: 4px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 18px;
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
  text-decoration: none;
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
.tiles {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}
.tile {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.tile__label {
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.tile__value {
  font-size: 18px;
  font-weight: 600;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}
.assess {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: -2px 0 0;
  font-size: 12px;
  color: var(--text-muted);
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
.contacts {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: 13px;
}
.contacts li {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.contacts .el-icon {
  flex: none;
  color: var(--text-muted);
}
.contacts a {
  color: var(--accent-text);
  overflow-wrap: anywhere;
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
  color: var(--tone-blue-ico-fg);
}
.near__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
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
@media (max-width: 480px) {
  .tiles {
    grid-template-columns: 1fr 1fr;
  }
}
</style>

<style>
.pk-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 640px) {
  .pk-drawer {
    width: 100% !important;
  }
}
</style>
