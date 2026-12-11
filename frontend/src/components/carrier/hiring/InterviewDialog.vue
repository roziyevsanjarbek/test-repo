<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { applicationsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { InterviewFormat, VacancyApplication } from '@/types/carrier'

/**
 * Schedules the interview: moves an earlier (or reserved) application to the
 * interview stage, or reschedules one already there.
 */
const props = defineProps<{ application: VacancyApplication | null }>()
const emit = defineEmits<{ close: []; saved: [application: VacancyApplication] }>()

const { t } = useI18n()
const FORMATS: InterviewFormat[] = ['office', 'phone', 'online']

const open = computed(() => props.application !== null)
const rescheduling = computed(() => !!props.application?.interview)

const form = reactive({ at: '', format: 'office' as InterviewFormat, address: '', note: '' })
const errors = reactive<Record<string, string>>({})
const saving = ref(false)

/** Tomorrow at 10:00 — a sensible first suggestion. */
function tomorrowTen(): string {
  const d = new Date()
  d.setDate(d.getDate() + 1)
  d.setHours(10, 0, 0, 0)
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} 10:00:00`
}

watch(
  () => props.application,
  (app) => {
    if (!app) return
    for (const k of Object.keys(errors)) delete errors[k]
    form.at = app.interview?.at ?? tomorrowTen()
    form.format = app.interview?.format ?? 'office'
    form.address = app.interview?.address ?? ''
    form.note = app.interview?.note ?? ''
  },
)

const disabledPast = (d: Date) => d.getTime() < Date.now() - 86400000

async function submit(): Promise<void> {
  if (!props.application) return
  for (const k of Object.keys(errors)) delete errors[k]
  if (!form.at) {
    errors.at = t('carrier.hiring.interview.at_required')
    return
  }
  saving.value = true
  try {
    const saved = await applicationsApi.interview(props.application.id, {
      at: form.at,
      format: form.format,
      address: form.address.trim() || null,
      note: form.note.trim() || null,
    })
    ElMessage.success(t(rescheduling.value ? 'carrier.hiring.interview.rescheduled' : 'carrier.hiring.interview.scheduled'))
    emit('saved', saved)
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) {
      for (const [f, m] of Object.entries(parsed.fields)) errors[f] = tr(m)
    } else ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    append-to-body
    :model-value="open"
    :title="rescheduling ? $t('carrier.hiring.interview.reschedule_title') : $t('carrier.hiring.interview.title')"
    width="520px"
    align-center
    class="hiring-dialog"
    @close="emit('close')"
  >
    <p v-if="application" class="lead">
      {{ $t('carrier.hiring.interview.lead', { name: application.driver?.fio || $t('carrier.application.no_name') }) }}
    </p>
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.hiring.interview.at')" :error="errors.at" required>
        <el-date-picker
          v-model="form.at"
          type="datetime"
          value-format="YYYY-MM-DD HH:mm:ss"
          format="DD.MM.YYYY HH:mm"
          :disabled-date="disabledPast"
          class="full"
        />
      </el-form-item>
      <el-form-item :label="$t('carrier.hiring.interview.format')" :error="errors.format">
        <el-radio-group v-model="form.format">
          <el-radio-button v-for="f in FORMATS" :key="f" :value="f">{{ $t(`carrier.hiring.interview.formats.${f}`) }}</el-radio-button>
        </el-radio-group>
      </el-form-item>
      <el-form-item v-if="form.format !== 'phone'" :label="$t(`carrier.hiring.interview.address_${form.format}`)" :error="errors.address">
        <el-input v-model="form.address" maxlength="255" :placeholder="$t(`carrier.hiring.interview.address_${form.format}_ph`)" />
      </el-form-item>
      <el-form-item :label="$t('carrier.hiring.interview.note')" :error="errors.note">
        <el-input v-model="form.note" type="textarea" :rows="3" maxlength="2000" :placeholder="$t('carrier.hiring.interview.note_ph')" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">
        {{ rescheduling ? $t('carrier.hiring.interview.save') : $t('carrier.hiring.interview.submit') }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: -6px 0 16px;
  color: var(--text-muted);
}
.full {
  width: 100% !important;
}
</style>
