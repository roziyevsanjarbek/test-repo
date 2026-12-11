<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, EditPen, Plus, Refresh } from '@element-plus/icons-vue'
import {
  carrierAdminReferencesApi as api,
  type ReferenceLocale,
  type TransportTypePayload,
  type TransportTypeRow,
  type WorkFormatRow,
} from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { tr } from '@/i18n'

/**
 * Section 8: the lists carriers pick from. Their ids are shared with IziDriver
 * (resumes, the driver app), so connected they are only shown; standalone
 * IziCarrier keeps them itself. A row in use is switched off, not deleted.
 */
const { t, te } = useI18n()
const route = useRoute()
const router = useRouter()
const { standalone } = useCarrierAdminPermissions()

const tab = computed({
  get: () => (route.query.tab === 'formats' ? 'formats' : 'types'),
  set: (value: string) => router.replace({ query: { ...route.query, tab: value === 'formats' ? 'formats' : undefined } }),
})

const types = ref<TransportTypeRow[]>([])
const formats = ref<WorkFormatRow[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    ;[types.value, formats.value] = await Promise.all([api.transportTypes(), api.workFormats()])
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function fail(e: unknown, fields?: (f: Record<string, string>) => void): void {
  const parsed = parseApiError(e)
  const named = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k, tr(v)]))
  if (fields && Object.keys(named).length) fields(named)
  else ElMessage.error(tr(parsed.message, parsed.params))
}

async function confirmDelete(name: string): Promise<boolean> {
  try {
    await ElMessageBox.confirm(t('carrier_admin.references.delete_text', { name }), t('carrier_admin.common.delete'), {
      confirmButtonText: t('carrier_admin.common.delete'),
      cancelButtonText: t('common.cancel'),
      type: 'warning',
    })
    return true
  } catch {
    return false
  }
}

/* ---------- transport types ---------- */
const LOCALES: ReferenceLocale[] = ['uz', 'ru', 'en']
const SIZES = ['tonnage', 'volume', 'length', 'width', 'height'] as const

const typeDialog = ref(false)
const editingType = ref<TransportTypeRow | null>(null)
const typeForm = reactive({
  name: '',
  slug: '',
  sort_order: 0,
  is_active: true,
  image_url: '',
  translations: { uz: '', ru: '', en: '' } as Record<ReferenceLocale, string>,
  sizes: { tonnage: null, volume: null, length: null, width: null, height: null } as Record<(typeof SIZES)[number], number | null>,
})
const typeErrors = ref<Record<string, string>>({})
const savingType = ref(false)

function openType(row: TransportTypeRow | null): void {
  editingType.value = row
  typeForm.name = row?.name ?? ''
  typeForm.slug = row?.slug ?? ''
  typeForm.sort_order = row?.sort_order ?? 0
  typeForm.is_active = row?.is_active ?? true
  typeForm.image_url = row?.image_url ?? ''
  for (const l of LOCALES) typeForm.translations[l] = row?.translations?.[l] ?? ''
  for (const s of SIZES) typeForm.sizes[s] = row?.[s] != null && row[s] !== '' ? Number(row[s]) : null
  typeErrors.value = {}
  typeDialog.value = true
}

async function saveType(): Promise<void> {
  savingType.value = true
  typeErrors.value = {}
  const payload: TransportTypePayload = {
    name: typeForm.name.trim(),
    slug: typeForm.slug.trim(),
    sort_order: typeForm.sort_order,
    is_active: typeForm.is_active,
    image_url: typeForm.image_url.trim() || null,
    name_ru: typeForm.translations.ru.trim() || null,
    translations: Object.fromEntries(LOCALES.map((l) => [l, typeForm.translations[l].trim() || null])),
    ...typeForm.sizes,
  }
  try {
    if (editingType.value) await api.updateTransportType(editingType.value.id, payload)
    else await api.createTransportType(payload)
    ElMessage.success(t('carrier_admin.common.saved'))
    typeDialog.value = false
    await load()
  } catch (e) {
    fail(e, (f) => (typeErrors.value = f))
  } finally {
    savingType.value = false
  }
}

async function toggleType(row: TransportTypeRow, on: boolean): Promise<void> {
  try {
    Object.assign(row, await api.updateTransportType(row.id, { is_active: on }))
  } catch (e) {
    fail(e)
  }
}

async function deleteType(row: TransportTypeRow): Promise<void> {
  if (!(await confirmDelete(row.name))) return
  try {
    await api.deleteTransportType(row.id)
    ElMessage.success(t('carrier_admin.common.deleted'))
    await load()
  } catch (e) {
    fail(e)
  }
}

/* ---------- work formats ---------- */
const formatDialog = ref(false)
const editingFormat = ref<WorkFormatRow | null>(null)
const formatForm = reactive({ name_key: '', sort_order: 0, is_active: true })
const formatErrors = ref<Record<string, string>>({})
const savingFormat = ref(false)

