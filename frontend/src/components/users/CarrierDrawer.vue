<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, CircleClose, Link, Message, Phone } from '@element-plus/icons-vue'
import UserDrawer from '@/components/users/UserDrawer.vue'
import CarrierAccessSection from '@/components/users/CarrierAccessSection.vue'
import UserStatusTag from '@/components/users/UserStatusTag.vue'
import ReasonDialog from '@/components/users/ReasonDialog.vue'
import { parseApiError } from '@/api/errors'
import type { CarrierDesk } from '@/api/carrierDesk'
import { tr } from '@/i18n'
import type { Carrier } from '@/types/users'
import { formatDate } from '@/utils/date'

/**
 * A carrier's card. Shared by IziDriver's admin panel and IziCarrier's own: each
 * passes its API client and what the signed-in admin may do there.
 */
const props = defineProps<{ id: number | null; desk: CarrierDesk; canVerify: boolean; canEditAccess: boolean }>()
const emit = defineEmits<{ close: []; changed: [carrier: Carrier] }>()

const { t } = useI18n()

const open = computed(() => props.id !== null)
const carrier = ref<Carrier | null>(null)
const loading = ref(false)
const loadError = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    carrier.value = await props.desk.carriers.show(id)
  } catch (error) {
    carrier.value = null
    const parsed = parseApiError(error)
    loadError.value = parsed.status === 404 ? t('users.not_found') : tr(parsed.message)
  } finally {
    loading.value = false
  }
}

watch(
  () => props.id,
  (id) => {
    if (id !== null) load(id)
  },
  { immediate: true },
)

const locations = computed(() =>
  [...(carrier.value?.locations ?? [])].sort((a, b) => Number(b.is_primary) - Number(a.is_primary)),
)
const place = (l: { city: string | null; region: string | null; address_line1: string | null }) =>
  [l.address_line1, l.city, l.region].filter(Boolean).join(', ')

/* ---------- actions ---------- */
const busy = ref<string | null>(null)

async function run(kind: string, call: () => Promise<void>, success: string): Promise<boolean> {
  const id = carrier.value!.id
  busy.value = kind
  try {
    await call()
    await load(id)
    if (carrier.value) emit('changed', carrier.value)
    ElMessage.success(success)
    return true
  } catch (error) {
    const parsed = parseApiError(error)
    ElMessage.error(tr(parsed.message, parsed.params))
    return false
  } finally {
    busy.value = null
  }
}

async function approve(): Promise<void> {
  try {
    await ElMessageBox.confirm(t('users.account.approve_text'), t('users.carrier.approve_title'), {
      confirmButtonText: t('users.actions.approve'),
      cancelButtonText: t('common.cancel'),
      type: 'info',
    })
  } catch {
    return
  }
  const id = carrier.value!.id
  await run('approve', () => props.desk.carriers.approve(id), t('users.done.approve'))
}

const rejectOpen = ref(false)
async function reject(reason: string): Promise<void> {
  const id = carrier.value!.id
  if (await run('reject', () => props.desk.carriers.reject(id, reason), t('users.done.reject'))) rejectOpen.value = false
}
</script>

