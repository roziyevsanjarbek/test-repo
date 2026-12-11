<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Clock, EditPen, MoreFilled, Tools, User, Van } from '@element-plus/icons-vue'
import RecordSheet, { type SheetSection } from '@/components/RecordSheet.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import VehicleRentalHistory from '@/components/carrier/VehicleRentalHistory.vue'
import ServiceStrip from '@/components/carrier/service/ServiceStrip.vue'
import VehicleServiceLog from '@/components/carrier/service/VehicleServiceLog.vue'
import { vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { Vehicle } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { initials, transportName } from '@/utils/carrier'

/**
 * One of the carrier's vehicles, opened in the wide sheet beside the list:
 * its details and driver, its service log and who drove it. The list does
 * the actions (edit, assign, release, delete) — the sheet asks for them with
 * `command` and is re-read when `version` changes.
 */
const props = defineProps<{ id: number | null; section: string; version: number; busy: boolean }>()
const emit = defineEmits<{ close: []; changed: []; command: [vehicle: Vehicle, command: string]; 'update:section': [key: string] }>()

const { t } = useI18n()

const vehicle = ref<Vehicle | null>(null)
const loading = ref(false)
const loadError = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const fresh = await vehiclesApi.show(id)
    if (props.id === id) vehicle.value = fresh
  } catch (e) {
    if (props.id !== id) return
    vehicle.value = null
    const parsed = parseApiError(e)
    loadError.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => [props.id, props.version] as const,
  ([id], before) => {
    if (id === null) return
    if (before?.[0] !== id) vehicle.value = null
    load(id)
  },
  { immediate: true },
)

const sections = computed<SheetSection[]>(() => [
  { key: 'overview', label: t('carrier.sheet.sections.overview'), icon: Van, group: 1 },
  { key: 'service', label: t('carrier.sheet.sections.service'), icon: Tools, group: 1 },
  { key: 'drivers', label: t('carrier.sheet.sections.drivers'), icon: Clock, group: 2 },
])

const title = computed(() => {
  const v = vehicle.value
  return v ? [v.brand, v.model].filter(Boolean).join(' ') || transportName(v.transport_type) : ''
})
const mileage = computed(() => {
  const m = vehicle.value?.mileage
  return m != null && Number(m) > 0 ? t('carrier.vehicles.km', { n: formatMoney(Math.round(Number(m))) }) : '—'
})
const serviceText = computed(() => {
  const s = vehicle.value?.service
  if (!s) return '—'
  if (s.repair.open) return t('carrier.sheet.tiles.in_repair')
  if (s.attention === 'overdue') return t('carrier.sheet.tiles.service_overdue')
  if (s.attention === 'soon') return t('carrier.sheet.tiles.service_soon')
  return t('carrier.sheet.tiles.service_ok')
})
const command = (cmd: string) => vehicle.value && emit('command', vehicle.value, cmd)
</script>

