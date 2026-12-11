<script setup lang="ts">
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import type { CarrierDesk } from '@/api/carrierDesk'
import { useSectionLoad } from '@/composables/useSectionLoad'
import type { CarrierHistoryEvent } from '@/types/users'
import SheetTimeline, { type TimelineRow } from './SheetTimeline.vue'

/** What happened to the carrier, newest first. */
const props = defineProps<{ carrierId: number; desk: CarrierDesk }>()
const { t, te } = useI18n()
const { data, loading, error } = useSectionLoad(
  toRef(props, 'carrierId'),
  (id) => props.desk.carriers.history(id),
  [] as CarrierHistoryEvent[],
)

const label = (key: string) => (te(key) ? t(key) : key.split('.').pop()!)
const pages = (keys?: string[]) => (keys ?? []).map((k) => label(`carrier.menu.${k}`)).join(', ')

/** The event as one sentence. */
function text(e: CarrierHistoryEvent): string {
  if (e.type === 'access_changed') {
    return e.package
      ? t('users.sheet.carrier_history.package_set', { package: e.package })
      : t('users.sheet.carrier_history.access_changed')
  }
  return t(`users.sheet.carrier_history.${e.type}`, {
    driver: e.driver ?? '—',
    plate: e.plate ?? '—',
    title: e.title ?? '',
  })
}
/** Pages turned on and off, or the hire's position / the reason of leaving. */
function meta(e: CarrierHistoryEvent): string | null {
  if (e.type === 'access_changed') {
    return [e.added?.length ? `+ ${pages(e.added)}` : '', e.removed?.length ? `− ${pages(e.removed)}` : '']
      .filter(Boolean)
      .join('  ') || null
  }
  if (e.type === 'vehicle_added') return e.title || null
  if (e.type === 'employee_left' && e.termination_type) return label(`users.sheet.termination_types.${e.termination_type}`)
  return e.position || null
}
const TONE: Record<CarrierHistoryEvent['type'], TimelineRow['tone']> = {
  registered: 'grey',
  approved: 'green',
  access_changed: 'blue',
  employee_hired: 'green',
  employee_left: 'red',
  vehicle_added: 'grey',
}
const rows = computed<TimelineRow[]>(() =>
  data.value.map((e) => ({ at: e.at, text: text(e), tone: TONE[e.type] ?? 'grey', meta: meta(e), note: e.note, by: e.by })),
)
</script>

<template>
  <SheetTimeline
    :rows="rows"
    :loading="loading"
    :error="error"
    :title="$t('users.sheet.sections.history')"
    :empty="$t('users.sheet.empty.history')"
  />
</template>
