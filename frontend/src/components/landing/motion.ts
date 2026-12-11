import { onBeforeUnmount, onMounted, ref, type Directive, type Ref } from 'vue'

/**
 * Scroll motion for the landing page, without an animation library:
 * `v-reveal` fades an element in once it enters the viewport, and
 * `useCountUp` runs a number from 0 when its element shows up.
 * Both respect `prefers-reduced-motion` (the CSS skips the transition,
 * the counter jumps straight to the final value).
 */

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

let observer: IntersectionObserver | null = null

function revealObserver(): IntersectionObserver {
  observer ??= new IntersectionObserver(
    (entries) => {
      for (const e of entries) {
        if (!e.isIntersecting) continue
        e.target.classList.add('is-in')
        observer!.unobserve(e.target)
      }
    },
    { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
  )
  return observer
}

/** `v-reveal` or `v-reveal="120"` (delay in ms); the look lives in landing.css (`.reveal`). */
export const vReveal: Directive<HTMLElement, number | undefined> = {
  mounted(el, { value }) {
    el.classList.add('reveal')
    if (value) el.style.setProperty('--reveal-delay', `${value}ms`)
    revealObserver().observe(el)
  },
  unmounted(el) {
    observer?.unobserve(el)
  },
}

export function useCountUp(target: number, duration = 1600): { el: Ref<HTMLElement | null>; value: Ref<number> } {
  const el = ref<HTMLElement | null>(null)
  const value = ref(0)
  let io: IntersectionObserver | null = null
  let frame = 0

  function run() {
    if (reduced()) {
      value.value = target
      return
    }
    const start = performance.now()
    const tick = (now: number) => {
      const t = Math.min(1, (now - start) / duration)
      value.value = Math.round(target * (1 - Math.pow(1 - t, 4)))
      if (t < 1) frame = requestAnimationFrame(tick)
    }
    frame = requestAnimationFrame(tick)
  }

  onMounted(() => {
    if (!el.value) return
    io = new IntersectionObserver(
      ([e]) => {
        if (!e?.isIntersecting) return
        io?.disconnect()
        run()
      },
      { threshold: 0.4 },
    )
    io.observe(el.value)
  })
  onBeforeUnmount(() => {
    io?.disconnect()
    cancelAnimationFrame(frame)
  })

  return { el, value }
}

/** Page scroll offset, throttled to one update per frame. */
export function useScrollY(): Ref<number> {
  const y = ref(0)
  let frame = 0
  const onScroll = () => {
    if (frame) return
    frame = requestAnimationFrame(() => {
      frame = 0
      y.value = window.scrollY
    })
  }
  onMounted(() => {
    y.value = window.scrollY
    window.addEventListener('scroll', onScroll, { passive: true })
  })
  onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll)
    cancelAnimationFrame(frame)
  })
  return y
}

/**
 * `v-tilt`: the card leans toward the pointer and exposes the pointer
 * position as --mx / --my (for a spotlight). Mouse only — touch screens
 * and reduced motion keep the card flat.
 */
const tiltOff = new WeakMap<HTMLElement, () => void>()

export const vTilt: Directive<HTMLElement, number | undefined> = {
  mounted(el, { value }) {
    if (reduced() || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return
    const max = value ?? 6
    const move = (e: PointerEvent) => {
      const r = el.getBoundingClientRect()
      const x = (e.clientX - r.left) / r.width
      const y = (e.clientY - r.top) / r.height
      el.style.setProperty('--mx', `${x * 100}%`)
      el.style.setProperty('--my', `${y * 100}%`)
      el.style.setProperty('--ry', `${(x - 0.5) * max * 2}deg`)
      el.style.setProperty('--rx', `${(0.5 - y) * max * 2}deg`)
    }
    const leave = () => {
      el.style.setProperty('--rx', '0deg')
      el.style.setProperty('--ry', '0deg')
    }
    el.addEventListener('pointermove', move)
    el.addEventListener('pointerleave', leave)
    tiltOff.set(el, () => {
      el.removeEventListener('pointermove', move)
      el.removeEventListener('pointerleave', leave)
    })
  },
  unmounted(el) {
    tiltOff.get(el)?.()
  },
}

/**
 * Cycles 0..count-1 every `ms`, pausable (hover) and restartable (click).
 * With `autostart: false` it waits for `go()` (e.g. when its section scrolls in).
 */
export function useCycle(count: number, ms: number, { autostart = true } = {}) {
  const index = ref(0)
  const paused = ref(false)
  let timer = 0
  const start = () => {
    window.clearInterval(timer)
    timer = window.setInterval(() => {
      if (!paused.value) index.value = (index.value + 1) % count
    }, ms)
  }
  const go = (i: number) => {
    index.value = i
    start()
  }
  onMounted(() => autostart && start())
  onBeforeUnmount(() => window.clearInterval(timer))
  return { index, paused, go }
}
