import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { chatApi } from '@/api/chat'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { ChatParticipantType } from '@/types/chat'

/** Opens (creating on first use) the carrier's private chat with someone and goes to it. */
export function useStartChat() {
  const router = useRouter()
  const opening = ref(false)

  async function start(type: ChatParticipantType, id: number): Promise<void> {
    if (opening.value) return
    opening.value = true
    try {
      const conversation = await chatApi('carrier').openPrivate(type, id)
      await router.push({ name: 'carrier-chat', query: { c: conversation.id } })
    } catch (e) {
      const parsed = parseApiError(e)
      ElMessage.error(tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params))
    } finally {
      opening.value = false
    }
  }

  return { start, opening }
}
