<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Close, Phone, Right } from '@element-plus/icons-vue'
import EmploymentHistory from '@/components/carrier/EmploymentHistory.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import { tripJobsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import type { TripApplication, TripJob } from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { initials, placeName, tripView, weightLabel } from '@/utils/carrier'

const props = defineProps<{ id: number | null }>()
const emit = defineEmits<{ close: []; changed: []; edit: [job: TripJob]; cancel: [job: TripJob]; publish: [job: TripJob] }>()

const { t } = useI18n()
const auth = useAuthStore()
const myCarrierId = computed(() => auth.user('carrier')?.id)

const job = ref<TripJob | null>(null)
const applications = ref<TripApplication[]>([])
const loading = ref(false)
const loadError = ref('')
const openHistory = ref<number | null>(null)
/** The drawer shows the first few; the full list has its own page. */
const PREVIEW = 3

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const [j, apps] = await Promise.all([tripJobsApi.show(id), tripJobsApi.applications(id)])
    job.value = j
    // Waiting ones first, then the rest by date.
    applications.value = [...apps.items].sort((a, b) => Number(b.status === 'pending') - Number(a.status === 'pending'))
  } catch (e) {
    job.value = null
    const parsed = parseApiError(e)
    loadError.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => {
    openHistory.value = null
    if (id !== null) load(id)
  },
  { immediate: true },
)
defineExpose({ reload: () => job.value && load(job.value.id) })

const view = computed(() => (job.value ? tripView(job.value) : null))
const pay = (amount: number | null) => (amount != null ? formatMoney(amount, job.value?.pay_currency?.code) : '—')

/* ---------- answering ---------- */
const busy = ref<number | null>(null)

async function accept(a: TripApplication): Promise<void> {
  if (!job.value) return
  try {
    await ElMessageBox.confirm(
      t('carrier.trips.applicant.accept_text', { name: a.driver?.name ?? '' }),
      t('carrier.trips.applicant.accept_title'),
      { confirmButtonText: t('carrier.trips.applicant.accept_submit'), cancelButtonText: t('common.cancel'), type: 'warning' },
    )
  } catch {
    return
  }
  await answer(a, () => tripJobsApi.accept(job.value!.id, a.id), 'carrier.trips.done.accepted')
}

