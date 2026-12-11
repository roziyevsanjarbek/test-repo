<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  Camera,
  CircleCheck,
  Clock,
  Delete,
  Document,
  Edit,
  Key,
  Link,
  Location,
  Message,
  MoreFilled,
  OfficeBuilding,
  Phone,
  Plus,
  RefreshRight,
  Star,
  User,
  UserFilled,
  Van,
  Warning,
} from '@element-plus/icons-vue'
import { profileApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import StarRating from '@/components/carrier/StarRating.vue'
import AccountDialog from '@/components/carrier/profile/AccountDialog.vue'
import CompanyDialog from '@/components/carrier/profile/CompanyDialog.vue'
import ContactDialog from '@/components/carrier/profile/ContactDialog.vue'
import LocationDialog from '@/components/carrier/profile/LocationDialog.vue'
import type { CarrierProfile } from '@/types/carrier'
import type { CarrierContact, CarrierLocation } from '@/types/users'
import { formatDate } from '@/utils/date'

const { t } = useI18n()
const auth = useAuthStore()

const p = ref<CarrierProfile | null>(null)
const loading = ref(true)
const failed = ref(false)

async function load(): Promise<void> {
  loading.value = true
  try {
    apply(await profileApi.get())
    failed.value = false
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(load)

/** Keeps the page and the header (name, login, logo) in step after any save. */
function apply(next: CarrierProfile): void {
  p.value = { ...next, stats: next.stats ?? p.value?.stats }
  const cached = auth.user('carrier')
  if (cached) {
    auth.updateUser('carrier', {
      ...cached,
      company_name: next.company_name ?? cached.company_name,
      email: next.email ?? cached.email,
      username: next.username ?? cached.username,
      status: next.status,
      logo: next.logo,
    })
  }
}

/* ---------- derived ---------- */
const initials = computed(() =>
  (p.value?.company_name ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0]!.toUpperCase())
    .join(''),
)
/** "9 yil", "7 oy" — counted here so it follows the UI language. */
const experience = computed(() => {
  const start = p.value?.business_started_at
  if (!start) return null
  const from = new Date(`${start}T00:00:00`)
  const now = new Date()
  const months = (now.getFullYear() - from.getFullYear()) * 12 + now.getMonth() - from.getMonth() - (now.getDate() < from.getDate() ? 1 : 0)
  if (months >= 12) return t('carrier.profile.years', { n: Math.floor(months / 12) })
  return t('carrier.profile.months', { n: Math.max(months, 0) })
})
const websiteLabel = computed(() => (p.value?.website ?? '').replace(/^https?:\/\//, '').replace(/\/$/, ''))
const offices = computed(() => [...(p.value?.locations ?? [])].sort((a, b) => Number(b.is_primary) - Number(a.is_primary)))
const contactName = (c: CarrierContact) => [c.first_name, c.last_name].filter(Boolean).join(' ')
const contactInitials = (c: CarrierContact) => [c.first_name, c.last_name].map((x) => x?.[0] ?? '').join('').toUpperCase()

/* ---------- logo ---------- */
const fileInput = ref<HTMLInputElement | null>(null)
const logoBusy = ref(false)
async function onLogo(e: Event): Promise<void> {
  const file = (e.target as HTMLInputElement).files?.[0]
  ;(e.target as HTMLInputElement).value = ''
  if (!file) return
  if (!/^image\/(png|jpe?g|webp)$/.test(file.type)) return void ElMessage.error(t('carrier.profile.logo.type'))
  if (file.size > 5 * 1024 * 1024) return void ElMessage.error(t('carrier.profile.logo.size'))
  await saveLogo(() => profileApi.update({}, file), 'carrier.profile.logo.updated')
}
async function removeLogo(): Promise<void> {
  try {
    await ElMessageBox.confirm(t('carrier.profile.logo.remove_confirm'), { type: 'warning', confirmButtonText: t('carrier.profile.logo.remove'), cancelButtonText: t('common.cancel') })
  } catch {
    return
  }
  await saveLogo(() => profileApi.update({ remove_logo: true }), 'carrier.profile.logo.removed')
}
async function saveLogo(call: () => Promise<CarrierProfile>, done: string): Promise<void> {
  logoBusy.value = true
  try {
    apply(await call())
    ElMessage.success(t(done))
  } catch (err) {
    const parsed = parseApiError(err)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    logoBusy.value = false
  }
}

/* ---------- dialogs ---------- */
const companyOpen = ref(false)
const accountMode = ref<'login' | 'password' | null>(null)
const officeTarget = ref<CarrierLocation | 'new' | null>(null)
const contactTarget = ref<{ locationId: number; contact: CarrierContact | null; office: string } | null>(null)
function onSaved(next: CarrierProfile): void {
  apply(next)
  companyOpen.value = false
  accountMode.value = null
  officeTarget.value = null
  contactTarget.value = null
}

async function confirmRun(text: string, call: () => Promise<CarrierProfile>, done: string): Promise<void> {
  try {
    await ElMessageBox.confirm(text, { type: 'warning', confirmButtonText: t('carrier.profile.delete'), cancelButtonText: t('common.cancel'), confirmButtonClass: 'el-button--danger' })
  } catch {
    return
  }
  try {
    apply(await call())
    ElMessage.success(t(done))
  } catch (err) {
    const parsed = parseApiError(err)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}
const removeOffice = (l: CarrierLocation) =>
  confirmRun(t('carrier.profile.offices.delete_confirm', { name: l.name }), () => profileApi.removeLocation(l.id), 'carrier.profile.done.deleted')
const removeContact = (c: CarrierContact) =>
  confirmRun(t('carrier.profile.contacts.delete_confirm', { name: contactName(c) }), () => profileApi.removeContact(c.id), 'carrier.profile.done.deleted')
async function makePrimary(l: CarrierLocation): Promise<void> {
  try {
    apply(await profileApi.updateLocation(l.id, { is_primary: true }))
    ElMessage.success(t('carrier.profile.done.saved'))
  } catch (err) {
    const parsed = parseApiError(err)
    ElMessage.error(tr(parsed.message, parsed.params))
  }
}
function onOfficeCommand(l: CarrierLocation, cmd: string): void {
  if (cmd === 'edit') officeTarget.value = l
  else if (cmd === 'primary') makePrimary(l)
  else if (cmd === 'contact') contactTarget.value = { locationId: l.id, contact: null, office: l.name ?? '' }
  else if (cmd === 'delete') removeOffice(l)
}

const fmt = (n: number | null | undefined) => (n ?? 0).toLocaleString('ru-RU')
const telHref = (phone: string) => `tel:${phone.replace(/[^\d+]/g, '')}`
</script>

<template>
  <div class="pv">
    <div v-if="failed" class="card failed">
      <el-icon :size="28"><Warning /></el-icon>
      <b>{{ $t('carrier.profile.error') }}</b>
      <el-button :icon="RefreshRight" @click="load">{{ $t('carrier.profile.retry') }}</el-button>
    </div>

    <el-skeleton v-else-if="loading && !p" :rows="12" animated class="card pad" />

    <template v-else-if="p">
      <!-- hero -->
      <section class="card hero">
        <div class="hero__cover" aria-hidden="true" />
        <div class="hero__body">
          <div class="logo" :class="{ 'logo--busy': logoBusy }">
            <img v-if="p.logo?.url" :src="p.logo.url" alt="" />
            <span v-else class="logo__initials">{{ initials }}</span>
            <button type="button" class="logo__edit" :aria-label="$t('carrier.profile.logo.change')" :disabled="logoBusy" @click="fileInput?.click()">
              <el-icon :size="20"><Camera /></el-icon>
              <span>{{ p.logo ? $t('carrier.profile.logo.change') : $t('carrier.profile.logo.upload') }}</span>
            </button>
            <input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" hidden @change="onLogo" />
          </div>

          <div class="hero__main">
            <div class="hero__title">
              <h2>{{ p.company_name }}</h2>
              <span class="badge" :class="`badge--${p.status}`">
                <el-icon><CircleCheck v-if="p.status === 'approved'" /><Clock v-else-if="p.status === 'pending'" /><Warning v-else /></el-icon>
                {{ $t(`carrier.profile.status.${p.status}`) }}
              </span>
            </div>
            <div class="hero__meta">
              <span v-if="p.rating_count"><StarRating :value="p.rating" :count="p.rating_count" :size="15" /></span>
              <span v-else class="muted"><el-icon><Star /></el-icon>{{ $t('carrier.profile.no_reviews') }}</span>
              <span v-if="experience"><el-icon><OfficeBuilding /></el-icon>{{ $t('carrier.profile.experience', { v: experience }) }}</span>
              <span v-if="p.stats?.member_since"><el-icon><User /></el-icon>{{ $t('carrier.profile.member_since', { date: formatDate(p.stats.member_since) }) }}</span>
              <a v-if="p.website" :href="p.website" target="_blank" rel="noopener"><el-icon><Link /></el-icon>{{ websiteLabel }}</a>
            </div>
          </div>

          <div class="hero__actions">
            <el-button type="primary" :icon="Edit" @click="companyOpen = true">{{ $t('carrier.profile.company.edit') }}</el-button>
            <el-button v-if="p.logo" :icon="Delete" :loading="logoBusy" @click="removeLogo">{{ $t('carrier.profile.logo.remove') }}</el-button>
          </div>
        </div>

        <p v-if="p.status === 'rejected' && p.rejection_reason" class="hero__notice hero__notice--bad">
          <el-icon><Warning /></el-icon>{{ $t('carrier.profile.rejected', { reason: p.rejection_reason }) }}
        </p>
        <p v-else-if="p.status === 'pending'" class="hero__notice">
          <el-icon><Clock /></el-icon>{{ $t('carrier.profile.pending_note') }}
        </p>
      </section>

      <!-- stats -->
      <section class="stats">
        <router-link :to="{ name: 'carrier-vehicles' }" class="stat">
          <i class="stat__icon crm-ico crm-ico--blue"><el-icon><Van /></el-icon></i>
          <b>{{ fmt(p.stats?.vehicles) }}</b><span>{{ $t('carrier.profile.stats.vehicles') }}</span>
        </router-link>
        <router-link :to="{ name: 'carrier-employees' }" class="stat">
          <i class="stat__icon crm-ico crm-ico--green"><el-icon><UserFilled /></el-icon></i>
          <b>{{ fmt(p.stats?.drivers) }}</b><span>{{ $t('carrier.profile.stats.drivers') }}</span>
        </router-link>
        <router-link :to="{ name: 'carrier-assignments', query: { tab: 'finished' } }" class="stat">
          <i class="stat__icon crm-ico crm-ico--violet"><el-icon><CircleCheck /></el-icon></i>
          <b>{{ fmt(p.stats?.trips_finished) }}</b><span>{{ $t('carrier.profile.stats.trips') }}</span>
        </router-link>
        <router-link :to="{ name: 'carrier-reviews' }" class="stat">
          <i class="stat__icon crm-ico crm-ico--orange"><el-icon><Star /></el-icon></i>
          <b>{{ p.stats?.rating ? p.stats.rating.toFixed(1) : '—' }}</b><span>{{ $t('carrier.profile.stats.reviews', { n: p.stats?.reviews ?? 0 }) }}</span>
        </router-link>
        <router-link :to="{ name: 'carrier-vacancies' }" class="stat">
          <i class="stat__icon crm-ico crm-ico--amber"><el-icon><Document /></el-icon></i>
          <b>{{ fmt(p.stats?.vacancies_published) }}</b><span>{{ $t('carrier.profile.stats.vacancies') }}</span>
        </router-link>
      </section>

      <div class="cols">
        <div class="col">
          <!-- company -->
          <article class="card">
            <header class="card__head">
              <h3><el-icon><OfficeBuilding /></el-icon>{{ $t('carrier.profile.company.title') }}</h3>
              <el-button text type="primary" :icon="Edit" @click="companyOpen = true">{{ $t('carrier.profile.edit') }}</el-button>
            </header>
            <dl class="facts">
              <dt>{{ $t('carrier.profile.company.name') }}</dt>
              <dd>{{ p.company_name }}</dd>
              <dt>{{ $t('carrier.profile.company.tin') }}</dt>
              <dd class="mono">{{ p.tin || '—' }}</dd>
              <dt>{{ $t('carrier.profile.company.state') }}</dt>
              <dd :class="{ none: !p.state_incorporated }">{{ p.state_incorporated || $t('carrier.profile.not_set') }}</dd>
              <dt>{{ $t('carrier.profile.company.started') }}</dt>
              <dd :class="{ none: !p.business_started_at }">
                <template v-if="p.business_started_at">{{ formatDate(p.business_started_at) }} · {{ experience }}</template>
                <template v-else>{{ $t('carrier.profile.not_set') }}</template>
              </dd>
              <dt>{{ $t('carrier.profile.company.website') }}</dt>
              <dd :class="{ none: !p.website }">
                <a v-if="p.website" :href="p.website" target="_blank" rel="noopener">{{ websiteLabel }}</a>
                <template v-else>{{ $t('carrier.profile.not_set') }}</template>
              </dd>
            </dl>
          </article>

          <!-- account -->
          <article class="card">
            <header class="card__head">
              <h3><el-icon><Key /></el-icon>{{ $t('carrier.profile.account.title') }}</h3>
            </header>
            <ul class="rows">
              <li>
                <span class="rows__icon"><el-icon><User /></el-icon></span>
                <span class="rows__text"><small>{{ $t('carrier.profile.account.username') }}</small><b>{{ p.username }}</b></span>
              </li>
              <li>
                <span class="rows__icon"><el-icon><Message /></el-icon></span>
                <span class="rows__text"><small>{{ $t('carrier.profile.account.email') }}</small><b>{{ p.email }}</b></span>
                <el-button text type="primary" @click="accountMode = 'login'">{{ $t('carrier.profile.edit') }}</el-button>
              </li>
              <li>
                <span class="rows__icon"><el-icon><Key /></el-icon></span>
                <span class="rows__text"><small>{{ $t('carrier.profile.account.password') }}</small><b class="dots">••••••••</b></span>
                <el-button text type="primary" @click="accountMode = 'password'">{{ $t('carrier.profile.account.change') }}</el-button>
              </li>
            </ul>
          </article>

          <!-- status -->
          <article class="card">
            <header class="card__head">
              <h3><el-icon><CircleCheck /></el-icon>{{ $t('carrier.profile.verification.title') }}</h3>
            </header>
            <ol class="steps">
              <li class="steps__item steps__item--done">
                <i />
                <span><b>{{ $t('carrier.profile.verification.registered') }}</b><small>{{ formatDate(p.created_at) }}</small></span>
              </li>
              <li class="steps__item" :class="p.agreed_terms_at ? 'steps__item--done' : ''">
                <i />
                <span><b>{{ $t('carrier.profile.verification.terms') }}</b><small>{{ p.agreed_terms_at ? formatDate(p.agreed_terms_at) : '—' }}</small></span>
              </li>
              <li class="steps__item" :class="`steps__item--${p.status === 'approved' ? 'done' : p.status === 'rejected' ? 'bad' : 'wait'}`">
                <i />
                <span>
                  <b>{{ $t(`carrier.profile.verification.${p.status}`) }}</b>
                  <small>{{ p.verified_at ? formatDate(p.verified_at) : p.status === 'pending' ? $t('carrier.profile.verification.waiting') : '' }}</small>
                </span>
              </li>
            </ol>
          </article>
        </div>

        <!-- offices -->
        <article class="card offices">
          <header class="card__head">
            <div>
              <h3><el-icon><Location /></el-icon>{{ $t('carrier.profile.offices.title') }}</h3>
              <p class="card__sub">{{ $t('carrier.profile.offices.sub') }}</p>
            </div>
            <el-button :icon="Plus" @click="officeTarget = 'new'">{{ $t('carrier.profile.offices.add') }}</el-button>
          </header>

          <div v-if="!offices.length" class="empty">
            <span class="empty__icon"><el-icon :size="26"><OfficeBuilding /></el-icon></span>
            <b>{{ $t('carrier.profile.offices.empty') }}</b>
            <span>{{ $t('carrier.profile.offices.empty_text') }}</span>
            <el-button type="primary" :icon="Plus" @click="officeTarget = 'new'">{{ $t('carrier.profile.offices.add') }}</el-button>
          </div>

          <div v-for="l in offices" :key="l.id" class="office" :class="{ 'office--primary': l.is_primary }">
            <header class="office__head">
              <span class="office__icon"><el-icon :size="18"><OfficeBuilding /></el-icon></span>
              <div class="office__title">
                <b>{{ l.name }}<span v-if="l.is_primary" class="primary">{{ $t('carrier.profile.offices.primary') }}</span></b>
                <span>{{ [l.address_line1, l.city, l.region].filter(Boolean).join(', ') }}</span>
              </div>
              <el-dropdown trigger="click" @command="(c: string) => onOfficeCommand(l, c)">
                <el-button :icon="MoreFilled" circle text :aria-label="$t('carrier.profile.actions')" />
                <template #dropdown>
                  <el-dropdown-menu>
                    <el-dropdown-item command="edit">{{ $t('carrier.profile.edit') }}</el-dropdown-item>
                    <el-dropdown-item command="contact">{{ $t('carrier.profile.contacts.add') }}</el-dropdown-item>
                    <el-dropdown-item v-if="!l.is_primary" command="primary">{{ $t('carrier.profile.offices.make_primary') }}</el-dropdown-item>
                    <el-dropdown-item command="delete" divided class="danger-item">{{ $t('carrier.profile.delete') }}</el-dropdown-item>
                  </el-dropdown-menu>
                </template>
              </el-dropdown>
            </header>
            <a v-if="l.phone" :href="telHref(l.phone)" class="office__phone"><el-icon><Phone /></el-icon>{{ l.phone }}</a>

            <ul v-if="l.contacts.length" class="contacts">
              <li v-for="c in l.contacts" :key="c.id" class="contact">
                <span class="contact__avatar">{{ contactInitials(c) }}</span>
                <div class="contact__main">
                  <b>{{ contactName(c) }}<span v-if="c.is_primary" class="primary primary--sm">{{ $t('carrier.profile.contacts.primary') }}</span></b>
                  <small v-if="c.title">{{ c.title }}</small>
                  <span class="contact__links">
                    <a v-if="c.phone" :href="telHref(c.phone)"><el-icon><Phone /></el-icon>{{ c.phone }}</a>
                    <a v-if="c.email" :href="`mailto:${c.email}`"><el-icon><Message /></el-icon>{{ c.email }}</a>
                  </span>
                </div>
                <div class="contact__tools">
                  <el-button :icon="Edit" circle text size="small" :aria-label="$t('carrier.profile.edit')" @click="contactTarget = { locationId: l.id, contact: c, office: l.name ?? '' }" />
                  <el-button :icon="Delete" circle text size="small" :aria-label="$t('carrier.profile.delete')" @click="removeContact(c)" />
                </div>
              </li>
            </ul>
            <button v-else type="button" class="add-contact" @click="contactTarget = { locationId: l.id, contact: null, office: l.name ?? '' }">
              <el-icon><Plus /></el-icon>{{ $t('carrier.profile.contacts.add_first') }}
            </button>
          </div>
        </article>
      </div>
    </template>

    <CompanyDialog :profile="p" :open="companyOpen" @close="companyOpen = false" @saved="onSaved" />
    <AccountDialog :profile="p" :mode="accountMode" @close="accountMode = null" @saved="onSaved" />
    <LocationDialog :target="officeTarget" :first="!offices.length" @close="officeTarget = null" @saved="onSaved" />
    <ContactDialog :target="contactTarget" @close="contactTarget = null" @saved="onSaved" />
  </div>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat cards, gap 12, soft badges, icon circles. */
.pv {
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.card {
  min-width: 0;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.pad {
  padding: 20px;
}
.failed {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 48px 20px;
  color: var(--text-muted);
}
.failed b {
  font-weight: 500;
  color: var(--text);
}
.muted {
  color: var(--text-soft);
}

/* ---------- hero ---------- */
.hero {
  overflow: hidden;
}
.hero__cover {
  height: 120px;
  border-bottom: 1px solid var(--border);
  background: color-mix(in srgb, var(--el-color-primary) 15%, var(--surface));
}
.hero__body {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 16px 20px;
  padding: 0 24px 20px;
}
.logo {
  position: relative;
  flex: none;
  width: 112px;
  height: 112px;
  margin-top: -56px;
  overflow: hidden;
  border: 4px solid var(--surface);
  border-radius: 16px;
  background: var(--surface);
}
.logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.logo__initials {
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 36px var(--font-sans);
}
.logo__edit {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  border: 0;
  background: rgba(17, 24, 39, 0.6);
  color: #fff;
  font: 500 12px var(--font-sans);
  opacity: 0;
  cursor: pointer;
  transition: opacity 0.15s ease;
}
.logo:hover .logo__edit,
.logo__edit:focus-visible,
.logo--busy .logo__edit {
  opacity: 1;
}
.hero__main {
  flex: 1;
  min-width: 260px;
  padding-top: 14px;
}
.hero__title {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 12px;
}
.hero__title h2 {
  margin: 0;
  font-size: 24px;
  font-weight: 500;
  line-height: 1.25;
}
.badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
}
.badge--approved {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.badge--pending {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.badge--rejected {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.hero__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 20px;
  margin-top: 8px;
  font-size: 13px;
  color: var(--text-muted);
}
.hero__meta > span,
.hero__meta > a {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.hero__meta > a {
  color: var(--accent-text);
}
.hero__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.hero__actions .el-button + .el-button {
  margin-left: 0;
}
.hero__notice {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 24px 20px;
  padding: 10px 14px;
  border-radius: 8px;
  background: color-mix(in srgb, var(--tone-amber-ico-fg) 10%, var(--surface));
  border: 1px solid color-mix(in srgb, var(--tone-amber-ico-fg) 35%, transparent);
  font-size: 13px;
}
.hero__notice .el-icon {
  flex: none;
  color: var(--tone-amber-ico-fg);
}
.hero__notice--bad {
  background: color-mix(in srgb, var(--tone-red-ico-fg) 10%, var(--surface));
  border-color: color-mix(in srgb, var(--tone-red-ico-fg) 35%, transparent);
}
.hero__notice--bad .el-icon {
  color: var(--tone-red-ico-fg);
}

/* ---------- stats: CRM KPI tiles (icon circle · label / value) ---------- */
.stats {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
}
.stat {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  grid-template-rows: auto auto;
  align-content: center;
  column-gap: 12px;
  min-width: 0;
  min-height: 92px;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.stat:hover {
  color: var(--text);
  opacity: 1;
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.stat__icon {
  grid-row: 1 / span 2;
  grid-column: 1;
  align-self: center;
  font-style: normal;
}
/* label above the value, as on the dashboard tiles */
.stat span {
  grid-row: 1;
  grid-column: 2;
  overflow: hidden;
  font-size: 12px;
  font-weight: 500;
  line-height: 1.3;
  color: var(--text-muted);
  white-space: nowrap;
  text-overflow: ellipsis;
}
.stat b {
  grid-row: 2;
  grid-column: 2;
  margin-top: 4px;
  font: 500 24px/1.15 var(--font-sans);
  color: var(--text);
  font-variant-numeric: tabular-nums;
}
html.dark .stat b {
  color: #fff;
}

/* ---------- columns ---------- */
.cols {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
  gap: 12px;
  align-items: start;
}
.col {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 16px 20px 6px;
}
.card__head h3 {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 16px;
  font-weight: 500;
}
.card__head h3 .el-icon {
  color: var(--text-muted);
}
.card__sub {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--text-muted);
}
.facts {
  display: grid;
  grid-template-columns: max-content 1fr;
  gap: 12px 18px;
  margin: 0;
  padding: 10px 20px 20px;
  font-size: 13px;
}
.facts dt {
  color: var(--text-muted);
}
.facts dd {
  margin: 0;
  font-weight: 500;
  overflow-wrap: anywhere;
}
.facts dd a {
  color: var(--accent-text);
}
.facts dd.none {
  color: var(--text-soft);
  font-weight: 400;
}
.mono {
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.02em;
}
.rows {
  margin: 0;
  padding: 4px 12px 14px;
  list-style: none;
}
.rows li {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 8px;
  border-bottom: 1px solid var(--border);
}
.rows li:last-child {
  border-bottom: 0;
}
.rows__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: var(--tone-neutral-ico-bg);
  color: var(--tone-neutral-ico-fg);
}
.rows__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.rows__text small {
  font-size: 12px;
  color: var(--text-muted);
}
.rows__text b {
  overflow: hidden;
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.dots {
  letter-spacing: 0.15em;
}
.steps {
  margin: 0;
  padding: 8px 20px 20px;
  list-style: none;
}
.steps__item {
  position: relative;
  display: flex;
  gap: 12px;
  padding-bottom: 16px;
}
.steps__item:last-child {
  padding-bottom: 0;
}
.steps__item::before {
  content: '';
  position: absolute;
  top: 16px;
  bottom: 0;
  left: 6px;
  width: 2px;
  background: var(--border);
}
.steps__item:last-child::before {
  display: none;
}
.steps__item i {
  position: relative;
  z-index: 1;
  flex: none;
  width: 14px;
  height: 14px;
  margin-top: 3px;
  border: 2px solid var(--border-strong);
  border-radius: 50%;
  background: var(--surface);
}
.steps__item--done i {
  border-color: var(--tone-green-ico-fg);
  background: var(--tone-green-ico-fg);
  box-shadow: inset 0 0 0 2px var(--surface);
}
.steps__item--wait i {
  border-color: var(--tone-amber-ico-fg);
}
.steps__item--bad i {
  border-color: var(--tone-red-ico-fg);
  background: var(--tone-red-ico-fg);
}
.steps__item span {
  display: flex;
  flex-direction: column;
  font-size: 13px;
}
.steps__item b {
  font-weight: 500;
}
.steps__item small {
  color: var(--text-soft);
  font-size: 12px;
}

/* ---------- offices ---------- */
.offices {
  padding-bottom: 16px;
}
.office {
  margin: 10px 16px 0;
  padding: 14px 16px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.office--primary {
  border-color: color-mix(in srgb, var(--el-color-primary) 45%, var(--nested-border));
}
.office__head {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}
.office__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.office__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  font-size: 13px;
  color: var(--text-muted);
}
.office__title b {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
.primary {
  padding: 0 8px;
  border-radius: 6px;
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.primary--sm {
  padding: 0 6px;
  font-size: 11px;
  line-height: 18px;
}
.office__phone {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin: 8px 0 0 48px;
  font-size: 13px;
  font-weight: 500;
  color: var(--accent-text);
}
.contacts {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 12px 0 0;
  padding: 0;
  list-style: none;
}
.contact {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--surface);
}
.contact__avatar {
  display: grid;
  flex: none;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font-size: 12px;
  font-weight: 500;
}
.contact__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.contact__main b {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 500;
}
.contact__main small {
  font-size: 12px;
  color: var(--text-soft);
}
.contact__links {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 14px;
  font-size: 12px;
}
.contact__links a {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--accent-text);
}
.contact__tools {
  display: flex;
  flex: none;
}
.add-contact {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  width: 100%;
  margin-top: 12px;
  padding: 8px;
  border: 1px dashed var(--border-strong);
  border-radius: 8px;
  background: transparent;
  color: var(--text-muted);
  font: 500 13px var(--font-sans);
  cursor: pointer;
}
.add-contact:hover {
  border-color: var(--el-color-primary);
  color: var(--accent-text);
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 36px 20px 24px;
  font-size: 13px;
  color: var(--text-muted);
  text-align: center;
}
.empty b {
  font-size: 15px;
  font-weight: 500;
  color: var(--text);
}
.empty__icon {
  display: grid;
  place-items: center;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}

/* ---------- responsive ---------- */
@media (max-width: 1100px) {
  .stats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 900px) {
  .cols {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 640px) {
  .hero__cover {
    height: 88px;
  }
  .hero__body {
    padding: 0 16px 16px;
  }
  .logo {
    width: 88px;
    height: 88px;
    margin-top: -44px;
    border-radius: 14px;
  }
  .hero__main {
    min-width: 0;
    flex-basis: 100%;
    padding-top: 0;
  }
  .hero__notice {
    margin: 0 16px 16px;
  }
  .stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .stat span {
    white-space: normal;
  }
  .facts {
    grid-template-columns: 1fr;
    gap: 2px;
  }
  .facts dd {
    margin-bottom: 10px;
  }
  .office {
    margin: 10px 12px 0;
  }
  .office__phone {
    margin-left: 0;
  }
}
</style>
