<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, EditPen, Plus, Refresh } from '@element-plus/icons-vue'
import { parseApiError } from '@/api/errors'
import type { CarrierDesk } from '@/api/carrierDesk'
import { CARRIER_MENU } from '@/config/carrierMenu'
import { CARRIER_FEATURES } from '@/config/carrierFeatures'
import { tr } from '@/i18n'
import type { CarrierPackage } from '@/types/users'

/**
 * Packages: which carrier panel pages each one opens (the future tariff plans).
 * Shared by both admin panels: each passes its own API client and permission;
 * the default slot sits under the heading (a note of the panel's own).
 */
const props = defineProps<{ desk: CarrierDesk; canEdit: boolean }>()
const { t } = useI18n()

const packages = ref<CarrierPackage[]>([])
const features = ref<string[]>([...CARRIER_FEATURES])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const list = await props.desk.packages.list()
    packages.value = list.packages
    features.value = list.features
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)

/** The carrier menu groups, limited to switchable pages, in menu order. */
const groups = computed(() =>
  CARRIER_MENU.map((g) => ({ key: g.key, items: g.items.map((i) => i.key).filter((k) => features.value.includes(k)) })).filter(
    (g) => g.items.length,
  ),
)
const featureLabel = (key: string) => t(`carrier.menu.${key}`)

/* ---------- create / edit ---------- */
const dialogOpen = ref(false)
const editing = ref<CarrierPackage | null>(null)
const saving = ref(false)
const form = reactive({ name: '', description: '', features: [] as string[], is_default: false })
const fieldErrors = ref<Record<string, string>>({})

function openDialog(pkg: CarrierPackage | null): void {
  editing.value = pkg
  form.name = pkg?.name ?? ''
  form.description = pkg?.description ?? ''
  form.features = [...(pkg?.features ?? [])]
  form.is_default = pkg?.is_default ?? false
  fieldErrors.value = {}
  dialogOpen.value = true
}

function toggleGroup(items: string[], on: boolean): void {
  const rest = form.features.filter((f) => !items.includes(f))
  form.features = on ? [...rest, ...items] : rest
}
const groupState = (items: string[]) => {
  const n = items.filter((f) => form.features.includes(f)).length
  return { all: n === items.length, some: n > 0 && n < items.length }
}

async function save(): Promise<void> {
  saving.value = true
  fieldErrors.value = {}
  const payload = {
    name: form.name.trim(),
    description: form.description.trim() || null,
    // Catalogue order, so the API and the cards list pages the same way.
    features: features.value.filter((f) => form.features.includes(f)),
    is_default: form.is_default,
  }
  try {
    if (editing.value) await props.desk.packages.update(editing.value.id, payload)
    else await props.desk.packages.create(payload)
    ElMessage.success(t(editing.value ? 'carrier_packages.done.updated' : 'carrier_packages.done.created'))
    dialogOpen.value = false
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    fieldErrors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k.split('.')[0], tr(v)]))
    if (!Object.keys(parsed.fields).length) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

async function remove(pkg: CarrierPackage): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier_packages.delete_text', { name: pkg.name }), t('carrier_packages.delete_title'), {
      confirmButtonText: t('access.roles.delete'),
      cancelButtonText: t('common.cancel'),
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await props.desk.packages.remove(pkg.id)
    ElMessage.success(t('carrier_packages.done.deleted'))
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}
</script>

