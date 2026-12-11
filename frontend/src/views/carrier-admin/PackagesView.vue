<script setup lang="ts">
import { computed } from 'vue'
import CarrierPackagesBoard from '@/components/users/CarrierPackagesBoard.vue'
import { carrierAdminDesk } from '@/api/carrierAdmin'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'

/** Section 2: packages — shown in both modes, changed only when IziCarrier runs standalone. */
const { can, standalone } = useCarrierAdminPermissions()
const canEdit = computed(() => standalone.value && can('packages.manage'))
</script>

<template>
  <CarrierPackagesBoard :desk="carrierAdminDesk" :can-edit="canEdit">
    <el-alert v-if="!standalone" type="info" :title="$t('carrier_admin.packages.connected_note')" show-icon :closable="false" class="note" />
  </CarrierPackagesBoard>
</template>

<style scoped>
.note {
  margin-bottom: 16px;
}
</style>
