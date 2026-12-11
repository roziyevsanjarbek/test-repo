<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Link } from '@element-plus/icons-vue'
import { carrierAdminSettingsApi as api, type CarrierAdminSettings, type ReferenceLocale } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { formatDate } from '@/utils/date'

/**
 * Section 10: what the landing shows (contacts, store links) and the carriers'
 * privacy policy. A new policy version asks every carrier to accept it again;
 * a correction keeps the version. The drivers' policy is IziDriver's.
 */
const { t } = useI18n()
const LOCALES: ReferenceLocale[] = ['uz', 'ru', 'en']

const current = ref<CarrierAdminSettings | null>(null)
const loading = ref(false)
const error = ref('')

const contacts = reactive({ phone: '', email: '', telegram: '', address: { uz: '', ru: '', en: '' } as Record<ReferenceLocale, string> })
const stores = reactive({ app_store: '', google_play: '' })
const policy = reactive({ text: { uz: '', ru: '', en: '' } as Record<ReferenceLocale, string>, lang: 'uz' as ReferenceLocale, newVersion: false })

function fill(value: CarrierAdminSettings): void {
  current.value = value
  contacts.phone = value.contacts.phone ?? ''
  contacts.email = value.contacts.email ?? ''
  contacts.telegram = value.contacts.telegram ?? ''
  for (const l of LOCALES) contacts.address[l] = value.contacts.address?.[l] ?? ''
  stores.app_store = value.store_links.app_store ?? ''
  stores.google_play = value.store_links.google_play ?? ''
  for (const l of LOCALES) policy.text[l] = value.privacy_policy.text?.[l] ?? ''
  policy.newVersion = false
}

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    fill(await api.show())
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const errors = ref<Record<string, string>>({})
const saving = ref<'contacts' | 'stores' | 'policy' | null>(null)
const blank = (v: string) => v.trim() || null

async function save(kind: 'contacts' | 'stores' | 'policy', call: () => Promise<CarrierAdminSettings>): Promise<void> {
  saving.value = kind
  errors.value = {}
  try {
    fill(await call())
    ElMessage.success(t('carrier_admin.common.saved'))
  } catch (e) {
    const parsed = parseApiError(e)
    errors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k, tr(v)]))
    if (!Object.keys(parsed.fields).length) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = null
  }
}

const saveContacts = () =>
  save('contacts', () =>
    api.updateContacts({
      phone: blank(contacts.phone),
      email: blank(contacts.email),
      telegram: blank(contacts.telegram),
      address: Object.fromEntries(LOCALES.map((l) => [l, blank(contacts.address[l])])),
    }),
  )

const saveStores = () => save('stores', () => api.updateStoreLinks({ app_store: blank(stores.app_store), google_play: blank(stores.google_play) }))

async function savePolicy(): Promise<void> {
  // The first own text is always a new version; after that only when asked.
  const asksAgain = policy.newVersion || !current.value?.privacy_policy.version
  if (asksAgain) {
    try {
      await ElMessageBox.confirm(t('carrier_admin.settings.policy.new_version_confirm'), t('carrier_admin.settings.policy.publish'), {
        confirmButtonText: t('carrier_admin.settings.policy.publish'),
        cancelButtonText: t('common.cancel'),
        type: 'warning',
      })
    } catch {
      return
    }
  }
  await save('policy', () => api.updatePrivacyPolicy(Object.fromEntries(LOCALES.map((l) => [l, blank(policy.text[l])])), policy.newVersion))
}
</script>

