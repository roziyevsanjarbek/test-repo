<script setup lang="ts">
import { computed } from 'vue'
import { splitPlate } from '@/utils/carrier'

const props = withDefaults(defineProps<{ plate: string; size?: 'sm' | 'md' | 'lg' }>(), { size: 'md' })
const parts = computed(() => splitPlate(props.plate))
</script>

<template>
  <span class="plate" :class="`plate--${size}`" :title="plate">
    <template v-if="parts.region">
      <span class="plate__region">{{ parts.region }}</span>
      <span class="plate__rest">{{ parts.rest }}</span>
    </template>
    <span v-else class="plate__rest">{{ parts.rest }}</span>
    <span class="plate__flag" aria-hidden="true"><i /><i /><i /><b>UZ</b></span>
  </span>
</template>

<style scoped>
.plate {
  --h: 30px;
  display: inline-flex;
  align-items: stretch;
  height: var(--h);
  border: 2px solid #111827;
  border-radius: 6px;
  background: #fff;
  color: #111827;
  font: 700 calc(var(--h) * 0.52) / 1 'Roboto Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
  letter-spacing: 0.04em;
  white-space: nowrap;
  overflow: hidden;
}
.plate--sm {
  --h: 24px;
  border-width: 1.5px;
}
.plate--lg {
  --h: 40px;
}
.plate__region {
  display: grid;
  place-items: center;
  padding: 0 calc(var(--h) * 0.22);
  border-right: 2px solid #111827;
}
.plate__rest {
  display: grid;
  place-items: center;
  padding: 0 calc(var(--h) * 0.28);
}
.plate__flag {
  display: flex;
  flex-direction: column;
  justify-content: center;
  width: calc(var(--h) * 0.62);
  padding: 2px 3px 2px 0;
  gap: 1px;
}
.plate__flag i {
  display: block;
  height: calc(var(--h) * 0.1);
  border-radius: 1px;
}
.plate__flag i:nth-child(1) {
  background: #0099b5;
}
.plate__flag i:nth-child(2) {
  background: #fff;
  outline: 1px solid #ce1126;
}
.plate__flag i:nth-child(3) {
  background: #1eb53a;
}
.plate__flag b {
  margin-top: 1px;
  font: 800 calc(var(--h) * 0.24) / 1 var(--font-sans);
  color: #0b4ea2;
  text-align: center;
}
</style>
