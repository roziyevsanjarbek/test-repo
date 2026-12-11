import { createI18n } from 'vue-i18n'
import { domainMessageKey } from './domainMessages'
import uz from './locales/uz'
import uzCyrillic from './locales/uz_cyrillic'
import ru from './locales/ru'
import en from './locales/en'
import authUz from './locales/auth.uz'
import authUzCyrillic from './locales/auth.uz_cyrillic'
import authRu from './locales/auth.ru'
import authEn from './locales/auth.en'
import adminUz from './locales/admin.uz'
import adminUzCyrillic from './locales/admin.uz_cyrillic'
import adminRu from './locales/admin.ru'
import adminEn from './locales/admin.en'
import usersUz from './locales/users.uz'
import usersUzCyrillic from './locales/users.uz_cyrillic'
import usersRu from './locales/users.ru'
import usersEn from './locales/users.en'
import accessUz from './locales/access.uz'
import accessUzCyrillic from './locales/access.uz_cyrillic'
import accessRu from './locales/access.ru'
import accessEn from './locales/access.en'
import carrierUz from './locales/carrier.uz'
import carrierUzCyrillic from './locales/carrier.uz_cyrillic'
import carrierRu from './locales/carrier.ru'
import carrierEn from './locales/carrier.en'
import carrierAdminUz from './locales/carrierAdmin.uz'
import carrierAdminUzCyrillic from './locales/carrierAdmin.uz_cyrillic'
import carrierAdminRu from './locales/carrierAdmin.ru'
import carrierAdminEn from './locales/carrierAdmin.en'

export type Locale = 'uz' | 'uz_cyrillic' | 'ru' | 'en'

export const LOCALES: { value: Locale; label: string; short: string }[] = [
  { value: 'uz', label: "O'zbekcha", short: 'UZ' },
  { value: 'uz_cyrillic', label: 'Ўзбекча', short: 'ЎЗ' },
  { value: 'ru', label: 'Русский', short: 'RU' },
  { value: 'en', label: 'English', short: 'EN' },
]

const LOCALE_KEY = 'izi.locale'

function savedLocale(): Locale {
  try {
    const value = localStorage.getItem(LOCALE_KEY)
    if (LOCALES.some((l) => l.value === value)) return value as Locale
  } catch {
    // ignore
  }
  return 'uz'
}

type Messages = Record<string, unknown>

/** Deep merge, so two files may both add keys under e.g. `response.*`. */
function merge<T extends Messages>(first: T, ...rest: Messages[]): T {
  const out: Messages = {}
  for (const part of [first, ...rest]) {
    for (const [key, value] of Object.entries(part)) {
      const prev = out[key]
      out[key] =
        prev && typeof prev === 'object' && value && typeof value === 'object' && !Array.isArray(value)
          ? merge(prev as Messages, value as Messages)
          : value
    }
  }
  return out as T
}

export const i18n = createI18n({
  legacy: false,
  locale: savedLocale(),
  fallbackLocale: 'uz',
  missingWarn: false,
  fallbackWarn: false,
  messages: {
    uz: merge(uz, authUz, adminUz, usersUz, accessUz, carrierUz, carrierAdminUz),
    uz_cyrillic: merge(uzCyrillic, authUzCyrillic, adminUzCyrillic, usersUzCyrillic, accessUzCyrillic, carrierUzCyrillic, carrierAdminUzCyrillic),
    ru: merge(ru, authRu, adminRu, usersRu, accessRu, carrierRu, carrierAdminRu),
    en: merge(en, authEn, adminEn, usersEn, accessEn, carrierEn, carrierAdminEn),
  },
})

export function setLocale(locale: Locale): void {
  i18n.global.locale.value = locale
  document.documentElement.lang = locale === 'uz_cyrillic' ? 'uz-Cyrl' : locale
  try {
    localStorage.setItem(LOCALE_KEY, locale)
  } catch {
    // ignore
  }
}

/** Translate a backend message key when we know it, otherwise show it as is. */
export function tr(key: string, params: Record<string, unknown> = {}): string {
  const { t, te } = i18n.global
  if (te(key)) return t(key, params)
  const mapped = domainMessageKey(key)
  return mapped ? t(mapped, params) : key
}
