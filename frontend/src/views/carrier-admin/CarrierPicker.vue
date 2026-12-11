<script setup lang="ts">
import { computed, ref } from 'vue'
import { carrierAdminDesk } from '@/api/carrierAdmin'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'

/**
 * Picks one carrier or several by name. Searching needs carriers.view; an
 * admin without it types carrier ids instead.
 */
const props = defineProps<{ modelValue: number | number[] | null; multiple?: boolean; placeholder?: string }>()
const emit = defineEmits<{ 'update:modelValue': [value: number | number[] | null] }>()

const { can } = useCarrierAdminPermissions()
const canSearch = computed(() => can('carriers.view'))

const options = ref<{ value: number; label: string }[]>([])
const known = new Map<number, string>()
const loading = ref(false)

async function search(term: string): Promise<void> {
  if (!canSearch.value) return
  loading.value = true
  try {
    const page = await carrierAdminDesk.carriers.list({ search: term.trim() || undefined, per_page: 20 })
    for (const c of page.items) known.set(c.id, c.company_name || `#${c.id}`)
    options.value = page.items.map((c) => ({ value: c.id, label: `${c.company_name || '—'} · #${c.id}` }))
  } catch {
    options.value = []
  } finally {
    loading.value = false
  }
}

// Ids typed by hand (no carriers.view) arrive as strings.
function update(value: unknown): void {
  const toId = (v: unknown) => Number(String(v).replace(/\D/g, '')) || null
  if (props.multiple) emit('update:modelValue', ((value as unknown[]) ?? []).map(toId).filter((v): v is number => v !== null))
  else emit('update:modelValue', value === '' || value == null ? null : toId(value))
}

const label = (id: number) => known.get(id) ?? `#${id}`
</script>

<template>
  <el-select
    :model-value="modelValue ?? (multiple ? [] : undefined)"
    :multiple="multiple"
    filterable
    clearable
    :remote="canSearch"
    :remote-method="search"
    :allow-create="!canSearch"
    :default-first-option="!canSearch"
    :loading="loading"
    :placeholder="placeholder ?? $t(canSearch ? 'carrier_admin.picker.search' : 'carrier_admin.picker.by_id')"
    class="picker"
    @visible-change="(open: boolean) => open && canSearch && !options.length && search('')"
    @update:model-value="update"
  >
    <el-option v-for="o in options" :key="o.value" :value="o.value" :label="o.label" />
    <template #label="{ value }">{{ label(Number(value)) }}</template>
  </el-select>
</template>

<style scoped>
.picker {
  width: 100%;
}
</style>
