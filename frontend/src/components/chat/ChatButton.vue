<script setup lang="ts">
import { ChatDotRound } from '@element-plus/icons-vue'
import { useStartChat } from '@/composables/useStartChat'
import type { ChatParticipantType } from '@/types/chat'

/** "Write" — opens the private chat with this person. */
const props = withDefaults(defineProps<{ type: ChatParticipantType; id: number; size?: 'small' | 'default' | 'large'; primary?: boolean; text?: boolean }>(), {
  size: 'large',
  primary: false,
  text: false,
})
const { start, opening } = useStartChat()
</script>

<template>
  <el-button :size="size" :type="primary ? 'primary' : undefined" :text="text" :icon="ChatDotRound" :loading="opening" @click.stop="start(props.type, props.id)">
    {{ $t('carrier.chat.write') }}
  </el-button>
</template>
