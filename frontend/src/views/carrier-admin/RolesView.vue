<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, EditPen, Plus, Refresh } from '@element-plus/icons-vue'
import { carrierAdminAccessApi, type PanelRole } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'

/** Section 11: roles of IziCarrier's admins and the permissions each one gives. */
const { t } = useI18n()
const auth = useAuthStore()
const SUPER = 'super_admin'

const roles = ref<PanelRole[]>([])
const permissions = ref<string[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    ;[roles.value, permissions.value] = await Promise.all([carrierAdminAccessApi.roles(), carrierAdminAccessApi.permissions()])
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const label = (p: string) => t(`carrier_admin.permissions.${p.replace('.', '_')}`)

/* ---------- create / edit ---------- */
const dialogOpen = ref(false)
const editing = ref<PanelRole | null>(null)
const saving = ref(false)
const form = reactive({ name: '', permissions: [] as string[] })
const fieldErrors = ref<Record<string, string>>({})

function openDialog(role: PanelRole | null): void {
  editing.value = role
  form.name = role?.name ?? ''
  form.permissions = [...(role?.permissions ?? [])]
  fieldErrors.value = {}
  dialogOpen.value = true
}

async function save(): Promise<void> {
  saving.value = true
  fieldErrors.value = {}
  try {
    const payload = { name: form.name.trim(), permissions: form.permissions }
    if (editing.value) await carrierAdminAccessApi.updateRole(editing.value.id, payload)
    else await carrierAdminAccessApi.createRole(payload)
    dialogOpen.value = false
    ElMessage.success(t('carrier_admin.common.saved'))
    await load()
    auth.refreshCarrierAdmin() // one's own role may have changed
  } catch (e) {
    const parsed = parseApiError(e)
    fieldErrors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k.split('.')[0], tr(v)]))
    if (!Object.keys(parsed.fields).length) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

async function remove(role: PanelRole): Promise<void> {
  const ok = await ElMessageBox.confirm(t('carrier_admin.roles.confirm_delete', { name: role.name }), t('carrier_admin.common.confirm_title'), {
    type: 'warning',
    confirmButtonText: t('carrier_admin.common.delete'),
    cancelButtonText: t('carrier_admin.common.cancel'),
  }).catch(() => false)
  if (!ok) return
  try {
    await carrierAdminAccessApi.deleteRole(role.id)
    ElMessage.success(t('carrier_admin.common.deleted'))
    load()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}
</script>

<template>
  <div class="page">
    <section class="head">
      <div class="head__count">
        <b>{{ roles.length }}</b>
        <span>{{ $t('carrier_admin.roles.count') }}</span>
      </div>
      <div class="head__tools">
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="openDialog(null)">{{ $t('carrier_admin.roles.add') }}</el-button>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="roles" row-key="id">
        <el-table-column :label="$t('carrier_admin.roles.name')" min-width="180">
          <template #default="{ row }">
            <div class="who">
              <b>{{ row.name === SUPER ? $t('carrier_admin.profile.super_admin') : row.name }}</b>
              <span v-if="row.name === SUPER">{{ $t('carrier_admin.roles.super_hint') }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.roles.permissions')" min-width="360">
          <template #default="{ row }">
            <div class="chips">
              <span v-for="p in row.permissions" :key="p" class="crm-badge crm-badge--green">{{ label(p) }}</span>
              <span v-if="!row.permissions.length" class="muted">{{ $t('carrier_admin.roles.none') }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.roles.admins')" width="110" align="center">
          <template #default="{ row }">{{ row.admins_count ?? '—' }}</template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.common.actions')" width="120" align="right">
          <template #default="{ row }">
            <template v-if="row.name !== SUPER">
              <el-tooltip :content="$t('carrier_admin.common.edit')">
                <el-button :icon="EditPen" circle size="small" @click="openDialog(row as PanelRole)" />
              </el-tooltip>
              <el-tooltip :content="$t('carrier_admin.common.delete')">
                <el-button :icon="Delete" circle size="small" type="danger" plain @click="remove(row as PanelRole)" />
              </el-tooltip>
            </template>
          </template>
        </el-table-column>
      </el-table>
    </section>

    <el-dialog v-model="dialogOpen" :title="editing ? $t('carrier_admin.roles.edit') : $t('carrier_admin.roles.add')" width="520px">
      <el-form label-position="top" @submit.prevent="save">
        <el-form-item :label="$t('carrier_admin.roles.name')" :error="fieldErrors.name">
          <el-input v-model="form.name" maxlength="64" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.roles.permissions')" :error="fieldErrors.permissions">
          <el-checkbox-group v-model="form.permissions" class="perms">
            <el-checkbox v-for="p in permissions" :key="p" :value="p">{{ label(p) }}</el-checkbox>
          </el-checkbox-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogOpen = false">{{ $t('carrier_admin.common.cancel') }}</el-button>
        <el-button type="primary" :loading="saving" @click="save">{{ $t('carrier_admin.common.save') }}</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.perms {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4px 16px;
  width: 100%;
}
</style>
