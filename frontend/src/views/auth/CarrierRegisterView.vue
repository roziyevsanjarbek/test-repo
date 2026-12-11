<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { Lock, Message, OfficeBuilding, User } from '@element-plus/icons-vue'
import type { FormInstance, FormRules } from 'element-plus'
import AuthLayout from '@/components/AuthLayout.vue'
import FormHeading from '@/components/form/FormHeading.vue'
import StepIndicator from '@/components/form/StepIndicator.vue'
import PhoneInput from '@/components/form/PhoneInput.vue'
import PasswordStrength from '@/components/form/PasswordStrength.vue'
import SuccessState from '@/components/form/SuccessState.vue'
import PrivacyConsent from '@/components/PrivacyConsent.vue'
import { useLandingSettings } from '@/components/landing/settings'
import { carrierAuth } from '@/api/auth'
import { useServerErrors } from '@/composables/useServerErrors'
import { useWizard } from '@/composables/useWizard'

const router = useRouter()
const { t } = useI18n()
// Carriers agree to IziCarrier's own policy (the shared one until its admins publish a text).
const { privacyUrl } = useLandingSettings()

const formRef = ref<FormInstance>()
const form = reactive({
  company_name: '',
  tin: '',
  state_incorporated: '',
  business_started_at: '',
  website: '',
  phone: '',
  location: { address_line1: '', region: '', city: '' },
  username: '',
  email: '',
  password: '',
  password_confirmation: '',
  privacy_accepted: false,
})

const STEP_FIELDS = [
  ['company_name', 'tin', 'state_incorporated', 'business_started_at', 'website'],
  ['phone', 'location.address_line1', 'location.region', 'location.city'],
  ['username', 'email', 'password', 'password_confirmation', 'privacy_accepted'],
]
const { step, isLast, next, back, jumpToField } = useWizard(formRef, STEP_FIELDS)
const steps = computed(() => [t('auth.register.steps.company'), t('auth.register.steps.office'), t('auth.register.steps.account')])

const loading = ref(false)
const done = ref(false)
const errors = useServerErrors()

const required = () => ({ required: true, message: t('auth.rules.required'), trigger: 'blur' })
const rules = computed<FormRules>(() => ({
  company_name: [required()],
  tin: [required()],
  username: [required()],
  email: [
    { required: true, message: t('auth.rules.email_required'), trigger: 'blur' },
    { type: 'email', message: t('auth.rules.email_invalid'), trigger: 'blur' },
  ],
  website: [{ type: 'url', message: t('auth.rules.url_invalid'), trigger: 'blur' }],
  password: [
    { required: true, message: t('auth.rules.password_required'), trigger: 'blur' },
    { min: 6, message: t('auth.rules.password_min'), trigger: 'blur' },
  ],
  password_confirmation: [
    required(),
    {
      validator: (_r, value, cb) => (value === form.password ? cb() : cb(new Error(t('auth.rules.password_mismatch')))),
      trigger: 'blur',
    },
  ],
  privacy_accepted: [
    { validator: (_r, value, cb) => (value ? cb() : cb(new Error(t('auth.rules.privacy')))), trigger: 'change' },
  ],
}))

const disabledFuture = (date: Date) => date.getTime() > Date.now()

