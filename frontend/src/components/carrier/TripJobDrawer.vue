<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowDown, InfoFilled, Phone, Right, Star, User, Van } from '@element-plus/icons-vue'
import RecordSheet, { type SheetSection } from '@/components/RecordSheet.vue'
import EmploymentHistory from '@/components/carrier/EmploymentHistory.vue'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import { tripJobsApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import type { TripApplication, TripJob } from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { formatMonths, initials, placeName, tripView, weightLabel } from '@/utils/carrier'

/**
 * A one-off trip opened in the wide sheet beside the list: the trip's terms
 * and the drivers who applied, each a section (?sec= in the URL, kept by the
 * list). Editing, publishing and cancelling are the list's.
 *
 * The applicants section is where the carrier picks one driver: what that
 * does is said up front, every applicant reads as plain sentences (truck
 * type, free on these dates, distance, work history), the best fit is
 * marked, and the turned-down ones fold away.
 */
const props = defineProps<{ id: number | null; section: string }>()
const emit = defineEmits<{
  close: []
  changed: []
  edit: [job: TripJob]
  cancel: [job: TripJob]
  publish: [job: TripJob]
  'update:section': [key: string]
}>()

const { t } = useI18n()
const auth = useAuthStore()
const myCarrierId = computed(() => auth.user('carrier')?.id)

const job = ref<TripJob | null>(null)
const applications = ref<TripApplication[]>([])
const loading = ref(false)
const loadError = ref('')
const openHistory = ref<number | null>(null)

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const [j, apps] = await Promise.all([tripJobsApi.show(id), tripJobsApi.applications(id)])
    job.value = j
    applications.value = apps.items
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
const pendingCount = computed(() => applications.value.filter((a) => a.status === 'pending').length)
const sections = computed<SheetSection[]>(() => [
  { key: 'overview', label: t('carrier.sheet.sections.trip'), icon: Van, group: 1 },
  { key: 'applicants', label: t('carrier.sheet.sections.applicants'), icon: User, count: applications.value.length || null, group: 1 },
])
const title = computed(() => (view.value ? `${placeName(view.value.from)} → ${placeName(view.value.to)}` : ''))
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

/* ---------- comparing applicants ---------- */
type Tone = 'good' | 'bad' | 'warn' | 'muted'
type Reason = { text: string; tone: Tone }
type ApplicantSort = 'best' | 'new' | 'near'
const applicantSort = ref<ApplicantSort>('best')
const showRejected = ref(false)

const DAY = 86_400_000
const loadingDays = computed(() => {
  const at = view.value?.loadingAt
  if (!at) return null
  const start = new Date(new Date().toDateString()).getTime()
  return Math.round((new Date(new Date(at).toDateString()).getTime() - start) / DAY)
})
const isOpen = computed(() => job.value?.status === 'published')

/** Higher is a better pick for this trip: fit first, then a track record. */
function score(a: TripApplication): number {
  const f = a.fit
  const h = a.history_summary
  let s = h && h.workplaces ? (h.employer_rating ?? 3) - h.fired * 1.2 + Math.min(h.months, 120) / 60 : 2.5
  s += (a.driver?.rating ?? 0) * 0.3
  if (f?.transport === true) s += 1
  if (f?.transport === false) s -= 2
  if (f?.busy) s -= 3
  if (f?.distance_km != null) s += f.distance_km <= 50 ? 1 : f.distance_km > 300 ? -1 : 0
  if (h?.employed_now) s -= 0.5
  return s
}

/** The applicant in plain sentences, the most telling first. */
function reasons(a: TripApplication): Reason[] {
  const out: Reason[] = []
  const f = a.fit
  const type = view.value?.transport
  if (f?.transport === true) out.push({ text: type ? t('carrier.trips.fit.transport_ok', { type }) : t('carrier.trips.fit.transport_any'), tone: 'good' })
  if (f?.transport === false && type) out.push({ text: t('carrier.trips.fit.transport_no', { type }), tone: 'bad' })
  if (f?.busy) {
    const dates = [f.busy.loading_at, f.busy.unloading_at].filter(Boolean).map((d) => formatDate(d!)).join(' – ')
    out.push({ text: t(f.busy.own ? 'carrier.trips.fit.busy_own' : 'carrier.trips.fit.busy') + (dates ? ` (${dates})` : ''), tone: 'bad' })
  } else if (f) {
    out.push({ text: t('carrier.trips.fit.free'), tone: 'good' })
  }
  if (f?.distance_km != null) {
    const tone: Tone = f.distance_km <= 100 ? 'good' : f.distance_km > 300 ? 'warn' : 'muted'
    const when = f.position_at ? ` · ${t('carrier.trips.fit.km_at', { when: formatRelative(f.position_at) })}` : ''
    out.push({ text: t('carrier.trips.fit.km', { n: f.distance_km }) + when, tone })
  }
  const h = a.history_summary
  if (h?.workplaces) {
    out.push({ text: t('carrier.trips.fit.worked', { n: h.workplaces, d: formatMonths(h.months) }), tone: 'muted' })
    if (h.fired) out.push({ text: t('carrier.trips.fit.fired', { n: h.fired }), tone: 'bad' })
    else out.push({ text: t('carrier.trips.fit.never_fired'), tone: 'good' })
    if (h.employer_rating) {
      out.push({ text: t('carrier.trips.fit.employer_rating', { r: h.employer_rating.toFixed(1) }), tone: h.employer_rating >= 4 ? 'good' : h.employer_rating < 3 ? 'bad' : 'muted' })
    }
  } else if (h) {
    out.push({ text: t('carrier.trips.fit.no_history'), tone: 'muted' })
  }
  if (h?.employed_now) out.push({ text: t('carrier.trips.fit.employed_now'), tone: 'warn' })
  return out
}

const pending = computed(() => {
  const rows = applications.value.filter((a) => a.status === 'pending')
  const near = (a: TripApplication) => a.fit?.distance_km ?? Number.MAX_SAFE_INTEGER
  const by: Record<ApplicantSort, (a: TripApplication, b: TripApplication) => number> = {
    best: (a, b) => score(b) - score(a),
    new: (a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
    near: (a, b) => near(a) - near(b),
  }
  return [...rows].sort(by[applicantSort.value])
})
const chosen = computed(() => applications.value.find((a) => a.status === 'accepted') ?? null)
const turnedDown = computed(() => applications.value.filter((a) => a.status === 'rejected' || a.status === 'withdrawn'))
/**
 * The colour of an applicant's card, from the same facts as the sentences:
 * ruled out (busy or the wrong truck), worth a second look (far away,
 * dismissed before, works elsewhere now), a good fit, or nothing known.
 */
type Tier = 'best' | 'good' | 'warn' | 'bad' | 'plain'
function tier(a: TripApplication): Tier {
  if (a.id === recommendedId.value) return 'best'
  const f = a.fit
  const h = a.history_summary
  if (f?.busy || f?.transport === false) return 'bad'
  if ((f?.distance_km ?? 0) > 300 || h?.fired || h?.employed_now) return 'warn'
  if (f?.transport === true || (h?.workplaces && (h.employer_rating ?? 4) >= 4)) return 'good'
  return 'plain'
}

/** Marked only when there is a choice to make and the best one is not ruled out. */
const recommendedId = computed(() => {
  if (pending.value.length < 2) return null
  const best = [...pending.value].sort((a, b) => score(b) - score(a))[0]!
  return best.fit?.busy || best.fit?.transport === false ? null : best.id
})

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
  <RecordSheet
    :open="id !== null"
    :eyebrow="$t('carrier.sheet.kinds.trip')"
    :title="title"
    :loading="loading"
    :error="loadError"
    :ready="!!(job && view)"
    :sections="sections"
    :section="section"
    @update:section="emit('update:section', $event)"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="trip-avatar"><el-icon :size="22"><Van /></el-icon></span>
    </template>

    <template v-if="job && view" #meta>
      <span class="pill" :class="`pill--${job.status}`"><i />{{ $t(`carrier.trips.status.${job.status}`) }}</span>
      <span>{{ [view.name, weightLabel(view.weightKg), view.transport].filter(Boolean).join(' · ') }}</span>
      <b class="meta-pay">{{ pay(job.pay_amount) }}</b>
    </template>

    <template v-if="job && (job.status === 'draft' || job.status === 'published')" #actions>
      <el-button v-if="job.status === 'draft'" type="primary" @click="emit('publish', job)">{{ $t('carrier.trips.actions.publish') }}</el-button>
      <el-button @click="emit('edit', job)">{{ $t('carrier.trips.actions.edit') }}</el-button>
      <el-button class="danger-soft" @click="emit('cancel', job)">{{ $t('carrier.trips.actions.cancel') }}</el-button>
    </template>

    <template v-if="job && view" #alerts>
      <el-alert v-if="job.status === 'cancelled'" type="error" :title="$t('carrier.trips.drawer.cancelled_note')" :description="job.cancel_reason ?? undefined" show-icon :closable="false" class="block" />
      <el-alert v-else-if="job.status === 'closed'" type="success" :title="$t('carrier.trips.drawer.closed_note')" show-icon :closable="false" class="block">
        <router-link :to="{ name: 'carrier-assignments' }">{{ $t('carrier.menu.assignments') }} →</router-link>
      </el-alert>
    </template>

    <!-- the trip: figures and terms -->
    <template v-if="job && view" #section-overview>
      <div class="rs-tiles">
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.pay') }}</span>
          <b class="tile-small">{{ pay(job.pay_amount) }}</b>
          <small v-if="job.advance_amount">{{ $t('carrier.trips.advance', { amount: pay(job.advance_amount) }) }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.tiles.loading') }}</span>
          <b class="tile-small">{{ formatDate(view.loadingAt) }}</b>
          <small>{{ placeName(view.from) }}</small>
        </div>
        <button type="button" class="rs-tile tile-btn" @click="emit('update:section', 'applicants')">
          <span>{{ $t('carrier.sheet.tiles.applicants') }}</span>
          <b>{{ applications.length }}</b>
          <small>{{ $t('carrier.sheet.tiles.pending', { n: pendingCount }) }}</small>
        </button>
      </div>

      <section class="rs-card sec">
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
    </template>

    <!-- the drivers who applied -->
    <template v-if="job && view" #section-applicants>
      <!-- what choosing does, and how much time is left -->
      <div v-if="isOpen && pending.length" class="how">
        <el-icon><InfoFilled /></el-icon>
        <span>{{ pending.length > 1 ? $t('carrier.trips.fit.how', { n: pending.length - 1 }) : $t('carrier.trips.fit.how_one') }}</span>
        <b v-if="loadingDays !== null" class="how__left" :class="{ 'how__left--hot': loadingDays <= 1 }">
          {{ loadingDays < 0 ? $t('carrier.trips.fit.loading_past') : loadingDays === 0 ? $t('carrier.trips.fit.loading_today') : $t('carrier.trips.fit.loading_in', { n: loadingDays }) }}
        </b>
      </div>
      <p v-else-if="job.status === 'draft'" class="note">{{ $t('carrier.trips.fit.draft') }}</p>
      <p v-else-if="!isOpen && !chosen && applications.length" class="note">{{ $t('carrier.trips.fit.not_open') }}</p>

      <!-- the chosen driver -->
      <section v-if="chosen" class="rs-card sec chosen">
        <h3>{{ $t('carrier.trips.fit.chosen') }}</h3>
        <div class="cand__top">
          <span class="avatar">
            <img v-if="chosen.driver?.avatar?.url" :src="chosen.driver.avatar.url" alt="" />
            <template v-else>{{ initials(chosen.driver?.name) }}</template>
          </span>
          <div class="cand__who">
            <b>{{ chosen.driver?.name || $t('carrier.application.no_name') }}</b>
            <div class="cand__meta">
              <StarRating v-if="chosen.driver?.rating" :value="chosen.driver.rating" :count="chosen.driver.rating_count" :size="12" />
              <a v-if="chosen.driver" :href="`tel:${chosen.driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ chosen.driver.phone_number }}</a>
            </div>
          </div>
          <router-link :to="{ name: 'carrier-assignments' }" class="chosen__link">
            {{ $t('carrier.trips.fit.chosen_link') }} <el-icon><Right /></el-icon>
          </router-link>
        </div>
      </section>

      <!-- waiting for an answer -->
      <section v-if="pending.length || (!chosen && !turnedDown.length)" class="rs-card sec">
        <div class="list-head">
          <h3>{{ $t('carrier.trips.fit.waiting', { n: pending.length }) }}</h3>
          <el-radio-group v-if="pending.length > 1" v-model="applicantSort" size="small">
            <el-radio-button value="best">{{ $t('carrier.trips.fit.sort_best') }}</el-radio-button>
            <el-radio-button value="new">{{ $t('carrier.trips.fit.sort_new') }}</el-radio-button>
            <el-radio-button value="near">{{ $t('carrier.trips.fit.sort_near') }}</el-radio-button>
          </el-radio-group>
        </div>
        <p v-if="!pending.length" class="muted">
          {{ applications.length ? $t('carrier.trips.fit.none_pending') : job.status === 'draft' ? $t('carrier.trips.drawer.no_applicants_draft') : $t('carrier.trips.drawer.no_applicants') }}
        </p>

        <article v-for="a in pending" :key="a.id" class="cand" :class="`cand--${tier(a)}`">
          <span v-if="tier(a) === 'best'" class="badge badge--best"><el-icon><Star /></el-icon>{{ $t('carrier.trips.fit.recommended') }}</span>
          <span v-else-if="tier(a) !== 'plain'" class="badge" :class="`badge--${tier(a)}`">{{ $t(`carrier.trips.fit.tier_${tier(a)}`) }}</span>
          <div class="cand__top">
            <span class="avatar">
              <img v-if="a.driver?.avatar?.url" :src="a.driver.avatar.url" alt="" />
              <template v-else>{{ initials(a.driver?.name) }}</template>
            </span>
            <div class="cand__who">
              <b>{{ a.driver?.name || $t('carrier.application.no_name') }}</b>
              <div class="cand__meta">
                <StarRating v-if="a.driver?.rating" :value="a.driver.rating" :count="a.driver.rating_count" :size="12" />
                <span>{{ a.driver?.experience_years != null ? $t('carrier.trips.applicant.experience', { n: a.driver.experience_years }) : $t('carrier.trips.applicant.no_experience') }}</span>
                <span class="muted">{{ $t('carrier.trips.applicant.applied', { when: formatRelative(a.created_at) }) }}</span>
              </div>
            </div>
          </div>

          <ul class="why">
            <li v-for="(r, i) in reasons(a)" :key="i" :class="`why--${r.tone}`">{{ r.text }}</li>
          </ul>
          <p v-if="a.message" class="cand__msg">“{{ a.message }}”</p>

          <div class="cand__actions">
            <el-button v-if="a.driver" size="small" text type="primary" @click="openHistory = openHistory === a.id ? null : a.id">
              {{ openHistory === a.id ? $t('carrier.trips.applicant.hide_history') : $t('carrier.trips.applicant.history') }}
              <el-icon class="el-icon--right" :class="{ flip: openHistory === a.id }"><ArrowDown /></el-icon>
            </el-button>
            <ChatButton v-if="a.driver" type="driver" :id="a.driver.id" size="small" />
            <a v-if="a.driver" :href="`tel:${a.driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ a.driver.phone_number }}</a>
            <span class="spacer" />
            <template v-if="isOpen">
              <el-button size="small" class="danger-soft" :disabled="busy !== null" @click="reject(a)">{{ $t('carrier.trips.applicant.reject') }}</el-button>
              <el-button size="small" type="primary" :loading="busy === a.id" :disabled="busy !== null && busy !== a.id" @click="accept(a)">
                {{ $t('carrier.trips.applicant.accept') }} →
              </el-button>
            </template>
          </div>

          <div v-if="openHistory === a.id && a.driver" class="cand__history">
            <EmploymentHistory :driver-id="a.driver.id" :my-carrier-id="myCarrierId" />
          </div>
        </article>
      </section>

      <!-- turned down, folded away -->
      <section v-if="turnedDown.length" class="rs-card sec">
        <button type="button" class="fold" @click="showRejected = !showRejected">
          <el-icon :class="{ flip: showRejected }"><ArrowDown /></el-icon>
          {{ $t('carrier.trips.fit.rejected', { n: turnedDown.length }) }}
        </button>
        <template v-if="showRejected">
          <div v-for="a in turnedDown" :key="a.id" class="off">
            <span class="avatar avatar--sm">{{ initials(a.driver?.name) }}</span>
            <b>{{ a.driver?.name || $t('carrier.application.no_name') }}</b>
            <span class="tag" :class="`tag--${a.status}`">{{ $t(`carrier.trips.applicant.status.${a.status}`) }}</span>
            <span v-if="a.rejection_reason" class="muted off__reason">{{ a.rejection_reason }}</span>
          </div>
        </template>
      </section>
    </template>
  </RecordSheet>
</template>

<style scoped>
.trip-avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: var(--brand-50);
  color: var(--accent-text);
}
.meta-pay {
  color: var(--text);
  font-weight: 650;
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
.phone {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  color: var(--accent-text);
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
.tag--rejected,
.tag--withdrawn {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.spacer {
  flex: 1;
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

/* ---------- applicants ---------- */
.how {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-size: 14px;
  line-height: 1.45;
}
.how > span {
  flex: 1;
}
.how__left {
  flex: none;
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.55);
  font-size: 13px;
  white-space: nowrap;
}
html.dark .how__left {
  background: rgba(0, 0, 0, 0.25);
}
.how__left--hot {
  color: var(--el-color-danger);
}
.note {
  margin: 0;
  padding: 10px 14px;
  border-radius: 12px;
  background: var(--nested-bg);
  color: var(--text-muted);
  font-size: 14px;
}
.chosen {
  border-color: var(--el-color-success);
  background: var(--tone-green-bg);
}
.chosen__link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--accent-text);
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}
.list-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}
.list-head h3 {
  margin: 0;
  font: 600 12px var(--font-sans);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.cand {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px 16px;
  border-radius: 14px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
}
.cand + .cand {
  margin-top: 10px;
}
.cand--best,
.cand--good,
.cand--warn,
.cand--bad {
  border-width: 2px;
  padding-top: 26px;
}
.cand--best {
  border-color: var(--el-color-primary);
}
.cand--good {
  border-color: var(--el-color-success);
}
.cand--warn {
  border-color: var(--el-color-warning);
}
.cand--bad {
  border-color: var(--el-color-danger);
}
.badge {
  position: absolute;
  top: -1px;
  left: 14px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 10px;
  border-radius: 0 0 8px 8px;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.badge--best {
  background: var(--el-color-primary);
}
.badge--good {
  background: var(--el-color-success);
}
.badge--warn {
  background: var(--el-color-warning);
}
.badge--bad {
  background: var(--el-color-danger);
}
html.dark .badge--best,
html.dark .badge--good,
html.dark .badge--warn {
  color: #0b2a30;
}
.cand__top {
  display: flex;
  align-items: center;
  gap: 12px;
}
.cand__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.cand__who b {
  font-size: 15px;
  font-weight: 600;
}
.cand__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 12px;
  font-size: 13px;
  color: var(--text-muted);
}
.why {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.why li {
  padding: 4px 10px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  line-height: 1.35;
}
.why--good {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.why--bad {
  background: var(--tone-red-bg, var(--tone-amber-bg));
  color: var(--tone-red-fg, var(--el-color-danger));
}
.why--warn {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.why--muted {
  background: var(--surface-muted, var(--nested-bg));
  border: 1px solid var(--nested-border);
  color: var(--text-muted);
}
.cand__msg {
  margin: 0;
  font-style: italic;
  font-size: 14px;
  color: var(--text-muted);
}
.cand__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.cand__actions .el-button {
  margin: 0;
}
.cand__history {
  padding-top: 10px;
  border-top: 1px dashed var(--nested-border);
}
.flip {
  transform: rotate(180deg);
}
.fold {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0;
  border: 0;
  background: none;
  font: 600 13px var(--font-sans);
  color: var(--text-muted);
  cursor: pointer;
}
.fold .el-icon {
  transition: transform 0.15s ease;
}
.off {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 10px;
  padding: 10px 0;
  border-bottom: 1px solid var(--nested-border);
  font-size: 14px;
}
.off:last-child {
  border-bottom: 0;
}
.off__reason {
  flex-basis: 100%;
  padding-left: 38px;
  font-size: 13px;
}
.avatar--sm {
  width: 28px;
  height: 28px;
  font-size: 11px;
}
</style>