function openFormat(row: WorkFormatRow | null): void {
  editingFormat.value = row
  formatForm.name_key = row?.name_key ?? ''
  formatForm.sort_order = row?.sort_order ?? 0
  formatForm.is_active = row?.is_active ?? true
  formatErrors.value = {}
  formatDialog.value = true
}

async function saveFormat(): Promise<void> {
  savingFormat.value = true
  formatErrors.value = {}
  const payload = { name_key: formatForm.name_key.trim(), sort_order: formatForm.sort_order, is_active: formatForm.is_active }
  try {
    if (editingFormat.value) await api.updateWorkFormat(editingFormat.value.id, payload)
    else await api.createWorkFormat(payload)
    ElMessage.success(t('carrier_admin.common.saved'))
    formatDialog.value = false
    await load()
  } catch (e) {
    fail(e, (f) => (formatErrors.value = f))
  } finally {
    savingFormat.value = false
  }
}

async function toggleFormat(row: WorkFormatRow, on: boolean): Promise<void> {
  try {
    Object.assign(row, await api.updateWorkFormat(row.id, { is_active: on }))
  } catch (e) {
    fail(e)
  }
}

async function deleteFormat(row: WorkFormatRow): Promise<void> {
  if (!(await confirmDelete(formatLabel(row.name_key)))) return
  try {
    await api.deleteWorkFormat(row.id)
    ElMessage.success(t('carrier_admin.common.deleted'))
    await load()
  } catch (e) {
    fail(e)
  }
}

/** The label carriers see; a key with no translation yet shows as it is. */
const formatLabel = (key: string) => (te(`carrier.work_formats.${key}`) ? t(`carrier.work_formats.${key}`) : key)
const asType = (row: unknown) => row as TransportTypeRow
const asFormat = (row: unknown) => row as WorkFormatRow
const size = (r: TransportTypeRow) =>
  [r.tonnage && `${Number(r.tonnage)} t`, r.volume && `${Number(r.volume)} m³`].filter(Boolean).join(' · ') || '—'
</script>

