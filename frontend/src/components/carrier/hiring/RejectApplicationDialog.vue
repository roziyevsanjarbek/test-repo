<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { applicationsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { VacancyApplication } from '@/types/carrier'

/** Rejects an application; the reason (a common one plus an optional note) is shown to the driver. */
const props = defineProps<{ application: VacancyApplication | null }>()
const emit = defineEmits<{ close: []; saved: [application: VacancyApplication] }>()

const { t, tm } = useI18n()

const open = computed(() => props.application !== null)
const reasons = computed(() => Object.keys(tm('carrier.hiring.reject.reasons') as Record<string, string>))
const picked = ref<string | null>(null)
const note = ref('')
const error = ref('')
const saving = ref(false)

watch(
  () => props.application,
  (app) => {
    if (!app) return
    picked.value = null
    note.value = ''
    error.value = ''
  },
)

const reason = computed(() =>
  [picked.value ? t(`carrier.hiring.reject.reasons.${picked.value}`) : '', note.value.trim()].filter(Boolean).join('. '),
)

async function submit(): Promise<void> {
  if (!props.application) return
  if (!reason.value) {
    error.value = t('carrier.application.reject.required')
    return
  }
  saving.value = true
  try {
    const saved = await applicationsApi.reject(props.application.id, reason.value)
    ElMessage.success(t('carrier.application.done.rejected'))
    emit('saved', saved)
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    append-to-body
    :model-value="open"
    :title="$t('carrier.application.reject.title')"
    width="520px"
    align-center
    class="hiring-dialog"
    @close="emit('close')"
  >
    <p class="lead">{{ $t('carrier.application.reject.text') }}</p>
    <div class="reasons">
      <button
        v-for="r in reasons"
        :key="r"
        type="button"
        class="reason"
        :class="{ 'reason--on': picked === r }"
        @click="picked = picked === r ? null : r"
      >
        {{ $t(`carrier.hiring.reject.reasons.${r}`) }}
      </button>
    </div>
    <el-input
      v-model="note"
      type="textarea"
      :rows="3"
      maxlength="900"
      :placeholder="$t('carrier.application.reject.placeholder')"
      @input="error = ''"
    />
    <p v-if="error" class="error">{{ error }}</p>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="danger" :loading="saving" @click="submit">{{ $t('carrier.application.reject.submit') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: -6px 0 14px;
  color: var(--text-muted);
}
.reasons {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 12px;
}
.reason {
  height: 30px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
html.dark .reason {
  background: rgba(255, 255, 255, 0.1);
}
.reason:hover {
  background: var(--nested-hover);
}
html.dark .reason:hover {
  background: rgba(255, 255, 255, 0.2);
}
.reason--on,
.reason--on:hover,
html.dark .reason--on,
html.dark .reason--on:hover {
  border-color: transparent;
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.error {
  margin: 6px 0 0;
  color: var(--el-color-danger);
  font-size: 12px;
}
</style>