async function reject(a: TripApplication): Promise<void> {
  if (!job.value) return
  let reason: string | null = null
  try {
    const res = await ElMessageBox.prompt(t('carrier.trips.applicant.reject_reason'), t('carrier.trips.applicant.reject_title'), {
      confirmButtonText: t('carrier.trips.applicant.reject_submit'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      inputType: 'textarea',
      inputValidator: (v: string) => !v || v.length <= 500,
    })
    reason = (res as { value: string }).value?.trim() || null
  } catch {
    return
  }
  await answer(a, () => tripJobsApi.reject(job.value!.id, a.id, reason), 'carrier.trips.done.rejected')
}

async function answer(a: TripApplication, action: () => Promise<unknown>, doneKey: string): Promise<void> {
  busy.value = a.id
  try {
    await action()
    ElMessage.success(t(doneKey))
    await load(job.value!.id)
    emit('changed')
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}
</script>

<template>
  <el-drawer :model-value="id !== null" size="860px" :with-header="false" class="trip-drawer" @close="emit('close')">
    <div class="drawer">
      <el-skeleton v-if="loading && !job" :rows="10" animated class="pad" />
      <el-result v-else-if="loadError" icon="warning" :title="loadError" />

      <template v-else-if="job && view">
        <header class="head">
          <div class="head__main">
            <div class="head__line">
              <span class="pill" :class="`pill--${job.status}`"><i />{{ $t(`carrier.trips.status.${job.status}`) }}</span>
            </div>
            <h2 class="route">
              <span>{{ placeName(view.from) }}</span>
              <el-icon class="route__arrow"><Right /></el-icon>
              <span>{{ placeName(view.to) }}</span>
            </h2>
            <p class="sub">{{ [view.name, weightLabel(view.weightKg), view.transport].filter(Boolean).join(' · ') }}</p>
          </div>
          <div class="price">
            <b>{{ pay(job.pay_amount) }}</b>
            <span v-if="job.advance_amount">{{ $t('carrier.trips.advance', { amount: pay(job.advance_amount) }) }}</span>
          </div>
          <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
        </header>

        <div class="body">
          <el-alert v-if="job.status === 'cancelled'" type="error" :title="$t('carrier.trips.drawer.cancelled_note')" :description="job.cancel_reason ?? undefined" show-icon :closable="false" class="block" />
          <el-alert v-else-if="job.status === 'closed'" type="success" :title="$t('carrier.trips.drawer.closed_note')" show-icon :closable="false" class="block">
            <router-link :to="{ name: 'carrier-assignments' }">{{ $t('carrier.menu.assignments') }} →</router-link>
          </el-alert>

          <section class="section">
            <h3>{{ $t('carrier.trips.drawer.terms') }}</h3>
            <dl class="grid">
              <div>
                <dt>{{ $t('carrier.trips.loading') }}</dt>
                <dd>{{ formatDate(view.loadingAt, true) }}</dd>
                <dd v-if="view.from?.address" class="addr">{{ view.from.address }}</dd>
              </div>
              <div>
                <dt>{{ $t('carrier.trips.unloading') }}</dt>
                <dd>{{ view.unloadingAt ? formatDate(view.unloadingAt, true) : '—' }}</dd>
                <dd v-if="view.to?.address" class="addr">{{ view.to.address }}</dd>
              </div>
              <div>
                <dt>{{ $t('carrier.trips.vehicle') }}</dt>
                <dd>
                  <PlateBadge v-if="job.vehicle" :plate="job.vehicle.plate_number" size="sm" />
                  <template v-else>{{ $t('carrier.trips.no_vehicle') }}</template>
                </dd>
              </div>
              <div v-if="job.payment_terms" class="wide"><dt>{{ $t('carrier.trips.dialog.payment_terms') }}</dt><dd>{{ job.payment_terms }}</dd></div>
              <div v-if="job.requirements" class="wide"><dt>{{ $t('carrier.trips.dialog.requirements') }}</dt><dd class="pre">{{ job.requirements }}</dd></div>
              <div v-if="job.expires_at"><dt>{{ $t('carrier.trips.dialog.expires_at') }}</dt><dd>{{ formatDate(job.expires_at, true) }}</dd></div>
              <div v-if="job.published_at"><dt>{{ $t('carrier.trips.drawer.published') }}</dt><dd>{{ formatDate(job.published_at, true) }}</dd></div>
            </dl>
          </section>

          <section class="section">
            <h3>{{ $t('carrier.trips.drawer.applicants') }} <span class="count">{{ applications.length }}</span></h3>
            <p v-if="!applications.length" class="muted">
              {{ job.status === 'draft' ? $t('carrier.trips.drawer.no_applicants_draft') : $t('carrier.trips.drawer.no_applicants') }}
            </p>

            <article v-for="a in applications.slice(0, PREVIEW)" :key="a.id" class="app" :class="`app--${a.status}`">
              <div class="app__top">
                <span class="avatar">
                  <img v-if="a.driver?.avatar?.url" :src="a.driver.avatar.url" alt="" />
                  <template v-else>{{ initials(a.driver?.name) }}</template>
                </span>
                <div class="app__who">
                  <div class="app__line">
                    <b>{{ a.driver?.name || $t('carrier.application.no_name') }}</b>
                    <span class="tag" :class="`tag--${a.status}`">{{ $t(`carrier.trips.applicant.status.${a.status}`) }}</span>
                  </div>
                  <div class="app__meta">
                    <StarRating v-if="a.driver?.rating" :value="a.driver.rating" :count="a.driver.rating_count" :size="12" />
                    <span>{{ a.driver?.experience_years != null ? $t('carrier.trips.applicant.experience', { n: a.driver.experience_years }) : $t('carrier.trips.applicant.no_experience') }}</span>
                    <a v-if="a.driver" :href="`tel:${a.driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ a.driver.phone_number }}</a>
                  </div>
                </div>
                <span class="when">{{ $t('carrier.trips.applicant.applied', { when: formatRelative(a.created_at) }) }}</span>
              </div>

              <p v-if="a.message" class="app__msg">“{{ a.message }}”</p>
              <p v-if="a.status === 'rejected' && a.rejection_reason" class="app__reason">{{ a.rejection_reason }}</p>

              <div class="app__actions">
                <el-button v-if="a.driver" size="small" text type="primary" @click="openHistory = openHistory === a.id ? null : a.id">
                  {{ openHistory === a.id ? $t('carrier.trips.applicant.hide_history') : $t('carrier.trips.applicant.history') }}
                </el-button>
                <span class="spacer" />
                <template v-if="a.status === 'pending' && job.status === 'published'">
                  <el-button size="small" class="danger-soft" :disabled="busy !== null" @click="reject(a)">{{ $t('carrier.trips.applicant.reject') }}</el-button>
                  <el-button size="small" type="primary" :loading="busy === a.id" :disabled="busy !== null && busy !== a.id" @click="accept(a)">
                    {{ $t('carrier.trips.applicant.accept') }}
                  </el-button>
                </template>
              </div>

              <div v-if="openHistory === a.id && a.driver" class="app__history">
                <EmploymentHistory :driver-id="a.driver.id" :my-carrier-id="myCarrierId" />
              </div>
            </article>

            <router-link
              v-if="applications.length"
              :to="{ name: 'carrier-trip-applicants', params: { id: job.id } }"
              class="all-link"
            >
              {{ $t('carrier.trips.applicants_page.all_link', { n: applications.length }) }}
              <el-icon><Right /></el-icon>
            </router-link>
          </section>
        </div>

        <footer v-if="job.status === 'draft' || job.status === 'published'" class="actions">
          <el-button v-if="job.status === 'draft'" type="primary" size="large" @click="emit('publish', job)">{{ $t('carrier.trips.actions.publish') }}</el-button>
          <el-button size="large" @click="emit('edit', job)">{{ $t('carrier.trips.actions.edit') }}</el-button>
          <span class="spacer" />
          <el-button size="large" class="danger-soft" @click="emit('cancel', job)">{{ $t('carrier.trips.actions.cancel') }}</el-button>
        </footer>
      </template>
    </div>
  </el-drawer>
</template>

<style scoped>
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
  padding: 22px 24px 18px;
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
.route {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin: 10px 0 0;
  font-size: 20px;
  font-weight: 500;
  line-height: 1.3;
}
.route__arrow {
  color: var(--accent-text);
}
.sub {
  margin: 4px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.price {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  padding-top: 26px;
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
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--published {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.pill--draft {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.pill--closed {
  color: var(--tone-blue-fg);
  background: var(--tone-blue-bg);
}
.pill--cancelled {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 20px 24px 28px;
}
.block {
  margin-bottom: 16px;
}
.section + .section {
  margin-top: 24px;
}
.section h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 12px;
  font: 500 16px var(--font-sans);
  color: var(--text);
}
.count {
  padding: 0 7px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 20px;
  margin: 0;
}
.grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.grid dd {
  margin: 3px 0 0;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
.grid .addr {
  font-weight: 400;
  font-size: 12px;
  color: var(--text-soft);
}
.grid .wide {
  grid-column: 1 / -1;
}
.pre {
  white-space: pre-line;
  font-weight: 400 !important;
}
.muted {
  margin: 0;
  color: var(--text-muted);
}
.app {
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  border-left: 3px solid var(--app-accent, var(--border));
  background: var(--surface);
}
.app + .app {
  margin-top: 12px;
}
.app--pending {
  --app-accent: var(--tone-amber-ico-fg);
}
.app--accepted {
  --app-accent: var(--tone-green-ico-fg);
}
.app--rejected,
.app--withdrawn {
  --app-accent: var(--status-muted);
  opacity: 0.8;
}
.app__top {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 44px;
  height: 44px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 15px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.app__who {
  flex: 1;
  min-width: 0;
}
.app__line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.app__line b {
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
html.dark .app__line b {
  color: #fff;
}
.app__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  margin-top: 4px;
  font-size: 12px;
  color: var(--text-muted);
}
.phone {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  color: var(--accent-text);
}
.when {
  font-size: 12px;
  color: var(--text-soft);
  white-space: nowrap;
}
.tag {
  padding: 0 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  color: var(--tone-neutral-fg);
  background: var(--tone-neutral-bg);
}
.tag--pending {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.tag--accepted {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.tag--rejected {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.app__msg {
  margin: 10px 0 0;
  font-style: italic;
  color: var(--text-muted);
  font-size: 13px;
}
.app__reason {
  margin: 8px 0 0;
  padding: 6px 10px;
  border-radius: 8px;
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  font-size: 13px;
}
.app__actions {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 10px;
}
.app__actions .el-button {
  margin: 0;
}
.app__history {
  margin-top: 12px;
  padding-top: 14px;
  border-top: 1px solid var(--border);
}
.spacer {
  flex: 1;
}
.all-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 12px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid transparent;
  background: var(--brand-50);
  color: var(--accent-text);
  font-weight: 500;
}
.all-link:hover {
  color: var(--accent-text);
  opacity: 1;
  border-color: var(--accent-text);
}
.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: var(--surface);
}
html.dark .actions {
  background: var(--bg);
}
.actions .el-button {
  margin: 0;
}
.danger-soft {
  color: var(--el-color-danger);
  border-color: color-mix(in srgb, var(--el-color-danger) 35%, transparent);
}
.danger-soft:hover {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
  border-color: transparent;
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
  .grid {
    grid-template-columns: 1fr 1fr;
  }
}
</style>

<style>
.trip-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 900px) {
  .trip-drawer {
    width: 100% !important;
  }
}
</style>
