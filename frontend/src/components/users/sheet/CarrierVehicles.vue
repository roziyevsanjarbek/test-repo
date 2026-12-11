<script setup lang="ts">
import { computed, toRef } from 'vue'
import { Van } from '@element-plus/icons-vue'
import type { CarrierDesk } from '@/api/carrierDesk'
import { useSectionLoad } from '@/composables/useSectionLoad'
import type { CarrierVehicle } from '@/types/users'

/** The carrier's trucks and who drives each one now. */
const props = defineProps<{ carrierId: number; desk: CarrierDesk }>()
const { data, loading, error } = useSectionLoad(
  toRef(props, 'carrierId'),
  (id) => props.desk.carriers.vehicles(id),
  [] as CarrierVehicle[],
)

const TONE: Record<CarrierVehicle['status'], 'success' | 'warning' | 'info' | 'danger'> = {
  active: 'success',
  repair: 'warning',
  inactive: 'info',
  sold: 'danger',
}
const counts = computed(() => ({
  driven: data.value.filter((v) => v.driver).length,
  repair: data.value.filter((v) => v.status === 'repair').length,
}))
const title = (v: CarrierVehicle) => [v.brand, v.model].filter(Boolean).join(' ')
</script>

<template>
  <section class="rs-card">
    <h3>
      {{ $t('users.sheet.sections.vehicles') }}
      <span v-if="data.length" class="rs-nav__count">{{ data.length }}</span>
    </h3>
    <el-skeleton v-if="loading && !data.length" :rows="4" animated />
    <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false" />
    <p v-else-if="!data.length" class="rs-muted">{{ $t('users.sheet.empty.vehicles') }}</p>

    <template v-else>
      <p class="veh-sum rs-muted">
        {{ $t('users.sheet.vehicles.driven') }}: <b>{{ counts.driven }}</b> ·
        {{ $t('users.sheet.vehicles.free') }}: <b>{{ data.length - counts.driven }}</b>
        <template v-if="counts.repair"> · {{ $t('users.sheet.vehicle_statuses.repair') }}: <b>{{ counts.repair }}</b></template>
      </p>
      <div class="vehs">
        <article v-for="v in data" :key="v.id" class="veh">
          <div class="veh__head">
            <span class="veh__icon"><el-icon :size="18"><Van /></el-icon></span>
            <span class="veh__plate">{{ v.plate_number }}</span>
            <el-tag :type="TONE[v.status]" size="small" effect="light">{{ $t(`users.sheet.vehicle_statuses.${v.status}`) }}</el-tag>
          </div>
          <p class="veh__title">
            {{ title(v) || '—' }}<template v-if="v.year"> · {{ v.year }}</template>
          </p>
          <p v-if="v.type" class="veh__type">{{ v.type }}</p>
          <p class="veh__driver">
            <template v-if="v.driver">
              {{ v.driver.name }}
            </template>
            <span v-else class="rs-muted">{{ $t('users.sheet.vehicles.no_driver') }}</span>
          </p>
        </article>
      </div>
    </template>
  </section>
</template>

<style scoped>
.veh-sum {
  margin: -4px 0 12px;
  font-size: 13px;
}
.veh-sum b {
  color: var(--text);
}
.vehs {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 10px;
}
.veh {
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid var(--border);
}
.veh__head {
  display: flex;
  align-items: center;
  gap: 8px;
}
.veh__icon {
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--surface-muted);
  color: var(--text-soft);
}
.veh__plate {
  flex: 1;
  font-family: var(--font-mono, ui-monospace, monospace);
  font-size: 14px;
  font-weight: 650;
  letter-spacing: 0.02em;
}
.veh p {
  margin: 6px 0 0;
}
.veh__title {
  font-size: 13.5px;
}
.veh__type {
  font-size: 12.5px;
  color: var(--text-muted);
}
.veh__driver {
  padding-top: 8px;
  border-top: 1px dashed var(--border);
  font-size: 13px;
}
</style>
