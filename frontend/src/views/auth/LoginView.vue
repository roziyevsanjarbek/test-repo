<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { Lock, Message } from '@element-plus/icons-vue'
import type { FormInstance, FormRules } from 'element-plus'
import AuthLayout from '@/components/AuthLayout.vue'
import FormHeading from '@/components/form/FormHeading.vue'
import RoleTabs from '@/components/form/RoleTabs.vue'
import { adminAuth, carrierAdminAuth, carrierAuth } from '@/api/auth'
import { useAuthStore } from '@/stores/auth'
import { useServerErrors } from '@/composables/useServerErrors'
import type { Role, Session } from '@/types/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const { t } = useI18n()

const role = computed(() => route.meta.role as Role)

const loginCalls: Record<Role, (email: string, password: string) => Promise<Session>> = {
  admin: adminAuth.login,
  carrier: carrierAuth.login,
  carrier_admin: carrierAdminAuth.login,
}

const formRef = ref<FormInstance>()
const form = reactive({ email: '', password: '' })
const loading = ref(false)
const errors = useServerErrors()

// Switching tabs reuses this component; start each panel clean.
watch(role, () => {
  errors.reset()
  form.password = ''
  formRef.value?.clearValidate()
})

const rules = computed<FormRules>(() => ({
  email: [
    { required: true, message: t('auth.rules.email_required'), trigger: 'blur' },
    { type: 'email', message: t('auth.rules.email_invalid'), trigger: 'blur' },
  ],
  password: [{ required: true, message: t('auth.rules.password_required'), trigger: 'blur' }],
}))

async function submit(): Promise<void> {
  if (!(await formRef.value?.validate().catch(() => false))) return

  loading.value = true
  errors.reset()
  try {
    const session = await loginCalls[role.value](form.email.trim().toLowerCase(), form.password)
    auth.signIn(role.value, session)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : ''
    // The panel's own pages only (carrier_admin lives under /carrier-admin, not /carrier_admin).
    const home = router.resolve({ name: `${role.value}-home` }).path
    await router.replace(redirect.startsWith(home) ? redirect : home)
  } catch (error) {
    errors.capture(error, ['password'])
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthLayout :role="role">
    <RoleTabs :active="role" class="tabs" />

    <FormHeading :title="$t('auth.login.title')" :subtitle="$t(`auth.login.subtitle.${role}`)" />

    <transition name="fade">
      <el-alert
        v-if="route.query.registered === '1' && !errors.message.value"
        type="success"
        :title="$t('auth.login.after_register')"
        show-icon
        :closable="false"
        class="alert"
      />
    </transition>
    <transition name="fade">
      <el-alert v-if="errors.message.value" type="error" :title="errors.message.value" show-icon :closable="false" class="alert" />
    </transition>

    <el-form ref="formRef" :model="form" :rules="rules" label-position="top" size="large" @submit.prevent="submit">
      <el-form-item :label="$t('auth.fields.email')" prop="email" :error="errors.fields.email">
        <el-input v-model="form.email" type="email" autocomplete="username" :prefix-icon="Message" placeholder="name@company.com" />
      </el-form-item>
      <el-form-item :label="$t('auth.fields.password')" prop="password" :error="errors.fields.password">
        <el-input
          v-model="form.password"
          type="password"
          show-password
          autocomplete="current-password"
          :prefix-icon="Lock"
          :placeholder="$t('auth.placeholders.password')"
        />
      </el-form-item>

      <el-button type="primary" native-type="submit" :loading="loading" class="submit">
        {{ $t('auth.login.submit') }}
      </el-button>
    </el-form>

    <div class="below">
      <template v-if="role === 'carrier'">
        <span>{{ $t('auth.login.no_account') }}</span>
        <router-link :to="{ name: 'carrier-register' }">{{ $t('auth.login.register_link') }} →</router-link>
      </template>
      <span v-else class="muted">{{ $t('auth.login.admin_note') }}</span>
    </div>
  </AuthLayout>
</template>

<style scoped>
.tabs {
  margin-bottom: 36px;
}
.alert {
  margin-bottom: 20px;
}
.submit {
  width: 100%;
  margin-top: 8px;
}
.below {
  display: flex;
  justify-content: center;
  gap: 6px;
  margin-top: 28px;
  padding-top: 24px;
  border-top: 1px solid var(--border);
  font-size: 14px;
  color: var(--text-muted);
}
.below a {
  font-weight: 600;
}
.muted {
  color: var(--text-soft);
  text-align: center;
}
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
