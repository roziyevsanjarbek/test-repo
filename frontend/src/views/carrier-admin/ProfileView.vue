<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { carrierAdminAuth } from '@/api/auth'
import { useServerErrors } from '@/composables/useServerErrors'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/date'

/** The signed-in IziCarrier admin: name, email, password; roles and permissions to read. */
const { t } = useI18n()
const auth = useAuthStore()
const admin = computed(() => auth.user('carrier_admin'))

const form = reactive({
  name: admin.value?.name ?? '',
  email: admin.value?.email ?? '',
  password: '',
  password_confirmation: '',
  current_password: '',
})
const saving = ref(false)
const errors = useServerErrors()
const FIELDS = ['name', 'email', 'password', 'current_password']
const needsCurrent = computed(() => form.password !== '' || form.email.trim().toLowerCase() !== (admin.value?.email ?? ''))

async function save(): Promise<void> {
  saving.value = true
  errors.reset()
  try {
    const user = await carrierAdminAuth.update({
      name: form.name.trim(),
      ...(form.email.trim().toLowerCase() !== admin.value?.email ? { email: form.email.trim().toLowerCase() } : {}),
      ...(form.password ? { password: form.password, password_confirmation: form.password_confirmation } : {}),
      ...(needsCurrent.value ? { current_password: form.current_password } : {}),
    })
    auth.updateUser('carrier_admin', user)
    form.password = form.password_confirmation = form.current_password = ''
    ElMessage.success(t('carrier_admin.profile.saved'))
  } catch (error) {
    errors.capture(error, FIELDS)
  } finally {
    saving.value = false
  }
}

const permissionLabel = (name: string) => t(`carrier_admin.permissions.${name.replace('.', '_')}`)
</script>

<template>
  <div v-if="admin" class="profile">
    <section class="card">
      <h3>{{ $t('carrier_admin.profile.details') }}</h3>
      <el-alert v-if="errors.message.value" type="error" :title="errors.message.value" show-icon :closable="false" class="alert" />
      <el-form label-position="top" @submit.prevent="save">
        <el-form-item :label="$t('carrier_admin.profile.name')" :error="errors.fields.name">
          <el-input v-model="form.name" autocomplete="name" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.profile.email')" :error="errors.fields.email">
          <el-input v-model="form.email" type="email" autocomplete="username" />
        </el-form-item>
        <div class="row">
          <el-form-item :label="$t('carrier_admin.profile.password')" :error="errors.fields.password">
            <el-input v-model="form.password" type="password" show-password autocomplete="new-password" />
          </el-form-item>
          <el-form-item :label="$t('carrier_admin.profile.password_confirmation')">
            <el-input v-model="form.password_confirmation" type="password" show-password autocomplete="new-password" />
          </el-form-item>
        </div>
        <el-form-item v-if="needsCurrent" :label="$t('carrier_admin.profile.current_password')" :error="errors.fields.current_password">
          <el-input v-model="form.current_password" type="password" show-password autocomplete="current-password" />
          <small class="hint">{{ $t('carrier_admin.profile.current_password_hint') }}</small>
        </el-form-item>
        <el-button type="primary" native-type="submit" :loading="saving">{{ $t('carrier_admin.profile.save') }}</el-button>
      </el-form>
    </section>

    <section class="card">
      <h3>{{ $t('carrier_admin.profile.roles') }}</h3>
      <div class="chips">
        <span v-if="admin.is_super_admin" class="crm-badge crm-badge--violet">{{ $t('carrier_admin.profile.super_admin') }}</span>
        <span v-for="role in admin.roles.filter((r) => r !== 'super_admin')" :key="role" class="crm-badge crm-badge--blue">{{ role }}</span>
      </div>
      <h3 class="gap">{{ $t('carrier_admin.profile.permissions') }}</h3>
      <div class="chips">
        <span v-for="p in admin.permissions" :key="p" class="crm-badge crm-badge--green">{{ permissionLabel(p) }}</span>
      </div>
      <p v-if="admin.last_login_at" class="muted">{{ $t('carrier_admin.profile.last_login') }}: {{ formatDate(admin.last_login_at, true) }}</p>
    </section>
  </div>
</template>

<style scoped>
.profile {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  gap: 20px;
  align-items: start;
}
@media (max-width: 900px) {
  .profile {
    grid-template-columns: 1fr;
  }
}
.card {
  padding: 22px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-sm);
}
h3 {
  margin: 0 0 16px;
  font-size: 15px;
}
.gap {
  margin-top: 22px;
}
.row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.alert {
  margin-bottom: 16px;
}
.hint,
.muted {
  color: var(--text-soft);
  font-size: 12px;
}
.muted {
  margin: 20px 0 0;
}
</style>
