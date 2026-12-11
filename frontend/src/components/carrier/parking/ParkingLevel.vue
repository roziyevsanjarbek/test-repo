<script setup lang="ts">
/**
 * A 0-5 level as five small segments plus "3/5". Security is blue, comfort
 * amber; "not rated" is written out rather than shown as an empty bar.
 */
withDefaults(defineProps<{ level: number | null; kind: 'security' | 'comfort'; label?: boolean }>(), { label: true })
</script>

<template>
  <span v-if="level !== null" class="pl" :class="`pl--${kind}`" :title="$t(`carrier.parking.level.${kind}`) + `: ${level}/5`">
    <span class="pl__bar" aria-hidden="true"><i v-for="n in 5" :key="n" :class="{ on: n <= level }" /></span>
    <b v-if="label" class="pl__num">{{ level }}/5</b>
  </span>
  <span v-else class="pl__none">{{ $t('carrier.parking.level.none') }}</span>
</template>

<style scoped>
.pl {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
}
.pl__bar {
  display: inline-flex;
  gap: 2px;
}
.pl__bar i {
  width: 8px;
  height: 8px;
  border-radius: 2px;
  background: var(--track);
}
.pl--security .pl__bar i.on {
  background: var(--tone-blue-ico-fg);
}
.pl--comfort .pl__bar i.on {
  background: var(--tone-amber-ico-fg);
}
.pl__num {
  font-size: 12px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.pl__none {
  font-size: 12px;
  color: var(--text-soft);
  white-space: nowrap;
}
</style>