<template>
  <RecordSheet
    :open="id !== null"
    :eyebrow="$t('carrier.sheet.kinds.vehicle')"
    :title="title"
    :loading="loading"
    :error="loadError"
    :ready="!!vehicle"
    :sections="sections"
    :section="section"
    @update:section="emit('update:section', $event)"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="vs-avatar">
        <img v-if="vehicle?.transport_type?.image_url" :src="vehicle.transport_type.image_url" alt="" />
        <el-icon v-else :size="24"><Van /></el-icon>
      </span>
    </template>

    <template v-if="vehicle" #meta>
      <PlateBadge :plate="vehicle.plate_number" size="sm" />
      <span class="pill" :class="`pill--${vehicle.status}`"><i />{{ $t(`carrier.vehicles.status.${vehicle.status}`) }}</span>
      <span>{{ transportName(vehicle.transport_type) }}<template v-if="vehicle.year"> · {{ vehicle.year }}</template></span>
      <span v-if="!vehicle.is_available && vehicle.status === 'active'" class="warn">{{ $t('carrier.vehicles.unavailable') }}</span>
    </template>

    <template v-if="vehicle" #actions>
      <el-button :icon="EditPen" @click="command('edit')">{{ $t('carrier.vehicles.actions.edit') }}</el-button>
      <el-button v-if="vehicle.active_rental" :loading="busy" @click="command('release')">{{ $t('carrier.vehicles.actions.release') }}</el-button>
      <el-button v-else-if="vehicle.status === 'active'" type="primary" @click="command('assign')">{{ $t('carrier.vehicles.actions.assign') }}</el-button>
      <el-dropdown trigger="click" @command="command">
        <el-button :icon="MoreFilled" circle :loading="busy" />
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="delete" class="danger-item">{{ $t('carrier.vehicles.actions.delete') }}</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </template>

    <!-- overview: the figures, the details, the driver -->
    <template v-if="vehicle" #section-overview>
      <div class="rs-tiles">
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.status') }}</span>
          <b class="tile-small" :class="`tile--${vehicle.status}`">{{ $t(`carrier.vehicles.status.${vehicle.status}`) }}</b>
          <small>{{ $t('carrier.sheet.vehicle.added') }}: {{ formatDate(vehicle.created_at) }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.mileage') }}</span>
          <b class="tile-small">{{ mileage }}</b>
          <small>{{ $t('carrier.sheet.tiles.year') }}: {{ vehicle.year ?? '—' }}</small>
        </div>
        <button type="button" class="rs-tile tile-btn" @click="emit('update:section', 'service')">
          <span>{{ $t('carrier.sheet.tiles.service') }}</span>
          <b class="tile-small" :class="vehicle.service?.repair.open || vehicle.service?.attention === 'overdue' ? 'tile--bad' : vehicle.service?.attention === 'soon' ? 'tile--warn' : ''">
            {{ serviceText }}
          </b>
          <small>{{ $t('carrier.sheet.sections.service') }} →</small>
        </button>
        <button type="button" class="rs-tile tile-btn" @click="emit('update:section', 'drivers')">
          <span>{{ $t('carrier.sheet.tiles.driver') }}</span>
          <b class="tile-small">{{ vehicle.active_rental?.driver?.fio ?? $t('carrier.sheet.tiles.no_driver') }}</b>
          <small v-if="vehicle.active_rental">{{ $t('carrier.sheet.vehicle.since', { date: formatDate(vehicle.active_rental.started_at) }) }}</small>
          <small v-else>{{ $t('carrier.sheet.sections.drivers') }} →</small>
        </button>
      </div>

      <section v-if="vehicle.service" class="rs-card sec">
        <h3>{{ $t('carrier.sheet.tiles.service') }}</h3>
        <button type="button" class="strip-btn" @click="emit('update:section', 'service')">
          <ServiceStrip :service="vehicle.service" />
        </button>
      </section>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vehicle.facts') }}</h3>
        <dl class="rs-facts">
          <div><dt>{{ $t('carrier.sheet.vehicle.brand') }}</dt><dd>{{ [vehicle.brand, vehicle.model].filter(Boolean).join(' ') || '—' }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.vehicle.type') }}</dt><dd>{{ transportName(vehicle.transport_type) || '—' }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.tiles.year') }}</dt><dd>{{ vehicle.year ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.tiles.mileage') }}</dt><dd>{{ mileage }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.vehicle.vin') }}</dt><dd class="mono">{{ vehicle.vin || '—' }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.vehicle.added') }}</dt><dd>{{ formatDate(vehicle.created_at) }}</dd></div>
          <div v-if="vehicle.notes" class="wide"><dt>{{ $t('carrier.sheet.vehicle.notes') }}</dt><dd class="pre">{{ vehicle.notes }}</dd></div>
        </dl>
      </section>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vehicle.current_driver') }}</h3>
        <div v-if="vehicle.active_rental" class="driver">
          <span class="driver__avatar">
            <img v-if="vehicle.active_rental.driver?.avatar?.url" :src="vehicle.active_rental.driver.avatar.url" alt="" />
            <template v-else>{{ initials(vehicle.active_rental.driver?.fio) }}</template>
          </span>
          <div class="driver__who">
            <b>{{ vehicle.active_rental.driver?.fio }}</b>
            <span>{{ $t('carrier.vehicles.driver_since', { date: formatDate(vehicle.active_rental.started_at) }) }}</span>
          </div>
          <el-button :loading="busy" @click="command('release')">{{ $t('carrier.vehicles.actions.release') }}</el-button>
        </div>
        <div v-else class="driver driver--free">
          <span class="driver__avatar driver__avatar--empty"><el-icon><User /></el-icon></span>
          <div class="driver__who"><span>{{ $t('carrier.vehicles.free') }}</span></div>
          <el-button v-if="vehicle.status === 'active'" type="primary" plain @click="command('assign')">{{ $t('carrier.vehicles.actions.assign') }}</el-button>
        </div>
      </section>
    </template>

    <template v-if="vehicle" #section-service>
      <section class="rs-card">
        <VehicleServiceLog :vehicle-id="vehicle.id" @changed="emit('changed')" />
      </section>
    </template>

    <template v-if="vehicle" #section-drivers>
      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.sections.drivers') }}</h3>
        <VehicleRentalHistory :key="`${vehicle.id}-${version}`" :vehicle-id="vehicle.id" />
      </section>
    </template>
  </RecordSheet>
</template>

<style scoped>
.vs-avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 48px;
  height: 48px;
  overflow: hidden;
  border-radius: 14px;
  background: var(--brand-50);
  color: var(--accent-text);
}
.vs-avatar img {
  width: 80%;
  height: 80%;
  object-fit: contain;
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 9px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--active {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--repair {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.warn {
  color: var(--warn-text);
  font-weight: 500;
}
.sec > h3 {
  margin: 0 0 12px;
  font: 600 12px var(--font-sans);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.tile-btn {
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s ease;
}
.tile-btn:hover {
  border-color: var(--el-color-primary);
}
.rs-tile b.tile-small {
  font-size: 17px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.tile--active {
  color: var(--el-color-success);
}
.tile--repair,
.tile--warn {
  color: var(--el-color-warning);
}
.tile--bad {
  color: var(--el-color-danger);
}
.tile--inactive,
.tile--sold {
  color: var(--text-muted);
}
.strip-btn {
  display: block;
  width: 100%;
  padding: 0;
  border: 0;
  background: none;
  text-align: left;
  cursor: pointer;
}
.mono {
  font-family: var(--font-mono, monospace);
}
.pre {
  white-space: pre-wrap;
}
.wide {
  grid-column: 1 / -1;
}
.driver {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
}
.driver--free {
  border-style: dashed;
}
.driver__avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 40px;
  height: 40px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font-weight: 600;
}
.driver__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.driver__avatar--empty {
  background: var(--surface-muted);
  color: var(--text-muted);
}
.driver__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.driver__who b {
  font-weight: 600;
}
.driver__who span {
  font-size: 13px;
  color: var(--text-muted);
}
</style>
