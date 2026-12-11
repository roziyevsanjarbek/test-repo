<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Refresh, Search } from '@element-plus/icons-vue'
import { carrierAdminAccessApi, carrierAdminAuditApi, type AuditEntry, type Page, type PanelAdmin } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { formatDate } from '@/utils/date'

/** Section 12: who did what and when, newest first. */
const { t, te } = useI18n()
const { can } = useCarrierAdminPermissions()

const filters = reactive({ admin_id: undefined as number | undefined, action: '', subject_id: undefined as number | undefined, range: null as [string, string] | null })
const result = ref<Page<AuditEntry> | null>(null)
const admins = ref<PanelAdmin[]>([])
const pageNo = ref(1)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await carrierAdminAuditApi.list({
      admin_id: filters.admin_id,
      action: filters.action.trim() || undefined,
      subject_id: filters.subject_id || undefined,
      from: filters.range?.[0],
      to: filters.range?.[1],
      page: pageNo.value,
      per_page: 50,
    })
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
function apply(): void {
  pageNo.value = 1
  load()
}
onMounted(async () => {
  load()
  // The admin filter needs the admins list, which only admins.manage may read.
  if (can('admins.manage')) admins.value = (await carrierAdminAccessApi.admins({ per_page: 100 }).catch(() => null))?.data ?? []
})

const actionLabel = (action: string) => {
  const key = `carrier_admin.audit.actions.${action.replace('.', '__')}`
  return te(key) ? t(key) : action
}
const hasChanges = (row: AuditEntry) => !!row.changes && Object.keys(row.changes).length > 0
</script>

<template>
  <div class="page">
    <section class="head">
      <div class="head__count">
        <b>{{ result?.total ?? '—' }}</b>
        <span>{{ $t('carrier_admin.audit.count') }}</span>
      </div>
      <div class="head__tools">
        <el-select v-if="admins.length" v-model="filters.admin_id" clearable :placeholder="$t('carrier_admin.audit.admin')" style="width: 200px" @change="apply">
          <el-option v-for="a in admins" :key="a.id" :value="a.id" :label="a.name" />
        </el-select>
        <el-input v-model="filters.action" :prefix-icon="Search" :placeholder="$t('carrier_admin.audit.action_placeholder')" clearable style="width: 220px" @change="apply" />
        <el-input-number v-model="filters.subject_id" :min="1" :controls="false" :placeholder="$t('carrier_admin.audit.subject_id')" style="width: 120px" @change="apply" />
        <el-date-picker
          v-model="filters.range"
          type="daterange"
          value-format="YYYY-MM-DD"
          :start-placeholder="$t('carrier_admin.audit.date_from')"
          :end-placeholder="$t('carrier_admin.audit.date_to')"
          style="width: 260px"
          @change="apply"
        />
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
      </div>
    </section>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="result?.data ?? []" row-key="id" :empty-text="$t('carrier_admin.audit.empty')">
        <el-table-column type="expand" width="40">
          <template #default="{ row }">
            <pre v-if="hasChanges(row as AuditEntry)" class="changes">{{ JSON.stringify(row.changes, null, 2) }}</pre>
            <p v-else class="muted changes">—</p>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.audit.when')" width="170">
          <template #default="{ row }">
            <span class="muted">{{ row.created_at ? formatDate(row.created_at, true) : '' }}</span>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.audit.admin')" min-width="160">
          <template #default="{ row }">{{ row.admin.name ?? '—' }}</template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.audit.action')" min-width="220">
          <template #default="{ row }">
            <div class="who">
              <b>{{ actionLabel(row.action) }}</b>
              <span>{{ row.action }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.audit.subject')" min-width="160">
          <template #default="{ row }">
            <span v-if="row.subject" class="muted">{{ row.subject.type }} #{{ row.subject.id }}</span>
            <span v-else class="muted">—</span>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.audit.ip')" width="140">
          <template #default="{ row }"><span class="muted">{{ row.ip ?? '' }}</span></template>
        </el-table-column>
      </el-table>
      <div v-if="(result?.last_page ?? 1) > 1" class="pager">
        <el-pagination v-model:current-page="pageNo" layout="prev, pager, next" :page-size="result?.per_page" :total="result?.total" @current-change="load" />
      </div>
    </section>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.changes {
  margin: 0;
  padding: 12px 20px;
  font-size: 12px;
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
