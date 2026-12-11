<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { RefreshLeft } from '@element-plus/icons-vue'
import { parseApiError } from '@/api/errors'
import type { CarrierDesk } from '@/api/carrierDesk'
import { CARRIER_MENU } from '@/config/carrierMenu'
import { CARRIER_FEATURES } from '@/config/carrierFeatures'
import { tr } from '@/i18n'
import type { CarrierAccess, CarrierAccessLog, CarrierPackage } from '@/types/users'
import { formatDate } from '@/utils/date'

/**
 * Carrier card: which panel pages the carrier sees. A package gives a set of
 * pages; each page can then be switched on or off for this carrier alone.
 * Shared by both admin panels: each passes its own API client and permission.
 */
const props = defineProps<{ carrierId: number; desk: CarrierDesk; canEdit: boolean }>()

const { t } = useI18n()

/** 0 = no own package, follow the default one. */
const FOLLOW_DEFAULT = 0

const packages = ref<CarrierPackage[]>([])
const access = ref<CarrierAccess | null>(null)
const logs = ref<CarrierAccessLog[]>([])
const loading = ref(false)
const error = ref('')
const saving = ref(false)

const packageId = ref<number>(FOLLOW_DEFAULT)
const overrides = ref<Record<string, boolean>>({})

const defaultPackage = computed(() => packages.value.find((p) => p.is_default) ?? null)
const chosenPackage = computed(() =>
  packageId.value === FOLLOW_DEFAULT ? defaultPackage.value : packages.value.find((p) => p.id === packageId.value) ?? null,
)
/** Pages the chosen package gives; with no packages at all, every page. */
const base = computed<string[]>(() => chosenPackage.value?.features ?? [...CARRIER_FEATURES])

const isOn = (feature: string) => overrides.value[feature] ?? base.value.includes(feature)
const enabledCount = computed(() => CARRIER_FEATURES.filter(isOn).length)

/** The carrier menu, limited to switchable pages, so admins see the same groups the carrier does. */
const groups = computed(() =>
  CARRIER_MENU.map((g) => ({
    key: g.key,
    items: g.items.filter((i) => (CARRIER_FEATURES as readonly string[]).includes(i.key)).map((i) => i.key),
  })).filter((g) => g.items.length),
)

function toggle(feature: string, on: boolean): void {
  const next = { ...overrides.value }
  if (on === base.value.includes(feature)) delete next[feature]
  else next[feature] = on
  overrides.value = next
}

function resetFeature(feature: string): void {
  const next = { ...overrides.value }
  delete next[feature]
  overrides.value = next
}

// A different package: drop exceptions that now only repeat it.
watch(base, () => {
  overrides.value = Object.fromEntries(
    Object.entries(overrides.value).filter(([feature, on]) => on !== base.value.includes(feature)),
  )
})

const savedPackageId = computed(() => access.value?.package?.id ?? FOLLOW_DEFAULT)
const dirty = computed(() => {
  if (!access.value) return false
  if (packageId.value !== savedPackageId.value) return true
  const a = access.value.feature_overrides
  const b = overrides.value
  const keys = new Set([...Object.keys(a), ...Object.keys(b)])
  return [...keys].some((k) => a[k] !== b[k])
})

function fill(value: CarrierAccess): void {
  access.value = value
  packageId.value = value.package?.id ?? FOLLOW_DEFAULT
  overrides.value = { ...value.feature_overrides }
}

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const [list, current, history] = await Promise.all([
      props.desk.packages.list(),
      props.desk.access.show(props.carrierId),
      props.desk.access.logs(props.carrierId),
    ])
    packages.value = list.packages
    fill(current)
    logs.value = history.items
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}

watch(() => props.carrierId, load, { immediate: true })

