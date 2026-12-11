<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Clock, EditPen, MoreFilled, Phone, User, Van } from '@element-plus/icons-vue'
import RecordSheet, { type SheetSection } from '@/components/RecordSheet.vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import AssignVehicleDialog from '@/components/carrier/AssignVehicleDialog.vue'
import EmployeeFormDialog from '@/components/carrier/EmployeeFormDialog.vue'
import EmploymentHistory from '@/components/carrier/EmploymentHistory.vue'
import EndEmploymentDialog from '@/components/carrier/EndEmploymentDialog.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import ReviewDialog from '@/components/carrier/ReviewDialog.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import { driversApi, employeesApi, rentalsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import type { AssignTarget, DriverHistory, Employee, EmploymentReview, VehicleRental } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { TERMINATION_TONE, formatMonths, initials, monthsBetween } from '@/utils/carrier'

/**
 * One of the carrier's drivers, opened in the wide sheet beside the list:
 * the terms, the truck they drive and their work history, each a section
 * (?sec= in the URL, kept by the list).
 */
const props = defineProps<{ id: number | null; currencies: string[]; section: string }>()
const emit = defineEmits<{ close: []; changed: []; 'update:section': [key: string] }>()

const { t, te } = useI18n()
const auth = useAuthStore()
const myCarrierId = computed(() => auth.user('carrier')?.id)

const employee = ref<Employee | null>(null)
const rental = ref<VehicleRental | null>(null)
const myReview = ref<EmploymentReview | null>(null)
const historyKey = ref(0)
const loading = ref(false)
const loadError = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    employee.value = await employeesApi.show(id)
    const rentals = await rentalsApi.list({ driver_id: employee.value.driver_id, status: 'active', per_page: 5 })
    rental.value = rentals.items[0] ?? null
    driversApi.history(employee.value.driver_id).then(onHistory).catch(() => {})
  } catch (e) {
    employee.value = null
    const parsed = parseApiError(e)
    loadError.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => {
    myReview.value = null
    if (id !== null) load(id)
  },
  { immediate: true },
)

function onHistory(h: DriverHistory): void {
  myReview.value = h.employment_reviews.find((r) => r.employee_id === employee.value?.id) ?? null
}
async function changed(): Promise<void> {
  if (employee.value) await load(employee.value.id)
  historyKey.value++
  emit('changed')
}

const driver = computed(() => employee.value?.driver ?? null)
const isCurrent = computed(() => employee.value?.status === 'active' || employee.value?.status === 'paused')
const tenure = computed(() => {
  const e = employee.value
  if (!e?.started_at) return null
  const end = e.ended_at ? new Date(e.ended_at) : new Date()
  return formatMonths(monthsBetween(new Date(e.started_at), end))
})
const typeLabel = (type: string | null | undefined) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : '—'
const sections = computed<SheetSection[]>(() => [
  { key: 'overview', label: t('carrier.sheet.sections.overview'), icon: User, group: 1 },
  { key: 'vehicle', label: t('carrier.sheet.sections.vehicle'), icon: Van, group: 1 },
  { key: 'history', label: t('carrier.sheet.sections.history'), icon: Clock, group: 2 },
])
const salary = computed(() => {
  const e = employee.value
  if (!e?.salary) return '—'
  const per = e.pay_period ? ` / ${t(`carrier.employees.pay_short.${e.pay_period}`)}` : ''
  return formatMoney(e.salary, e.salary_currency) + per
})
const sourceLabel = computed(() => {
  const s = employee.value?.source
  return s && te(`carrier.employees.source.${s}`) ? t(`carrier.employees.source.${s}`) : s || '—'
})

/* ---------- dialogs ---------- */
const editTarget = ref<Employee | null>(null)
const endTarget = ref<Employee | null>(null)
const reviewId = ref<number | null>(null)
const assignTarget = ref<AssignTarget | null>(null)
const busy = ref(false)

