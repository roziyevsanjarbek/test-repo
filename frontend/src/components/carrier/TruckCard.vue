<script setup lang="ts">
import { computed } from 'vue'
import { Location, Odometer, Picture } from '@element-plus/icons-vue'
import type { TruckListing } from '@/types/carrier'
import { formatMoney } from '@/utils/date'
import { truckPlace } from '@/utils/truckMarket'

/** One truck for sale, as a grid card. The `head` slot sits over the photo (status, actions). */
const props = defineProps<{ listing: TruckListing }>()
defineEmits<{ open: [] }>()

const l = computed(() => props.listing)
const price = computed(() => formatMoney(l.value.price, l.value.currency?.code))
</script>

<template>
  <article class="truck" @click="$emit('open')">
    <div class="truck__photo">
      <img v-if="l.cover_url" :src="l.cover_url" :alt="`${l.brand} ${l.model}`" loading="lazy" />
      <div v-else class="truck__nophoto"><el-icon :size="30"><Picture /></el-icon></div>
      <div class="truck__head" @click.stop><slot name="head" /></div>
      <span v-if="l.media_count" class="truck__count"><el-icon><Picture /></el-icon>{{ l.media_count }}</span>
    </div>
    <div class="truck__body">
      <h3 class="truck__title">{{ l.brand }} {{ l.model }}</h3>
      <p class="truck__sub">{{ [l.year_manufactured, l.transport_type?.name].filter(Boolean).join(' · ') }}</p>
      <div class="truck__meta">
        <span><el-icon><Odometer /></el-icon>{{ formatMoney(l.mileage_km) }} km</span>
        <span><el-icon><Location /></el-icon>{{ truckPlace(l) }}</span>
      </div>
      <footer class="truck__foot">
        <b class="truck__price">{{ price }}</b>
        <span v-if="l.price_type === 'kelishiladi'" class="chip">{{ $t('carrier.truck.price_types.kelishiladi') }}</span>
        <span class="spacer" />
        <slot name="foot" />
      </footer>
    </div>
  </article>
</template>

<style scoped>
.truck {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.truck:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.truck__photo {
  position: relative;
  flex: none;
  overflow: hidden;
  aspect-ratio: 16 / 10;
  background: var(--surface-muted);
}
.truck__photo img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.truck__nophoto {
  display: grid;
  place-items: center;
  height: 100%;
  color: var(--text-soft);
}
.truck__head {
  position: absolute;
  inset: 10px 10px auto 10px;
  display: flex;
  align-items: center;
  gap: 4px;
}
.truck__head:empty {
  display: none;
}
.truck__count {
  position: absolute;
  right: 10px;
  bottom: 10px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  border-radius: 6px;
  background: rgb(17 24 39 / 0.65);
  color: #fff;
  font-size: 12px;
  font-weight: 500;
}
.truck__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
  padding: 14px 16px 16px;
}
.truck__title {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
  color: var(--text);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
html.dark .truck__title {
  color: #fff;
}
.truck__sub {
  margin: 0;
  font-size: 13px;
  color: var(--text-muted);
}
.truck__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 12px;
  font-size: 12px;
  color: var(--text-muted);
}
.truck__meta span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.truck__foot {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: auto;
  padding-top: 10px;
  border-top: 1px solid var(--border);
}
.truck__price {
  white-space: nowrap;
  font: 700 16px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .truck__price {
  color: #fff;
}
.chip {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
}

.spacer {
  flex: 1;
}
.truck__foot :slotted(*) {
  min-width: 0;
}
</style>
