<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { lookupApi } from '@/api/carrier'
import type { City, TripLocationPayload } from '@/types/carrier'

/** Country + city (with its coordinates) + street address, as a trip's `from` / `to`. `noAddress` drops the street field. */
const props = defineProps<{ modelValue: TripLocationPayload | null; error?: string; noAddress?: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [value: TripLocationPayload | null] }>()

const UZBEKISTAN = 236
let countriesCache: { id: number; name: string }[] | null = null

const countries = ref<{ id: number; name: string }[]>([])
const countryId = ref<number>(props.modelValue?.country_id ?? UZBEKISTAN)
const cities = ref<City[]>([])
const loading = ref(false)
const cityId = ref<number | null>(props.modelValue?.city_id ?? null)
const address = ref(props.modelValue?.address ?? '')

onMounted(async () => {
  countries.value = countriesCache ??= await lookupApi.countries().catch(() => [])
  await loadCities()
})

async function loadCities(search?: string): Promise<void> {
  loading.value = true
  try {
    cities.value = await lookupApi.cities(countryId.value, search)
  } catch {
    cities.value = []
  } finally {
    loading.value = false
  }
}

watch(countryId, () => {
  cityId.value = null
  loadCities()
})

const city = computed(() => cities.value.find((c) => c.id === cityId.value) ?? null)

watch([cityId, address], () => {
  const c = city.value
  if (!c || c.latitude == null || c.longitude == null) {
    if (!cityId.value) emit('update:modelValue', null)
    return
  }
  emit('update:modelValue', {
    country_id: countryId.value,
    state_id: c.state_id,
    city_id: c.id,
    address: address.value.trim() || null,
    latitude: Number(c.latitude),
    longitude: Number(c.longitude),
  })
})
</script>

<template>
  <div class="picker" :class="{ 'picker--error': error }">
    <el-select v-model="countryId" filterable class="picker__country" :aria-label="$t('carrier.trips.dialog.country')">
      <el-option v-for="c in countries" :key="c.id" :value="c.id" :label="c.name" />
    </el-select>
    <el-select
      v-model="cityId"
      filterable
      remote
      :remote-method="(q: string) => loadCities(q || undefined)"
      :loading="loading"
      :placeholder="$t('carrier.trips.dialog.city_ph')"
      class="picker__city"
    >
      <el-option v-for="c in cities" :key="c.id" :value="c.id" :label="c.name" />
    </el-select>
    <el-input v-if="!noAddress" v-model="address" :placeholder="$t('carrier.trips.dialog.address_ph')" maxlength="500" class="picker__address" />
    <p v-if="error" class="picker__err">{{ error }}</p>
  </div>
</template>

<style scoped>
.picker {
  display: grid;
  grid-template-columns: 150px 1fr;
  gap: 8px;
  width: 100%;
}
.picker__address {
  grid-column: 1 / -1;
}
.picker__err {
  grid-column: 1 / -1;
  margin: -2px 0 0;
  color: var(--el-color-danger);
  font-size: 12px;
}
.picker--error :deep(.picker__city .el-select__wrapper) {
  box-shadow: 0 0 0 1px var(--el-color-danger) inset;
}
@media (max-width: 560px) {
  .picker {
    grid-template-columns: 1fr;
  }
}
</style>