function openAssign(): void {
  if (driver.value) assignTarget.value = { driver: { id: driver.value.id, fio: driver.value.fio } }
}

async function release(): Promise<void> {
  if (!rental.value || !driver.value) return
  try {
    await ElMessageBox.confirm(
      t('carrier.vehicles.release_confirm.text', { driver: driver.value.fio, plate: rental.value.vehicle?.plate_number }),
      t('carrier.vehicles.release_confirm.title'),
      { confirmButtonText: t('carrier.vehicles.release_confirm.submit'), cancelButtonText: t('common.cancel'), type: 'warning' },
    )
  } catch {
    return
  }
  await run(() => rentalsApi.finish(rental.value!.id, 'completed'), 'carrier.vehicles.done.released')
}

async function setPaused(paused: boolean): Promise<void> {
  const e = employee.value
  if (!e) return
  if (paused) {
    try {
      await ElMessageBox.confirm(t('carrier.employees.confirm.pause_text', { name: driver.value?.fio }), t('carrier.employees.confirm.pause_title'), {
        confirmButtonText: t('carrier.employees.actions.pause'),
        cancelButtonText: t('common.cancel'),
        type: 'warning',
      })
    } catch {
      return
    }
  }
  await run(() => employeesApi.update(e.id, { status: paused ? 'paused' : 'active' }), paused ? 'carrier.employees.done.paused' : 'carrier.employees.done.resumed')
}