async function onSubmit(): Promise<void> {
  if (!isLast.value) {
    await next()
    return
  }
  if (!(await next())) return

  loading.value = true
  errors.reset()
  try {
    await carrierAuth.register({ ...form, email: form.email.trim().toLowerCase() })
    done.value = true
  } catch (error) {
    jumpToField(errors.capture(error, STEP_FIELDS.flat()))
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthLayout role="carrier" wide>
    <SuccessState v-if="done" :title="$t('auth.register.carrier_done_title')" :text="$t('auth.register.carrier_done_text')">
      <el-button type="primary" size="large" @click="router.push({ name: 'carrier-login', query: { registered: '1' } })">
        {{ $t('auth.register.to_login') }}
      </el-button>
    </SuccessState>

    <template v-else>
      <FormHeading :title="$t('auth.register.carrier_title')" :subtitle="$t('auth.register.carrier_subtitle')" />
      <StepIndicator :steps="steps" :current="step" />

      <el-alert v-if="errors.message.value" type="error" :title="errors.message.value" show-icon :closable="false" class="alert" />

      <el-form ref="formRef" :model="form" :rules="rules" label-position="top" size="large" @submit.prevent="onSubmit">
        <transition name="step" mode="out-in">
          <div v-if="step === 0" key="0" class="grid">
            <el-form-item class="span-2" :label="$t('auth.fields.company_name')" prop="company_name" :error="errors.fields.company_name">
              <el-input v-model="form.company_name" :prefix-icon="OfficeBuilding" maxlength="255" :placeholder="$t('auth.placeholders.company')" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.tin')" prop="tin" :error="errors.fields.tin">
              <el-input v-model="form.tin" inputmode="numeric" placeholder="123456789" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.business_started_at')" prop="business_started_at" :error="errors.fields.business_started_at">
              <el-date-picker
                v-model="form.business_started_at"
                type="date"
                value-format="YYYY-MM-DD"
                format="DD.MM.YYYY"
                :disabled-date="disabledFuture"
                :placeholder="$t('auth.placeholders.date')"
              />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.state_incorporated')" prop="state_incorporated" :error="errors.fields.state_incorporated">
              <el-input v-model="form.state_incorporated" maxlength="100" :placeholder="$t('auth.placeholders.region')" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.website')" prop="website" :error="errors.fields.website">
              <el-input v-model="form.website" placeholder="https://" />
            </el-form-item>
          </div>

          <div v-else-if="step === 1" key="1" class="grid">
            <p class="hint span-2">{{ $t('auth.register.office_hint') }}</p>
            <el-form-item class="span-2" :label="$t('auth.fields.phone')" prop="phone" :error="errors.fields.phone">
              <PhoneInput v-model="form.phone" :maxlength="30" />
            </el-form-item>
            <el-form-item class="span-2" :label="$t('auth.fields.address')" :error="errors.fields['location.address_line1']">
              <el-input v-model="form.location.address_line1" maxlength="255" :placeholder="$t('auth.placeholders.address')" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.region')" :error="errors.fields['location.region']">
              <el-input v-model="form.location.region" maxlength="255" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.city')" :error="errors.fields['location.city']">
              <el-input v-model="form.location.city" maxlength="255" />
            </el-form-item>
          </div>

          <div v-else key="2" class="grid">
            <el-form-item :label="$t('auth.fields.username')" prop="username" :error="errors.fields.username">
              <el-input v-model="form.username" :prefix-icon="User" autocomplete="off" maxlength="255" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.email')" prop="email" :error="errors.fields.email">
              <el-input v-model="form.email" type="email" :prefix-icon="Message" autocomplete="username" placeholder="name@company.com" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.password')" prop="password" :error="errors.fields.password">
              <el-input v-model="form.password" type="password" show-password :prefix-icon="Lock" autocomplete="new-password" />
              <PasswordStrength :password="form.password" />
            </el-form-item>
            <el-form-item :label="$t('auth.fields.password_confirmation')" prop="password_confirmation">
              <el-input v-model="form.password_confirmation" type="password" show-password :prefix-icon="Lock" autocomplete="new-password" />
            </el-form-item>
            <el-form-item class="span-2" prop="privacy_accepted" :error="errors.fields.privacy_accepted">
              <PrivacyConsent v-model="form.privacy_accepted" :href="privacyUrl" />
            </el-form-item>
          </div>
        </transition>

        <div class="nav">
          <el-button v-if="step > 0" size="large" @click="back">{{ $t('auth.register.back') }}</el-button>
          <el-button type="primary" size="large" native-type="submit" :loading="loading" class="nav__next">
            {{ isLast ? $t('auth.register.submit') : $t('auth.register.next') }}
          </el-button>
        </div>
      </el-form>

      <div class="below">
        <span>{{ $t('auth.register.have_account') }}</span>
        <router-link to="/carrier/login">{{ $t('auth.register.login_link') }} →</router-link>
      </div>
    </template>
  </AuthLayout>
</template>

<style scoped src="./register.css"></style>
