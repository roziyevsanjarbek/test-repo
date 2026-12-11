import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { landingApi, type LandingSettings } from '@/api/landing'

const settings = ref<LandingSettings | null>(null)
let loading: Promise<void> | null = null

function load(): Promise<void> {
  // Fetched once per page; a failure leaves the landing with its built-in defaults.
  loading ??= landingApi
    .settings()
    .then((value) => {
      settings.value = value
    })
    .catch(() => {})
  return loading
}

export function useLandingSettings() {
  const { locale } = useI18n()
  load()

  const contacts = computed(() => settings.value?.contacts ?? {})
  /** The address in the page's language (Cyrillic Uzbek reads the Latin one). */
  const address = computed(() => {
    const all = contacts.value.address ?? {}
    const lang = locale.value === 'uz_cyrillic' ? 'uz' : (locale.value as 'uz' | 'ru' | 'en')
    return all[lang] || all.uz || all.ru || all.en || null
  })
  /** A Telegram handle or link, as a link. */
  const telegramUrl = computed(() => {
    const value = contacts.value.telegram?.trim()
    if (!value) return null
    return /^https?:\/\//.test(value) ? value : `https://t.me/${value.replace(/^@/, '')}`
  })
  const storeLinks = computed(() => settings.value?.store_links ?? {})
  const privacyUrl = computed(() => settings.value?.privacy_policy_url || '/privacy-policy')

  return { contacts, address, telegramUrl, storeLinks, privacyUrl }
}
