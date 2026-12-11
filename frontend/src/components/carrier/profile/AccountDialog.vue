<script setup lang="ts">
import { computed, reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { profileApi } from '@/api/carrier'
import type { CarrierProfile } from '@/types/carrier'
import { useSave } from './useSave'

/**
 * `login`: username and e-mail (a new e-mail asks for the current password).
 * `password`: current, new and repeat — other sessions are signed out.
 */
const props = defineProps<{ profile: CarrierProfile | null; mode: 'login' | 'password' | null }>()
const emit = defineEmits<{ close: []; saved: [profile: CarrierProfile] }>()
const { t } = useI18n()
const { saving, errors, reset, run } = useSave()

const form = reactive({ username: '', email: '', current_password: '', password: '', password_confirmation: '' })
watch(
  () => props.mode,
  (mode) => {
    if (!mode || !props.profile) return
    reset()
    form.username = props.profile.username ?? ''
    form.email = props.profile.email ?? ''
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
  },
)
const emailChanged = computed(() => form.email.trim().toLowerCase() !== (props.profile?.email ?? '').toLowerCase())
const needsCurrent = computed(() => props.mode === 'password' || emailChanged.value)

async function submit(): Promise<void> {
  reset()
  if (props.mode === 'password') {
    if (form.password.length < 8) errors.password = t('carrier.profile.err.password_min')
    else if (form.password !== form.password_confirmation) errors.password_confirmation = t('carrier.profile.err.password_match')
  } else {
    if (!form.username.trim()) errors.username = t('carrier.profile.err.username')
    if (!/^\S+@\S+\.\S+$/.test(form.email.trim())) errors.email = t('carrier.profile.err.email')
  }
  if (needsCurrent.value && !form.current_password) errors.current_password = t('carrier.profile.err.current')
  if (Object.keys(errors).length) return

  const payload =
    props.mode === 'password'
      ? { password: form.password, password_confirmation: form.password_confirmation, current_password: form.current_password }
      : {
          username: form.username.trim(),
          email: form.email.trim(),
          ...(emailChanged.value ? { current_password: form.current_password } : {}),
        }
  const saved = await run(
    () => profileApi.update(payload),
    t(props.mode === 'password' ? 'carrier.profile.done.password' : 'carrier.profile.done.saved'),
  )
  if (saved) emit('saved', saved)
}
</script>

<template>
  <el-dialog
    :model-value="mode !== null"
    :title="mode === 'password' ? $t('carrier.profile.account.change_password') : $t('carrier.profile.account.edit_login')"
    width="480px"
    align-center
    class="pf-dialog"
    @close="emit('close')"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <template v-if="mode === 'login'">
        <el-form-item :label="$t('carrier.profile.account.username')" :error="errors.username" required>
          <el-input v-model="form.username" maxlength="255" autocomplete="username" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.account.email')" :error="errors.email" required>
          <el-input v-model="form.email" type="email" maxlength="255" autocomplete="email" />
        </el-form-item>
      </template>
      <template v-else>
        <el-form-item :label="$t('carrier.profile.account.new_password')" :error="errors.password" required>
          <el-input v-model="form.password" type="password" show-password autocomplete="new-password" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.account.repeat_password')" :error="errors.password_confirmation" required>
          <el-input v-model="form.password_confirmation" type="password" show-password autocomplete="new-password" />
        </el-form-item>
      </template>
      <el-form-item v-if="needsCurrent" :label="$t('carrier.profile.account.current_password')" :error="errors.current_password" required>
        <el-input v-model="form.current_password" type="password" show-password autocomplete="current-password" />
      </el-form-item>
      <p v-if="mode === 'password'" class="note">{{ $t('carrier.profile.account.password_note') }}</p>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.profile.save') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.note {
  margin: 0;
  font-size: 12px;
  color: var(--text-muted);
}
</style>
