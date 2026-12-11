<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, EditPen, Lock, Plus, Refresh, Search, Unlock } from '@element-plus/icons-vue'
import { carrierAdminAccessApi, type Page, type PanelAdmin, type PanelRole } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/date'

/** Section 11: IziCarrier's admins — who may sign in to this panel and with which roles. */
const { t } = useI18n()
const auth = useAuthStore()
const me = computed(() => auth.user('carrier_admin'))

const result = ref<Page<PanelAdmin> | null>(null)
const roles = ref<PanelRole[]>([])
const search = ref('')
const pageNo = ref(1)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await carrierAdminAccessApi.admins({ search: search.value.trim() || undefined, page: pageNo.value, per_page: 25 })
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(async () => {
  load()
  roles.value = await carrierAdminAccessApi.roles().catch(() => [])
})
let timer: number | undefined
watch(search, () => {
  window.clearTimeout(timer)
  timer = window.setTimeout(() => {
    pageNo.value = 1
    load()
  }, 300)
})

const fail = (e: unknown) => ElMessage.error(tr(parseApiError(e).message, parseApiError(e).params))

/* ---------- create / edit ---------- */
const dialogOpen = ref(false)
const editing = ref<PanelAdmin | null>(null)
const saving = ref(false)
const form = reactive({ name: '', email: '', password: '', is_active: true, roles: [] as string[] })
const fieldErrors = ref<Record<string, string>>({})

function openDialog(admin: PanelAdmin | null): void {
  editing.value = admin
  Object.assign(form, { name: admin?.name ?? '', email: admin?.email ?? '', password: '', is_active: admin?.is_active ?? true, roles: [...(admin?.roles ?? [])] })
  fieldErrors.value = {}
  dialogOpen.value = true
}

async function save(): Promise<void> {
  saving.value = true
  fieldErrors.value = {}
  const payload = { name: form.name.trim(), email: form.email.trim().toLowerCase(), is_active: form.is_active, roles: form.roles, ...(form.password ? { password: form.password } : {}) }
  try {
    if (editing.value) await carrierAdminAccessApi.updateAdmin(editing.value.id, payload)
    else await carrierAdminAccessApi.createAdmin(payload)
    dialogOpen.value = false
    ElMessage.success(t('carrier_admin.common.saved'))
    load()
    if (editing.value?.id === me.value?.id) auth.refreshCarrierAdmin()
  } catch (e) {
    const parsed = parseApiError(e)
    fieldErrors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k.split('.')[0], tr(v)]))
    if (!Object.keys(parsed.fields).length) fail(e)
  } finally {
    saving.value = false
  }
}

/* ---------- block / delete ---------- */
async function toggleBlock(admin: PanelAdmin): Promise<void> {
  if (admin.is_active) {
    const ok = await ElMessageBox.confirm(t('carrier_admin.admins.confirm_block', { name: admin.name }), t('carrier_admin.common.confirm_title'), {
      type: 'warning',
      confirmButtonText: t('carrier_admin.admins.block'),
      cancelButtonText: t('carrier_admin.common.cancel'),
    }).catch(() => false)
    if (!ok) return
  }
  try {
    await carrierAdminAccessApi.updateAdmin(admin.id, { is_active: !admin.is_active })
    load()
  } catch (e) {
    fail(e)
  }
}

async function remove(admin: PanelAdmin): Promise<void> {
  const ok = await ElMessageBox.confirm(t('carrier_admin.admins.confirm_delete', { name: admin.name }), t('carrier_admin.common.confirm_title'), {
    type: 'warning',
    confirmButtonText: t('carrier_admin.common.delete'),
    cancelButtonText: t('carrier_admin.common.cancel'),
  }).catch(() => false)
  if (!ok) return
  try {
    await carrierAdminAccessApi.deleteAdmin(admin.id)
    ElMessage.success(t('carrier_admin.common.deleted'))
    load()
  } catch (e) {
    fail(e)
  }
}
</script>

