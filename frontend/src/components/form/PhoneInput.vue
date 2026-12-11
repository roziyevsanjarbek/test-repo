<script setup lang="ts">
import { computed, ref, watch } from 'vue'

/** Dial codes of the countries the platform works in. KZ and RU share +7. */
const COUNTRIES = [
  { iso: 'UZ', dial: '+998' },
  { iso: 'KZ', dial: '+7' },
  { iso: 'RU', dial: '+7' },
  { iso: 'KG', dial: '+996' },
  { iso: 'TJ', dial: '+992' },
  { iso: 'TM', dial: '+993' },
  { iso: 'AZ', dial: '+994' },
  { iso: 'BY', dial: '+375' },
  { iso: 'AM', dial: '+374' },
  { iso: 'MD', dial: '+373' },
] as const

const model = defineModel<string>({ default: '' })
const props = withDefaults(defineProps<{ maxlength?: number }>(), { maxlength: 20 })

const iso = ref<string>('UZ')
const local = ref('')

const dial = computed(() => COUNTRIES.find((c) => c.iso === iso.value)!.dial)

// The model is either empty or "+<dial><digits>", which is what the backend stores.
watch([iso, local], () => {
  const digits = local.value.replace(/\D/g, '')
  model.value = digits ? `${dial.value}${digits}`.slice(0, props.maxlength) : ''
})

watch(
  model,
  (value) => {
    if (!value) local.value = ''
  },
  { immediate: true },
)
</script>

<template>
  <el-input v-model="local" class="phone" inputmode="tel" autocomplete="tel-national" placeholder="90 123 45 67">
    <template #prepend>
      <el-select v-model="iso" class="phone__code" :teleported="false">
        <el-option v-for="c in COUNTRIES" :key="c.iso" :value="c.iso" :label="`${c.iso} ${c.dial}`">
          <span class="opt"><b>{{ c.iso }}</b><span>{{ c.dial }}</span></span>
        </el-option>
      </el-select>
    </template>
  </el-input>
</template>

<style scoped>
.phone :deep(.el-input-group__prepend) {
  padding: 0;
  background: var(--surface-muted);
  box-shadow: 0 0 0 1px var(--el-border-color) inset;
}
/* Element Plus pulls a prepended select out by -20px on both sides; keep it inside its box. */
.phone .phone__code {
  width: 116px;
  margin: 0;
}
.phone__code :deep(.el-select__wrapper) {
  padding: 0 10px 0 12px;
  background: transparent;
  box-shadow: none !important;
  font-weight: 500;
}
.opt {
  display: flex;
  justify-content: space-between;
  gap: 16px;
}
.opt span {
  color: var(--text-soft);
}
</style>
