<script setup lang="ts">
import { RECURRING_SERVICES, type VehicleServiceState } from '@/types/carrier'
import ServiceIcon from './ServiceIcon.vue'
import { agoText, dueText } from './service'

/** Oil / tires / inspection at a glance, plus a banner while the vehicle is in repair. */
defineProps<{ service: VehicleServiceState; compact?: boolean }>()
</script>

<template>
  <div class="strip" :class="{ 'strip--compact': compact }">
    <p v-if="service.repair.open" class="repair">
      <ServiceIcon type="repair" :size="22" />
      <span>
        <b>{{ $t('carrier.service.in_repair_days', { n: service.repair.open.days }) }}</b>
        <template v-if="service.repair.open.service_place"> · {{ service.repair.open.service_place }}</template>
      </span>
    </p>
    <ul class="cells">
      <li v-for="type in RECURRING_SERVICES" :key="type" class="cell" :class="service[type]?.due ? `cell--${service[type]!.due}` : ''">
        <span class="cell__label"><ServiceIcon :type="type" :size="20" />{{ $t(`carrier.service.short.${type}`) }}</span>
        <template v-if="service[type]">
          <span class="cell__value">{{ agoText(service[type]!.days_ago) }}</span>
          <span v-if="service[type]!.due" class="cell__due"><i />{{ dueText(service[type]!) || $t(`carrier.service.due.${service[type]!.due}`) }}</span>
        </template>
        <span v-else class="cell__value cell__value--none">{{ $t('carrier.service.never') }}</span>
      </li>
    </ul>
  </div>
</template>

<style scoped>
/* CRM: nested service cells; ok → green, soon → amber, overdue → red. */
.strip {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.repair {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  padding: 6px 10px;
  border-radius: 8px;
  background: var(--tone-violet-bg);
  color: var(--tone-violet-fg);
  font-size: 12px;
}
.repair b {
  font-weight: 600;
}
.cells {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  padding: 8px 9px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  transition: background-color 0.15s ease;
}
.cell__label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.cell__value {
  overflow: hidden;
  font-size: 13px;
  font-weight: 500;
  color: var(--text);
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cell__value--none {
  color: var(--text-soft);
}
.cell__due {
  display: flex;
  align-items: baseline;
  gap: 5px;
  font-size: 11px;
  line-height: 1.35;
  color: var(--text-muted);
}
.cell__due i {
  flex: none;
  align-self: center;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--tone-green-ico-fg);
}
.cell--soon {
  border-color: color-mix(in srgb, var(--tone-amber-ico-fg) 45%, transparent);
}
.cell--soon .cell__due {
  color: var(--warn-text);
}
.cell--soon .cell__due i {
  background: var(--tone-amber-ico-fg);
}
.cell--overdue {
  border-color: color-mix(in srgb, var(--tone-red-ico-fg) 45%, transparent);
}
.cell--overdue .cell__due {
  color: var(--tone-red-ico-fg);
  font-weight: 500;
}
.cell--overdue .cell__due i {
  background: var(--tone-red-ico-fg);
}
.strip--compact .cell {
  padding: 6px 8px;
}
</style>
