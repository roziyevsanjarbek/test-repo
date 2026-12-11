import { ref, watch, type Ref } from 'vue'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'

/**
 * Data of one section of a record sheet: fetched when the section is first
 * shown (the sheet renders only the open section) and again when the
 * record changes. A late answer for a record no longer shown is dropped.
 */
export function useSectionLoad<T>(id: Readonly<Ref<number>>, fetch: (id: number) => Promise<T>, initial: T) {
  const data = ref(initial) as Ref<T>
  const loading = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    const forId = id.value
    loading.value = true
    error.value = ''
    try {
      const fresh = await fetch(forId)
      if (forId === id.value) data.value = fresh
    } catch (e) {
      if (forId !== id.value) return
      const parsed = parseApiError(e)
      error.value = tr(parsed.message, parsed.params)
    } finally {
      if (forId === id.value) loading.value = false
    }
  }

  watch(id, load, { immediate: true })

  return { data, loading, error, reload: load }
}
