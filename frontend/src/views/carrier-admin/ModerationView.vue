<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ListingsModeration from './moderation/ListingsModeration.vue'
import ReportsModeration from './moderation/ReportsModeration.vue'

/** Section 4: moderation — Truck market listings and complaints about carriers' reviews. Both modes. */
const route = useRoute()
const router = useRouter()
const tab = computed({
  get: () => (route.query.tab === 'reports' ? 'reports' : 'listings'),
  set: (value: string) => router.replace({ query: { ...route.query, tab: value === 'reports' ? 'reports' : undefined } }),
})
</script>

<template>
  <div class="page">
    <el-tabs v-model="tab">
      <el-tab-pane :label="$t('carrier_admin.moderation.tabs.listings')" name="listings" lazy>
        <ListingsModeration />
      </el-tab-pane>
      <el-tab-pane :label="$t('carrier_admin.moderation.tabs.reports')" name="reports" lazy>
        <ReportsModeration />
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<style scoped src="./panel.css"></style>
