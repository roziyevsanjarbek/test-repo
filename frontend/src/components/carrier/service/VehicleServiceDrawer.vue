<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowDown, Close, Document, MoreFilled, Plus, RefreshRight } from '@element-plus/icons-vue'
import { serviceApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import { RECURRING_SERVICES, SERVICE_TYPES, type ServiceRecord, type ServiceType, type VehicleServiceSummary } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import ServiceIcon from './ServiceIcon.vue'
import ServiceRecordDialog from './ServiceRecordDialog.vue'
import { agoText, dueText, recordHeadline, wheelLabel } from './service'

/** One vehicle's service state and its whole log, newest first. */
const props = defineProps<{ vehicleId: number | null; title?: string | null }>()
const emit = defineEmits<{ close: []; changed: [] }>()
const { t } = useI18n()

const summary = ref<VehicleServiceSummary | null>(null)
const records = ref<ServiceRecord[]>([])
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const filter = ref<ServiceType | null>(null)
const loading = ref(false)
const loadingMore = ref(false)
const failed = ref(false)

async function load(): Promise<void> {
  if (props.vehicleId === null) return
  loading.value = true
  failed.value = false
  try {
    const [s, list] = await Promise.all([
      serviceApi.summary(props.vehicleId),
      serviceApi.list(props.vehicleId, { type: filter.value ?? undefined, page: 1 }),
    ])
    summary.value = s
    records.value = list.items
    page.value = 1
    lastPage.value = list.pagination.last_page
    total.value = list.pagination.total
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
async function more(): Promise<void> {
  if (props.vehicleId === null) return
  loadingMore.value = true
  try {
    const list = await serviceApi.list(props.vehicleId, { type: filter.value ?? undefined, page: page.value + 1 })
    records.value.push(...list.items)
    page.value = list.pagination.current_page
    lastPage.value = list.pagination.last_page
  } finally {
    loadingMore.value = false
  }
}
watch(() => props.vehicleId, (id) => {
  if (id === null) return
  if (summary.value?.vehicle.id !== id) {
    summary.value = null
    records.value = []
    filter.value = null
  }
  load()
}, { immediate: true })
watch(filter, load)

const v = computed(() => summary.value?.vehicle ?? null)
const dialogVehicle = computed(() => (v.value ? { id: v.value.id, plate_number: v.value.plate_number, mileage: v.value.mileage } : null))

/* ---------- add / edit / delete ---------- */
const dialogOpen = ref(false)
const editing = ref<ServiceRecord | null>(null)
const presetType = ref<ServiceType | null>(null)
const closing = ref(false)
function add(type: ServiceType): void {
  closing.value = false
  editing.value = null
  presetType.value = type
  dialogOpen.value = true
}
function edit(r: ServiceRecord, close = false): void {
  closing.value = close
  editing.value = r
  presetType.value = null
  dialogOpen.value = true
}
async function editOpenRepair(): Promise<void> {
  const id = summary.value?.repair.open?.id
  if (!id) return
  edit(records.value.find((r) => r.id === id) ?? (await serviceApi.get(id)), true)
}
function onSaved(): void {
  load()
  emit('changed')
}
async function remove(r: ServiceRecord): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier.service.delete_confirm.text'), t('carrier.service.delete_confirm.title'), {
      confirmButtonText: t('carrier.service.actions.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await serviceApi.remove(r.id)
    ElMessage.success(t('carrier.service.done.deleted'))
    onSaved()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}

const km = (n: number | null | undefined) => (n === null || n === undefined ? '—' : `${Math.round(n).toLocaleString('ru-RU')} km`)
const isImage = (f: ServiceRecord['files'][number]) => (f.mime_type ?? '').startsWith('image/')
</script>

<template>
  <el-drawer :model-value="vehicleId !== null" size="720px" :with-header="false" class="vs-drawer" @close="emit('close')">
    <div class="vsd">
      <header class="head">
        <div class="head__main">
          <div class="head__line">
            <PlateBadge v-if="v" :plate="v.plate_number" />
            <span v-if="v" class="pill" :class="`pill--${v.status}`"><i />{{ $t(`carrier.vehicles.status.${v.status}`) }}</span>
          </div>
          <h2>{{ title || $t('carrier.service.title') }}</h2>
          <p class="head__sub">
            {{ $t('carrier.service.mileage_now', { km: km(v?.mileage) }) }}
            <template v-if="summary?.costs.length"> · {{ $t('carrier.service.spent', { v: summary.costs.map((c) => formatMoney(c.amount, c.currency)).join(' · ') }) }}</template>
          </p>
        </div>
        <el-dropdown trigger="click" @command="(c: ServiceType) => add(c)">
          <el-button type="primary" :icon="Plus">{{ $t('carrier.service.add') }}<el-icon class="el-icon--right"><ArrowDown /></el-icon></el-button>
          <template #dropdown>
            <el-dropdown-menu>
              <el-dropdown-item v-for="tp in SERVICE_TYPES" :key="tp" :command="tp">
                <span class="dd"><ServiceIcon :type="tp" :size="24" />{{ $t(`carrier.service.types.${tp}`) }}</span>
              </el-dropdown-item>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
        <button type="button" class="close" :aria-label="$t('carrier.service.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
      </header>

      <el-skeleton v-if="loading && !summary" :rows="10" animated class="body" />
      <div v-else-if="failed" class="body failed">
        <p>{{ $t('carrier.service.error') }}</p>
        <el-button :icon="RefreshRight" @click="load">{{ $t('carrier.service.retry') }}</el-button>
      </div>

      <div v-else-if="summary" class="body">
        <!-- in repair -->
        <section v-if="summary.repair.open" class="repair">
          <ServiceIcon type="repair" :size="40" />
          <div class="repair__text">
            <b>{{ $t('carrier.service.in_repair_days', { n: summary.repair.open.days }) }}</b>
            <span>{{ $t('carrier.service.repair_since', { date: formatDate(summary.repair.open.performed_at) }) }}<template v-if="summary.repair.open.service_place"> · {{ summary.repair.open.service_place }}</template></span>
          </div>
          <el-button type="primary" plain @click="editOpenRepair">{{ $t('carrier.service.repair_close') }}</el-button>
        </section>

        <!-- state cards -->
        <section class="cards">
          <button
            v-for="type in RECURRING_SERVICES"
            :key="type"
            type="button"
            class="sc"
            :class="[summary[type]?.due ? `sc--${summary[type]!.due}` : '', { 'sc--on': filter === type }]"
            @click="filter = filter === type ? null : type"
          >
            <span class="sc__head"><ServiceIcon :type="type" :size="28" />{{ $t(`carrier.service.short.${type}`) }}</span>
            <template v-if="summary[type]">
              <b class="sc__value">{{ agoText(summary[type]!.days_ago) }}</b>
              <span class="sc__sub">
                {{ formatDate(summary[type]!.performed_at) }}<template v-if="summary[type]!.km_since !== null"> · {{ $t('carrier.service.km_since', { km: km(summary[type]!.km_since) }) }}</template>
              </span>
              <span v-if="summary[type]!.due" class="sc__due"><i />{{ dueText(summary[type]!) }}</span>
              <span v-else class="sc__sub">{{ $t('carrier.service.no_next') }}</span>
            </template>
            <template v-else>
              <b class="sc__value sc__value--none">{{ $t('carrier.service.never') }}</b>
              <span class="sc__sub">{{ $t('carrier.service.never_hint') }}</span>
            </template>
          </button>
          <button type="button" class="sc" :class="{ 'sc--on': filter === 'repair' }" @click="filter = filter === 'repair' ? null : 'repair'">
            <span class="sc__head"><ServiceIcon type="repair" :size="28" />{{ $t('carrier.service.types.repair') }}</span>
            <template v-if="summary.repair.open">
              <b class="sc__value">{{ $t('carrier.service.in_repair') }}</b>
              <span class="sc__sub">{{ $t('carrier.service.in_repair_days', { n: summary.repair.open.days }) }}</span>
            </template>
            <template v-else-if="summary.repair.last">
              <b class="sc__value">{{ $t('carrier.service.repair_out', { date: formatDate(summary.repair.last.completed_at) }) }}</b>
              <span class="sc__sub">{{ $t('carrier.service.repair_count', { n: summary.counts.repair }) }}</span>
            </template>
            <template v-else>
              <b class="sc__value sc__value--none">{{ $t('carrier.service.never') }}</b>
            </template>
          </button>
        </section>

        <!-- log -->
        <section class="log">
          <div class="log__head">
            <h3>{{ $t('carrier.service.log') }}</h3>
            <div class="chips">
              <button type="button" class="chip" :class="{ 'chip--on': !filter }" @click="filter = null">
                {{ $t('carrier.service.all') }}<small>{{ Object.values(summary.counts).reduce((a, b) => a + b, 0) }}</small>
              </button>
              <button
                v-for="tp in SERVICE_TYPES.filter((x) => summary!.counts[x])"
                :key="tp"
                type="button"
                class="chip"
                :class="{ 'chip--on': filter === tp }"
                @click="filter = filter === tp ? null : tp"
              >
                {{ $t(`carrier.service.types.${tp}`) }}<small>{{ summary.counts[tp] }}</small>
              </button>
            </div>
          </div>

          <ol v-if="records.length" class="tl" :class="{ busy: loading }">
            <li v-for="r in records" :key="r.id" class="tl__item">
              <ServiceIcon :type="r.type" :size="36" class="tl__icon" />
              <article class="rec">
                <header class="rec__head">
                  <div class="rec__title">
                    <b>{{ $t(`carrier.service.done_title.${r.type}`) }}</b>
                    <span v-if="r.in_repair" class="tag tag--repair">{{ $t('carrier.service.in_repair') }}</span>
                  </div>
                  <span class="rec__date">
                    {{ formatDate(r.performed_at) }}<template v-if="r.type === 'repair' && r.completed_at"> – {{ formatDate(r.completed_at) }}</template>
                  </span>
                  <el-dropdown trigger="click" @command="(c: string) => (c === 'edit' ? edit(r) : remove(r))">
                    <el-button :icon="MoreFilled" circle text size="small" :aria-label="$t('carrier.service.actions.more')" />
                    <template #dropdown>
                      <el-dropdown-menu>
                        <el-dropdown-item command="edit">{{ $t('carrier.service.actions.edit') }}</el-dropdown-item>
                        <el-dropdown-item command="delete" divided class="danger-item">{{ $t('carrier.service.actions.delete') }}</el-dropdown-item>
                      </el-dropdown-menu>
                    </template>
                  </el-dropdown>
                </header>
                <p v-if="recordHeadline(r)" class="rec__headline">{{ recordHeadline(r) }}</p>
                <p class="rec__meta">
                  <span v-if="r.mileage_km !== null">{{ km(r.mileage_km) }}</span>
                  <span v-if="r.service_place">{{ r.service_place }}</span>
                  <span v-if="r.type === 'repair' && r.repair_days !== null">{{ $t('carrier.service.days_in_shop', { n: r.repair_days }) }}</span>
                  <b v-if="r.cost !== null">{{ formatMoney(r.cost, r.currency?.code) }}</b>
                </p>

                <ul v-if="r.type === 'repair' && r.items.length" class="units">
                  <li v-for="it in r.items" :key="it.id">
                    <b>{{ $t(`carrier.service.components.${it.component}`) }}</b>
                    <span>{{ $t(`carrier.service.actions_done.${it.action}`) }}<template v-if="it.part_name"> · {{ it.part_name }}</template></span>
                    <em v-if="it.cost">{{ formatMoney(it.cost, r.currency?.code) }}</em>
                  </li>
                </ul>
                <ul v-if="r.type === 'tire_change' && r.items.length" class="wheels">
                  <li v-for="it in r.items" :key="it.id">{{ wheelLabel(it) }}</li>
                  <li v-if="r.items[0]?.is_new !== null" class="wheels__new">{{ r.items[0]?.is_new ? $t('carrier.service.tires.new') : $t('carrier.service.tires.used') }}</li>
                </ul>
                <p v-if="r.type === 'oil_change' && r.details?.filters?.length" class="rec__filters">
                  {{ $t('carrier.service.oil.filters') }}: {{ r.details.filters.map((f) => $t(`carrier.service.oil.filter.${f}`)).join(', ') }}
                </p>
                <p v-if="r.next_due_km !== null || r.next_due_date" class="rec__next">
                  {{ $t('carrier.service.next', { v: [r.next_due_km !== null ? km(r.next_due_km) : null, r.next_due_date ? formatDate(r.next_due_date) : null].filter(Boolean).join(t('carrier.service.or')) }) }}
                </p>
                <p v-if="r.notes" class="rec__notes">{{ r.notes }}</p>
                <ul v-if="r.files.length" class="files">
                  <li v-for="f in r.files" :key="f.id">
                    <a :href="f.url" target="_blank" rel="noopener" :title="f.name">
                      <img v-if="isImage(f)" :src="f.url" alt="" />
                      <span v-else><el-icon><Document /></el-icon>{{ f.name }}</span>
                    </a>
                  </li>
                </ul>
              </article>
            </li>
          </ol>
          <div v-else class="empty">
            <p>{{ filter ? $t('carrier.service.empty_filtered') : $t('carrier.service.empty') }}</p>
            <el-button type="primary" plain :icon="Plus" @click="add(filter ?? 'oil_change')">{{ $t('carrier.service.add_first') }}</el-button>
          </div>
          <el-button v-if="page < lastPage" :loading="loadingMore" class="more" @click="more">{{ $t('carrier.service.more') }}</el-button>
        </section>
      </div>
    </div>

    <ServiceRecordDialog
      :vehicle="dialogOpen ? dialogVehicle : null"
      :record="editing"
      :preset-type="presetType"
      :state="summary"
      :close-repair="closing"
      @close="dialogOpen = false"
      @saved="onSaved"
    />
  </el-drawer>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, soft badges; due: ok green · soon amber · overdue red. */
.vsd {
  --dbg: var(--el-drawer-bg-color, var(--surface));
  display: flex;
  flex-direction: column;
  min-height: 100%;
}
.head {
  position: sticky;
  top: 0;
  z-index: 3;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--border);
  background: var(--dbg);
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
.head h2 {
  margin: 10px 0 0;
  font-size: 20px;
  font-weight: 500;
}
.head__sub {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.close {
  display: grid;
  flex: none;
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
.dd {
  display: inline-flex;
  align-items: center;
  gap: 10px;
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
.pill--active {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--repair {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.pill--sold {
  background: var(--tone-violet-bg);
  color: var(--tone-violet-fg);
}
.body {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 20px 24px 28px;
}
.failed {
  align-items: center;
  color: var(--text-muted);
}
.repair {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 14px;
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid color-mix(in srgb, var(--tone-violet-ico-fg) 35%, transparent);
  background: color-mix(in srgb, var(--tone-violet-ico-fg) 8%, var(--surface));
}
.repair__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 180px;
  font-size: 13px;
  color: var(--text-muted);
}
.repair__text b {
  font-size: 15px;
  font-weight: 500;
  color: var(--text);
}
html.dark .repair__text b {
  color: #fff;
}
/* state cards */
.cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.sc {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.sc:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.sc--on,
.sc--on:hover {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 3px var(--brand-50);
}
.sc__head {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.sc__value {
  font-size: 15px;
  font-weight: 500;
}
html.dark .sc__value {
  color: #fff;
}
.sc__value--none,
html.dark .sc__value--none {
  color: var(--text-soft);
}
.sc__sub {
  font-size: 12px;
  color: var(--text-soft);
}
.sc__due {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
}
.sc__due i {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--tone-green-ico-fg);
}
.sc--soon {
  border-color: color-mix(in srgb, var(--tone-amber-ico-fg) 45%, transparent);
  background: color-mix(in srgb, var(--tone-amber-ico-fg) 6%, var(--surface));
}
.sc--soon .sc__due {
  color: var(--warn-text);
}
.sc--soon .sc__due i {
  background: var(--tone-amber-ico-fg);
}
.sc--overdue {
  border-color: color-mix(in srgb, var(--tone-red-ico-fg) 45%, transparent);
  background: color-mix(in srgb, var(--tone-red-ico-fg) 6%, var(--surface));
}
.sc--overdue .sc__due {
  color: var(--tone-red-ico-fg);
}
.sc--overdue .sc__due i {
  background: var(--tone-red-ico-fg);
}
/* log */
.log__head {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 14px;
}
.log__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 30px;
  padding: 0 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.chip:hover {
  color: var(--text);
}
html.dark .chip {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .chip:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
}
.chip small {
  min-width: 18px;
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  text-align: center;
}
.chip--on,
html.dark .chip--on {
  border-color: var(--el-color-primary);
  background: var(--brand-50);
  color: var(--accent-text);
}
.chip--on small {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.tl {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 0;
  list-style: none;
  transition: opacity 0.15s ease;
}
.tl.busy {
  opacity: 0.55;
}
.tl::before {
  content: '';
  position: absolute;
  top: 18px;
  bottom: 18px;
  left: 17px;
  width: 2px;
  background: var(--border-strong);
}
.tl__item {
  position: relative;
  display: flex;
  gap: 14px;
}
/* the icon sits on the timeline: keep its circle opaque (dark ico-bg tones are translucent) */
.tl__icon {
  position: relative;
  z-index: 1;
  box-shadow: 0 0 0 4px var(--dbg);
}
.tl__icon.sic--oil_change {
  background: linear-gradient(var(--tone-amber-ico-bg), var(--tone-amber-ico-bg)), var(--dbg);
}
.tl__icon.sic--repair {
  background: linear-gradient(var(--tone-violet-ico-bg), var(--tone-violet-ico-bg)), var(--dbg);
}
.tl__icon.sic--inspection {
  background: linear-gradient(var(--tone-cyan-ico-bg), var(--tone-cyan-ico-bg)), var(--dbg);
}
.rec {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  padding: 12px 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.rec__head {
  display: flex;
  align-items: center;
  gap: 10px;
}
.rec__title {
  display: flex;
  flex: 1;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.rec__title b {
  font-weight: 500;
}
html.dark .rec__title b {
  color: #fff;
}
.rec__date {
  font-size: 12px;
  color: var(--text-soft);
  white-space: nowrap;
}
.rec__headline {
  margin: 0;
  font-size: 13px;
}
.rec__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px 14px;
  margin: 0;
  font-size: 12px;
  color: var(--text-muted);
}
.rec__meta b {
  font-size: 13px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .rec__meta b {
  color: #fff;
}
.rec__filters,
.rec__next,
.rec__notes {
  margin: 0;
  font-size: 12px;
  color: var(--text-muted);
}
.rec__next {
  color: var(--text);
  font-weight: 500;
}
.rec__notes {
  white-space: pre-line;
}
.tag {
  padding: 0 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.tag--repair {
  background: var(--tone-violet-bg);
  color: var(--tone-violet-fg);
}
.units {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin: 2px 0 0;
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  list-style: none;
  font-size: 12px;
}
.units li {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px 10px;
}
.units b {
  font-weight: 500;
}
.units span {
  color: var(--text-muted);
}
.units em {
  margin-left: auto;
  font-style: normal;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.wheels {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin: 2px 0 0;
  padding: 0;
  list-style: none;
}
.wheels li {
  padding: 0 8px;
  border: 1px solid var(--nested-border);
  border-radius: 6px;
  background: var(--nested-bg);
  font-size: 12px;
  line-height: 20px;
}
.wheels__new {
  border-color: transparent !important;
  background: var(--tone-neutral-bg) !important;
  color: var(--tone-neutral-fg);
  font-weight: 500;
}
.files {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 2px 0 0;
  padding: 0;
  list-style: none;
}
.files a {
  display: flex;
  overflow: hidden;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  color: var(--accent-text);
}
.files a:hover {
  background: var(--nested-hover);
}
.files img {
  width: 56px;
  height: 56px;
  object-fit: cover;
}
.files span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 200px;
  padding: 0 10px;
  height: 32px;
  overflow: hidden;
  font-size: 12px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 30px 10px;
  font-size: 13px;
  color: var(--text-muted);
  text-align: center;
}
.empty p {
  margin: 0;
}
.more {
  align-self: center;
  margin-top: 12px;
}
@media (max-width: 640px) {
  .head {
    flex-wrap: wrap;
    padding: 16px;
  }
  .body {
    padding: 16px;
  }
  .cards {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>

<style>
.vs-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 760px) {
  .vs-drawer {
    width: 100% !important;
  }
}
</style>