<template>
  <div class="page">
    <el-alert v-if="!standalone" type="info" :title="$t('carrier_admin.references.connected_note')" show-icon :closable="false" class="block" />
    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <el-tabs v-model="tab">
      <el-tab-pane :label="$t('carrier_admin.references.tabs.types')" name="types">
        <section class="head">
          <div class="head__count">
            <b>{{ types.length }}</b><span>{{ $t('carrier_admin.references.types_count') }}</span>
          </div>
          <div class="head__tools">
            <el-tooltip :content="$t('carrier_admin.common.refresh')">
              <el-button :icon="Refresh" circle :loading="loading" @click="load" />
            </el-tooltip>
            <el-button v-if="standalone" type="primary" :icon="Plus" @click="openType(null)">{{ $t('carrier_admin.common.add') }}</el-button>
          </div>
        </section>
        <section class="card">
          <el-table v-loading="loading" :data="types" row-key="id">
            <el-table-column :label="$t('carrier_admin.references.name')" min-width="240">
              <template #default="{ row }">
                <div class="named">
                  <img v-if="asType(row).image_url" :src="asType(row).image_url!" alt="" class="named__img" />
                  <div class="who">
                    <b>{{ asType(row).name }}</b>
                    <span>{{ asType(row).slug }}</span>
                  </div>
                </div>
              </template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.translations')" min-width="220">
              <template #default="{ row }">
                <span class="muted">{{ LOCALES.map((l) => asType(row).translations?.[l]).filter(Boolean).join(' · ') || '—' }}</span>
              </template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.capacity')" min-width="140">
              <template #default="{ row }">{{ size(asType(row)) }}</template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.order')" width="90" align="center">
              <template #default="{ row }">{{ asType(row).sort_order ?? '—' }}</template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.active')" width="100" align="center">
              <template #default="{ row }">
                <el-switch :model-value="asType(row).is_active" :disabled="!standalone" @update:model-value="toggleType(asType(row), Boolean($event))" />
              </template>
            </el-table-column>
            <el-table-column v-if="standalone" width="110" align="right">
              <template #default="{ row }">
                <el-button :icon="EditPen" circle size="small" @click="openType(asType(row))" />
                <el-button :icon="Delete" circle size="small" @click="deleteType(asType(row))" />
              </template>
            </el-table-column>
          </el-table>
        </section>
      </el-tab-pane>

      <el-tab-pane :label="$t('carrier_admin.references.tabs.formats')" name="formats">
        <section class="head">
          <div class="head__count">
            <b>{{ formats.length }}</b><span>{{ $t('carrier_admin.references.formats_count') }}</span>
          </div>
          <div class="head__tools">
            <el-button v-if="standalone" type="primary" :icon="Plus" @click="openFormat(null)">{{ $t('carrier_admin.common.add') }}</el-button>
          </div>
        </section>
        <section class="card">
          <el-table v-loading="loading" :data="formats" row-key="id">
            <el-table-column :label="$t('carrier_admin.references.name')" min-width="240">
              <template #default="{ row }">
                <div class="who">
                  <b>{{ formatLabel(asFormat(row).name_key) }}</b>
                  <span>{{ asFormat(row).name_key }}</span>
                </div>
              </template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.order')" width="90" align="center">
              <template #default="{ row }">{{ asFormat(row).sort_order ?? '—' }}</template>
            </el-table-column>
            <el-table-column :label="$t('carrier_admin.references.active')" width="100" align="center">
              <template #default="{ row }">
                <el-switch :model-value="asFormat(row).is_active" :disabled="!standalone" @update:model-value="toggleFormat(asFormat(row), Boolean($event))" />
              </template>
            </el-table-column>
            <el-table-column v-if="standalone" width="110" align="right">
              <template #default="{ row }">
                <el-button :icon="EditPen" circle size="small" @click="openFormat(asFormat(row))" />
                <el-button :icon="Delete" circle size="small" @click="deleteFormat(asFormat(row))" />
              </template>
            </el-table-column>
          </el-table>
        </section>
      </el-tab-pane>
    </el-tabs>

    <el-dialog
      v-model="typeDialog"
      :title="editingType ? $t('carrier_admin.common.edit') : $t('carrier_admin.references.new_type')"
      width="600px"
      align-center
      destroy-on-close
    >
      <el-form label-position="top" @submit.prevent="saveType">
        <div class="grid2">
          <el-form-item :label="$t('carrier_admin.references.name')" :error="typeErrors.name" required>
            <el-input v-model="typeForm.name" maxlength="255" />
          </el-form-item>
          <el-form-item label="Slug" :error="typeErrors.slug" required>
            <el-input v-model="typeForm.slug" maxlength="255" placeholder="tent-20t" />
          </el-form-item>
        </div>
        <div class="grid3">
          <el-form-item v-for="l in LOCALES" :key="l" :label="`${$t('carrier_admin.references.translations')} · ${l.toUpperCase()}`" :error="typeErrors[`translations.${l}`]">
            <el-input v-model="typeForm.translations[l]" maxlength="255" />
          </el-form-item>
        </div>
        <div class="grid5">
          <el-form-item v-for="s in SIZES" :key="s" :label="$t(`carrier_admin.references.sizes.${s}`)" :error="typeErrors[s]">
            <el-input-number v-model="typeForm.sizes[s]" :min="0" :controls="false" class="wide" />
          </el-form-item>
        </div>
        <el-form-item :label="$t('carrier_admin.references.image_url')" :error="typeErrors.image_url">
          <el-input v-model="typeForm.image_url" placeholder="https://" />
        </el-form-item>
        <div class="grid2">
          <el-form-item :label="$t('carrier_admin.references.order')" :error="typeErrors.sort_order">
            <el-input-number v-model="typeForm.sort_order" :min="0" class="wide" />
          </el-form-item>
          <el-form-item :label="$t('carrier_admin.references.active')">
            <el-switch v-model="typeForm.is_active" />
          </el-form-item>
        </div>
      </el-form>
      <template #footer>
        <el-button @click="typeDialog = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="savingType" :disabled="!typeForm.name.trim() || !typeForm.slug.trim()" @click="saveType">
          {{ $t('carrier_admin.common.save') }}
        </el-button>
      </template>
    </el-dialog>

    <el-dialog
      v-model="formatDialog"
      :title="editingFormat ? $t('carrier_admin.common.edit') : $t('carrier_admin.references.new_format')"
      width="460px"
      align-center
      destroy-on-close
    >
      <el-form label-position="top" @submit.prevent="saveFormat">
        <el-form-item :label="$t('carrier_admin.references.key')" :error="formatErrors.name_key" required>
          <el-input v-model="formatForm.name_key" maxlength="255" placeholder="company_driver" />
          <p class="field-hint">{{ $t('carrier_admin.references.key_hint') }}</p>
        </el-form-item>
        <div class="grid2">
          <el-form-item :label="$t('carrier_admin.references.order')" :error="formatErrors.sort_order">
            <el-input-number v-model="formatForm.sort_order" :min="0" class="wide" />
          </el-form-item>
          <el-form-item :label="$t('carrier_admin.references.active')">
            <el-switch v-model="formatForm.is_active" />
          </el-form-item>
        </div>
      </el-form>
      <template #footer>
        <el-button @click="formatDialog = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="savingFormat" :disabled="!formatForm.name_key.trim()" @click="saveFormat">
          {{ $t('carrier_admin.common.save') }}
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.head {
  margin-bottom: 14px;
}
.named {
  display: flex;
  align-items: center;
  gap: 10px;
}
.named__img {
  width: 44px;
  height: 32px;
  object-fit: contain;
  border-radius: 6px;
  background: var(--surface-muted);
}
.grid2,
.grid3,
.grid5 {
  display: grid;
  gap: 0 12px;
}
.grid2 {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}
.grid3 {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.grid5 {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}
.wide {
  width: 100%;
}
.field-hint {
  margin: 4px 0 0;
}
</style>