<template>
  <div class="page">
    <section class="head">
      <div class="head__count">
        <b>{{ result?.total ?? '—' }}</b>
        <span>{{ $t('carrier_admin.admins.count') }}</span>
      </div>
      <div class="head__tools">
        <el-input v-model="search" :prefix-icon="Search" :placeholder="$t('carrier_admin.common.search')" clearable class="search" />
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
        <el-button type="primary" :icon="Plus" @click="openDialog(null)">{{ $t('carrier_admin.admins.add') }}</el-button>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="result?.data ?? []" row-key="id">
        <el-table-column :label="$t('carrier_admin.admins.name')" min-width="240">
          <template #default="{ row }">
            <div class="who">
              <b>
                {{ row.name }}<span v-if="row.id === me?.id" class="me">{{ $t('carrier_admin.common.you') }}</span>
              </b>
              <span>{{ row.email }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.admins.roles')" min-width="200">
          <template #default="{ row }">
            <div class="chips">
              <span v-for="r in row.roles" :key="r" class="crm-badge" :class="r === 'super_admin' ? 'crm-badge--violet' : 'crm-badge--blue'">
                {{ r === 'super_admin' ? $t('carrier_admin.profile.super_admin') : r }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.admins.status')" width="140">
          <template #default="{ row }">
            <span class="crm-badge" :class="row.is_active ? 'crm-badge--green' : 'crm-badge--red'">
              {{ row.is_active ? $t('carrier_admin.admins.active') : $t('carrier_admin.admins.blocked') }}
            </span>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.admins.last_login')" width="170">
          <template #default="{ row }">
            <span class="muted">{{ row.last_login_at ? formatDate(row.last_login_at, true) : $t('carrier_admin.common.never') }}</span>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.common.actions')" width="150" align="right">
          <template #default="{ row }">
            <el-tooltip :content="$t('carrier_admin.common.edit')">
              <el-button :icon="EditPen" circle size="small" @click="openDialog(row as PanelAdmin)" />
            </el-tooltip>
            <el-tooltip v-if="row.id !== me?.id" :content="row.is_active ? $t('carrier_admin.admins.block') : $t('carrier_admin.admins.unblock')">
              <el-button :icon="row.is_active ? Lock : Unlock" circle size="small" @click="toggleBlock(row as PanelAdmin)" />
            </el-tooltip>
            <el-tooltip v-if="row.id !== me?.id" :content="$t('carrier_admin.common.delete')">
              <el-button :icon="Delete" circle size="small" type="danger" plain @click="remove(row as PanelAdmin)" />
            </el-tooltip>
          </template>
        </el-table-column>
      </el-table>
      <div v-if="(result?.last_page ?? 1) > 1" class="pager">
        <el-pagination v-model:current-page="pageNo" layout="prev, pager, next" :page-size="result?.per_page" :total="result?.total" @current-change="load" />
      </div>
    </section>

    <el-dialog v-model="dialogOpen" :title="editing ? $t('carrier_admin.admins.edit') : $t('carrier_admin.admins.add')" width="480px">
      <el-form label-position="top" @submit.prevent="save">
        <el-form-item :label="$t('carrier_admin.admins.name')" :error="fieldErrors.name">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.admins.email')" :error="fieldErrors.email">
          <el-input v-model="form.email" type="email" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.admins.password')" :error="fieldErrors.password">
          <el-input v-model="form.password" type="password" show-password autocomplete="new-password" />
          <span v-if="editing" class="field-hint">{{ $t('carrier_admin.admins.password_hint') }}</span>
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.admins.roles')" :error="fieldErrors.roles">
          <el-select v-model="form.roles" multiple style="width: 100%">
            <el-option v-for="r in roles" :key="r.id" :value="r.name" :label="r.name === 'super_admin' ? $t('carrier_admin.profile.super_admin') : r.name" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="editing?.id !== me?.id">
          <el-switch v-model="form.is_active" :active-text="$t('carrier_admin.admins.active')" />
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
