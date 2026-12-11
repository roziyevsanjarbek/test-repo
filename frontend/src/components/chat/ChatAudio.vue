<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { VideoPause, VideoPlay } from '@element-plus/icons-vue'

/** A voice message: play/pause, a seekable bar and the time. */
const props = defineProps<{ src: string; mine?: boolean }>()

const audio = new Audio()
audio.preload = 'metadata'
audio.src = props.src
const playing = ref(false)
const current = ref(0)
const duration = ref(0)

// A recording straight from MediaRecorder carries no duration until it has been
// read to the end; jumping far ahead makes the browser work it out.
audio.addEventListener('loadedmetadata', () => {
  if (Number.isFinite(audio.duration)) duration.value = audio.duration
  else {
    audio.currentTime = 1e7
    audio.addEventListener('timeupdate', function settle() {
      audio.removeEventListener('timeupdate', settle)
      duration.value = Number.isFinite(audio.duration) ? audio.duration : 0
      audio.currentTime = 0
    })
  }
})
audio.addEventListener('durationchange', () => Number.isFinite(audio.duration) && (duration.value = audio.duration))
audio.addEventListener('timeupdate', () => duration.value && (current.value = audio.currentTime))
audio.addEventListener('ended', () => {
  playing.value = false
  current.value = 0
})
audio.addEventListener('pause', () => (playing.value = false))
audio.addEventListener('play', () => (playing.value = true))

function toggle(): void {
  if (playing.value) audio.pause()
  else {
    // One voice message at a time.
    window.dispatchEvent(new CustomEvent('chat-audio-play', { detail: audio }))
    audio.play().catch(() => {})
  }
}
function onOther(e: Event): void {
  if ((e as CustomEvent).detail !== audio) audio.pause()
}
window.addEventListener('chat-audio-play', onOther)
onBeforeUnmount(() => {
  audio.pause()
  window.removeEventListener('chat-audio-play', onOther)
})

const progress = computed(() => (duration.value ? (current.value / duration.value) * 100 : 0))
function seek(e: MouseEvent): void {
  const bar = e.currentTarget as HTMLElement
  const ratio = Math.min(1, Math.max(0, (e.clientX - bar.getBoundingClientRect().left) / bar.clientWidth))
  if (duration.value) audio.currentTime = ratio * duration.value
}
const fmt = (s: number) => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`
/** Fixed pseudo-waveform from the URL, so each message has its own shape. */
const bars = computed(() => {
  let h = 7
  return Array.from({ length: 28 }, (_, i) => {
    h = (h * 31 + props.src.charCodeAt(i % props.src.length)) % 997
    return 30 + (h % 70)
  })
})
</script>

<template>
  <div class="voice" :class="{ 'voice--mine': mine }">
    <button type="button" class="voice__btn" :aria-label="playing ? 'pause' : 'play'" @click="toggle">
      <el-icon :size="22"><VideoPause v-if="playing" /><VideoPlay v-else /></el-icon>
    </button>
    <div class="voice__main">
      <div class="voice__wave" @click="seek">
        <i v-for="(b, i) in bars" :key="i" :style="{ height: `${b}%` }" :class="{ on: (i / bars.length) * 100 < progress }" />
      </div>
      <span class="voice__time">{{ fmt(playing || current ? current : duration) }}</span>
    </div>
  </div>
</template>

<style scoped>
.voice {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 250px;
  max-width: 100%;
}
.voice__btn {
  display: grid;
  flex: none;
  place-items: center;
  width: 40px;
  height: 40px;
  border: 0;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  cursor: pointer;
}
.voice--mine .voice__btn {
  background: #fff;
  color: var(--el-color-primary);
}
.voice__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.voice__wave {
  display: flex;
  align-items: center;
  gap: 2px;
  height: 26px;
  cursor: pointer;
}
.voice__wave i {
  flex: 1;
  min-height: 3px;
  border-radius: 2px;
  background: color-mix(in srgb, var(--el-color-primary) 30%, transparent);
}
.voice__wave i.on {
  background: var(--el-color-primary);
}
.voice--mine .voice__wave i {
  background: rgb(255 255 255 / 0.4);
}
.voice--mine .voice__wave i.on {
  background: #fff;
}
.voice__time {
  font-size: 11.5px;
  opacity: 0.75;
}
</style>
