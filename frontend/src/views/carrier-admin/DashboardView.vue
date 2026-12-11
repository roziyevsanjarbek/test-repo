<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import { ArrowRight, ChatDotRound, CircleCheck, CircleClose, Clock, Promotion, Star, Van } from '@element-plus/icons-vue'
import UserStatusTag from '@/components/users/UserStatusTag.vue'
import { carrierAdminApi, type CarrierAdminDashboard } from '@/api/carrierAdmin'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/date'
import type { AccountStatus } from '@/types/users'

/**
 * Section 1: carriers by status, what waits for moderation, who signed up last.
 * Each figure opens the list it counts; a new carrier opens in the sheet.
 */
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

type Tile = { key: string; value: number; icon: unknown; tone: string; to: RouteLocationRaw }
const carriersAt = (status?: AccountStatus): RouteLocationRaw => ({ name: 'carrier_admin-carriers', query: status ? { status } : {} })

const carrierTiles = computed<Tile[]>(() =>
  d.value
    ? [
        { key: 'pending', value: d.value.carriers.pending, icon: Clock, tone: 'amber', to: carriersAt('pending') },
        { key: 'approved', value: d.value.carriers.approved, icon: CircleCheck, tone: 'green', to: carriersAt('approved') },
        { key: 'rejected', value: d.value.carriers.rejected, icon: CircleClose, tone: 'red', to: carriersAt('rejected') },
        { key: 'total', value: d.value.carriers.total, icon: Van, tone: 'blue', to: carriersAt() },
      ]
    : [],
)
const waitingTiles = computed<Tile[]>(() =>
  d.value
    ? [
        { key: 'truck_listings', value: d.value.moderation.truck_listings, icon: Promotion, tone: 'violet', to: { name: 'carrier_admin-moderation' } },
        { key: 'review_reports', value: d.value.moderation.review_reports, icon: Star, tone: 'amber', to: { name: 'carrier_admin-moderation', query: { tab: 'reports' } } },
        ...(d.value.unanswered_support === null
          ? []
          : [{ key: 'unanswered_support', value: d.value.unanswered_support, icon: ChatDotRound, tone: 'red', to: { name: 'carrier_admin-support' } }]),
      ]
    : [],
)
const asStatus = (status: string) => status as AccountStatus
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
        <div class="kpis">
          <router-link v-for="tile in carrierTiles" :key="tile.key" :to="tile.to" class="kpi">
            <span class="kpi__label">
              <i class="kpi__icon" :class="`kpi__icon--${tile.tone}`"><el-icon><component :is="tile.icon" /></el-icon></i>
              {{ $t(`carrier_admin.dashboard.${tile.key}`) }}
            </span>
            <span class="kpi__value">{{ tile.value }}</span>
          </router-link>
        </div>
      </section>

      <section>
        <h3>{{ $t('carrier_admin.dashboard.moderation') }}</h3>
        <div class="kpis">
          <router-link v-for="tile in waitingTiles" :key="tile.key" :to="tile.to" class="kpi">
            <span class="kpi__label">
              <i class="kpi__icon" :class="`kpi__icon--${tile.tone}`"><el-icon><component :is="tile.icon" /></el-icon></i>
              {{ $t(`carrier_admin.dashboard.${tile.key}`) }}
            </span>
            <span class="kpi__value">{{ tile.value }}</span>
          </router-link>
        </div>
      </section>

      <section class="card">
        <header class="card__head">
          <h3>{{ $t('carrier_admin.dashboard.latest_carriers') }}</h3>
          <router-link :to="carriersAt()" class="card__more">
            {{ $t('users.all') }} <el-icon><ArrowRight /></el-icon>
          </router-link>
        </header>
        <el-empty v-if="!d.latest_carriers.length" :description="$t('carrier_admin.dashboard.empty')" :image-size="72" />
        <ul v-else class="latest">
          <li v-for="c in d.latest_carriers" :key="c.id">
            <router-link :to="{ name: 'carrier_admin-carriers', query: { open: c.id } }" class="latest__row">
              <span class="latest__avatar">{{ (c.company_name ?? '#').slice(0, 1) }}</span>
              <span class="latest__name">{{ c.company_name }}</span>
              <UserStatusTag kind="account" :status="asStatus(c.status)" size="sm" />
              <time>{{ c.created_at ? formatDate(c.created_at) : '' }}</time>
            </router-link>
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
  font-size: 24px;
  font-weight: 700;
  letter-spacing: -0.03em;
}
h3 {
  margin: 0 0 12px;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}
.kpi {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  padding: 16px 18px;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  box-shadow: var(--shadow-sm);
  transition: border-color 0.15s ease, transform 0.15s ease;
}
.kpi:hover {
  color: var(--text);
  border-color: var(--el-color-primary-light-5);
  transform: translateY(-1px);
}
.kpi__label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-muted);
}
.kpi__icon {
  --c: var(--el-color-primary);
  display: grid;
  flex: none;
  place-items: center;
  width: 30px;
  height: 30px;
  border-radius: 9px;
  color: var(--c);
  background: color-mix(in srgb, var(--c) 13%, transparent);
  font-style: normal;
}
.kpi__icon--blue {
  --c: var(--brand-solid, #3a6ff8);
}
.kpi__icon--amber {
  --c: #d97706;
}
.kpi__icon--green {
  --c: #059669;
}
.kpi__icon--violet {
  --c: #7c3aed;
}
.kpi__icon--red {
  --c: #dc2626;
}
.kpi__value {
  margin-top: 4px;
  font: 700 28px/1.15 var(--font-sans);
  letter-spacing: -0.01em;
}
.card {
  padding: 20px;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  background: var(--surface);
  box-shadow: var(--shadow-sm);
}
.card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 6px;
}
.card__head h3 {
  margin: 0;
}
.card__more {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--el-color-primary);
  text-decoration: none;
}
.latest {
  margin: 0;
  padding: 0;
  list-style: none;
}
.latest li + li {
  border-top: 1px solid var(--border);
}
.latest__row {
  display: grid;
  grid-template-columns: 36px 1fr auto 110px;
  align-items: center;
  gap: 12px;
  padding: 10px 8px;
  margin: 0 -8px;
  border-radius: 10px;
  color: var(--text);
  text-decoration: none;
  transition: background-color 0.15s ease;
}
.latest__row:hover {
  background: color-mix(in srgb, var(--el-color-primary) 6%, var(--surface));
}
.latest__avatar {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: var(--brand-50, var(--surface-muted));
  color: var(--brand-700, var(--text));
  font-weight: 700;
  text-transform: uppercase;
}
.latest__name {
  min-width: 0;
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
@media (max-width: 1100px) {
  .kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 560px) {
  .latest__row {
    grid-template-columns: 36px 1fr auto;
  }
  .latest time {
    display: none;
  }
}
</style>