async function remove(): Promise<void> {
  const e = employee.value
  if (!e) return
  try {
    await ElMessageBox.confirm(t('carrier.employees.confirm.delete_text'), t('carrier.employees.confirm.delete_title'), {
      confirmButtonText: t('carrier.employees.actions.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  busy.value = true
  try {
    await employeesApi.remove(e.id)
    ElMessage.success(t('carrier.employees.done.deleted'))
    emit('changed')
    emit('close')
  } catch (err) {
    const parsed = parseApiError(err)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = false
  }
}

async function run(action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = true
  try {
    await action()
    ElMessage.success(t(doneKey))
    await changed()
  } catch (err) {
    const parsed = parseApiError(err)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = false
  }
}

function onMore(cmd: string): void {
  if (cmd === 'edit') editTarget.value = employee.value
  else if (cmd === 'pause') setPaused(true)
  else if (cmd === 'resume') setPaused(false)
  else if (cmd === 'delete') remove()
}
</script>

<template>
  <RecordSheet
    :open="id !== null"
    :eyebrow="$t('carrier.sheet.kinds.driver')"
    :title="driver ? driver.fio || $t('carrier.application.no_name') : ''"
    :loading="loading"
    :error="loadError"
    :ready="!!(employee && driver)"
    :sections="sections"
    :section="section"
    @update:section="emit('update:section', $event)"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="avatar">
        <img v-if="driver?.avatar?.url" :src="driver.avatar.url" alt="" />
        <template v-else>{{ initials(driver?.fio) }}</template>
      </span>
    </template>

    <template v-if="employee && driver" #meta>
      <span class="pill" :class="`pill--${employee.status}`"><i />{{ $t(`carrier.employee_status.${employee.status}`) }}</span>
      <StarRating v-if="driver.rating" :value="driver.rating" :count="driver.rating_count" />
      <a :href="`tel:${driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ driver.phone_number }}</a>
      <span v-if="employee.employee_number" class="num">{{ employee.employee_number }}</span>
      <span><b>{{ employee.position || '—' }}</b> · {{ typeLabel(employee.employment_type) }}</span>
    </template>

    <template v-if="employee && driver" #actions>
      <template v-if="employee.status === 'active'">
        <el-button :icon="EditPen" @click="editTarget = employee">{{ $t('carrier.employees.actions.edit') }}</el-button>
        <el-button class="danger-soft" @click="endTarget = employee">{{ $t('carrier.employees.actions.end') }}</el-button>
      </template>
      <template v-else-if="employee.status === 'paused'">
        <el-button type="primary" :loading="busy" @click="setPaused(false)">{{ $t('carrier.employees.actions.resume') }}</el-button>
        <el-button class="danger-soft" @click="endTarget = employee">{{ $t('carrier.employees.actions.end') }}</el-button>
      </template>
      <el-button v-else-if="!myReview" type="primary" @click="reviewId = employee.id">{{ $t('carrier.employees.actions.review') }}</el-button>
      <ChatButton type="driver" :id="driver.id" size="default" />
      <a :href="`tel:${driver.phone_number}`" class="call"><el-icon><Phone /></el-icon>{{ $t('carrier.employees.actions.call') }}</a>
      <el-dropdown trigger="click" @command="onMore">
        <el-button :icon="MoreFilled" circle :loading="busy" />
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="edit">{{ $t('carrier.employees.actions.edit') }}</el-dropdown-item>
            <el-dropdown-item v-if="employee.status === 'active'" command="pause">{{ $t('carrier.employees.actions.pause') }}</el-dropdown-item>
            <el-dropdown-item v-if="employee.status === 'paused'" command="resume">{{ $t('carrier.employees.actions.resume') }}</el-dropdown-item>
            <el-dropdown-item command="delete" divided class="danger-item">{{ $t('carrier.employees.actions.delete') }}</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </template>

    <!-- overview: the figures, the terms, the carrier's own review -->
    <template v-if="employee && driver" #section-overview>
      <div class="rs-tiles">
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.status') }}</span>
          <b class="tile-small" :class="`tile--${employee.status}`">{{ $t(`carrier.employee_status.${employee.status}`) }}</b>
          <small>{{ formatDate(employee.started_at) }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.tenure') }}</span>
          <b>{{ tenure ?? '—' }}</b>
          <small>{{ sourceLabel }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.salary') }}</span>
          <b class="tile-small">{{ salary }}</b>
          <small>{{ typeLabel(employee.employment_type) }}</small>
        </div>
        <button type="button" class="rs-tile tile-btn" @click="emit('update:section', 'vehicle')">
          <span>{{ $t('carrier.sheet.sections.vehicle') }}</span>
          <b class="tile-small">{{ rental?.vehicle?.plate_number ?? '—' }}</b>
          <small>{{ rental ? [rental.vehicle?.brand, rental.vehicle?.model].filter(Boolean).join(' ') : $t('carrier.employees.no_vehicle') }}</small>
        </button>
      </div>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.employees.sections.terms') }}</h3>
        <dl class="grid">
          <div><dt>{{ $t('carrier.employees.fields.position') }}</dt><dd>{{ employee.position || '—' }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.employment_type') }}</dt><dd>{{ typeLabel(employee.employment_type) }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.salary') }}</dt><dd>{{ salary }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.started_at') }}</dt><dd>{{ formatDate(employee.started_at) }}</dd></div>
          <div v-if="employee.ended_at"><dt>{{ $t('carrier.employees.fields.ended_at') }}</dt><dd>{{ formatDate(employee.ended_at) }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.tenure') }}</dt><dd>{{ tenure ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.source') }}</dt><dd>{{ sourceLabel }}</dd></div>
          <div><dt>{{ $t('carrier.employees.fields.employee_number') }}</dt><dd>{{ employee.employee_number || '—' }}</dd></div>
          <div v-if="employee.notes" class="wide"><dt>{{ $t('carrier.employees.fields.notes') }}</dt><dd class="pre">{{ employee.notes }}</dd></div>
        </dl>
      </section>

      <!-- leaving (former staff) -->
      <section v-if="!isCurrent" class="rs-card sec">
        <h3>{{ $t('carrier.employees.sections.leaving') }}</h3>
        <div class="outcome" :class="`tone--${employee.termination_type ? TERMINATION_TONE[employee.termination_type] : 'gray'}`">
          <b>{{ employee.termination_type ? $t(`carrier.termination.${employee.termination_type}`) : $t(`carrier.employee_status.${employee.status}`) }}</b>
          <span class="outcome__date">{{ formatDate(employee.ended_at) }}</span>
          <p>{{ employee.termination_reason ? `“${employee.termination_reason}”` : $t('carrier.application.history.no_reason') }}</p>
        </div>
      </section>

      <!-- my review -->
      <section v-if="!isCurrent || myReview" class="rs-card sec">
        <h3>{{ $t('carrier.employees.sections.review') }}</h3>
        <div v-if="myReview" class="review">
          <StarRating :value="myReview.rating" :size="16" />
          <p v-if="myReview.comment">{{ myReview.comment }}</p>
          <span class="muted">{{ formatDate(myReview.created_at) }}</span>
        </div>
        <div v-else class="review review--missing">
          <span>{{ $t('carrier.employees.review_missing') }}</span>
          <el-button type="primary" plain @click="reviewId = employee.id">{{ $t('carrier.employees.actions.review') }}</el-button>
        </div>
      </section>
    </template>

    <!-- the truck they drive -->
    <template v-if="employee && driver" #section-vehicle>
      <section class="rs-card sec">
        <h3>{{ $t('carrier.employees.sections.vehicle') }}</h3>
        <div v-if="rental" class="vehicle">
          <PlateBadge :plate="rental.vehicle?.plate_number ?? '—'" size="lg" />
          <div class="vehicle__info">
            <b>{{ [rental.vehicle?.brand, rental.vehicle?.model].filter(Boolean).join(' ') || '—' }}</b>
            <span>{{ $t('carrier.vehicles.driver_since', { date: formatDate(rental.started_at) }) }}</span>
          </div>
          <el-button :loading="busy" @click="release">{{ $t('carrier.employees.actions.release') }}</el-button>
        </div>
        <div v-else class="vehicle vehicle--empty">
          <span class="vehicle__icon"><el-icon :size="22"><Van /></el-icon></span>
          <span class="vehicle__info"><b>{{ $t('carrier.employees.no_vehicle') }}</b></span>
          <el-button v-if="employee.status === 'active'" type="primary" plain @click="openAssign">{{ $t('carrier.employees.actions.assign') }}</el-button>
        </div>
      </section>
    </template>

    <!-- work history across companies -->
    <template v-if="employee && driver" #section-history>
      <section class="rs-card sec">
        <h3>{{ $t('carrier.employees.sections.history') }}</h3>
        <EmploymentHistory :key="historyKey" :driver-id="driver.id" :my-carrier-id="myCarrierId" @loaded="onHistory" />
      </section>
    </template>

    <template #overlay>
      <EmployeeFormDialog :target="editTarget" :currencies="currencies" @close="editTarget = null" @saved="editTarget = null; changed()" />
      <EndEmploymentDialog
        :employee="endTarget"
        :plate="rental?.vehicle?.plate_number"
        @close="endTarget = null"
        @done="endTarget = null; changed()"
      />
      <ReviewDialog :employee-id="reviewId" :name="driver?.fio" @close="reviewId = null" @done="reviewId = null; changed()" />
      <AssignVehicleDialog :target="assignTarget" @close="assignTarget = null" @done="assignTarget = null; changed()" />
    </template>
  </RecordSheet>
</template>

<style scoped>
.avatar.avatar {
  width: 48px;
  height: 48px;
  font-size: 17px;
}
.sec > h3 {
  margin: 0 0 12px;
  font: 600 12px var(--font-sans);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.tile-btn {
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s ease;
}
.tile-btn:hover {
  border-color: var(--el-color-primary);
}
.rs-tile b.tile-small {
  font-size: 17px;
}
.tile--active {
  color: var(--el-color-success);
}
.tile--paused {
  color: var(--el-color-warning);
}
.tile--ended,
.tile--terminated {
  color: var(--text-muted);
}
/* CRM theme (styles/crm-theme.css): nested blocks, soft badges, flat avatar. */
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
  padding: 24px 24px 18px;
  border-bottom: 1px solid var(--border);
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 64px;
  height: 64px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 20px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.head__main {
  flex: 1;
  min-width: 0;
}
.head__line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}
.head__line h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 500;
}
.head__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
  margin-top: 6px;
}
.phone {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--accent-text);
  font-weight: 500;
  font-size: 13px;
}
.num {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font: 500 12px ui-monospace, SFMono-Regular, Menlo, monospace;
}
.head__sub {
  margin: 8px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.head__sub b {
  color: var(--text);
  font-weight: 500;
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
  background: var(--nested-hover);
  color: var(--text);
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .close:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--active {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.pill--paused {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.pill--terminated {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 20px 24px 28px;
}
.section + .section {
  margin-top: 24px;
}
.section h3,
html.dark .section h3 {
  margin: 0 0 12px;
  font: 500 12px var(--font-sans);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.vehicle {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
}
.vehicle--empty {
  border-style: dashed;
}
.vehicle__icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--tone-neutral-ico-bg);
  color: var(--tone-neutral-ico-fg);
}
html.dark .vehicle__icon {
  background: var(--surface);
}
.vehicle__info {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.vehicle__info b {
  font-weight: 500;
}
.vehicle__info span {
  font-size: 12px;
  color: var(--text-soft);
}
/* leaving outcome: nested block with a tone accent bar */
.outcome {
  --tone-bar: var(--tone-neutral-ico-fg);
  --tone-fg: var(--text);
  position: relative;
  padding: 12px 16px;
  border: 1px solid var(--nested-border);
  border-left: 3px solid var(--tone-bar);
  border-radius: 0 8px 8px 0;
  background: var(--nested-bg);
}
.outcome b {
  font-weight: 500;
  color: var(--tone-fg);
}
.outcome__date {
  position: absolute;
  top: 12px;
  right: 16px;
  font-size: 12px;
  color: var(--text-soft);
}
.outcome p {
  margin: 6px 0 0;
  font-size: 14px;
}
.tone--red {
  --tone-bar: var(--tone-red-ico-fg);
  --tone-fg: var(--tone-red-ico-fg);
}
.tone--amber {
  --tone-bar: var(--tone-amber-ico-fg);
  --tone-fg: var(--tone-amber-ico-fg);
}
.tone--blue {
  --tone-bar: var(--tone-blue-ico-fg);
  --tone-fg: var(--tone-blue-ico-fg);
}
.tone--slate {
  --tone-bar: var(--tone-neutral-ico-fg);
}
.grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px 20px;
  margin: 0;
}
.grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.grid dd {
  margin: 3px 0 0;
  font-weight: 500;
}
.grid .wide {
  grid-column: 1 / -1;
}
.pre {
  white-space: pre-line;
  font-weight: 400 !important;
}
.review {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 14px 16px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
}
.review p {
  margin: 0;
  font-style: italic;
}
.review--missing {
  flex-direction: row;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  border-style: dashed;
  color: var(--text-muted);
}
.muted {
  font-size: 12px;
  color: var(--text-soft);
}
.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--surface);
}
html.dark .actions {
  background: transparent;
}
.actions .el-button {
  margin: 0;
}
.spacer {
  flex: 1;
}
.call {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--accent-text);
  font-weight: 500;
}
.danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.danger-soft:hover {
  background: color-mix(in srgb, var(--el-color-danger) 8%, transparent);
  color: var(--el-color-danger);
  border-color: var(--el-color-danger);
}
@media (max-width: 700px) {
  .grid {
    grid-template-columns: 1fr 1fr;
  }
  .vehicle {
    flex-wrap: wrap;
  }
}
</style>
