import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { lookupApi } from '@/api/carrier'
import { useQueryState } from '@/composables/useQueryState'
import { TRUCK_SORTS, type City, type Currency, type TransportType, type TruckMarketFilters, type TruckSellerType, type TruckSort } from '@/types/carrier'
import { transportName } from '@/utils/carrier'
import { formatMoney } from '@/utils/date'

/** URL query key → what it filters. The URL is the single source of truth. */
const KEYS = ['type', 'country', 'city', 'currency', 'price_min', 'price_max', 'year_min', 'year_max', 'mileage_max', 'seller'] as const
type Key = (typeof KEYS)[number]
export const SELLER_TYPES: TruckSellerType[] = ['carrier', 'driver']

/**
 * The truck market's browse filters, read from and written to the URL query,
 * plus the lookups the filter panel needs and a label for every active filter.
 */
export function useTruckMarketFilters() {
  const { t } = useI18n()
  const { get: q, set: setQuery } = useQueryState()

  const types = ref<TransportType[]>([])
  const currencies = ref<Currency[]>([])
  const countries = ref<{ id: number; name: string }[]>([])
  const cities = ref<City[]>([])
  const citiesLoading = ref(false)

  const num = (key: string) => Number(q(key)) || undefined
  const pageNo = computed(() => Math.max(1, Number(q('page')) || 1))
  const sort = computed<TruckSort>(() => (TRUCK_SORTS.includes(q('sort') as TruckSort) ? (q('sort') as TruckSort) : 'newest'))
  const seller = computed(() => (SELLER_TYPES.includes(q('seller') as TruckSellerType) ? (q('seller') as TruckSellerType) : undefined))

  const filters = computed<TruckMarketFilters>(() => ({
    search: q('search') || undefined,
    transport_type_id: num('type'),
    country_id: num('country'),
    city_id: num('city'),
    currency_id: num('currency'),
    price_min: num('price_min'),
    price_max: num('price_max'),
    year_min: num('year_min'),
    year_max: num('year_max'),
    mileage_max: num('mileage_max'),
    seller_type: seller.value,
    sort: sort.value === 'newest' ? undefined : sort.value,
    page: pageNo.value,
    per_page: 24,
  }))

  function set(key: Key | 'sort' | 'search', value: string | number | null | undefined): void {
    const patch: Record<string, string | number | undefined> = { [key]: value ?? undefined, page: undefined }
    if (key === 'country') patch.city = undefined
    setQuery(patch)
  }
  function reset(): void {
    setQuery({ ...Object.fromEntries(KEYS.map((k) => [k, undefined])), page: undefined })
  }

  async function loadCities(search?: string): Promise<void> {
    const country = num('country')
    if (!country) {
      cities.value = []
      return
    }
    citiesLoading.value = true
    try {
      cities.value = await lookupApi.cities(country, search)
    } catch {
      cities.value = []
    } finally {
      citiesLoading.value = false
    }
  }
  watch(() => q('country'), () => loadCities(), { immediate: true })

  function loadLookups(): void {
    lookupApi.transportTypes().then((l) => (types.value = l)).catch(() => {})
    lookupApi.currencyList().then((l) => (currencies.value = l)).catch(() => {})
    lookupApi.countries().then((l) => (countries.value = l)).catch(() => {})
  }

  const money = (v: number | undefined) => (v ? formatMoney(v) : '')
  /** One removable chip per active filter (price and year ranges are one chip each). */
  const chips = computed(() => {
    const f = filters.value
    const cur = currencies.value.find((c) => c.id === f.currency_id)?.code ?? ''
    const list: { key: string; label: string; clear: Key[] }[] = []
    if (f.transport_type_id) list.push({ key: 'type', label: transportName(types.value.find((x) => x.id === f.transport_type_id)), clear: ['type'] })
    if (f.city_id) list.push({ key: 'city', label: cities.value.find((c) => c.id === f.city_id)?.name ?? '…', clear: ['city'] })
    else if (f.country_id) list.push({ key: 'country', label: countries.value.find((c) => c.id === f.country_id)?.name ?? '…', clear: ['country'] })
    if (f.price_min || f.price_max)
      list.push({ key: 'price', label: `${t('carrier.truck.f_price')}: ${range(money(f.price_min), money(f.price_max))} ${cur}`.trim(), clear: ['price_min', 'price_max'] })
    else if (f.currency_id) list.push({ key: 'currency', label: cur, clear: ['currency'] })
    if (f.year_min || f.year_max) list.push({ key: 'year', label: `${t('carrier.truck.f_year')}: ${range(f.year_min, f.year_max)}`, clear: ['year_min', 'year_max'] })
    if (f.mileage_max) list.push({ key: 'mileage', label: t('carrier.truck.mileage_upto', { km: money(f.mileage_max) }), clear: ['mileage_max'] })
    if (f.seller_type) list.push({ key: 'seller', label: t(`carrier.truck.seller_types.${f.seller_type}`), clear: ['seller'] })
    return list
  })
  function range(from: string | number | undefined, to: string | number | undefined): string {
    if (from && to) return `${from} – ${to}`
    return from ? t('carrier.truck.range_from', { v: from }) : t('carrier.truck.range_to', { v: to })
  }
  function clearChip(keys: Key[]): void {
    setQuery({ ...Object.fromEntries(keys.map((k) => [k, undefined])), page: undefined })
  }

  return {
    q,
    setQuery,
    filters,
    sort,
    pageNo,
    set,
    reset,
    chips,
    clearChip,
    types,
    currencies,
    countries,
    cities,
    citiesLoading,
    loadCities,
    loadLookups,
  }
}

export type TruckMarketFiltersState = ReturnType<typeof useTruckMarketFilters>
