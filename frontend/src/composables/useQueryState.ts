import { useRoute, useRouter } from 'vue-router'

/** Reads and writes list state (filters, page, open item) in the URL query. */
export function useQueryState() {
  const route = useRoute()
  const router = useRouter()

  const get = (key: string): string | undefined =>
    typeof route.query[key] === 'string' ? (route.query[key] as string) : undefined

  function set(patch: Record<string, string | number | undefined | null>, push = false): void {
    const next: Record<string, string> = {}
    for (const [k, v] of Object.entries({ ...route.query, ...patch })) {
      if (v !== undefined && v !== null && v !== '') next[k] = String(v)
    }
    ;(push ? router.push : router.replace)({ query: next })
  }

  return { get, set }
}
