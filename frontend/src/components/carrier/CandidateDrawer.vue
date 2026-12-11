<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
import { ArrowDown, Check, Close, Phone, WarningFilled } from '@element-plus/icons-vue'
import ChatButton from '@/components/chat/ChatButton.vue'
import EmploymentHistory from '@/components/carrier/EmploymentHistory.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import ApplicationOfferDialog from '@/components/carrier/hiring/ApplicationOfferDialog.vue'
import InterviewDialog from '@/components/carrier/hiring/InterviewDialog.vue'
import RejectApplicationDialog from '@/components/carrier/hiring/RejectApplicationDialog.vue'
import { applicationsApi, employeesApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import {
  APPLICATION_DOCUMENT_TYPES,
  FINAL_STATUSES,
  PIPELINE_STATUSES,
  type ApplicationDocument,
  type ApplicationDocumentType,
  type ApplicationStatus,
  type PayPeriod,
  type Vacancy,
  type VacancyApplication,
} from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { age, initials } from '@/utils/carrier'

type Tab = 'profile' | 'documents' | 'interview' | 'offer' | 'history'

const props = defineProps<{ id: number | null; currencies: string[] }>()
const emit = defineEmits<{ close: []; changed: [application: VacancyApplication] }>()

const { t, te } = useI18n()
const auth = useAuthStore()
const myCarrierId = computed(() => auth.user('carrier')?.id)

const open = computed(() => props.id !== null)
const app = ref<VacancyApplication | null>(null)
const vacancy = ref<Vacancy | null>(null)
const loading = ref(false)
const loadError = ref('')
const tab = ref<Tab>('profile')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const loaded = await applicationsApi.show(id)
    app.value = loaded
    // The vacancy says whether there is a trial stage and which documents it needs.
    if (vacancy.value?.id !== loaded.vacancy_id) vacancy.value = await vacanciesApi.show(loaded.vacancy_id).catch(() => null)
  } catch (e) {
    app.value = null
    const parsed = parseApiError(e)
    loadError.value = parsed.status === 404 || parsed.status === 403 ? t('carrier.application.empty_title') : tr(parsed.message)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => {
    if (id === null) return
    tab.value = 'profile'
    load(id)
  },
  { immediate: true },
)

/** Reload after any change and tell the list. */
async function changed(): Promise<void> {
  if (!app.value) return
  await load(app.value.id)
  if (app.value) emit('changed', app.value)
}

/* ---------- facts ---------- */
const driver = computed(() => app.value?.driver ?? null)
const resume = computed(() => driver.value?.resume ?? null)
const avatarUrl = computed(() => app.value?.avatar?.url || driver.value?.avatar?.url || null)
const driverAge = computed(() => age(resume.value?.birth_date))
const salary = computed(() =>
  resume.value?.desired_salary_from ? formatMoney(resume.value.desired_salary_from, resume.value.salary_currency) : null,
)
const typeLabel = (type: string | null | undefined) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : null
const status = computed<ApplicationStatus | null>(() => app.value?.status ?? null)
const isFinal = computed(() => !!status.value && FINAL_STATUSES.includes(status.value))
const match = computed(() => app.value?.match?.score ?? null)
const matchTone = computed(() => (match.value == null ? '' : match.value >= 80 ? 'hi' : match.value >= 55 ? 'mid' : 'lo'))

/* ---------- stepper ---------- */
const hasTrial = computed(() => vacancy.value?.has_trial ?? true)
const reached = computed(() => new Set((app.value?.events ?? []).map((e) => e.to_status)))
const steps = computed(() => {
  const s = status.value
  const list = PIPELINE_STATUSES.filter((p) => p !== 'trial' || hasTrial.value || reached.value.has('trial'))
  // For an application off the pipeline, the furthest stage it reached.
  const current = s && list.includes(s) ? list.indexOf(s) : Math.max(-1, ...list.map((p, i) => (reached.value.has(p) ? i : -1)))
  // Applications from before the pipeline have no timeline: their earlier stages count as passed.
  const tracked = reached.value.has('pending')
  return list.map((p, i) => {
    let state: 'done' | 'current' | 'skipped' | 'todo' = 'todo'
    if (i < current) state = !tracked || reached.value.has(p) || i === 0 ? 'done' : 'skipped'
    else if (i === current) state = s === 'hired' || !list.includes(s!) ? 'done' : 'current'
    return { key: p, state }
  })
})

/* ---------- stage actions ---------- */
const busy = ref<string | null>(null)