async function save(): Promise<void> {
  saving.value = true
  try {
    fill(
      await props.desk.access.update(
        props.carrierId,
        packageId.value === FOLLOW_DEFAULT ? null : packageId.value,
        overrides.value,
      ),
    )
    logs.value = (await props.desk.access.logs(props.carrierId)).items
    ElMessage.success(t('users.access.saved'))
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

function discard(): void {
  if (access.value) fill(access.value)
}

const featureLabel = (key: string) => t(`carrier.menu.${key}`)
const packageLabel = (id: number | null, name: string | null) =>
  id === null ? t('users.access.follow_default_short') : name ?? `#${id}`
</script>

<template>
  <section class="ud-section access">
    <h3>
      {{ $t('users.access.title') }}
      <span v-if="access" class="ud-count">{{ enabledCount }}/{{ CARRIER_FEATURES.length }}</span>
    </h3>

    <div v-if="loading" v-loading="true" class="access__loading" />
    <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false" />

    <template v-else-if="access">
      <label class="access__label">{{ $t('users.access.package') }}</label>
      <el-select v-model="packageId" :disabled="!canEdit" class="access__select">
        <el-option
          :value="FOLLOW_DEFAULT"
          :label="$t('users.access.follow_default', { name: defaultPackage?.name ?? $t('users.access.all_pages') })"
        />
        <el-option v-for="p in packages" :key="p.id" :value="p.id" :label="p.name">
          <span>{{ p.name }}</span>
          <span class="access__opt-meta">{{ $t('users.access.pages_count', { n: p.features.length }) }}</span>
        </el-option>
      </el-select>
      <p v-if="chosenPackage?.description" class="access__hint">{{ chosenPackage.description }}</p>

      <div v-for="g in groups" :key="g.key" class="access__group">
        <p class="access__group-title">{{ $t(`carrier.menu_groups.${g.key}`) }}</p>
        <div v-for="f in g.items" :key="f" class="access__row" :class="{ 'is-off': !isOn(f) }">
          <span class="access__name">{{ featureLabel(f) }}</span>
          <el-tag v-if="overrides[f] === true" size="small" type="success" effect="plain">{{ $t('users.access.added') }}</el-tag>
          <el-tag v-else-if="overrides[f] === false" size="small" type="danger" effect="plain">{{ $t('users.access.removed') }}</el-tag>
          <el-tooltip v-if="f in overrides && canEdit" :content="$t('users.access.reset')" placement="top">
            <button type="button" class="access__reset" @click="resetFeature(f)"><el-icon><RefreshLeft /></el-icon></button>
          </el-tooltip>
          <el-switch :model-value="isOn(f)" :disabled="!canEdit" @update:model-value="toggle(f, Boolean($event))" />
        </div>
      </div>

      <div v-if="canEdit" class="access__actions">
        <el-button type="primary" :disabled="!dirty" :loading="saving" @click="save">{{ $t('users.access.save') }}</el-button>
        <el-button v-if="dirty" :disabled="saving" @click="discard">{{ $t('common.cancel') }}</el-button>
      </div>

      <div class="access__history">
        <p class="access__group-title">{{ $t('users.access.history') }}</p>
        <p v-if="!logs.length" class="ud-muted">{{ $t('users.access.no_history') }}</p>
        <div v-for="log in logs" :key="log.id" class="access__log">
          <div class="access__log-head">
            <b>{{ log.admin?.name ?? $t('users.access.system') }}</b>
            <span class="ud-muted">{{ formatDate(log.created_at, true) }}</span>
          </div>
          <p v-if="log.package_changed">
            {{ $t('users.access.package_changed', {
              from: packageLabel(log.before.package_id, log.before.package_name),
              to: packageLabel(log.after.package_id, log.after.package_name),
            }) }}
          </p>
          <p v-if="log.added.length" class="access__plus">+ {{ log.added.map(featureLabel).join(', ') }}</p>
          <p v-if="log.removed.length" class="access__minus">− {{ log.removed.map(featureLabel).join(', ') }}</p>
          <p v-if="!log.package_changed && !log.added.length && !log.removed.length" class="ud-muted">
            {{ $t('users.access.exceptions_changed') }}
          </p>
        </div>
      </div>
    </template>
  </section>
</template>

<style scoped>
.access__loading {
  height: 120px;
}
.access__label {
  display: block;
  margin-bottom: 6px;
  font-size: 12.5px;
  color: var(--text-muted);
}
.access__select {
  width: 100%;
}
.access__opt-meta {
  float: right;
  margin-left: 16px;
  font-size: 12px;
  color: var(--text-soft);
}
.access__hint {
  margin: 6px 0 0;
  font-size: 12.5px;
  color: var(--text-soft);
}
.access__group {
  margin-top: 16px;
}
.access__group-title {
  margin: 0 0 6px;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  color: var(--text-soft);
}
.access__row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  border-radius: 10px;
  background: var(--surface-muted);
}
.access__row + .access__row {
  margin-top: 6px;
}
.access__row.is-off .access__name {
  color: var(--text-soft);
}
.access__name {
  flex: 1;
  font-weight: 500;
}
.access__reset {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
}
.access__reset:hover {
  background: var(--surface);
  color: var(--text);
}
.access__actions {
  display: flex;
  gap: 8px;
  margin-top: 16px;
}
.access__history {
  margin-top: 22px;
}
.access__log {
  padding: 10px 12px;
  border-left: 3px solid var(--border);
}
.access__log + .access__log {
  margin-top: 8px;
}
.access__log p {
  margin: 4px 0 0;
  font-size: 13px;
}
.access__log-head {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 13px;
}
.access__plus {
  color: var(--el-color-success);
}
.access__minus {
  color: var(--el-color-danger);
}
</style>
