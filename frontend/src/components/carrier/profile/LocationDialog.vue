<script setup lang="ts">
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { profileApi } from '@/api/carrier'
import type { CarrierProfile } from '@/types/carrier'
import type { CarrierLocation } from '@/types/users'
import { useSave } from './useSave'

/** Adds an office (`target = 'new'`) or edits one. */
const props = defineProps<{ target: CarrierLocation | 'new' | null; first?: boolean }>()
const emit = defineEmits<{ close: []; saved: [profile: CarrierProfile] }>()
const { t } = useI18n()
const { saving, errors, reset, run } = useSave()

const form = reactive({ name: '', address_line1: '', city: '', region: '', phone: '', is_primary: false })
watch(
  () => props.target,
  (target) => {
    if (!target) return
    reset()
    const l = target === 'new' ? null : target
    form.name = l?.name ?? ''
    form.address_line1 = l?.address_line1 ?? ''
    form.city = l?.city ?? ''
    form.region = l?.region ?? ''
    form.phone = l?.phone ?? ''
    form.is_primary = l?.is_primary ?? !!props.first
  },
)

async function submit(): Promise<void> {
  reset()
  for (const k of ['name', 'address_line1', 'city', 'region'] as const) if (!form[k].trim()) errors[k] = t('carrier.profile.err.required')
  if (Object.keys(errors).length) return
  const payload = {
    name: form.name.trim(),
    address_line1: form.address_line1.trim(),
    city: form.city.trim(),
    region: form.region.trim(),
    phone: form.phone.trim() || null,
    is_primary: form.is_primary,
  }
  const target = props.target
  const saved = await run(
    () => (target === 'new' || !target ? profileApi.addLocation(payload) : profileApi.updateLocation(target.id, payload)),
    t('carrier.profile.done.saved'),
  )
  if (saved) emit('saved', saved)
}
</script>

<template>
  <el-dialog
    :model-value="target !== null"
    :title="target === 'new' ? $t('carrier.profile.offices.add') : $t('carrier.profile.offices.edit')"
    width="560px"
    align-center
    class="pf-dialog"
    @close="emit('close')"
  >
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.profile.offices.name')" :error="errors.name" required>
        <el-input v-model="form.name" maxlength="255" :placeholder="$t('carrier.profile.offices.name_ph')" />
      </el-form-item>
      <el-form-item :label="$t('carrier.profile.offices.address')" :error="errors.address_line1" required>
        <el-input v-model="form.address_line1" maxlength="255" :placeholder="$t('carrier.profile.offices.address_ph')" />
      </el-form-item>
      <div class="grid2">
        <el-form-item :label="$t('carrier.profile.offices.city')" :error="errors.city" required>
          <el-input v-model="form.city" maxlength="255" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.offices.region')" :error="errors.region" required>
          <el-input v-model="form.region" maxlength="255" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.profile.offices.phone')" :error="errors.phone">
        <el-input v-model="form.phone" maxlength="30" placeholder="+998 90 123 45 67" />
      </el-form-item>
      <el-checkbox v-model="form.is_primary" :disabled="target !== 'new' && target?.is_primary">{{ $t('carrier.profile.offices.make_primary') }}</el-checkbox>
    </el-form>
    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.profile.save') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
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
