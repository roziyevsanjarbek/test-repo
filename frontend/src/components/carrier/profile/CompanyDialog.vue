<script setup lang="ts">
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { profileApi } from '@/api/carrier'
import type { CarrierProfile } from '@/types/carrier'
import { useSave } from './useSave'

/** Company name, where it is registered, website and since when it works. */
const props = defineProps<{ profile: CarrierProfile | null; open: boolean }>()
const emit = defineEmits<{ close: []; saved: [profile: CarrierProfile] }>()
const { t } = useI18n()
const { saving, errors, reset, run } = useSave()

const form = reactive({ company_name: '', state_incorporated: '', website: '', business_started_at: null as string | null })
watch(
  () => props.open,
  (open) => {
    if (!open || !props.profile) return
    reset()
    form.company_name = props.profile.company_name ?? ''
    form.state_incorporated = props.profile.state_incorporated ?? ''
    form.website = props.profile.website ?? ''
    form.business_started_at = props.profile.business_started_at
  },
)

async function submit(): Promise<void> {
  if (!form.company_name.trim()) {
    errors.company_name = t('carrier.profile.err.company_name')
    return
  }
  let website = form.website.trim()
  if (website && !/^https?:\/\//i.test(website)) website = `https://${website}`
  const saved = await run(
    () =>
      profileApi.update({
        company_name: form.company_name.trim(),
        state_incorporated: form.state_incorporated.trim() || null,
        website: website || null,
        business_started_at: form.business_started_at,
      }),
    t('carrier.profile.done.saved'),
  )
  if (saved) emit('saved', saved)
}
</script>

<template>
  <el-dialog :model-value="open" :title="$t('carrier.profile.company.edit')" width="560px" align-center class="pf-dialog" @close="emit('close')">
    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item :label="$t('carrier.profile.company.name')" :error="errors.company_name" required>
        <el-input v-model="form.company_name" maxlength="255" />
      </el-form-item>
      <div class="grid2">
        <el-form-item :label="$t('carrier.profile.company.state')" :error="errors.state_incorporated">
          <el-input v-model="form.state_incorporated" maxlength="255" :placeholder="$t('carrier.profile.company.state_ph')" />
        </el-form-item>
        <el-form-item :label="$t('carrier.profile.company.started')" :error="errors.business_started_at">
          <el-date-picker v-model="form.business_started_at" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :disabled-date="(d: Date) => d > new Date()" class="full" />
        </el-form-item>
      </div>
      <el-form-item :label="$t('carrier.profile.company.website')" :error="errors.website">
        <el-input v-model="form.website" maxlength="255" placeholder="https://example.uz" />
      </el-form-item>
      <p class="note">{{ $t('carrier.profile.company.tin_note') }}</p>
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
.full {
  width: 100%;
}
.note {
  margin: 0;
  font-size: 12px;
  color: var(--text-muted);
}
@media (max-width: 560px) {
  .grid2 {
    grid-template-columns: 1fr;
  }
}
</style>
