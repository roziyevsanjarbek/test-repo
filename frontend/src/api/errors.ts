import axios from 'axios'

/**
 * The backend answers errors in three shapes:
 *  - Laravel validation: { message, errors: { field: ['validation.email_required'] } }
 *  - ApiException:       { success: false, message: { key, params } }
 *  - plain:              { success: false, message: 'Service not found' }
 * Messages are usually translation keys, so callers pass them through `tr()`.
 */
export interface ApiError {
  status: number | null
  message: string
  params: Record<string, unknown>
  fields: Record<string, string>
}

export function parseApiError(error: unknown): ApiError {
  const result: ApiError = { status: null, message: 'errors.unknown', params: {}, fields: {} }

  if (!axios.isAxiosError(error)) return result
  if (!error.response) return { ...result, message: 'errors.network' }

  const { status, data } = error.response
  result.status = status

  if (data && typeof data === 'object') {
    const body = data as { message?: unknown; errors?: Record<string, string[]> }

    if (typeof body.message === 'string' && body.message) {
      result.message = body.message
    } else if (body.message && typeof body.message === 'object') {
      const m = body.message as { key?: string; params?: Record<string, unknown> }
      if (m.key) result.message = m.key
      if (m.params) result.params = m.params
    }

    if (body.errors) {
      for (const [field, messages] of Object.entries(body.errors)) {
        if (messages?.[0]) result.fields[field] = messages[0]
      }
      const first = Object.values(result.fields)[0]
      if (first) result.message = first
    }
  }

  if (status >= 500) result.message = 'errors.server'
  return result
}