<template>
  <UserDrawer
    :open="open"
    :eyebrow="$t('users.kinds.carrier')"
    :title="carrier?.company_name || (carrier ? $t('users.unnamed') : '')"
    :loading="loading"
    :error="loadError"
    :ready="!!carrier"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="ud-avatar">
        <img v-if="carrier?.logo?.url" :src="carrier.logo.url" alt="" />
        <template v-else>{{ (carrier?.company_name ?? '#').slice(0, 1) }}</template>
      </span>
    </template>
    <template v-if="carrier" #meta>
      <UserStatusTag kind="account" :status="carrier.status" />
      <span>ID {{ carrier.id }}</span>
      <span>{{ $t('users.registered', { date: formatDate(carrier.created_at) }) }}</span>
    </template>

    <template v-if="carrier">
      <el-alert
        v-if="carrier.status === 'rejected' && carrier.rejection_reason"
        type="error"
        :title="$t('users.rejected_because')"
        :description="carrier.rejection_reason"
        show-icon
        :closable="false"
        class="ud-block"
      />
      <el-alert
        v-else-if="carrier.status === 'approved' && carrier.verified_at"
        type="success"
        :title="$t('users.approved_at', { date: formatDate(carrier.verified_at, true) })"
        show-icon
        :closable="false"
        class="ud-block"
      />

      <section class="ud-section">
        <h3>{{ $t('users.sections.company') }}</h3>
        <dl class="ud-facts">
          <div>
            <dt>{{ $t('users.fields.tin') }}</dt>
            <dd>{{ carrier.tin || '—' }}</dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.state_incorporated') }}</dt>
            <dd>{{ carrier.state_incorporated || '—' }}</dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.business_started') }}</dt>
            <dd>
              {{ formatDate(carrier.business_started_at) }}
              <span v-if="carrier.years_in_business" class="ud-muted">· {{ carrier.years_in_business }}</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.fleet') }}</dt>
            <dd>{{ $t('users.carrier.fleet', { vehicles: carrier.vehicles_count, employees: carrier.employees_count }) }}</dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.rating') }}</dt>
            <dd>
              <template v-if="carrier.rating !== null">★ {{ carrier.rating.toFixed(1) }} <span class="ud-muted">({{ carrier.rating_count }})</span></template>
              <span v-else class="ud-muted">{{ $t('users.no_rating') }}</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.website') }}</dt>
            <dd>
              <a v-if="carrier.website" :href="carrier.website" target="_blank" rel="noopener" class="link"><el-icon><Link /></el-icon> {{ carrier.website }}</a>
              <span v-else>—</span>
            </dd>
          </div>
        </dl>
      </section>

      <section class="ud-section">
        <h3>{{ $t('users.sections.account') }}</h3>
        <dl class="ud-facts">
          <div>
            <dt>{{ $t('users.fields.email') }}</dt>
            <dd>
              <a v-if="carrier.email" :href="`mailto:${carrier.email}`" class="link"><el-icon><Message /></el-icon> {{ carrier.email }}</a>
              <span v-else>—</span>
            </dd>
          </div>
          <div>
            <dt>{{ $t('users.fields.username') }}</dt>
            <dd>{{ carrier.username || '—' }}</dd>
          </div>
        </dl>
      </section>

      <section class="ud-section">
        <h3>{{ $t('users.sections.locations') }} <span v-if="locations.length" class="ud-count">{{ locations.length }}</span></h3>
        <div v-for="l in locations" :key="l.id" class="ud-card">
          <b>{{ l.name || place(l) || '—' }}</b>
          <el-tag v-if="l.is_primary" size="small" effect="plain" class="primary">{{ $t('users.carrier.primary') }}</el-tag>
          <p v-if="l.name && place(l)">{{ place(l) }}</p>
          <p v-if="l.phone"><a :href="`tel:${l.phone}`" class="link"><el-icon><Phone /></el-icon> {{ l.phone }}</a></p>
          <p v-for="c in l.contacts" :key="c.id">
            {{ [c.first_name, c.last_name].filter(Boolean).join(' ') }}<template v-if="c.title"> · {{ c.title }}</template>
            <template v-if="c.phone"> · <a :href="`tel:${c.phone}`">{{ c.phone }}</a></template>
            <template v-if="c.email"> · <a :href="`mailto:${c.email}`">{{ c.email }}</a></template>
          </p>
        </div>
        <p v-if="!locations.length" class="ud-muted">{{ $t('users.carrier.no_locations') }}</p>
      </section>

      <!-- keyed by status: approving writes the default package down, so re-read it -->
      <CarrierAccessSection :key="`${carrier.id}-${carrier.status}`" :carrier-id="carrier.id" :desk="desk" :can-edit="canEditAccess" />
    </template>

    <template v-if="carrier && canVerify && carrier.status !== 'approved'" #actions>
      <el-button type="primary" size="large" :icon="Check" :loading="busy === 'approve'" @click="approve">
        {{ $t('users.actions.approve') }}
      </el-button>
      <el-button v-if="carrier.status !== 'rejected'" size="large" class="ud-danger-soft" :icon="CircleClose" @click="rejectOpen = true">
        {{ $t('users.actions.reject') }}
      </el-button>
    </template>
    <template v-else-if="carrier && canVerify" #actions>
      <el-button size="large" class="ud-danger-soft" :icon="CircleClose" @click="rejectOpen = true">
        {{ $t('users.actions.revoke') }}
      </el-button>
    </template>

    <template #overlay>
      <ReasonDialog
        v-model="rejectOpen"
        :title="$t(carrier?.status === 'approved' ? 'users.account.revoke_title' : 'users.carrier.reject_title')"
        :text="$t('users.account.reject_text')"
        :loading="busy === 'reject'"
        @submit="reject"
      />
    </template>
  </UserDrawer>
</template>

<style scoped>
.link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
}
.primary {
  margin-left: 8px;
}
</style>
