<script setup lang="ts">
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { Check, CircleClose, Clock, Key, Link, Message, OfficeBuilding, Phone, User, Van } from '@element-plus/icons-vue'
import RecordSheet, { type SheetSection } from '@/components/RecordSheet.vue'
import UserStatusTag from '@/components/users/UserStatusTag.vue'
import ReasonDialog from '@/components/users/ReasonDialog.vue'
import CarrierAccessSection from '@/components/users/CarrierAccessSection.vue'
import CarrierEmployees from '@/components/users/sheet/CarrierEmployees.vue'
import CarrierVehicles from '@/components/users/sheet/CarrierVehicles.vue'
import CarrierHistory from '@/components/users/sheet/CarrierHistory.vue'
import { useCarrierReview } from '@/composables/useCarrierReview'
import { formatDate } from '@/utils/date'
import type { CarrierDesk } from '@/api/carrierDesk'
import type { Carrier } from '@/types/users'

/**
 * A carrier opened beside the carriers list: the company, its drivers and
 * trucks, its panel pages and its history, each a section of the sheet.
 */
const props = defineProps<{
  id: number | null
  section: string
  /** IziCarrier's admin API. */
  desk: CarrierDesk
  /** Approve / reject — only when IziCarrier runs standalone. */
  canVerify: boolean
  /** Change the carrier's package and pages. */
  canEditAccess: boolean
}>()
const emit = defineEmits<{ close: []; changed: [carrier: Carrier]; 'update:section': [key: string] }>()

const { t } = useI18n()
const desk = props.desk
const { carrier, loading, loadError, busy, locations, place, approve, rejectOpen, reject } = useCarrierReview(
  toRef(props, 'id'),
  desk,
  (c) => emit('changed', c),
)

const sections = computed<SheetSection[]>(() => [
  { key: 'overview', label: t('users.sheet.sections.overview'), icon: OfficeBuilding, group: 1 },
  { key: 'drivers', label: t('users.sheet.sections.drivers'), icon: User, count: carrier.value?.employees_count, group: 2 },
  { key: 'vehicles', label: t('users.sheet.sections.vehicles'), icon: Van, count: carrier.value?.vehicles_count, group: 2 },
  { key: 'access', label: t('users.sheet.sections.access'), icon: Key, group: 3 },
  { key: 'history', label: t('users.sheet.sections.history'), icon: Clock, group: 4 },
])

const title = computed(() => carrier.value?.company_name || (carrier.value ? t('users.unnamed') : ''))
</script>