<template>
  <div v-loading="loading" class="page">
    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div class="cols">
      <section class="card card--pad">
        <h3 class="title">{{ $t('carrier_admin.settings.contacts.title') }}</h3>
        <p class="field-hint">{{ $t('carrier_admin.settings.contacts.hint') }}</p>
        <el-form label-position="top" @submit.prevent="saveContacts">
          <div class="grid2">
            <el-form-item :label="$t('carrier_admin.settings.contacts.phone')" :error="errors.phone">
              <el-input v-model="contacts.phone" maxlength="32" placeholder="+998 90 123 45 67" />
            </el-form-item>
            <el-form-item :label="$t('carrier_admin.settings.contacts.email')" :error="errors.email">
              <el-input v-model="contacts.email" maxlength="255" placeholder="info@example.com" />
            </el-form-item>
          </div>
          <el-form-item label="Telegram" :error="errors.telegram">
            <el-input v-model="contacts.telegram" maxlength="255" placeholder="@izicarrier" />
          </el-form-item>
          <el-form-item
            v-for="l in LOCALES"
            :key="l"
            :label="`${$t('carrier_admin.settings.contacts.address')} · ${l.toUpperCase()}`"
            :error="errors[`address.${l}`]"
          >
            <el-input v-model="contacts.address[l]" maxlength="500" />
          </el-form-item>
          <el-button type="primary" native-type="submit" :loading="saving === 'contacts'">{{ $t('carrier_admin.common.save') }}</el-button>
        </el-form>
      </section>

      <section class="card card--pad">
        <h3 class="title">{{ $t('carrier_admin.settings.stores.title') }}</h3>
        <p class="field-hint">{{ $t('carrier_admin.settings.stores.hint') }}</p>
        <el-form label-position="top" @submit.prevent="saveStores">
          <el-form-item label="App Store" :error="errors.app_store">
            <el-input v-model="stores.app_store" placeholder="https://apps.apple.com/..." />
          </el-form-item>
          <el-form-item label="Google Play" :error="errors.google_play">
            <el-input v-model="stores.google_play" placeholder="https://play.google.com/store/apps/details?id=..." />
          </el-form-item>
          <el-button type="primary" native-type="submit" :loading="saving === 'stores'">{{ $t('carrier_admin.common.save') }}</el-button>
        </el-form>
      </section>
    </div>

    <section class="card card--pad">
      <div class="policy-head">
        <div>
          <h3 class="title">{{ $t('carrier_admin.settings.policy.title') }}</h3>
          <p class="field-hint">{{ $t('carrier_admin.settings.policy.hint') }}</p>
        </div>
        <div v-if="current" class="policy-meta">
          <span>
            {{ $t('carrier_admin.settings.policy.version') }}: <b class="mono">{{ current.privacy_policy.current_version }}</b>
          </span>
          <span v-if="current.privacy_policy.published_at" class="muted">
            {{ $t('carrier_admin.settings.policy.published', { date: formatDate(current.privacy_policy.published_at, true) }) }}
          </span>
          <span v-else class="muted">{{ $t('carrier_admin.settings.policy.shared') }}</span>
          <a :href="current.privacy_policy.url" target="_blank" rel="noopener" class="open"><el-icon><Link /></el-icon> {{ $t('carrier_admin.settings.policy.open') }}</a>
        </div>
      </div>

      <el-tabs v-model="policy.lang">
        <el-tab-pane v-for="l in LOCALES" :key="l" :name="l" :label="l.toUpperCase() + (l === 'uz' ? ' *' : '')" />
      </el-tabs>
      <el-input
        v-model="policy.text[policy.lang]"
        type="textarea"
        :rows="16"
        maxlength="100000"
        :placeholder="$t('carrier_admin.settings.policy.placeholder')"
        class="policy-text"
      />
      <p v-if="errors['text.uz'] || errors.text" class="error">{{ errors['text.uz'] || errors.text }}</p>
      <p class="field-hint">{{ $t('carrier_admin.settings.policy.markdown') }}</p>

      <div class="policy-foot">
        <el-checkbox v-if="current?.privacy_policy.version" v-model="policy.newVersion">
          {{ $t('carrier_admin.settings.policy.new_version') }}
        </el-checkbox>
        <span v-else class="muted">{{ $t('carrier_admin.settings.policy.first_version') }}</span>
        <el-button type="primary" :loading="saving === 'policy'" :disabled="!policy.text.uz.trim()" @click="savePolicy">
          {{ policy.newVersion || !current?.privacy_policy.version ? $t('carrier_admin.settings.policy.publish') : $t('carrier_admin.settings.policy.save_fix') }}
        </el-button>
      </div>
    </section>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.cols {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  gap: 18px;
  align-items: start;
}
@media (max-width: 1000px) {
  .cols {
    grid-template-columns: 1fr;
  }
}
.title {
  margin: 0 0 4px;
  font-size: 16px;
}
.field-hint {
  margin: 0 0 14px;
}
.grid2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 12px;
}
.policy-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 12px;
}
.policy-meta {
  display: grid;
  gap: 2px;
  justify-items: end;
  font-size: 13px;
}
.mono {
  font-family: var(--font-mono, monospace);
}
.open {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 600;
}
.policy-text :deep(textarea) {
  font-family: var(--font-mono, monospace);
  font-size: 13px;
}
.policy-text + .field-hint,
.error + .field-hint {
  margin-top: 6px;
}
.error {
  margin: 6px 0 0;
  color: var(--el-color-danger);
  font-size: 12.5px;
}
.policy-foot {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}
</style>
