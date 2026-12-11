<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Promotion } from '@element-plus/icons-vue'
import CarrierPicker from './CarrierPicker.vue'
import { carrierAdminAnnouncementsApi, carrierAdminAuditApi, type AnnouncementPayload, type AuditEntry } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { tr } from '@/i18n'
import { ACCOUNT_STATUSES, type AccountStatus } from '@/types/users'
import { formatDate } from '@/utils/date'

/**
 * Section 6: a message to carriers — every one, those of one status, or chosen
 * ones. Each gets it in the panel's notification list. What was sent before
 * comes from the audit log (for admins who may read it).
 */
const { t } = useI18n()
const { can } = useCarrierAdminPermissions()

const form = reactive({
  title: '',
  message: '',
  audience: 'all' as AnnouncementPayload['audience'],
  status: 'approved' as AccountStatus,
  carrier_ids: [] as number[],
})
const errors = ref<Record<string, string>>({})
const sending = ref(false)

const ready = computed(
  () => form.title.trim() && form.message.trim() && (form.audience !== 'carriers' || form.carrier_ids.length),
)

async function send(): Promise<void> {
  const audience = t(`carrier_admin.announcements.audiences.${form.audience}`)
  try {
    await ElMessageBox.confirm(t('carrier_admin.announcements.confirm_text', { audience }), t('carrier_admin.announcements.send'), {
      confirmButtonText: t('carrier_admin.announcements.send'),
      cancelButtonText: t('common.cancel'),
      type: 'info',
    })
  } catch {
    return
  }

  sending.value = true
  errors.value = {}
  try {
    const { recipients } = await carrierAdminAnnouncementsApi.send({
      title: form.title.trim(),
      message: form.message.trim(),
      audience: form.audience,
      status: form.audience === 'status' ? form.status : null,
      carrier_ids: form.audience === 'carriers' ? form.carrier_ids : null,
    })
    ElMessage.success(t('carrier_admin.announcements.sent', { n: recipients }))
    form.title = ''
    form.message = ''
    form.carrier_ids = []
    loadHistory()
  } catch (e) {
    const parsed = parseApiError(e)
    errors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k.split('.')[0], tr(v)]))
    if (!Object.keys(parsed.fields).length) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    sending.value = false
  }
}

/* ---------- sent before ---------- */
const history = ref<AuditEntry[]>([])
const historyLoading = ref(false)

async function loadHistory(): Promise<void> {
  if (!can('audit.view')) return
  historyLoading.value = true
  try {
    history.value = (await carrierAdminAuditApi.list({ action: 'announcement.sent', per_page: 20 })).data
  } catch {
    history.value = []
  } finally {
    historyLoading.value = false
  }
}
onMounted(loadHistory)

const change = (e: AuditEntry, key: string) => e.changes?.[key] as string | number | undefined
function audienceOf(e: AuditEntry): string {
  const kind = change(e, 'audience') as AnnouncementPayload['audience'] | undefined
  if (kind === 'status') return `${t('carrier_admin.announcements.audiences.status')}: ${t(`users.account_statuses.${change(e, 'status')}`)}`
  if (kind === 'carriers') return t('carrier_admin.announcements.audiences.carriers')
  return t('carrier_admin.announcements.audiences.all')
}
</script>

<template>
  <div class="page layout">
    <section class="card card--pad">
      <h3 class="title">{{ $t('carrier_admin.announcements.new') }}</h3>
      <p class="field-hint">{{ $t('carrier_admin.announcements.hint') }}</p>
      <el-form label-position="top" @submit.prevent="send">
        <el-form-item :label="$t('carrier_admin.announcements.audience')" :error="errors.audience">
          <el-radio-group v-model="form.audience">
            <el-radio-button value="all">{{ $t('carrier_admin.announcements.audiences.all') }}</el-radio-button>
            <el-radio-button value="status">{{ $t('carrier_admin.announcements.audiences.status') }}</el-radio-button>
            <el-radio-button value="carriers">{{ $t('carrier_admin.announcements.audiences.carriers') }}</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item v-if="form.audience === 'status'" :label="$t('carrier_admin.common.status')" :error="errors.status">
          <el-select v-model="form.status" class="wide">
            <el-option v-for="s in ACCOUNT_STATUSES" :key="s" :value="s" :label="$t(`users.account_statuses.${s}`)" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.audience === 'carriers'" :label="$t('carrier_admin.announcements.carriers')" :error="errors.carrier_ids">
          <CarrierPicker :model-value="form.carrier_ids" multiple @update:model-value="(v) => (form.carrier_ids = (v as number[] | null) ?? [])" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.announcements.title')" :error="errors.title" required>
          <el-input v-model="form.title" maxlength="150" show-word-limit />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.announcements.message')" :error="errors.message" required>
          <el-input v-model="form.message" type="textarea" :rows="6" maxlength="2000" show-word-limit />
        </el-form-item>
        <el-button type="primary" :icon="Promotion" :loading="sending" :disabled="!ready" native-type="submit">
          {{ $t('carrier_admin.announcements.send') }}
        </el-button>
      </el-form>
    </section>

    <section v-if="can('audit.view')" v-loading="historyLoading" class="card card--pad">
      <h3 class="title">{{ $t('carrier_admin.announcements.history') }}</h3>
      <p v-if="!history.length" class="muted">{{ $t('carrier_admin.announcements.no_history') }}</p>
      <article v-for="e in history" :key="e.id" class="sent">
        <b>{{ change(e, 'title') ?? '—' }}</b>
        <span class="muted">{{ audienceOf(e) }} · {{ $t('carrier_admin.announcements.recipients', { n: change(e, 'recipients') ?? 0 }) }}</span>
        <span class="muted">{{ e.admin.name ?? '—' }} · {{ formatDate(e.created_at, true) }}</span>
      </article>
    </section>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.layout {
  grid-template-columns: minmax(0, 3fr) minmax(280px, 2fr);
  align-items: start;
}
@media (max-width: 1000px) {
  .layout {
    grid-template-columns: 1fr;
  }
}
.title {
  margin: 0 0 4px;
  font-size: 16px;
}
.field-hint {
  margin: 0 0 16px;
}
.wide {
  width: 100%;
}
.sent {
  display: grid;
  gap: 2px;
  padding: 10px 0;
  border-top: 1px solid var(--border);
}
.sent:first-of-type {
  border-top: 0;
}
</style>
