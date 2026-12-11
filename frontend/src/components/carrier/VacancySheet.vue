<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { Check, Clock, Close, Document, EditPen, Iphone, List, MoreFilled, User, WarningFilled } from '@element-plus/icons-vue'
import RecordSheet, { type SheetSection } from '@/components/RecordSheet.vue'
import SheetTimeline, { type TimelineRow } from '@/components/users/sheet/SheetTimeline.vue'
import { applicationsApi, vacanciesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import type { Vacancy, VacancyApplication } from '@/types/carrier'
import { formatDate, formatMoney, formatRelative } from '@/utils/date'
import { initials } from '@/utils/carrier'

/**
 * A vacancy opened in the wide sheet beside the list: its figures and
 * readiness, the requirements, how a driver sees it in the app, its
 * applications and a history built from its dates. The list does the
 * actions — the sheet asks for them with `command` and is re-read when
 * `version` changes. Without the driver app (standalone IziCarrier) the
 * applications section explains why it is empty.
 */
type Command = 'edit' | 'publish' | 'close' | 'delete'
const props = defineProps<{ id: number | null; section: string; version: number; busy: boolean; canApplications: boolean }>()
const emit = defineEmits<{ close: []; command: [vacancy: Vacancy, command: Command]; 'update:section': [key: string] }>()

const { t, te } = useI18n()
const router = useRouter()
const carrier = computed(() => useAuthStore().user('carrier'))

const vacancy = ref<Vacancy | null>(null)
const apps = ref<VacancyApplication[]>([])
const loading = ref(false)
const loadError = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const [v, list] = await Promise.all([
      vacanciesApi.show(id),
      props.canApplications ? applicationsApi.list({ vacancy_id: id, per_page: 5 }).catch(() => null) : null,
    ])
    if (props.id !== id) return
    vacancy.value = v
    apps.value = list?.items ?? []
  } catch (e) {
    if (props.id !== id) return
    vacancy.value = null
    const parsed = parseApiError(e)
    loadError.value = tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => [props.id, props.version] as const,
  ([id], before) => {
    if (id === null) return
    if (before?.[0] !== id) {
      vacancy.value = null
      apps.value = []
    }
    load(id)
  },
  { immediate: true },
)

const sections = computed<SheetSection[]>(() => [
  { key: 'overview', label: t('carrier.sheet.sections.overview'), icon: Document, group: 1 },
  { key: 'requirements', label: t('carrier.sheet.vac.requirements'), icon: List, group: 1 },
  { key: 'preview', label: t('carrier.sheet.vac.preview'), icon: Iphone, group: 1 },
  {
    key: 'applications',
    label: t('carrier.sheet.vac.applications'),
    icon: User,
    count: props.canApplications ? vacancy.value?.application_count || null : null,
    group: 2,
  },
  { key: 'history', label: t('carrier.sheet.vac.history'), icon: Clock, group: 2 },
])

/* ---------- formatting ---------- */
const typeLabel = (type: string | null) =>
  type ? (te(`carrier.employment_types.${type}`) ? t(`carrier.employment_types.${type}`) : type) : null
const docLabel = (d: string) => (te(`carrier.hiring.document_types.${d}`) ? t(`carrier.hiring.document_types.${d}`) : d)

const salary = computed(() => {
  const v = vacancy.value
  if (!v) return ''
  const cur = v.salary_currency ?? ''
  if (v.salary_from && v.salary_to) return `${formatMoney(v.salary_from)} – ${formatMoney(v.salary_to, cur)}`
  if (v.salary_from) return `${t('carrier.vacancy.from_')} ${formatMoney(v.salary_from, cur)}`
  if (v.salary_to) return `${t('carrier.vacancy.to_')} ${formatMoney(v.salary_to, cur)}`
  return t('carrier.vacancy.salary_any')
})
const hasSalary = computed(() => !!(vacancy.value?.salary_from || vacancy.value?.salary_to))
const areas = computed(() => (vacancy.value?.states ?? []).map((s) => s.name))

const DAY = 86_400_000
/** Whole days until the end date; negative once it has passed, null without one. */
const daysLeft = computed(() => {
  const at = vacancy.value?.expires_at
  return at ? Math.ceil((new Date(at).getTime() - Date.now()) / DAY) : null
})
const expired = computed(() => daysLeft.value !== null && daysLeft.value < 0)

