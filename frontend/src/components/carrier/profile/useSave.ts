import { reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'

/**
 * Shared submit for the profile dialogs: runs the call, shows field errors
 * under their inputs (anything else as a toast), and reports success.
 */
export function useSave() {
  const saving = ref(false)
  const errors = reactive<Record<string, string>>({})

  function reset(): void {
    for (const k of Object.keys(errors)) delete errors[k]
  }

  async function run<T>(call: () => Promise<T>, done: string): Promise<T | null> {
    reset()
    saving.value = true
    try {
      const result = await call()
      ElMessage.success(done)
      return result
    } catch (e) {
      const parsed = parseApiError(e)
      if (Object.keys(parsed.fields).length) {
        for (const [f, m] of Object.entries(parsed.fields)) errors[f] = tr(m)
      } else {
        ElMessage.error(tr(parsed.message, parsed.params))
      }
      return null
    } finally {
      saving.value = false
    }
  }

  return { saving, errors, reset, run }
}