<template>
  <RecordSheet
    :open="id !== null"
    :eyebrow="$t('users.kinds.carrier')"
    :title="title"
    :loading="loading"
    :error="loadError"
    :ready="!!carrier"
    :sections="sections"
    :section="section"
    @update:section="emit('update:section', $event)"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="cs-avatar">
        <img v-if="carrier?.logo?.url" :src="carrier.logo.url" alt="" />
        <template v-else>{{ (carrier?.company_name ?? '#').slice(0, 1) }}</template>
      </span>
    </template>
    <template v-if="carrier" #meta>
      <UserStatusTag kind="account" :status="carrier.status" />
      <span class="cs-mono">ID {{ carrier.id }}</span>
      <span v-if="carrier.tin">{{ $t('users.fields.tin') }} <span class="cs-mono">{{ carrier.tin }}</span></span>
      <span>{{ $t('users.registered', { date: formatDate(carrier.created_at) }) }}</span>
    </template>
    <template v-if="carrier && canVerify" #actions>
      <template v-if="carrier.status !== 'approved'">
        <el-button v-if="carrier.status !== 'rejected'" class="cs-danger" :icon="CircleClose" @click="rejectOpen = true">
          {{ $t('users.actions.reject') }}
        </el-button>
        <el-button type="primary" :icon="Check" :loading="busy === 'approve'" @click="approve()">
          {{ $t('users.actions.approve') }}
        </el-button>
      </template>
      <el-button v-else class="cs-danger" :icon="CircleClose" @click="rejectOpen = true">
        {{ $t('users.actions.revoke') }}
      </el-button>
    </template>

    <template v-if="carrier" #alerts>
      <el-alert
        v-if="carrier.status === 'rejected' && carrier.rejection_reason"
        type="error"
        :title="$t('users.rejected_because')"
        :description="carrier.rejection_reason"
        show-icon
        :closable="false"
      />
    </template>

    <!-- overview -->
    <template v-if="carrier" #section-overview>
      <div class="rs-tiles">
        <button type="button" class="rs-tile cs-tile-btn" @click="emit('update:section', 'drivers')">
          <span>{{ $t('users.sheet.sections.drivers') }}</span>
          <b>{{ carrier.employees_count }}</b>
          <small>{{ $t('users.sheet.employees.working') }}</small>
        </button>
        <button type="button" class="rs-tile cs-tile-btn" @click="emit('update:section', 'vehicles')">
          <span>{{ $t('users.sheet.sections.vehicles') }}</span>
          <b>{{ carrier.vehicles_count }}</b>
          <small>{{ $t('users.sheet.vehicles.in_fleet') }}</small>
        </button>
        <div class="rs-tile">
          <span>{{ $t('users.fields.rating') }}</span>
          <b>{{ carrier.rating !== null ? `★ ${carrier.rating.toFixed(1)}` : '—' }}</b>
          <small>{{ $t('users.sheet.reviews_n', { n: carrier.rating_count }) }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('users.columns.status') }}</span>
          <b class="cs-tile-small" :class="`cs-status--${carrier.status}`">{{ $t(`users.account_statuses.${carrier.status}`) }}</b>
          <small v-if="carrier.verified_at">{{ formatDate(carrier.verified_at) }}</small>
          <small v-else>{{ $t('users.registered', { date: formatDate(carrier.created_at) }) }}</small>
        </div>
      </div>

      <section class="rs-card">
        <h3>{{ $t('users.sections.company') }}</h3>
        <dl class="rs-facts">
          <div>
            <dt>{{ $t('users.fields.tin') }}</dt>
            <dd class="cs-mono">{{ carrier.tin || '—' }}</dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.state_incorporated') }}</dt>
            <dd>{{ carrier.state_incorporated || '—' }}</dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.business_started') }}</dt>
            <dd>
              {{ formatDate(carrier.business_started_at) }}
              <span v-if="carrier.years_in_business" class="rs-muted">· {{ carrier.years_in_business }}</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.website') }}</dt>
            <dd>
              <a v-if="carrier.website" :href="carrier.website" target="_blank" rel="noopener" class="rs-link">
                <el-icon><Link /></el-icon> {{ carrier.website }}
              </a>
              <span v-else>—</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.email') }}</dt>
            <dd>
              <a v-if="carrier.email" :href="`mailto:${carrier.email}`" class="rs-link">
                <el-icon><Message /></el-icon> {{ carrier.email }}
              </a>
              <span v-else>—</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.username') }}</dt>
            <dd>{{ carrier.username || '—' }}</dd>
          </div>
        </dl>
      </section>

      <section class="rs-card">
        <h3>
          {{ $t('users.sections.locations') }}
          <span v-if="locations.length" class="rs-nav__count">{{ locations.length }}</span>
        </h3>
        <div v-if="locations.length" class="cs-places">
          <div v-for="l in locations" :key="l.id" class="cs-place">
            <div class="cs-place__head">
              <b>{{ l.name || place(l) || '—' }}</b>
              <el-tag v-if="l.is_primary" size="small" effect="plain">{{ $t('users.carrier.primary') }}</el-tag>
            </div>
            <p v-if="l.name && place(l)">{{ place(l) }}</p>
            <p v-if="l.phone">
              <a :href="`tel:${l.phone}`" class="rs-link"><el-icon><Phone /></el-icon> {{ l.phone }}</a>
            </p>
            <p v-for="c in l.contacts" :key="c.id">
              {{ [c.first_name, c.last_name].filter(Boolean).join(' ') }}<template v-if="c.title"> · {{ c.title }}</template>
              <template v-if="c.phone"> · <a :href="`tel:${c.phone}`">{{ c.phone }}</a></template>
            </p>
          </div>
        </div>
        <p v-else class="rs-muted">{{ $t('users.carrier.no_locations') }}</p>
      </section>
    </template>

    <!-- drivers, trucks, pages, timeline: each loads when opened -->
    <template v-if="carrier" #section-drivers><CarrierEmployees :carrier-id="carrier.id" :desk="desk" /></template>
    <template v-if="carrier" #section-vehicles><CarrierVehicles :carrier-id="carrier.id" :desk="desk" /></template>
    <template v-if="carrier" #section-access>
      <div class="rs-card cs-access">
        <!-- keyed by status: approving writes the default package down, so re-read it -->
        <CarrierAccessSection
          :key="`${carrier.id}-${carrier.status}`"
          :carrier-id="carrier.id"
          :desk="desk"
          :can-edit="canEditAccess"
        />
      </div>
    </template>
    <template v-if="carrier" #section-history><CarrierHistory :carrier-id="carrier.id" :desk="desk" /></template>

    <template #overlay>
      <ReasonDialog
        v-model="rejectOpen"
        :title="$t(carrier?.status === 'approved' ? 'users.account.revoke_title' : 'users.carrier.reject_title')"
        :text="$t('users.account.reject_text')"
        :loading="busy === 'reject'"
        @submit="reject"
      />
    </template>
  </RecordSheet>
</template>

<style scoped>
.cs-avatar {
  display: grid;
  flex-shrink: 0;
  place-items: center;
  width: 48px;
  height: 48px;
  overflow: hidden;
  border-radius: 14px;
  background: var(--avatar-bg, #0f6575);
  color: #fff;
  font-size: 20px;
  font-weight: 650;
}
.cs-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #fff;
}
.cs-mono {
  font-family: var(--font-mono, ui-monospace, monospace);
  font-size: 0.95em;
}
.cs-danger {
  --el-button-text-color: var(--el-color-danger);
  --el-button-border-color: color-mix(in srgb, var(--el-color-danger) 30%, transparent);
  --el-button-hover-text-color: var(--el-color-danger);
  --el-button-hover-bg-color: color-mix(in srgb, var(--el-color-danger) 7%, transparent);
  --el-button-hover-border-color: color-mix(in srgb, var(--el-color-danger) 45%, transparent);
}
.cs-tile-btn {
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.cs-tile-btn:hover {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 3px var(--ring);
}
.cs-tile-small {
  font-size: 17px !important;
}
.cs-status--approved {
  color: #12a160;
}
.cs-status--rejected {
  color: var(--el-color-danger);
}
.cs-status--pending {
  color: #c27803;
}
/* the access section is shared with the page and the drawer: give its heading the sheet's look */
.cs-access :deep(.ud-section > h3) {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 14px;
  font-size: 15px;
  font-weight: 650;
  letter-spacing: normal;
  text-transform: none;
  color: var(--text);
}
.cs-access :deep(.ud-count) {
  padding: 1px 8px;
  border-radius: 8px;
  background: var(--surface-muted);
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
}
.cs-access :deep(.ud-muted) {
  color: var(--text-muted);
}
.cs-places {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 10px;
}
.cs-place {
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--surface-muted);
}
.cs-place__head {
  display: flex;
  align-items: center;
  gap: 8px;
}
.cs-place__head b {
  font-weight: 600;
}
.cs-place p {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.cs-place p a {
  color: inherit;
}
</style>
