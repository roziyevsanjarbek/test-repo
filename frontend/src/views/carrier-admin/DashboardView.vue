<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { ChatDotRound, CircleCheck, CircleClose, Clock, Promotion, Star, Van } from '@element-plus/icons-vue'
import { carrierAdminApi, type CarrierAdminDashboard } from '@/api/carrierAdmin'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/date'

/** Section 1: carriers by status, what waits for moderation, who signed up last. */
const auth = useAuthStore()
const d = ref<CarrierAdminDashboard | null>(null)
const loading = ref(true)
const failed = ref(false)

async function load(): Promise<void> {
  loading.value = true
  try {
    d.value = await carrierAdminApi.dashboard()
    failed.value = false
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(load)

const carrierTiles = computed(() =>
  d.value
    ? [
        { key: 'pending', value: d.value.carriers.pending, icon: Clock, tone: 'amber' },
        { key: 'approved', value: d.value.carriers.approved, icon: CircleCheck, tone: 'green' },
        { key: 'rejected', value: d.value.carriers.rejected, icon: CircleClose, tone: 'red' },
        { key: 'total', value: d.value.carriers.total, icon: Van, tone: 'blue' },
      ]
    : [],
)
const waitingTiles = computed(() =>
  d.value
    ? [
        { key: 'truck_listings', value: d.value.moderation.truck_listings, icon: Promotion, tone: 'violet' },
        { key: 'review_reports', value: d.value.moderation.review_reports, icon: Star, tone: 'orange' },
        ...(d.value.unanswered_support === null ? [] : [{ key: 'unanswered_support', value: d.value.unanswered_support, icon: ChatDotRound, tone: 'cyan' }]),
      ]
    : [],
)
const STATUS_TONE: Record<string, string> = { pending: 'amber', approved: 'green', rejected: 'red' }
</script>

<template>
  <div class="dash" v-loading="loading && !d">
    <h2 class="dash__hello">{{ $t('carrier_admin.dashboard.greeting', { name: auth.user('carrier_admin')?.name ?? '' }) }}</h2>

    <el-result v-if="failed && !d" icon="warning" :title="$t('carrier_admin.dashboard.failed')">
      <template #extra>
        <el-button type="primary" @click="load">{{ $t('carrier_admin.dashboard.retry') }}</el-button>
      </template>
    </el-result>

    <template v-if="d">
      <section>
        <h3>{{ $t('carrier_admin.dashboard.carriers') }}</h3>
        <div class="tiles">
          <div v-for="tile in carrierTiles" :key="tile.key" class="tile">
            <span class="crm-ico" :class="`crm-ico--${tile.tone}`"><el-icon><component :is="tile.icon" /></el-icon></span>
            <div>
              <b>{{ tile.value }}</b>
              <small>{{ $t(`carrier_admin.dashboard.${tile.key}`) }}</small>
            </div>
          </div>
        </div>
      </section>

      <section>
        <h3>{{ $t('carrier_admin.dashboard.moderation') }}</h3>
        <div class="tiles">
          <div v-for="tile in waitingTiles" :key="tile.key" class="tile">
            <span class="crm-ico" :class="`crm-ico--${tile.tone}`"><el-icon><component :is="tile.icon" /></el-icon></span>
            <div>
              <b>{{ tile.value }}</b>
              <small>{{ $t(`carrier_admin.dashboard.${tile.key}`) }}</small>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <h3>{{ $t('carrier_admin.dashboard.latest_carriers') }}</h3>
        <el-empty v-if="!d.latest_carriers.length" :description="$t('carrier_admin.dashboard.empty')" :image-size="72" />
        <ul v-else class="latest">
          <li v-for="c in d.latest_carriers" :key="c.id">
            <span class="latest__name">{{ c.company_name }}</span>
            <span class="crm-badge" :class="`crm-badge--${STATUS_TONE[c.status] ?? 'blue'}`">{{ $t(`carrier_admin.dashboard.status.${c.status}`) }}</span>
            <time>{{ c.created_at ? formatDate(c.created_at) : '' }}</time>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>

<style scoped>
.dash {
  display: grid;
  gap: 28px;
  min-height: 240px;
}
.dash__hello {
  margin: 0;
  font-size: 22px;
}
h3 {
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-muted);
}
.tiles {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 14px;
}
.tile,
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-sm);
}
.tile {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px;
}
.tile b {
  display: block;
  font-size: 24px;
  line-height: 1.1;
}
.tile small {
  color: var(--text-muted);
}
.card {
  padding: 20px;
}
.latest {
  margin: 0;
  padding: 0;
  list-style: none;
}
.latest li {
  display: grid;
  grid-template-columns: 1fr auto 110px;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  border-top: 1px solid var(--border);
}
.latest li:first-child {
  border-top: 0;
}
.latest__name {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.latest time {
  color: var(--text-soft);
  font-size: 13px;
  text-align: right;
}
</style>
