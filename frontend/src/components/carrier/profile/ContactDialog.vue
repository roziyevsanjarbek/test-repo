<script setup lang="ts">
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { profileApi } from '@/api/carrier'
import type { CarrierProfile } from '@/types/carrier'
import type { CarrierContact } from '@/types/users'
import { useSave } from './useSave'

/** A contact person at one office: new (`contact` null) or edited. */
const props = defineProps<{ target: { locationId: number; contact: CarrierContact | null; office: string } | null }>()
const emit = defineEmits<{ close: []; saved: [profile: CarrierProfile] }>()
const { t } = useI18n()
const { saving, errors, reset, run } = useSave()

const form = reactive({ first_name: '', last_name: '', title: '', phone: '', email: '', is_primary: false })
watch(
  () => props.target,
  (target) => {
    if (!target) return
    reset()
    const c = target.contact
    form.first_name = c?.first_name ?? ''
    form.last_name = c?.last_name ?? ''
    form.title = c?.title ?? ''
    form.phone = c?.phone ?? ''
    form.email = c?.email ?? ''
    form.is_primary = c?.is_primary ?? false
  },
)

async function submit(): Promise<void> {
  const target = props.target
  if (!target) return
  reset()
  if (!form.first_name.trim()) errors.first_name = t('carrier.profile.err.required')
  if (!form.last_name.trim()) errors.last_name = t('carrier.profile.err.required')
  if (!form.phone.trim() && !form.email.trim()) errors.phone = t('carrier.profile.err.phone_or_email')
  if (form.email.trim() && !/^\S+@\S+\.\S+$/.test(form.email.trim())) errors.email = t('carrier.profile.err.email')
  if (Object.keys(errors).length) return
  const payload = {
    first_name: form.first_name.trim(),
    last_name: form.last_name.trim(),
    title: form.title.trim() || null,
    phone: form.phone.trim() || null,
    email: form.email.trim() || null,
    is_primary: form.is_primary,
  }
  const saved = await run(
    () => (target.contact ? profileApi.updateContact(target.contact.id, payload) : profileApi.addContact(target.locationId, payload)),
    t('carrier.profile.done.saved'),
  )
  if (saved) emit('saved', saved)
}
</script>

<template>
  <el-dialog
    :model-value="target !== null"
    :title="target?.contact ? $t('carrier.profile.contacts.edit') : $t('carrier.profile.contacts.add')"
    width="520px"
    align-center
    class="pf-dialog"
    @close="emit('close')"
  >
    <p v-if="target" class="office">{{ target.office }}</p>
    <el-form label-position="top" @submit.prevent="submit">
      <div class="grid2">
        <el-form-item :label="$t('carrier.profile.contacts.first_name')" :error="errors.first_name" required>
          <el-input v-model="form.first_name" maxlength="100" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.contacts.last_name')" :error="errors.last_name" required>
          <el-input v-model="form.last_name" maxlength="100" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.profile.contacts.title')" :error="errors.title">
        <el-input v-model="form.title" maxlength="100" :placeholder="$t('carrier.profile.contacts.title_ph')" />
      </el-form-item>
      <div class="grid2">
        <el-form-item :label="$t('carrier.profile.contacts.phone')" :error="errors.phone">
          <el-input v-model="form.phone" maxlength="30" placeholder="+998 90 123 45 67" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.contacts.email')" :error="errors.email">
          <el-input v-model="form.email" type="email" maxlength="255" />
        </el-form-item>
      </div>
      <el-checkbox v-model="form.is_primary" :disabled="!!target?.contact?.is_primary">{{ $t('carrier.profile.contacts.make_primary') }}</el-checkbox>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.profile.save') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.office {
  margin: -6px 0 12px;
  font-size: 13px;
  color: var(--text-muted);
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 12px;
}
@media (max-width: 560px) {
  .grid2 {
    grid-template-columns: 1fr;
  }
}
</style>
