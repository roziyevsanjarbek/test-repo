<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, Close, Phone, Right, Star } from '@element-plus/icons-vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import TrackingMap from '@/components/carrier/TrackingMap.vue'
import { assignmentsApi, employeesApi, vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { ActiveEmployee, CargoAssignment, Tracking, Vehicle } from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { assignmentView, initials, mapsLink, placeName, weightLabel } from '@/utils/carrier'

const props = defineProps<{ id: number | null }>()
const emit = defineEmits<{ close: []; changed: [] }>()

const { t, te } = useI18n()

const assignment = ref<CargoAssignment | null>(null)
const tracking = ref<Tracking | null>(null)
const loading = ref(false)
const loadError = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const [a, tr2] = await Promise.all([assignmentsApi.show(id), assignmentsApi.tracking(id).catch(() => null)])
    assignment.value = a
    tracking.value = tr2
  } catch (e) {
    assignment.value = null
    const parsed = parseApiError(e)
    loadError.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => id !== null && load(id),
  { immediate: true },
)
defineExpose({ reload: () => assignment.value && load(assignment.value.id) })

const view = computed(() => (assignment.value ? assignmentView(assignment.value) : null))
const active = computed(() => ['assigned', 'accepted', 'started'].includes(assignment.value?.status ?? ''))
const steps = computed(() => [...(tracking.value?.status_history ?? [])].sort((a, b) => (a.occurred_at ?? '').localeCompare(b.occurred_at ?? '')))
/* ---------- map ---------- */
const mapRef = ref<InstanceType<typeof TrackingMap> | null>(null)
const point = (l?: { latitude: number | null; longitude: number | null } | null) =>
  l && l.latitude != null && l.longitude != null ? { lat: l.latitude, lng: l.longitude } : null
const driverPoint = computed(() => {
  const d = tracking.value?.driver_location
  return d ? { lat: d.latitude, lng: d.longitude } : null
})
const pathPoints = computed(() => steps.value.map((s) => point(s)).filter(Boolean) as { lat: number; lng: number }[])
/** No position for 15 minutes: the dot turns grey. */
const stale = computed(() => {
  const at = tracking.value?.driver_location?.recorded_at
  return !at || Date.now() - new Date(at.replace(' ', 'T')).getTime() > 15 * 60 * 1000
})

// While the trip runs, refresh the position every 30 s.
let poll: ReturnType<typeof setInterval> | undefined
watch(
  () => [props.id, active.value] as const,
  ([id, isActive]) => {
    clearInterval(poll)
    if (id !== null && isActive) {
      poll = setInterval(async () => {
        tracking.value = await assignmentsApi.tracking(id).catch(() => tracking.value)
      }, 30000)
    }
  },
)
onBeforeUnmount(() => clearInterval(poll))

const stepLabel = (s: { status: string; label: string }) => (te(`carrier.steps.${s.status}`) ? t(`carrier.steps.${s.status}`) : s.label)
const price = computed(() => {
  const p = assignment.value?.price
  return p ? formatMoney(p.amount, p.currency) : null
})

/* ---------- actions ---------- */
const busy = ref(false)

async function confirm(): Promise<void> {
  const a = assignment.value
  if (!a) return
  try {
    await ElMessageBox.confirm(t('carrier.assignments.confirm_text'), t('carrier.assignments.confirm_title'), {
      confirmButtonText: t('carrier.assignments.actions.confirm'),
      cancelButtonText: t('common.cancel'),
      type: 'info',
    })
  } catch {
    return
  }
  await run(() => assignmentsApi.confirm(a.id), 'carrier.assignments.confirmed')
}