<template>
  <div class="page">
    <section class="head">
      <div>
        <h2 class="head__title">{{ $t('carrier_packages.title') }}</h2>
        <p class="head__sub">{{ $t('carrier_packages.subtitle') }}</p>
      </div>
      <div class="head__tools">
        <el-tooltip :content="$t('common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
        <el-button v-if="canEdit" type="primary" :icon="Plus" @click="openDialog(null)">{{ $t('carrier_packages.add') }}</el-button>
      </div>
    </section>

    <slot />

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-loading="loading" class="grid">
      <article v-for="p in packages" :key="p.id" class="pkg" :class="{ 'is-default': p.is_default }">
        <header class="pkg__head">
          <div class="pkg__title">
            <b>{{ p.name }}</b>
            <el-tag v-if="p.is_default" size="small" effect="dark" round>{{ $t('carrier_packages.default_tag') }}</el-tag>
          </div>
          <div v-if="canEdit" class="pkg__tools">
            <el-tooltip :content="$t('carrier_packages.edit_title')">
              <el-button :icon="EditPen" circle size="small" @click="openDialog(p)" />
            </el-tooltip>
            <el-tooltip v-if="!p.is_default" :content="$t('carrier_packages.delete_title')">
              <el-button :icon="Delete" circle size="small" class="danger" @click="remove(p)" />
            </el-tooltip>
          </div>
        </header>
        <p v-if="p.description" class="pkg__desc">{{ p.description }}</p>
        <p class="pkg__meta">
          {{ $t('carrier_packages.pages_count', { n: p.features.length, total: features.length }) }}
          · {{ $t('carrier_packages.carriers_count', { n: p.carriers_count ?? 0 }) }}
        </p>
        <div class="pkg__chips">
          <span v-for="f in features" :key="f" class="chip" :class="{ 'is-off': !p.features.includes(f) }">{{ featureLabel(f) }}</span>
        </div>
      </article>
      <p v-if="!loading && !packages.length && !error" class="empty">{{ $t('carrier_packages.empty') }}</p>
    </div>

    <el-dialog
      v-model="dialogOpen"
      :title="$t(editing ? 'carrier_packages.edit_title' : 'carrier_packages.new_title')"
      width="560px"
      align-center
      destroy-on-close
    >
      <el-form label-position="top" @submit.prevent="save">
        <el-form-item :label="$t('carrier_packages.fields.name')" :error="fieldErrors.name" required>
          <el-input v-model="form.name" maxlength="100" />
        </el-form-item>
        <el-form-item :label="$t('carrier_packages.fields.description')" :error="fieldErrors.description">
          <el-input v-model="form.description" maxlength="255" />
        </el-form-item>
        <el-form-item :error="fieldErrors.is_default">
          <div class="default-row">
            <el-switch v-model="form.is_default" :disabled="editing?.is_default" />
            <div>
              <b>{{ $t('carrier_packages.fields.is_default') }}</b>
              <p>{{ $t(editing?.is_default ? 'carrier_packages.default_locked' : 'carrier_packages.default_hint') }}</p>
            </div>
          </div>
        </el-form-item>
        <el-form-item :label="$t('carrier_packages.fields.features')" :error="fieldErrors.features">
          <div class="groups">
            <div v-for="g in groups" :key="g.key" class="group">
              <el-checkbox
                :model-value="groupState(g.items).all"
                :indeterminate="groupState(g.items).some"
                class="group__title"
                @update:model-value="toggleGroup(g.items, Boolean($event))"
              >
                {{ $t(`carrier.menu_groups.${g.key}`) }}
              </el-checkbox>
              <el-checkbox-group v-model="form.features" class="group__items">
                <el-checkbox v-for="f in g.items" :key="f" :value="f">{{ featureLabel(f) }}</el-checkbox>
              </el-checkbox-group>
            </div>
          </div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogOpen = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="saving" :disabled="!form.name.trim()" @click="save">{{ $t('users.access.save') }}</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.page {
  max-width: 1100px;
  margin: 0 auto;
}
.head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
}
.head__title {
  margin: 0;
  font: 800 22px var(--font-display);
}
.head__sub {
  max-width: 640px;
  margin: 6px 0 0;
  color: var(--text-muted);
}
.head__tools {
  display: flex;
  align-items: center;
  gap: 10px;
}
.head__tools .el-button + .el-button {
  margin-left: 0;
}
.block {
  margin-bottom: 16px;
}
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 16px;
  min-height: 120px;
}
.pkg {
  padding: 18px;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-sm);
}
.pkg.is-default {
  border-color: var(--el-color-primary);
}
.pkg__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}
.pkg__title {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.pkg__title b {
  font-size: 17px;
  font-weight: 700;
}
.pkg__tools {
  display: flex;
  gap: 6px;
}
.pkg__tools .el-button + .el-button {
  margin-left: 0;
}
.danger:hover {
  color: var(--el-color-danger);
  border-color: var(--el-color-danger);
}
.pkg__desc {
  margin: 8px 0 0;
  color: var(--text-muted);
}
.pkg__meta {
  margin: 10px 0 12px;
  font-size: 13px;
  color: var(--text-soft);
}
.pkg__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chip {
  padding: 3px 10px;
  border-radius: 999px;
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: 12.5px;
  font-weight: 500;
}
.chip.is-off {
  background: var(--surface-muted);
  color: var(--text-soft);
  text-decoration: line-through;
}
.empty {
  color: var(--text-soft);
}
.default-row {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  line-height: 1.4;
}
.default-row p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--text-muted);
}
.groups {
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 100%;
}
.group {
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--surface-muted);
}
.group__title {
  font-weight: 700;
}
.group__items {
  display: flex;
  flex-wrap: wrap;
  gap: 0 4px;
  padding-left: 24px;
}
</style>
