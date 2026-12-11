<script setup lang="ts">
import type { FuelGroup } from '@/types/carrier'
import { FUEL_COLOR } from './fuel'

/** Fuel groups a station sells, as small labelled chips; a dash when OSM doesn't say. */
withDefaults(defineProps<{ fuels: FuelGroup[]; size?: 'sm' | 'md' }>(), { size: 'sm' })
</script>

<template>
  <span v-if="fuels.length" class="fb" :class="`fb--${size}`">
    <span v-for="f in fuels" :key="f" class="fb__chip"><i :style="{ background: FUEL_COLOR[f] }" />{{ $t(`carrier.fuel.groups.${f}`) }}</span>
  </span>
  <span v-else class="fb__none">{{ $t('carrier.fuel.no_fuel_info') }}</span>
</template>

<style scoped>
.fb {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 4px;
}
.fb__chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 22px;
  padding: 0 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 500;
  white-space: nowrap;
}
.fb--md .fb__chip {
  height: 26px;
  padding: 0 10px;
  font-size: 12px;
}
.fb__chip i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}
.fb--md .fb__chip i {
  width: 9px;
  height: 9px;
}
.fb__none {
  font-size: 12px;
  color: var(--text-soft);
}
</style>
