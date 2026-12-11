import { onBeforeUnmount, ref } from 'vue'

/** Formats the browser can record and the API accepts (webm/ogg/mp4 audio). */
const TYPES = [
  { mime: 'audio/webm;codecs=opus', ext: 'webm' },
  { mime: 'audio/webm', ext: 'webm' },
  { mime: 'audio/ogg;codecs=opus', ext: 'ogg' },
  { mime: 'audio/mp4', ext: 'm4a' },
]
export const MAX_SECONDS = 300

export type RecorderError = 'unsupported' | 'denied' | 'failed'

/**
 * Records a voice message from the microphone: `start()`, then `stop()` gives
 * the file (or `cancel()` throws it away). `level` (0..1) drives a live meter.
 * Stops on its own after MAX_SECONDS.
 */
export function useVoiceRecorder(onLimit?: () => void) {
  const recording = ref(false)
  const seconds = ref(0)
  const level = ref(0)
  const supported = typeof window !== 'undefined' && !!navigator.mediaDevices?.getUserMedia && typeof MediaRecorder !== 'undefined'

  let stream: MediaStream | null = null
  let recorder: MediaRecorder | null = null
  let chunks: Blob[] = []
  let format = TYPES[0]!
  let timer: ReturnType<typeof setInterval> | undefined
  let raf = 0
  let audioCtx: AudioContext | null = null
  let finish: ((file: File | null) => void) | null = null

  function cleanup(): void {
    clearInterval(timer)
    cancelAnimationFrame(raf)
    stream?.getTracks().forEach((t) => t.stop())
    audioCtx?.close().catch(() => {})
    stream = null
    recorder = null
    audioCtx = null
    recording.value = false
    level.value = 0
  }

  async function start(): Promise<RecorderError | null> {
    if (!supported) return 'unsupported'
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    } catch {
      return 'denied'
    }
    format = TYPES.find((t) => MediaRecorder.isTypeSupported(t.mime)) ?? TYPES[0]!
    try {
      recorder = new MediaRecorder(stream, { mimeType: format.mime })
    } catch {
      cleanup()
      return 'failed'
    }
    chunks = []
    recorder.ondataavailable = (e) => e.data.size && chunks.push(e.data)
    recorder.onstop = () => {
      const blob = new Blob(chunks, { type: format.mime.split(';')[0] })
      const file = blob.size ? new File([blob], `voice-${Date.now()}.${format.ext}`, { type: blob.type }) : null
      const done = finish
      finish = null
      cleanup()
      done?.(file)
    }
    recorder.start(250)
    recording.value = true
    seconds.value = 0
    timer = setInterval(() => {
      seconds.value++
      if (seconds.value >= MAX_SECONDS) onLimit?.()
    }, 1000)
    meter(stream)
    return null
  }

  /** A rough loudness for the live bars. */
  function meter(s: MediaStream): void {
    try {
      audioCtx = new AudioContext()
      const analyser = audioCtx.createAnalyser()
      analyser.fftSize = 256
      audioCtx.createMediaStreamSource(s).connect(analyser)
      const data = new Uint8Array(analyser.frequencyBinCount)
      const tick = () => {
        analyser.getByteTimeDomainData(data)
        let peak = 0
        for (const v of data) peak = Math.max(peak, Math.abs(v - 128))
        level.value = Math.min(1, peak / 64)
        raf = requestAnimationFrame(tick)
      }
      tick()
    } catch {
      // no meter — recording still works
    }
  }

  /** Ends the recording and resolves with the file (null if nothing was captured). */
  function stop(): Promise<File | null> {
    return new Promise((resolve) => {
      if (!recorder || recorder.state === 'inactive') {
        cleanup()
        resolve(null)
        return
      }
      finish = resolve
      recorder.stop()
    })
  }

  function cancel(): void {
    finish = null
    if (recorder && recorder.state !== 'inactive') {
      recorder.onstop = null
      recorder.stop()
    }
    cleanup()
  }

  onBeforeUnmount(cancel)

  return { supported, recording, seconds, level, start, stop, cancel }
}