// change driver
const driverOpen = ref(false)
const employees = ref<ActiveEmployee[]>([])
const vehicles = ref<Vehicle[]>([])
const newDriver = ref<number | null>(null)
const newVehicle = ref<number | null>(null)
async function openDriver(): Promise<void> {
  newDriver.value = null
  newVehicle.value = assignment.value?.vehicle?.id ?? null
  driverOpen.value = true
  const [e, v] = await Promise.all([
    employeesApi.active().catch(() => []),
    vehiclesApi.list({ status: 'active', per_page: 100 }).then((p) => p.items).catch(() => []),
  ])
  employees.value = e.filter((x) => x.driver_id !== assignment.value?.driver?.id)
  vehicles.value = v
}
async function submitDriver(): Promise<void> {
  const a = assignment.value
  if (!a || !newDriver.value) return
  await run(() => assignmentsApi.assignDriver(a.id, newDriver.value!, newVehicle.value), 'carrier.assignments.driver_dialog.done')
  driverOpen.value = false
}

// reviews
const reviewOpen = ref(false)
const rating = ref(0)
const comment = ref('')
function openReview(): void {
  rating.value = 0
  comment.value = ''
  reviewOpen.value = true
}
async function submitReview(): Promise<void> {
  const a = assignment.value
  if (!a || !rating.value) return
  await run(() => assignmentsApi.reviewDriver(a.id, { rating: rating.value, comment: comment.value.trim() || null }), 'carrier.assignments.review_dialog.done')
  reviewOpen.value = false
}