/** One banner above every section: what the carrier should know first. */
const banner = computed<{ tone: 'warn' | 'danger' | 'info'; text: string; extend: boolean } | null>(() => {
  const v = vacancy.value
  if (!v) return null
  if (v.status === 'draft') return { tone: 'info', text: t('carrier.sheet.vac.draft_alert'), extend: false }
  if (v.status === 'closed') return { tone: 'info', text: t('carrier.sheet.vac.closed_alert'), extend: false }
  if (expired.value) return { tone: 'danger', text: t('carrier.sheet.vac.expired_alert'), extend: true }
  if (daysLeft.value !== null && daysLeft.value <= 3) {
    const text = daysLeft.value === 0 ? t('carrier.sheet.vac.expiring_today') : t('carrier.sheet.vac.expiring', { n: daysLeft.value })
    return { tone: 'warn', text, extend: true }
  }
  return null
})

/** What a good vacancy has; the missing ones are named before publishing. */
const readiness = computed(() => {
  const v = vacancy.value
  if (!v) return []
  return [
    { key: 'salary', ok: hasSalary.value },
    { key: 'area', ok: areas.value.length > 0 },
    { key: 'description', ok: (v.description ?? '').trim().length >= 30 },
    { key: 'license', ok: v.license_categories.length > 0 },
    { key: 'documents', ok: v.required_documents.length > 0 },
    { key: 'expiry', ok: !!v.expires_at && !expired.value },
  ]
})
const missing = computed(() => readiness.value.filter((r) => !r.ok).map((r) => t(`carrier.sheet.vac.ready_${r.key}`)))

/** The main button follows the status: publish a draft, close a live one, reopen a closed one. */
const main = computed<{ cmd: Command; label: string } | null>(() => {
  const v = vacancy.value
  if (!v) return null
  if (v.status === 'draft') return { cmd: 'publish', label: t('carrier.vacancy.actions.publish') }
  if (v.status === 'closed') return { cmd: 'publish', label: t('carrier.vacancy.actions.reopen') }
  if (v.status === 'published') return { cmd: 'close', label: t('carrier.vacancy.actions.close') }
  return null
})
const command = (cmd: Command) => vacancy.value && emit('command', vacancy.value, cmd)

/* ---------- applications ---------- */
const waiting = computed(() => vacancy.value?.funnel?.new ?? 0)
const stages = computed(() => {
  const f = vacancy.value?.funnel
  if (!f) return []
  return [
    { key: 'views', n: f.views, to: null },
    { key: 'applications', n: f.applications, to: { vacancy: vacancy.value!.id } },
    { key: 'interviewed', n: f.interviewed, to: { vacancy: vacancy.value!.id, status: 'interview' } },
    { key: 'hired', n: f.hired, to: { vacancy: vacancy.value!.id, status: 'hired' } },
  ]
})
const openApplication = (a: VacancyApplication) => router.push({ name: 'carrier-applications', query: { open: a.id } })

/* ---------- history, from the vacancy's own dates ---------- */
const history = computed<TimelineRow[]>(() => {
  const v = vacancy.value
  if (!v) return []
  const rows: TimelineRow[] = [{ at: v.created_at, text: t('carrier.sheet.vac.ev_created'), tone: 'grey' }]
  if (v.published_at) rows.push({ at: v.published_at, text: t('carrier.sheet.vac.ev_published'), tone: 'green' })
  const last = apps.value[0]
  if (last) {
    rows.push({
      at: last.applied_at || last.created_at,
      text: t('carrier.sheet.vac.ev_last_app'),
      meta: last.driver?.fio ?? null,
      tone: 'blue',
    })
  }
  if (v.expires_at) {
    rows.push({
      at: v.expires_at,
      text: t(expired.value ? 'carrier.sheet.vac.ev_expired' : 'carrier.sheet.vac.ev_expires'),
      tone: expired.value ? 'red' : 'grey',
    })
  }
  return rows.sort((a, b) => new Date(b.at).getTime() - new Date(a.at).getTime())
})
</script>

