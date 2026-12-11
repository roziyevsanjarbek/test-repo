import { reactive, ref } from 'vue'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'

/**
 * Keeps the last server error of a form: `fields` feeds each el-form-item's
 * `:error`, `message` is shown above the form when no field claims it.
 */
export function useServerErrors() {
  const fields = reactive<Record<string, string>>({})
  const message = ref('')

  function reset(): void {
    for (const key of Object.keys(fields)) delete fields[key]
    message.value = ''
  }

  /**
   * `shown` lists the fields the form renders; errors on any other field go
   * to `message`. Returns the fields that got an error.
   */
  function capture(error: unknown, shown: string[]): string[] {
    reset()
    const parsed = parseApiError(error)
    const claimed: string[] = []
    for (const [field, key] of Object.entries(parsed.fields)) {
      if (!shown.includes(field)) continue
      fields[field] = tr(key)
      claimed.push(field)
    }
    if (!claimed.length) message.value = tr(parsed.message, parsed.params)
    return claimed
  }

  return { fields, message, reset, capture }
}
