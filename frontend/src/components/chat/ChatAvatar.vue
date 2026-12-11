<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { initials } from '@/utils/carrier'

/** A round photo, or the name's initials on a colour picked from the name. */
const props = withDefaults(defineProps<{ name?: string | null; url?: string | null; size?: number }>(), { name: null, url: null, size: 44 })

const broken = ref(false)
watch(() => props.url, () => (broken.value = false))

const PALETTE = ['#3a6ff8', '#059669', '#d97706', '#db2777', '#7c3aed', '#0891b2', '#dc2626']
const color = computed(() => {
  let h = 0
  for (const ch of props.name ?? '') h = (h * 31 + ch.charCodeAt(0)) >>> 0
  return PALETTE[h % PALETTE.length]
})
</script>

<template>
  <span class="avatar" :style="{ width: `${size}px`, height: `${size}px`, fontSize: `${Math.round(size * 0.36)}px`, background: url && !broken ? undefined : color }">
    <img v-if="url && !broken" :src="url" alt="" @error="broken = true" />
    <template v-else>{{ initials(name) }}</template>
    <slot />
  </span>
</template>

<style scoped>
.avatar {
  position: relative;
  display: inline-grid;
  flex: none;
  place-items: center;
  border-radius: 50%;
  background: var(--surface-muted);
  color: #fff;
  font-weight: 700;
}
.avatar img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}
</style>
