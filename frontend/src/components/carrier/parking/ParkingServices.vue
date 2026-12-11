<script setup lang="ts">
import { computed } from 'vue'
import type { ParkingService } from '@/types/carrier'
import { SERVICE_ICON } from './parking'

/**
 * Services of one parking. `compact` shows icons only (with a tooltip) and
 * cuts the row at `max`, for table cells; otherwise labelled chips.
 */
const props = withDefaults(defineProps<{ services: ParkingService[]; compact?: boolean; max?: number }>(), { compact: false, max: 6 })
const shown = computed(() => (props.compact ? props.services.slice(0, props.max) : props.services))
const more = computed(() => props.services.length - shown.value.length)
</script>

<template>
  <span v-if="services.length" class="ps" :class="{ 'ps--compact': compact }">
    <template v-if="compact">
      <el-tooltip v-for="s in shown" :key="s" :content="$t(`carrier.parking.services.${s}`)" placement="top" :show-after="200">
        <span class="ps__ico" :aria-label="$t(`carrier.parking.services.${s}`)"><el-icon><component :is="SERVICE_ICON[s]" /></el-icon></span>
      </el-tooltip>
      <span v-if="more > 0" class="ps__more">+{{ more }}</span>
    </template>
    <span v-for="s in shown" v-else :key="s" class="ps__chip"><el-icon><component :is="SERVICE_ICON[s]" /></el-icon>{{ $t(`carrier.parking.services.${s}`) }}</span>
  </span>
  <span v-else class="ps__none">{{ $t('carrier.parking.no_services') }}</span>
</template>

<style scoped>
.ps {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 6px;
}
.ps--compact {
  flex-wrap: nowrap;
  align-items: center;
  gap: 4px;
}
.ps__ico {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 13px;
}
.ps__more {
  padding: 0 4px;
  font-size: 11px;
  font-weight: 600;
  color: var(--text-soft);
}
.ps__chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 26px;
  padding: 0 10px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  white-space: nowrap;
}
.ps__none {
  font-size: 12px;
  color: var(--text-soft);
}
</style>
