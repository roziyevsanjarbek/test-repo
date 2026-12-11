<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { REASON_MAX } from '@/types/users'

/** Asks for a rejection reason; the parent runs the request and closes it on success. */
const props = defineProps<{ modelValue: boolean; title: string; text: string; loading?: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [value: boolean]; submit: [reason: string] }>()

const { t } = useI18n()
const reason = ref('')
const error = ref('')

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      reason.value = ''
      error.value = ''
    }
  },
)

function submit(): void {
  const text = reason.value.trim()
  if (!text) {
    error.value = t('users.reject.required')
    return
  }
  emit('submit', text)
}
</script>

<template>
  <el-dialog
    :model-value="modelValue"
    :title="title"
    width="480px"
    append-to-body
    align-center
    @update:model-value="(v: boolean) => emit('update:modelValue', v)"
  >
    <p class="dialog-text">{{ text }}</p>
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('users.reject.label')" :error="error" required>
        <el-input
          v-model="reason"
          type="textarea"
          :rows="4"
          :maxlength="REASON_MAX"
          show-word-limit
          :placeholder="$t('users.reject.placeholder')"
          @input="error = ''"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('update:modelValue', false)">{{ $t('common.back') }}</el-button>
      <el-button type="danger" :loading="loading" @click="submit">{{ $t('users.reject.submit') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.dialog-text {
  margin: 0 0 16px;
  color: var(--text-muted);
}
</style>