async function run(action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = true
  try {
    await action()
    ElMessage.success(t(doneKey))
    if (assignment.value) await load(assignment.value.id)
    emit('changed')
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <el-drawer :model-value="id !== null" size="820px" :with-header="false" class="asg-drawer" @close="emit('close')">
    <div class="drawer">
      <el-skeleton v-if="loading && !assignment" :rows="10" animated class="pad" />
      <el-result v-else-if="loadError" icon="warning" :title="loadError" />

      <template v-else-if="assignment">
        <header class="head">
          <div class="head__main">
            <div class="head__line">
              <span class="pill" :class="`pill--${assignment.status}`"><i />{{ $t(`carrier.assignments.status.${assignment.status}`) }}</span>
              <span class="kind">#{{ assignment.id }}</span>
            </div>
            <h2 v-if="view" class="route">
              <span>{{ placeName(view.from) }}</span>
              <el-icon class="route__arrow"><Right /></el-icon>
              <span>{{ placeName(view.to) }}</span>
            </h2>
            <p v-if="view" class="sub">
              {{ [view.name, weightLabel(view.weightKg), view.transport].filter(Boolean).join(' · ') }}
              · {{ $t('carrier.trips.loading') }}: {{ formatDate(view.loadingAt, true) }}
            </p>
          </div>
          <div v-if="price" class="price">
            <b>{{ price }}</b>
            <span v-if="assignment.price?.advance_amount">{{ $t('carrier.trips.advance', { amount: formatMoney(assignment.price.advance_amount, assignment.price.currency) }) }}</span>
          </div>
          <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
        </header>

        <div class="body">
          <el-alert v-if="assignment.status === 'cancelled'" type="error" :title="$t('carrier.assignments.status.cancelled')" :description="assignment.cancel_reason ?? undefined" show-icon :closable="false" class="block" />

          <!-- who -->
          <div class="who">
            <div class="who__card">
              <span class="avatar">{{ initials(assignment.driver?.name) }}</span>
              <div class="who__main">
                <span class="label">{{ $t('carrier.assignments.driver') }}</span>
                <b>{{ assignment.driver?.name ?? $t('carrier.assignments.no_driver') }}</b>
                <a v-if="assignment.driver?.phone_number" :href="`tel:${assignment.driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ assignment.driver.phone_number }}</a>
              </div>
              <ChatButton v-if="assignment.driver" type="driver" :id="assignment.driver.id" size="small" />
            </div>
            <div class="who__card">
              <div class="who__main">
                <span class="label">{{ $t('carrier.assignments.vehicle') }}</span>
                <PlateBadge v-if="assignment.vehicle" :plate="assignment.vehicle.plate_number" size="sm" />
                <span v-else class="muted">{{ $t('carrier.assignments.no_vehicle') }}</span>
              </div>
            </div>
          </div>

          <!-- map -->
          <section class="section section--first">
            <h3>{{ $t('carrier.assignments.tracking.location') }}</h3>
            <TrackingMap
              ref="mapRef"
              :from="point(tracking?.route.from)"
              :to="point(tracking?.route.to)"
              :driver="driverPoint"
              :path="pathPoints"
              :driver-name="assignment.driver?.name"
            />
            <div class="loc">
              <template v-if="tracking?.driver_location">
                <span class="loc__live" :class="{ 'loc__live--stale': stale }" />
                <span>{{ $t('carrier.assignments.tracking.updated', { when: formatRelative(tracking.driver_location.recorded_at) }) }}</span>
                <span class="spacer" />
                <el-button size="small" @click="mapRef?.focusDriver()">{{ $t('carrier.assignments.tracking.show_driver') }}</el-button>
                <a :href="mapsLink(tracking.driver_location.latitude, tracking.driver_location.longitude)" target="_blank" rel="noopener" class="el-button el-button--small">
                  {{ $t('carrier.assignments.tracking.open_map') }}
                </a>
              </template>
              <span v-else class="muted">{{ active ? $t('carrier.assignments.tracking.no_location') : $t('carrier.assignments.tracking.location_hidden') }}</span>
            </div>
          </section>

          <!-- steps -->
          <section class="section">
            <h3>{{ $t('carrier.assignments.tracking.steps') }}</h3>
            <ol v-if="steps.length" class="steps">
              <li v-for="(s, i) in steps" :key="s.id" class="step" :class="{ 'step--last': i === steps.length - 1 }">
                <span class="step__dot"><el-icon v-if="i < steps.length - 1"><Check /></el-icon></span>
                <div class="step__main">
                  <b>{{ stepLabel(s) }}</b>
                  <span>{{ formatDate(s.occurred_at, true) }}</span>
                  <p v-if="s.notes">{{ s.notes }}</p>
                </div>
              </li>
            </ol>
            <p v-else class="muted">{{ $t('carrier.assignments.tracking.no_steps') }}</p>
          </section>

        </div>

        <footer class="actions">
          <el-button v-if="assignment.status === 'assigned'" type="primary" size="large" :loading="busy" @click="confirm">{{ $t('carrier.assignments.actions.confirm') }}</el-button>
          <el-button v-if="active" size="large" @click="openDriver">{{ $t('carrier.assignments.actions.change_driver') }}</el-button>
          <template v-if="assignment.status === 'completed'">
            <el-button size="large" :icon="Star" @click="openReview">{{ $t('carrier.assignments.actions.review_driver') }}</el-button>
          </template>
        </footer>
      </template>
    </div>

    <el-dialog v-model="driverOpen" :title="$t('carrier.assignments.driver_dialog.title')" width="480px" append-to-body align-center>
      <p class="lead">{{ $t('carrier.assignments.driver_dialog.text') }}</p>
      <el-form label-position="top">
        <el-form-item :label="$t('carrier.assignments.driver_dialog.driver')" required>
          <el-select v-model="newDriver" filterable :no-data-text="$t('carrier.vehicles.assign_dialog.no_drivers')" class="full">
            <el-option v-for="e in employees" :key="e.driver_id" :value="e.driver_id" :label="e.name ?? `#${e.driver_id}`" />
          </el-select>
        </el-form-item>
        <el-form-item :label="$t('carrier.assignments.driver_dialog.vehicle')">
          <el-select v-model="newVehicle" clearable class="full">
            <el-option v-for="v in vehicles" :key="v.id" :value="v.id" :label="`${v.plate_number} · ${[v.brand, v.model].filter(Boolean).join(' ')}`" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="driverOpen = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :disabled="!newDriver" :loading="busy" @click="submitDriver">{{ $t('carrier.assignments.driver_dialog.submit') }}</el-button>
      </template>
    </el-dialog>

    <el-dialog
      :model-value="reviewOpen"
      :title="$t('carrier.assignments.review_dialog.driver')"
      width="460px"
      append-to-body
      align-center
      @close="reviewOpen = false"
    >
      <p class="lead">{{ $t('carrier.assignments.review_dialog.text') }}</p>
      <el-form label-position="top">
        <el-form-item :label="$t('carrier.employees.review_dialog.rating')" required>
          <el-rate v-model="rating" size="large" />
        </el-form-item>
        <el-form-item :label="$t('carrier.employees.review_dialog.comment')">
          <el-input v-model="comment" type="textarea" :rows="3" maxlength="1000" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="reviewOpen = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :disabled="!rating" :loading="busy" @click="submitReview">{{ $t('carrier.employees.review_dialog.submit') }}</el-button>
      </template>
    </el-dialog>
  </el-drawer>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): soft badges, flat cards, token colours. */
.drawer {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.pad {
  padding: 24px;
}
.head {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--border);
}
.head__main {
  flex: 1;
  min-width: 0;
}
.head__line {
  display: flex;
  align-items: center;
  gap: 10px;
}
.kind {
  font-size: 12px;
  color: var(--text-soft);
}
.route {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin: 10px 0 0;
  font-size: 20px;
  font-weight: 500;
}
.route__arrow {
  color: var(--accent-text);
}
.sub {
  margin: 6px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.price {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  padding-top: 24px;
  white-space: nowrap;
}
.price b {
  font: 700 20px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .price b {
  color: #fff;
}
.price span {
  font-size: 12px;
  color: var(--text-muted);
}
.close {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.close:hover {
  color: var(--text);
  background: var(--nested-hover);
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .close:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
}
/* status: soft badge */
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--assigned {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.pill--accepted {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.pill--started {
  background: var(--tone-cyan-bg);
  color: var(--tone-cyan-fg);
}
.pill--completed {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--cancelled {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 16px 24px 24px;
}
.block {
  margin-bottom: 16px;
}
.who {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 12px;
}
.who__card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
}
.who__main {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 3px;
  min-width: 0;
}
.who__main b {
  font-weight: 500;
}
.label {
  font-size: 12px;
  color: var(--text-muted);
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 14px var(--font-sans);
}
.phone {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 13px;
  font-weight: 500;
  color: var(--accent-text);
}
.section {
  margin-top: 24px;
}
.section h3 {
  margin: 0 0 12px;
  font: 500 12px var(--font-sans);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.muted {
  margin: 0;
  color: var(--text-soft);
}
.section--first {
  margin-top: 16px;
}
.loc {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  font-size: 12px;
  color: var(--text-muted);
}
.loc .el-button,
.loc a {
  margin: 0;
}
.loc__live {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--status-good);
  box-shadow: 0 0 0 4px color-mix(in srgb, var(--status-good) 20%, transparent);
}
.loc__live--stale {
  background: var(--status-muted);
  box-shadow: none;
}
.spacer {
  flex: 1;
}
.steps {
  margin: 0;
  padding: 0;
  list-style: none;
}
.step {
  position: relative;
  display: flex;
  gap: 12px;
  padding-bottom: 16px;
}
.step:not(.step--last)::before {
  content: '';
  position: absolute;
  top: 22px;
  bottom: 0;
  left: 10px;
  border-left: 2px solid var(--tone-green-ico-fg);
}
.step__dot {
  display: grid;
  place-items: center;
  flex: none;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--tone-green-ico-fg);
  color: #fff;
  font-size: 12px;
}
.step--last .step__dot {
  background: var(--el-color-primary);
  box-shadow: 0 0 0 4px var(--brand-50);
}
.step__main {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.step__main b {
  font-weight: 500;
}
.step__main span {
  font-size: 12px;
  color: var(--text-soft);
}
.step__main p {
  margin: 4px 0 0;
  font-size: 13px;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--el-drawer-bg-color, var(--surface));
}
.actions:empty {
  display: none;
}
.actions .el-button {
  margin: 0;
}
.lead {
  margin: 0 0 12px;
  color: var(--text-muted);
}
.full {
  width: 100% !important;
}
@media (max-width: 700px) {
  .head {
    flex-wrap: wrap;
  }
  .price {
    order: 3;
    align-items: flex-start;
    padding-top: 0;
    width: 100%;
  }
  .who {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
.asg-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 860px) {
  .asg-drawer {
    width: 100% !important;
  }
}
</style>