async function move(to: ApplicationStatus): Promise<void> {
  if (!app.value) return
  busy.value = to
  try {
    await applicationsApi.move(app.value.id, to)
    ElMessage.success(t('carrier.hiring.moved', { name: driver.value?.fio || '', stage: t(`carrier.application.status.${to}`) }))
    await changed()
    if (to === 'documents') tab.value = 'documents'
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

const interviewFor = ref<VacancyApplication | null>(null)
const offerFor = ref<VacancyApplication | null>(null)
const rejectFor = ref<VacancyApplication | null>(null)
async function onDialogSaved(nextTab?: Tab): Promise<void> {
  interviewFor.value = offerFor.value = rejectFor.value = null
  await changed()
  if (nextTab) tab.value = nextTab
}

type Action = { key: string; label: string; run: () => void; primary?: boolean; disabled?: boolean }
/** What the carrier does next, by stage; the first one is the main button. */
const actions = computed<Action[]>(() => {
  const a = app.value
  if (!a) return []
  const schedule = () => (interviewFor.value = a)
  const offer = () => (offerFor.value = a)
  const L = (k: string) => t(`carrier.hiring.drawer.actions.${k}`)
  switch (a.status) {
    case 'pending':
      return [{ key: 'screening', label: L('to_screening'), run: () => move('screening'), primary: true }, { key: 'interview', label: L('schedule'), run: schedule }]
    case 'screening':
      return [{ key: 'interview', label: L('schedule'), run: schedule, primary: true }]
    case 'interview':
      return [{ key: 'documents', label: L('request_docs'), run: () => move('documents'), primary: true }, { key: 'reschedule', label: L('reschedule'), run: schedule }]
    case 'documents':
      return hasTrial.value
        ? [{ key: 'trial', label: L('to_trial'), run: () => move('trial'), primary: true }, { key: 'offer', label: L('offer_skip_trial'), run: offer }]
        : [{ key: 'offer', label: L('offer'), run: offer, primary: true }]
    case 'trial':
      return [{ key: 'offer', label: L('offer'), run: offer, primary: true }]
    case 'offer':
      return [{ key: 'waiting', label: L('waiting'), run: () => {}, primary: true, disabled: true }, { key: 'edit_offer', label: L('edit_offer'), run: offer }]
    case 'reserve':
      return [{ key: 'screening', label: L('back_to_flow'), run: () => move('screening'), primary: true }]
    default:
      return []
  }
})
const canReserve = computed(() => !!status.value && !isFinal.value && status.value !== 'reserve' && status.value !== 'offer')
const canHireDirectly = computed(() => status.value === 'interview')

/* ---------- documents ---------- */
const documents = computed(() => app.value?.documents ?? [])
const docsApproved = computed(() => documents.value.filter((d) => d.status === 'approved').length)
const docsToReview = computed(() => documents.value.filter((d) => d.status === 'uploaded').length)
const notRequested = computed(() => APPLICATION_DOCUMENT_TYPES.filter((type) => !documents.value.some((d) => d.type === type)))
const toRequest = ref<ApplicationDocumentType[]>([])

async function requestDocuments(): Promise<void> {
  if (!app.value || !toRequest.value.length) return
  busy.value = 'request'
  try {
    await applicationsApi.requestDocuments(app.value.id, toRequest.value)
    toRequest.value = []
    ElMessage.success(t('carrier.hiring.drawer.docs.requested'))
    await changed()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

async function review(doc: ApplicationDocument, decision: 'approved' | 'returned'): Promise<void> {
  if (!app.value) return
  let comment: string | undefined
  if (decision === 'returned') {
    try {
      const { value } = await ElMessageBox.prompt(t('carrier.hiring.drawer.docs.return_prompt'), t('carrier.hiring.drawer.docs.return_title'), {
        confirmButtonText: t('carrier.hiring.drawer.docs.return'),
        cancelButtonText: t('common.cancel'),
        inputType: 'textarea',
        inputValidator: (v: string) => (v?.trim() ? true : t('carrier.hiring.drawer.docs.return_required')),
      })
      comment = value.trim()
    } catch {
      return
    }
  }
  busy.value = `doc-${doc.id}`
  try {
    await applicationsApi.reviewDocument(app.value.id, doc.id, decision, comment)
    ElMessage.success(t(`carrier.hiring.drawer.docs.${decision}`))
    await changed()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

/* ---------- interview / offer ---------- */
const canSchedule = computed(() => !!status.value && ['pending', 'screening', 'interview', 'reserve'].includes(status.value))
const canOffer = computed(() => !!status.value && !isFinal.value)
const interviewWhen = computed(() => {
  const at = app.value?.interview?.at
  return at ? `${formatDate(at)}, ${at.slice(11, 16)}` : null
})

/* ---------- direct hire (from the interview stage, without an offer) ---------- */
const hireOpen = ref(false)
const hireRef = ref<FormInstance>()
const hire = reactive({
  position: '',
  employment_type: 'full_time',
  salary: null as number | null,
  salary_currency: 'UZS',
  pay_period: 'monthly' as PayPeriod,
  started_at: new Date().toISOString().slice(0, 10),
  notes: '',
})
const hireErrors = reactive<Record<string, string>>({})
const hireRules = computed<FormRules>(() => ({
  position: [{ required: true, message: t('auth.rules.required'), trigger: 'blur' }],
  employment_type: [{ required: true, message: t('auth.rules.required'), trigger: 'change' }],
}))

function openHire(): void {
  if (!app.value) return
  for (const k of Object.keys(hireErrors)) delete hireErrors[k]
  hire.position = vacancy.value?.title ?? app.value.vacancy?.title ?? ''
  hire.employment_type = vacancy.value?.employment_type ?? 'full_time'
  hire.salary = vacancy.value?.salary_from ?? null
  hire.salary_currency = vacancy.value?.salary_currency ?? 'UZS'
  hire.pay_period = 'monthly'
  hire.started_at = new Date().toISOString().slice(0, 10)
  hire.notes = ''
  hireOpen.value = true
}

async function submitHire(): Promise<void> {
  if (!app.value || !(await hireRef.value?.validate().catch(() => false))) return
  busy.value = 'hire'
  for (const k of Object.keys(hireErrors)) delete hireErrors[k]
  try {
    await employeesApi.hire({
      vacancy_application_id: app.value.id,
      position: hire.position.trim(),
      employment_type: hire.employment_type,
      salary: hire.salary,
      salary_currency: hire.salary != null ? hire.salary_currency : null,
      pay_period: hire.pay_period,
      started_at: hire.started_at,
      notes: hire.notes.trim() || null,
    })
    hireOpen.value = false
    ElMessage.success(t('carrier.application.done.hired'))
    await changed()
  } catch (e) {
    const parsed = parseApiError(e)
    if (Object.keys(parsed.fields).length) Object.assign(hireErrors, Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k, tr(v)])))
    if (!parsed.fields.position) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    busy.value = null
  }
}

function onMore(command: 'reserve' | 'hire'): void {
  if (command === 'reserve') move('reserve')
  else openHire()
}
</script>

<template>
  <el-drawer :model-value="open" size="880px" :with-header="false" class="cand-drawer" @close="emit('close')">
    <div class="drawer">
      <el-skeleton v-if="loading && !app" :rows="10" animated class="pad" />
      <el-result v-else-if="loadError" icon="warning" :title="loadError" />

      <template v-else-if="app && driver">
        <!-- header -->
        <header class="head">
          <div class="head__row">
            <span class="avatar">
              <img v-if="avatarUrl" :src="avatarUrl" alt="" />
              <template v-else>{{ initials(driver.fio) }}</template>
            </span>
            <div class="head__main">
              <div class="head__line">
                <h2>{{ driver.fio || $t('carrier.application.no_name') }}</h2>
                <span class="pill" :class="`pill--${app.status}`"><i />{{ $t(`carrier.application.status.${app.status}`) }}</span>
                <span v-if="app.is_late" class="pill pill--late">{{ $t('carrier.hiring.late') }}</span>
                <el-tooltip v-if="match != null" :content="$t('carrier.hiring.match_hint')">
                  <span class="match" :class="`match--${matchTone}`">{{ $t('carrier.hiring.match', { n: match }) }}</span>
                </el-tooltip>
              </div>
              <div class="head__meta">
                <StarRating v-if="driver.rating" :value="driver.rating" :count="driver.rating_count" />
                <a :href="`tel:${driver.phone_number}`" class="phone"><el-icon><Phone /></el-icon>{{ driver.phone_number }}</a>
              </div>
              <p class="head__vac">
                {{ $t('carrier.application.for_vacancy') }}: <b>{{ app.vacancy?.title }}</b> ·
                {{ $t('carrier.application.applied', { when: formatRelative(app.applied_at || app.created_at) }) }}
              </p>
              <div class="facts">
                <span v-for="l in resume?.license_categories ?? []" :key="l" class="fact fact--lic">{{ l }}</span>
                <span class="fact"><b>{{ resume?.experience_years != null ? $t('carrier.application.experience', { n: resume.experience_years }) : $t('carrier.application.no_experience') }}</b></span>
                <span v-if="driverAge" class="fact">{{ $t('carrier.application.years', { n: driverAge }) }}</span>
                <span v-if="salary" class="fact">{{ $t('carrier.application.wants') }}: <b>{{ salary }}</b></span>
              </div>
            </div>
            <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
          </div>

          <div v-for="w in app.warnings ?? []" :key="w.code" class="warning">
            <el-icon><WarningFilled /></el-icon>
            <span>{{ $t('carrier.hiring.warnings.employed_elsewhere', { company: w.carrier_name || '—' }) }}</span>
          </div>

          <!-- stepper -->
          <ol class="steps">
            <li v-for="(s, i) in steps" :key="s.key" class="step" :class="`step--${s.state}`">
              <span class="step__dot">{{ s.state === 'done' ? '✓' : i + 1 }}</span>
              <span class="step__label">{{ $t(`carrier.application.status.${s.key}`) }}</span>
            </li>
          </ol>
          <div v-if="['rejected', 'withdrawn', 'reserve', 'hired'].includes(app.status)" class="banner" :class="`banner--${app.status}`">
            <b>{{ $t(`carrier.hiring.drawer.closed.${app.status}`) }}</b>
            <span v-if="app.rejection_reason">{{ app.rejection_reason }}</span>
          </div>

          <!-- actions -->
          <div class="actions">
            <el-button
              v-for="a in actions"
              :key="a.key"
              :type="a.primary ? 'primary' : 'default'"
              :disabled="a.disabled"
              :loading="busy === a.key"
              @click="a.run()"
            >
              {{ a.label }}<template v-if="a.primary && !a.disabled"> →</template>
            </el-button>
            <router-link v-if="app.status === 'hired'" :to="{ name: 'carrier-employees' }" class="el-button el-button--primary is-plain link-btn">
              {{ $t('carrier.hiring.drawer.actions.employees') }}
            </router-link>
            <el-button v-if="!isFinal" class="danger-soft" @click="rejectFor = app">{{ $t('carrier.application.actions.reject') }}</el-button>
            <el-dropdown v-if="canReserve || canHireDirectly" trigger="click" @command="onMore">
              <el-button>{{ $t('carrier.hiring.drawer.actions.more') }}<el-icon class="el-icon--right"><ArrowDown /></el-icon></el-button>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item v-if="canReserve" command="reserve">{{ $t('carrier.hiring.drawer.actions.to_reserve') }}</el-dropdown-item>
                  <el-dropdown-item v-if="canHireDirectly" command="hire">{{ $t('carrier.hiring.drawer.actions.hire_direct') }}</el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
            <span class="actions__spacer" />
            <ChatButton type="driver" :id="driver.id" />
            <a :href="`tel:${driver.phone_number}`" class="call"><el-icon><Phone /></el-icon>{{ $t('carrier.application.actions.call') }}</a>
          </div>

          <nav class="tabs">
            <button v-for="k in (['profile', 'documents', 'interview', 'offer', 'history'] as Tab[])" :key="k" type="button" class="tabs__tab" :class="{ 'tabs__tab--on': tab === k }" @click="tab = k">
              {{ $t(`carrier.hiring.drawer.tabs.${k}`) }}
              <span v-if="k === 'documents' && docsToReview" class="tabs__badge">{{ docsToReview }}</span>
              <span v-else-if="k === 'documents' && documents.length" class="tabs__count">{{ docsApproved }}/{{ documents.length }}</span>
            </button>
          </nav>
        </header>

        <div class="body">
          <!-- profile -->
          <template v-if="tab === 'profile'">
            <section class="section">
              <h3>{{ $t('carrier.application.sections.message') }}</h3>
              <blockquote v-if="app.message" class="message">{{ app.message }}</blockquote>
              <p v-else class="muted">{{ $t('carrier.application.sections.no_message') }}</p>
            </section>

            <section class="section">
              <h3>{{ $t('carrier.application.sections.history') }}</h3>
              <EmploymentHistory :driver-id="driver.id" :my-carrier-id="myCarrierId" />
            </section>

            <section class="section">
              <h3>{{ $t('carrier.application.sections.resume') }}</h3>
              <dl v-if="resume" class="facts-grid">
                <div><dt>{{ $t('carrier.hiring.drawer.licenses') }}</dt><dd>{{ resume.license_categories?.length ? resume.license_categories.join(', ') : $t('carrier.hiring.drawer.no_licenses') }}</dd></div>
                <div><dt>{{ $t('carrier.application.resume.experience') }}</dt><dd>{{ resume.experience_years != null ? $t('carrier.application.experience', { n: resume.experience_years }) : '—' }}</dd></div>
                <div><dt>{{ $t('carrier.application.resume.age') }}</dt><dd>{{ driverAge ? `${driverAge} · ${formatDate(resume.birth_date)}` : '—' }}</dd></div>
                <div><dt>{{ $t('carrier.application.resume.salary') }}</dt><dd>{{ salary ?? '—' }}</dd></div>
                <div class="wide"><dt>{{ $t('carrier.application.resume.address') }}</dt><dd>{{ resume.address || '—' }}</dd></div>
                <div class="wide">
                  <dt>{{ $t('carrier.application.resume.transport') }}</dt>
                  <dd class="chips">
                    <span v-for="tt in resume.transport_types ?? []" :key="tt.id" class="chip">{{ tt.name }}</span>
                    <span v-if="!resume.transport_types?.length">—</span>
                  </dd>
                </div>
                <div class="wide">
                  <dt>{{ $t('carrier.application.resume.formats') }}</dt>
                  <dd class="chips">
                    <span v-for="wf in resume.work_formats ?? []" :key="wf.id" class="chip">{{ te(`carrier.work_formats.${wf.name_key}`) ? $t(`carrier.work_formats.${wf.name_key}`) : wf.name_key }}</span>
                    <span v-if="!resume.work_formats?.length">—</span>
                  </dd>
                </div>
                <div v-if="resume.description" class="wide"><dt>{{ $t('carrier.application.resume.about') }}</dt><dd class="about">{{ resume.description }}</dd></div>
              </dl>
              <p v-else class="muted">{{ $t('carrier.application.resume.empty') }}</p>
            </section>
          </template>

          <!-- documents -->
          <template v-else-if="tab === 'documents'">
            <section class="section">
              <div class="section__head">
                <h3>{{ $t('carrier.hiring.drawer.docs.title') }}</h3>
                <span v-if="documents.length" class="muted">{{ $t('carrier.hiring.drawer.docs.progress', { ok: docsApproved, total: documents.length }) }}</span>
              </div>
              <div v-if="documents.length" class="bar"><i :style="{ width: `${(docsApproved / documents.length) * 100}%` }" /></div>
              <p v-if="!documents.length" class="muted">{{ $t('carrier.hiring.drawer.docs.empty') }}</p>
              <ul class="docs">
                <li v-for="d in documents" :key="d.id" class="doc">
                  <div class="doc__main">
                    <b>{{ $t(`carrier.hiring.document_types.${d.type}`) }}</b>
                    <small v-if="d.status === 'returned'" class="doc__comment">{{ d.comment }}</small>
                    <small v-else-if="d.uploaded_at">{{ $t('carrier.hiring.drawer.docs.uploaded_at', { when: formatRelative(d.uploaded_at) }) }}</small>
                    <small v-else>{{ $t('carrier.hiring.drawer.docs.requested_hint') }}</small>
                  </div>
                  <span class="dpill" :class="`dpill--${d.status}`">{{ $t(`carrier.hiring.drawer.docs.status.${d.status}`) }}</span>
                  <div class="doc__acts">
                    <a v-if="d.file" :href="d.file.url" target="_blank" rel="noopener" class="el-button el-button--small link-btn">{{ $t('carrier.hiring.drawer.docs.view') }}</a>
                    <template v-if="d.status === 'uploaded' && !isFinal">
                      <el-button size="small" type="success" plain :icon="Check" :loading="busy === `doc-${d.id}`" @click="review(d, 'approved')">{{ $t('carrier.hiring.drawer.docs.approve') }}</el-button>
                      <el-button size="small" class="danger-soft" @click="review(d, 'returned')">{{ $t('carrier.hiring.drawer.docs.return') }}</el-button>
                    </template>
                  </div>
                </li>
              </ul>
            </section>
            <section v-if="!isFinal && notRequested.length" class="section">
              <h3>{{ $t('carrier.hiring.drawer.docs.request_more') }}</h3>
              <el-checkbox-group v-model="toRequest" class="request">
                <el-checkbox v-for="type in notRequested" :key="type" :value="type" border>{{ $t(`carrier.hiring.document_types.${type}`) }}</el-checkbox>
              </el-checkbox-group>
              <el-button type="primary" plain :disabled="!toRequest.length" :loading="busy === 'request'" @click="requestDocuments">{{ $t('carrier.hiring.drawer.docs.request') }}</el-button>
            </section>
          </template>

          <!-- interview -->
          <template v-else-if="tab === 'interview'">
            <section class="section">
              <h3>{{ $t('carrier.hiring.drawer.tabs.interview') }}</h3>
              <div v-if="app.interview" class="box">
                <p class="box__big">📅 {{ interviewWhen }}</p>
                <p>{{ app.interview.format ? $t(`carrier.hiring.interview.formats.${app.interview.format}`) : '' }}<template v-if="app.interview.address"> · {{ app.interview.address }}</template></p>
                <p v-if="app.interview.note" class="muted">{{ app.interview.note }}</p>
                <el-button v-if="app.status === 'interview'" @click="interviewFor = app">{{ $t('carrier.hiring.drawer.actions.reschedule') }}</el-button>
              </div>
              <template v-else>
                <p class="muted">{{ $t('carrier.hiring.drawer.no_interview') }}</p>
                <el-button v-if="canSchedule" type="primary" class="mt" @click="interviewFor = app">{{ $t('carrier.hiring.drawer.actions.schedule') }}</el-button>
              </template>
            </section>
          </template>

          <!-- offer -->
          <template v-else-if="tab === 'offer'">
            <section class="section">
              <h3>{{ $t('carrier.hiring.drawer.tabs.offer') }}</h3>
              <div v-if="app.offer" class="box">
                <dl class="facts-grid">
                  <div><dt>{{ $t('carrier.application.hire.salary') }}</dt><dd class="money">{{ app.offer.salary != null ? formatMoney(app.offer.salary, app.offer.currency) : '—' }}<template v-if="app.offer.pay_period"> · {{ $t(`carrier.application.pay_period.${app.offer.pay_period}`) }}</template></dd></div>
                  <div><dt>{{ $t('carrier.application.hire.started_at') }}</dt><dd>{{ formatDate(app.offer.start_date) }}</dd></div>
                  <div><dt>{{ $t('carrier.hiring.offer.expires_at') }}</dt><dd :class="{ expired: app.offer.is_expired }">{{ app.offer.expires_at ? formatDate(app.offer.expires_at) : $t('carrier.hiring.offer.no_expiry') }}</dd></div>
                  <div><dt>{{ $t('carrier.hiring.drawer.offer_answer') }}</dt><dd>{{ app.offer.responded_at ? formatRelative(app.offer.responded_at) : app.status === 'offer' ? $t('carrier.hiring.card.offer_waiting') : '—' }}</dd></div>
                  <div v-if="app.offer.note" class="wide"><dt>{{ $t('carrier.hiring.offer.note') }}</dt><dd class="about">{{ app.offer.note }}</dd></div>
                </dl>
                <el-button v-if="app.status === 'offer'" class="mt" @click="offerFor = app">{{ $t('carrier.hiring.drawer.actions.edit_offer') }}</el-button>
              </div>
              <template v-else>
                <p class="muted">{{ $t('carrier.hiring.drawer.no_offer') }}</p>
                <el-button v-if="canOffer" type="primary" class="mt" @click="offerFor = app">{{ $t('carrier.hiring.drawer.actions.offer') }}</el-button>
              </template>
            </section>
          </template>

          <!-- history -->
          <template v-else>
            <section class="section">
              <h3>{{ $t('carrier.hiring.drawer.tabs.history') }}</h3>
              <ol v-if="app.events?.length" class="timeline">
                <li v-for="e in [...app.events].reverse()" :key="e.id" class="tl">
                  <span class="tl__dot" :class="`tl__dot--${e.to_status}`" />
                  <div>
                    <b>{{ $t(`carrier.application.status.${e.to_status}`) }}</b>
                    <small>{{ e.actor?.name || '—' }} · {{ formatDate(e.created_at, true) }}</small>
                    <p v-if="e.note">{{ e.note }}</p>
                  </div>
                </li>
              </ol>
              <p v-else class="muted">{{ $t('carrier.hiring.drawer.no_history') }}</p>
            </section>
          </template>
        </div>
      </template>
    </div>

    <InterviewDialog :application="interviewFor" @close="interviewFor = null" @saved="onDialogSaved('interview')" />
    <ApplicationOfferDialog :application="offerFor" :currencies="currencies" @close="offerFor = null" @saved="onDialogSaved('offer')" />
    <RejectApplicationDialog :application="rejectFor" @close="rejectFor = null" @saved="onDialogSaved()" />

    <!-- direct hire -->
    <el-dialog v-model="hireOpen" :title="$t('carrier.application.hire.title')" width="560px" append-to-body align-center class="hiring-dialog">
      <p class="dialog-text">{{ $t('carrier.application.hire.text') }}</p>
      <el-form ref="hireRef" :model="hire" :rules="hireRules" label-position="top" @submit.prevent="submitHire">
        <el-form-item :label="$t('carrier.application.hire.position')" prop="position" :error="hireErrors.position">
          <el-input v-model="hire.position" maxlength="255" />
        </el-form-item>
        <div class="grid2">
          <el-form-item :label="$t('carrier.application.hire.employment_type')" prop="employment_type">
            <el-select v-model="hire.employment_type" filterable allow-create class="full">
              <el-option v-for="ty in ['full_time', 'part_time', 'contract', 'shift', 'temporary']" :key="ty" :value="ty" :label="typeLabel(ty)!" />
            </el-select>
          </el-form-item>
          <el-form-item :label="$t('carrier.application.hire.started_at')">
            <el-date-picker v-model="hire.started_at" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" class="full" />
          </el-form-item>
        </div>
        <div class="grid3">
          <el-form-item :label="$t('carrier.application.hire.salary')" :error="hireErrors.salary">
            <el-input-number v-model="hire.salary" :min="0" :step="500000" controls-position="right" class="full" />
          </el-form-item>
          <el-form-item :label="$t('carrier.application.hire.currency')">
            <el-select v-model="hire.salary_currency" class="full">
              <el-option v-for="c in currencies" :key="c" :value="c" :label="c" />
            </el-select>
          </el-form-item>
          <el-form-item :label="$t('carrier.application.hire.pay_period')">
            <el-select v-model="hire.pay_period" class="full">
              <el-option v-for="p in ['monthly', 'weekly', 'daily', 'hourly']" :key="p" :value="p" :label="$t(`carrier.application.pay_period.${p}`)" />
            </el-select>
          </el-form-item>
        </div>
        <el-form-item :label="$t('carrier.application.hire.notes')">
          <el-input v-model="hire.notes" type="textarea" :rows="2" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="hireOpen = false">{{ $t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="busy === 'hire'" @click="submitHire">{{ $t('carrier.application.hire.submit') }}</el-button>
      </template>
    </el-dialog>
  </el-drawer>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css). Stage tones match ApplicationsView. */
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
  flex-direction: column;
  gap: 14px;
  padding: 22px 24px 0;
  border-bottom: 1px solid var(--border);
}
.head__row {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 60px;
  height: 60px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 19px var(--font-sans);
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
  gap: 8px;
}
.head__line h2 {
  margin: 0 4px 0 0;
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
.head__vac {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--text-muted);
}
.head__vac b {
  color: var(--text);
  font-weight: 500;
}
.facts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 10px;
}
.fact {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
  font-size: 12px;
  line-height: 18px;
  color: var(--text-muted);
}
.fact b {
  color: var(--text);
  font-weight: 500;
}
.fact--lic {
  border-color: transparent;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-weight: 600;
}
.close {
  display: grid;
  place-items: center;
  flex: none;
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

/* stage tones: pending amber · screening cyan · interview violet · documents orange ·
   trial neutral · offer blue · hired green · reserve neutral · rejected/withdrawn red */
.pill,
.banner,
.tl__dot {
  --st-bg: var(--tone-blue-bg);
  --st-fg: var(--tone-blue-fg);
  --st-ico: var(--tone-blue-ico-fg);
}
.pill--pending,
.tl__dot--pending { --st-bg: var(--tone-amber-bg); --st-fg: var(--tone-amber-fg); --st-ico: var(--tone-amber-ico-fg); }
.pill--screening,
.tl__dot--screening { --st-bg: var(--tone-cyan-bg); --st-fg: var(--tone-cyan-fg); --st-ico: var(--tone-cyan-ico-fg); }
.pill--interview,
.tl__dot--interview { --st-bg: var(--tone-violet-bg); --st-fg: var(--tone-violet-fg); --st-ico: var(--tone-violet-ico-fg); }
.pill--documents,
.tl__dot--documents { --st-bg: var(--tone-orange-bg); --st-fg: var(--tone-orange-fg); --st-ico: var(--tone-orange-ico-fg); }
.pill--trial,
.pill--reserve,
.banner--reserve,
.tl__dot--trial,
.tl__dot--reserve { --st-bg: var(--tone-neutral-bg); --st-fg: var(--tone-neutral-fg); --st-ico: var(--tone-neutral-ico-fg); }
.pill--hired,
.banner--hired,
.tl__dot--hired { --st-bg: var(--tone-green-bg); --st-fg: var(--tone-green-fg); --st-ico: var(--tone-green-ico-fg); }
.pill--rejected,
.pill--withdrawn,
.pill--late,
.banner--rejected,
.banner--withdrawn,
.tl__dot--rejected,
.tl__dot--withdrawn { --st-bg: var(--tone-red-bg); --st-fg: var(--tone-red-fg); --st-ico: var(--tone-red-ico-fg); }

.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  color: var(--st-fg);
  background: var(--st-bg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.match {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.match--hi {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.match--mid {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.match--lo {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.warning {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 13px;
}
.warning .el-icon {
  margin-top: 2px;
  color: inherit;
}

/* stepper */
.steps {
  display: flex;
  margin: 0;
  padding: 0;
  list-style: none;
  overflow-x: auto;
}
.step {
  position: relative;
  display: flex;
  flex: 1 0 74px;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  color: var(--text-soft);
  font-size: 11px;
  font-weight: 500;
  text-align: center;
}
.step::before {
  content: '';
  position: absolute;
  top: 11px;
  right: 50%;
  left: -50%;
  height: 2px;
  background: var(--track);
}
.step:first-child::before {
  display: none;
}
.step__dot {
  z-index: 1;
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  border: 2px solid var(--border-strong);
  border-radius: 50%;
  background: var(--surface);
  font-size: 11px;
}
html.dark .step__dot {
  background: var(--bg);
}
.step--done {
  color: var(--text-muted);
}
.step--done .step__dot,
html.dark .step--done .step__dot {
  border-color: transparent;
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.step--done::before,
.step--current::before {
  background: var(--status-good);
}
.step--current {
  color: var(--accent-text);
}
.step--current .step__dot,
html.dark .step--current .step__dot {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary);
  color: #fff;
  box-shadow: 0 0 0 4px var(--ring);
}
.step--skipped {
  text-decoration: line-through;
}
.step--skipped .step__dot {
  border-style: dashed;
}
.banner {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--st-bg);
  color: var(--st-fg);
  font-size: 13px;
}
.banner b {
  font-weight: 500;
}

/* actions + tabs */
.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.actions .el-button,
.actions .el-dropdown {
  margin: 0;
}
.actions__spacer {
  flex: 1;
}
.link-btn {
  text-decoration: none;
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
.call {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--accent-text);
  font-weight: 500;
}
.tabs {
  display: flex;
  gap: 2px;
  margin: 0 -4px;
  overflow-x: auto;
}
.tabs__tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: none;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  white-space: nowrap;
  cursor: pointer;
}
.tabs__tab:hover {
  color: var(--text);
}
.tabs__tab--on,
.tabs__tab--on:hover {
  border-bottom-color: var(--accent-text);
  color: var(--accent-text);
}
.tabs__badge {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 18px;
}
.tabs__count {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 600;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.tabs__tab--on .tabs__count {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}

/* body */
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
.section__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 10px;
}
.message {
  margin: 0;
  padding: 12px 16px;
  border: 1px solid var(--nested-border);
  border-left: 3px solid var(--el-color-primary);
  border-radius: 0 8px 8px 0;
  background: var(--nested-bg);
  font-size: 14px;
  white-space: pre-line;
}
.muted {
  margin: 0;
  color: var(--text-muted);
  font-size: 13px;
}
.mt {
  margin-top: 12px;
}
.facts-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px 20px;
  margin: 0;
}
.facts-grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.facts-grid dd {
  margin: 3px 0 0;
  font-weight: 500;
}
.facts-grid .wide {
  grid-column: span 2;
}
.money {
  font-weight: 700 !important;
  font-variant-numeric: tabular-nums;
}
.expired {
  color: var(--neg);
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chip {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
}
.about {
  white-space: pre-line;
  font-weight: 400 !important;
}
.bar {
  height: 6px;
  margin-bottom: 12px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--track);
}
.bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--chart-1);
}
.docs {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.doc {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.doc:hover {
  background: var(--nested-hover);
}
.doc__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 160px;
}
.doc__main b {
  font-weight: 500;
}
.doc__main small {
  color: var(--text-soft);
  font-size: 12px;
}
.doc__comment {
  color: var(--neg) !important;
}
.doc__acts {
  display: flex;
  gap: 6px;
}
.doc__acts .el-button {
  margin: 0;
}
.dpill {
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 18px;
  color: var(--tone-blue-fg);
  background: var(--tone-blue-bg);
}
.dpill--requested {
  color: var(--tone-amber-fg);
  background: var(--tone-amber-bg);
}
.dpill--approved {
  color: var(--tone-green-fg);
  background: var(--tone-green-bg);
}
.dpill--returned {
  color: var(--tone-red-fg);
  background: var(--tone-red-bg);
}
.request {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 12px;
}
.request .el-checkbox {
  margin-right: 0;
}
.box {
  padding: 14px 16px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.box p {
  margin: 0 0 6px;
}
.box__big {
  font: 500 16px var(--font-sans);
  color: var(--text);
}
html.dark .box__big {
  color: #fff;
}
.timeline {
  margin: 0;
  padding: 0;
  list-style: none;
}
.tl {
  position: relative;
  display: grid;
  grid-template-columns: 18px minmax(0, 1fr);
  gap: 10px;
  padding-bottom: 16px;
}
.tl::before {
  content: '';
  position: absolute;
  top: 18px;
  bottom: 0;
  left: 8px;
  width: 2px;
  background: var(--border);
}
.tl:last-child::before {
  display: none;
}
.tl__dot {
  width: 18px;
  height: 18px;
  margin-top: 1px;
  border: 3px solid var(--surface);
  border-radius: 50%;
  background: var(--st-ico);
  box-shadow: 0 0 0 1px var(--border-strong);
}
html.dark .tl__dot {
  border-color: var(--bg);
}
.tl b {
  font-weight: 500;
}
.tl small {
  display: block;
  color: var(--text-soft);
  font-size: 12px;
}
.tl p {
  margin: 4px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.dialog-text {
  margin: 0 0 16px;
  color: var(--text-muted);
}
.grid2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
}
.grid3 {
  display: grid;
  grid-template-columns: 1.4fr 1fr 1fr;
  column-gap: 12px;
}
.full {
  width: 100% !important;
}
@media (max-width: 700px) {
  .facts-grid,
  .grid2,
  .grid3 {
    grid-template-columns: 1fr;
  }
  .facts-grid .wide {
    grid-column: auto;
  }
  .actions__spacer {
    display: none;
  }
}
</style>

<style>
.cand-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 900px) {
  .cand-drawer {
    width: 100% !important;
  }
}
</style>
