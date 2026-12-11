<script setup lang="ts">
import { ref, watch } from 'vue'
import { rentalsApi } from '@/api/carrier'
import type { VehicleRental } from '@/types/carrier'
import { formatDate } from '@/utils/date'
import { formatMonths, initials, monthsBetween } from '@/utils/carrier'

/** Who drove this vehicle and when — the "Drivers" section of the vehicle sheet. */
const props = defineProps<{ vehicleId: number }>()

const items = ref<VehicleRental[]>([])
const loading = ref(false)

watch(
  () => props.vehicleId,
  async (id) => {
    loading.value = true
    try {
      items.value = (await rentalsApi.list({ vehicle_id: id, per_page: 100 })).items
    } catch {
      items.value = []
    } finally {
      loading.value = false
    }
  },
  { immediate: true },
)

const duration = (r: VehicleRental) =>
  r.started_at ? formatMonths(monthsBetween(new Date(r.started_at), r.ended_at ? new Date(r.ended_at) : new Date())) : ''
</script>

<template>
  <div>
    <el-skeleton v-if="loading" :rows="4" animated />
    <el-empty v-else-if="!items.length" :description="$t('carrier.vehicles.history.empty')" :image-size="80" />
    <ol v-else class="list">
      <li v-for="r in items" :key="r.id" class="item" :class="`item--${r.status}`">
        <span class="avatar">
          <img v-if="r.driver?.avatar?.url" :src="r.driver.avatar.url" alt="" />
          <template v-else>{{ initials(r.driver?.fio) }}</template>
        </span>
        <div class="item__main">
          <b>{{ r.driver?.fio ?? `#${r.driver_id}` }}</b>
          <span>
            {{ formatDate(r.started_at) }} → {{ r.ended_at ? formatDate(r.ended_at) : r.status === 'active' ? $t('carrier.vehicles.history.now') : '—' }}
            <template v-if="duration(r)"> · {{ duration(r) }}</template>
          </span>
          <span v-if="r.notes" class="notes">{{ r.notes }}</span>
        </div>
        <span class="tag">{{ $t(`carrier.vehicles.history.status.${r.status}`) }}</span>
      </li>
    </ol>
  </div>
</template>

<style scoped>
.list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
}
.item + .item {
  border-top: 1px solid var(--border);
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 38px;
  height: 38px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 13px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.item__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
}
.item__main b {
  font-weight: 500;
}
.item__main span {
  font-size: 12px;
  color: var(--text-muted);
}
.notes {
  font-style: italic;
}
/* status: soft badge */
.tag {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.item--active .tag {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.item--cancelled .tag {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
</style>