<template>
  <RecordSheet
    :open="id !== null"
    :eyebrow="$t('carrier.sheet.kinds.vacancy')"
    :title="vacancy?.title ?? ''"
    :loading="loading"
    :error="loadError"
    :ready="!!vacancy"
    :sections="sections"
    :section="section"
    @update:section="emit('update:section', $event)"
    @close="emit('close')"
  >
    <template #avatar>
      <span class="vs-avatar"><el-icon :size="22"><Document /></el-icon></span>
    </template>

    <template v-if="vacancy" #meta>
      <span class="pill" :class="`pill--${vacancy.status}`"><i />{{ $t(`carrier.vacancy.status.${vacancy.status}`) }}</span>
      <span v-if="typeLabel(vacancy.employment_type)">{{ typeLabel(vacancy.employment_type) }}</span>
      <b class="meta-pay">{{ salary }}</b>
      <span v-if="areas.length">{{ areas.slice(0, 3).join(', ') }}<template v-if="areas.length > 3"> +{{ areas.length - 3 }}</template></span>
    </template>

    <template v-if="vacancy" #actions>
      <el-button :icon="EditPen" @click="command('edit')">{{ $t('carrier.vacancy.actions.edit') }}</el-button>
      <el-button v-if="main" :type="main.cmd === 'publish' ? 'primary' : 'default'" :loading="busy" @click="command(main.cmd)">
        {{ main.label }}<template v-if="main.cmd === 'publish'"> →</template>
      </el-button>
      <el-dropdown trigger="click" @command="command">
        <el-button :icon="MoreFilled" circle />
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="delete" class="danger-item">{{ $t('carrier.vacancy.actions.delete') }}</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </template>

    <template v-if="vacancy && banner" #alerts>
      <div class="banner" :class="`banner--${banner.tone}`">
        <el-icon><WarningFilled /></el-icon>
        <span>{{ banner.text }}</span>
        <el-button v-if="banner.extend" size="small" @click="command('edit')">{{ $t('carrier.sheet.vac.extend') }}</el-button>
      </div>
    </template>

    <!-- overview: figures, readiness, the job itself -->
    <template v-if="vacancy" #section-overview>
      <div class="rs-tiles">
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.vac.status') }}</span>
          <b class="tile-small" :class="`tile--${expired && vacancy.status === 'published' ? 'bad' : vacancy.status}`">
            {{ expired && vacancy.status === 'published' ? $t('carrier.vacancy.expired') : $t(`carrier.vacancy.status.${vacancy.status}`) }}
          </b>
          <small>{{ vacancy.expires_at ? $t('carrier.sheet.vac.until', { date: formatDate(vacancy.expires_at) }) : $t('carrier.sheet.vac.no_expiry') }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.vac.salary') }}</span>
          <b class="tile-small tile-wrap">{{ salary }}</b>
          <small v-if="hasSalary">{{ $t('carrier.sheet.vac.per_month') }}</small>
        </div>
        <div class="rs-tile">
          <span>{{ $t('carrier.sheet.vac.views') }}</span>
          <b>{{ vacancy.view_count }}</b>
          <small>{{ $t('carrier.sheet.vac.views_sub') }}</small>
        </div>
        <button type="button" class="rs-tile tile-btn" @click="emit('update:section', 'applications')">
          <span>{{ $t('carrier.sheet.vac.apps') }}</span>
          <template v-if="canApplications">
            <b>{{ vacancy.application_count }}</b>
            <small v-if="waiting > 0" class="tile-note--warn">{{ $t('carrier.sheet.vac.waiting', { n: waiting }) }}</small>
          </template>
          <template v-else>
            <b class="tile-small tile--muted">—</b>
            <small>{{ $t('carrier.sheet.vac.apps_later') }}</small>
          </template>
        </button>
      </div>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vac.readiness') }}</h3>
        <ul class="ready">
          <li v-for="r in readiness" :key="r.key" :class="r.ok ? 'ready--ok' : 'ready--no'">
            <el-icon><component :is="r.ok ? Check : Close" /></el-icon>{{ $t(`carrier.sheet.vac.ready_${r.key}`) }}
          </li>
        </ul>
        <p class="ready__hint" :class="{ 'ready__hint--ok': !missing.length }">
          {{ missing.length ? $t('carrier.sheet.vac.ready_missing', { list: missing.join(', ') }) : $t('carrier.sheet.vac.ready_all') }}
        </p>
      </section>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vac.about') }}</h3>
        <p v-if="vacancy.description" class="text">{{ vacancy.description }}</p>
        <p v-else class="rs-muted">{{ $t('carrier.sheet.vac.no_description') }}</p>
        <dl class="rs-facts">
          <div><dt>{{ $t('carrier.sheet.vac.type') }}</dt><dd>{{ typeLabel(vacancy.employment_type) ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.vac.salary') }}</dt><dd>{{ salary }}</dd></div>
          <div><dt>{{ $t('carrier.sheet.vac.areas') }}</dt><dd>{{ areas.join(', ') || $t('carrier.sheet.vac.no_areas') }}</dd></div>
        </dl>
        <template v-if="vacancy.responsibilities?.length">
          <h4>{{ $t('carrier.sheet.vac.duties') }}</h4>
          <ul class="lines">
            <li v-for="(r, i) in vacancy.responsibilities" :key="i">{{ r }}</li>
          </ul>
        </template>
      </section>
    </template>

    <!-- requirements -->
    <template v-if="vacancy" #section-requirements>
      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vac.requirements') }}</h3>
        <dl class="rs-facts">
          <div>
            <dt>{{ $t('carrier.sheet.vac.license') }}</dt>
            <dd>
              <span v-for="c in vacancy.license_categories" :key="c" class="lic">{{ c }}</span>
              <template v-if="!vacancy.license_categories.length">{{ $t('carrier.sheet.vac.any') }}</template>
            </dd>
          </div>
          <div>
            <dt>{{ $t('carrier.sheet.vac.experience') }}</dt>
            <dd>{{ vacancy.min_experience_years ? $t('carrier.sheet.vac.experience_n', { n: vacancy.min_experience_years }) : $t('carrier.sheet.vac.no_experience') }}</dd>
          </div>
          <div>
            <dt>{{ $t('carrier.sheet.vac.trial') }}</dt>
            <dd>{{ vacancy.has_trial ? $t('carrier.sheet.vac.yes') : $t('carrier.sheet.vac.no') }}</dd>
          </div>
          <div>
            <dt>{{ $t('carrier.sheet.vac.areas') }}</dt>
            <dd>{{ areas.join(', ') || $t('carrier.sheet.vac.no_areas') }}</dd>
          </div>
        </dl>
      </section>

      <section class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vac.documents') }}</h3>
        <ul v-if="vacancy.required_documents.length" class="docs">
          <li v-for="d in vacancy.required_documents" :key="d"><el-icon><Document /></el-icon>{{ docLabel(d) }}</li>
        </ul>
        <p v-else class="rs-muted">{{ $t('carrier.sheet.vac.no_documents') }}</p>
      </section>

      <section v-if="vacancy.requirements?.length" class="rs-card sec">
        <h3>{{ $t('carrier.sheet.vac.extra') }}</h3>
        <ul class="lines">
          <li v-for="(r, i) in vacancy.requirements" :key="i">{{ r }}</li>
        </ul>
      </section>
    </template>

    <!-- how a driver sees it in the app -->
    <template v-if="vacancy" #section-preview>
      <p class="rs-muted preview-hint">{{ $t('carrier.sheet.vac.preview_hint') }}</p>
      <div class="phone">
        <div class="phone__screen">
          <div class="pv-company">
            <span class="pv-logo">
              <img v-if="carrier?.logo?.url" :src="carrier.logo.url" alt="" />
              <template v-else>{{ initials(carrier?.company_name) }}</template>
            </span>
            <span>{{ carrier?.company_name }}</span>
          </div>
          <h4 class="pv-title">{{ vacancy.title }}</h4>
          <p class="pv-pay">{{ salary }}</p>
          <div class="pv-chips">
            <span v-if="typeLabel(vacancy.employment_type)">{{ typeLabel(vacancy.employment_type) }}</span>
            <span v-for="c in vacancy.license_categories" :key="c">{{ c }}</span>
            <span v-if="vacancy.min_experience_years">{{ $t('carrier.vacancy.min_experience', { n: vacancy.min_experience_years }) }}</span>
            <span v-for="a in areas.slice(0, 3)" :key="a">{{ a }}</span>
          </div>
          <p class="pv-text">{{ vacancy.description || $t('carrier.sheet.vac.no_description') }}</p>
          <template v-if="vacancy.responsibilities?.length">
            <b class="pv-sub">{{ $t('carrier.sheet.vac.duties') }}</b>
            <ul class="pv-list"><li v-for="(r, i) in vacancy.responsibilities" :key="i">{{ r }}</li></ul>
          </template>
          <template v-if="vacancy.requirements?.length">
            <b class="pv-sub">{{ $t('carrier.sheet.vac.requirements') }}</b>
            <ul class="pv-list"><li v-for="(r, i) in vacancy.requirements" :key="i">{{ r }}</li></ul>
          </template>
          <span class="pv-apply">{{ $t('carrier.sheet.vac.apply') }}</span>
        </div>
      </div>
    </template>

    <!-- applications -->
    <template v-if="vacancy" #section-applications>
      <section v-if="!canApplications" class="rs-card sec later">
        <el-icon :size="28"><Iphone /></el-icon>
        <b>{{ $t('carrier.sheet.vac.later_title') }}</b>
        <p>{{ $t('carrier.sheet.vac.later_text') }}</p>
      </section>
      <template v-else>
        <section class="rs-card sec">
          <h3>{{ $t('carrier.sheet.vac.stages') }}</h3>
          <div v-if="stages.length" class="stages">
            <component
              :is="s.to ? 'router-link' : 'div'"
              v-for="s in stages"
              :key="s.key"
              :to="s.to ? { name: 'carrier-applications', query: s.to } : undefined"
              class="stage"
              :class="{ 'stage--link': s.to }"
            >
              <span>{{ $t(`carrier.vacancy.funnel.${s.key}`) }}</span>
              <b>{{ s.n }}</b>
            </component>
          </div>
          <p v-else class="rs-muted">{{ $t('carrier.sheet.vac.none_draft') }}</p>
        </section>

        <section class="rs-card sec">
          <h3>{{ $t('carrier.sheet.vac.latest') }}</h3>
          <ul v-if="apps.length" class="apps">
            <li v-for="a in apps" :key="a.id">
              <button type="button" class="app" @click="openApplication(a)">
                <span class="app__avatar">
                  <img v-if="a.avatar?.url" :src="a.avatar.url" alt="" />
                  <template v-else>{{ initials(a.driver?.fio) }}</template>
                </span>
                <span class="app__who">
                  <b>{{ a.driver?.fio || $t('carrier.application.no_name') }}</b>
                  <small>{{ formatRelative(a.applied_at || a.created_at) }}</small>
                </span>
                <span class="pill" :class="`pill--${a.status}`"><i />{{ $t(`carrier.application.status.${a.status}`) }}</span>
              </button>
            </li>
          </ul>
          <p v-else class="rs-muted">{{ vacancy.status === 'draft' ? $t('carrier.sheet.vac.none_draft') : $t('carrier.sheet.vac.none') }}</p>
          <router-link
            v-if="vacancy.application_count"
            :to="{ name: 'carrier-applications', query: { vacancy: vacancy.id } }"
            class="all-link"
          >
            {{ $t('carrier.sheet.vac.all', { n: vacancy.application_count }) }} →
          </router-link>
        </section>
      </template>
    </template>

    <!-- history -->
    <template v-if="vacancy" #section-history>
      <SheetTimeline
        :rows="history"
        :loading="false"
        error=""
        :title="$t('carrier.sheet.vac.history')"
        :empty="$t('carrier.sheet.vac.history_empty')"
      />
      <p class="rs-muted history-note">{{ $t('carrier.sheet.vac.history_note') }}</p>
    </template>
  </RecordSheet>
</template>

<style scoped>
.vs-avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: var(--brand-50);
  color: var(--accent-text);
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 9px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--published,
.pill--hired {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--draft,
.pill--pending {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.pill--rejected,
.pill--withdrawn {
  background: var(--tone-red-bg, var(--tone-neutral-bg));
  color: var(--tone-red-fg, var(--tone-neutral-fg));
}
.pill--interview,
.pill--offer,
.pill--documents,
.pill--screening {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.meta-pay {
  color: var(--text);
  font-weight: 650;
}

.banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 500;
}
.banner span {
  flex: 1;
}
.banner--info {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.banner--warn {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.banner--danger {
  background: var(--tone-red-bg, var(--tone-amber-bg));
  color: var(--tone-red-fg, var(--el-color-danger));
}

.sec > h3 {
  margin: 0 0 12px;
  font: 600 12px var(--font-sans);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.sec h4 {
  margin: 16px 0 8px;
  font-size: 13px;
  font-weight: 600;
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
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.rs-tile b.tile-wrap {
  font-size: 16px;
  line-height: 1.3;
  white-space: normal;
}
.tile--published {
  color: var(--el-color-success);
}
.tile--bad {
  color: var(--el-color-danger);
}
.tile--draft {
  color: var(--el-color-primary);
}
.tile--closed,
.tile--muted {
  color: var(--text-muted);
}
.tile-note--warn {
  color: var(--warn-text, var(--el-color-warning));
  font-weight: 600;
}

.ready {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.ready li {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 500;
}
.ready--ok {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.ready--no {
  background: var(--nested-bg);
  border: 1px dashed var(--nested-border);
  color: var(--text-muted);
}
.ready__hint {
  margin: 12px 0 0;
  font-size: 13px;
  color: var(--warn-text, var(--el-color-warning));
}
.ready__hint--ok {
  color: var(--el-color-success);
}

.text {
  margin: 0 0 14px;
  white-space: pre-wrap;
  line-height: 1.55;
}
.lines {
  margin: 0;
  padding-left: 18px;
  line-height: 1.7;
}
.lic {
  display: inline-block;
  margin-right: 6px;
  padding: 1px 8px;
  border-radius: 6px;
  background: var(--brand-50);
  color: var(--accent-text);
  font-weight: 600;
  font-size: 13px;
}
.docs {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.docs li {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  font-size: 14px;
}

/* the phone preview */
.preview-hint {
  margin: 0;
}
.phone {
  align-self: center;
  border: 1px solid var(--border);
  width: 360px;
  max-width: 100%;
  padding: 12px;
  border-radius: 36px;
  background: #11181c;
  box-shadow: var(--shadow-md);
}
.phone__screen {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 520px;
  padding: 22px 18px 18px;
  border-radius: 26px;
  background: #fff;
  color: #11181c;
}
.pv-company {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: #5b6770;
}
.pv-logo {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  overflow: hidden;
  border-radius: 10px;
  background: #e6f2f3;
  color: #0b5560;
  font-weight: 700;
  font-size: 12px;
}
.pv-logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.phone__screen .pv-title,
html.dark .phone__screen .pv-title {
  margin: 0;
  color: #11181c;
  font-size: 20px;
  font-weight: 700;
  line-height: 1.25;
}
.pv-pay {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
  color: #0b7a55;
}
.pv-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.pv-chips span {
  padding: 3px 10px;
  border-radius: 999px;
  background: #f1f4f5;
  font-size: 12px;
  font-weight: 500;
}
.pv-text {
  margin: 4px 0 0;
  font-size: 14px;
  line-height: 1.5;
  white-space: pre-wrap;
  color: #3a464e;
}
.pv-sub {
  margin-top: 4px;
  font-size: 14px;
}
.pv-list {
  margin: 0;
  padding-left: 18px;
  font-size: 14px;
  line-height: 1.6;
  color: #3a464e;
}
.pv-apply {
  margin-top: auto;
  padding: 13px;
  border-radius: 14px;
  background: #0b5560;
  color: #fff;
  font-weight: 600;
  text-align: center;
}

/* applications */
.later {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 36px 24px;
  text-align: center;
  color: var(--text-muted);
}
.later b {
  color: var(--text);
  font-size: 16px;
}
.later p {
  max-width: 460px;
  margin: 0;
  line-height: 1.5;
}
.stages {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
}
.stage {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  color: inherit;
  text-decoration: none;
}
.stage span {
  font-size: 13px;
  color: var(--text-muted);
}
.stage b {
  font-size: 22px;
}
.stage--link:hover {
  border-color: var(--el-color-primary);
}
.apps {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.app {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 10px 12px;
  border-radius: 12px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
}
.app:hover {
  border-color: var(--el-color-primary);
}
.app__avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 36px;
  height: 36px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font-weight: 600;
  font-size: 13px;
}
.app__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.app__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.app__who small {
  color: var(--text-muted);
}
.all-link {
  display: inline-block;
  margin-top: 12px;
  color: var(--accent-text);
  font-weight: 600;
  text-decoration: none;
}
.history-note {
  margin: 0;
  font-size: 12px;
}
@media (max-width: 700px) {
  .stages {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
