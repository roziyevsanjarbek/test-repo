import { computed, ref, watch, type Ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { parseApiError } from '@/api/errors'
import type { CarrierDesk } from '@/api/carrierDesk'
import { tr } from '@/i18n'
import type { Carrier, CarrierLocation } from '@/types/users'

/**
 * One carrier as an admin reviews it: the record, its places and the
 * approve / reject actions. IziDriver's admin panel and IziCarrier's own pass
 * their API client (`desk`); the profile page, the card and the verification
 * dialog share it.
 */
export function useCarrierReview(id: Readonly<Ref<number | null>>, desk: CarrierDesk, onChanged?: (carrier: Carrier) => void) {
  const { t } = useI18n()

  const carrier = ref<Carrier | null>(null)
  const loading = ref(false)
  const loadError = ref('')
  const busy = ref<string | null>(null)

  async function load(carrierId: number): Promise<void> {
    loading.value = true
    loadError.value = ''
    try {
      const fresh = await desk.carriers.show(carrierId)
      if (id.value === carrierId) carrier.value = fresh
    } catch (error) {
      if (id.value !== carrierId) return
      carrier.value = null
      const parsed = parseApiError(error)
      loadError.value = parsed.status === 404 ? t('users.not_found') : tr(parsed.message)
    } finally {
      loading.value = false
    }
  }
  const reload = () => (id.value !== null ? load(id.value) : Promise.resolve())

  watch(
    id,
    (value) => {
      if (value === null) return
      if (carrier.value?.id !== value) carrier.value = null
      load(value)
    },
    { immediate: true },
  )

  const locations = computed(() =>
    [...(carrier.value?.locations ?? [])].sort((a, b) => Number(b.is_primary) - Number(a.is_primary)),
  )
  const place = (l: Pick<CarrierLocation, 'city' | 'region' | 'address_line1'>) =>
    [l.address_line1, l.city, l.region].filter(Boolean).join(', ')

  async function run(kind: string, call: () => Promise<void>, success: string): Promise<boolean> {
    const carrierId = carrier.value!.id
    busy.value = kind
    try {
      await call()
      await load(carrierId)
      if (carrier.value) onChanged?.(carrier.value)
      ElMessage.success(success)
      return true
    } catch (error) {
      const parsed = parseApiError(error)
      ElMessage.error(tr(parsed.message, parsed.params))
      return false
    } finally {
      busy.value = null
    }
  }

  /** `ask: false` when the screen already made the admin confirm (the verification dialog). */
  async function approve(ask = true): Promise<boolean> {
    if (ask) {
      try {
        await ElMessageBox.confirm(t('users.account.approve_text'), t('users.carrier.approve_title'), {
          confirmButtonText: t('users.actions.approve'),
          cancelButtonText: t('common.cancel'),
          type: 'info',
        })
      } catch {
        return false
      }
    }
    const carrierId = carrier.value!.id
    return run('approve', () => desk.carriers.approve(carrierId), t('users.done.approve'))
  }

  const rejectOpen = ref(false)
  async function reject(reason: string): Promise<boolean> {
    const carrierId = carrier.value!.id
    const done = await run('reject', () => desk.carriers.reject(carrierId, reason), t('users.done.reject'))
    if (done) rejectOpen.value = false
    return done
  }

  return { carrier, loading, loadError, busy, reload, locations, place, approve, rejectOpen, reject }
}
