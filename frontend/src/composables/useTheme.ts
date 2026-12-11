import { computed, ref } from 'vue'

type Theme = 'light' | 'dark'

const THEME_KEY = 'izi.theme'
const theme = ref<Theme>('light')

function apply(value: Theme): void {
  theme.value = value
  document.documentElement.classList.toggle('dark', value === 'dark')
}

function saved(): Theme | null {
  try {
    const value = localStorage.getItem(THEME_KEY)
    return value === 'light' || value === 'dark' ? value : null
  } catch {
    return null
  }
}

/** Uses the saved choice, otherwise follows the operating system. */
export function initTheme(): void {
  apply(saved() ?? (window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'))
}

/** A panel's own default for users who never picked a theme; a saved choice still wins. */
export function preferTheme(value: Theme): void {
  apply(saved() ?? value)
}

export function useTheme() {
  function toggle(): void {
    const next: Theme = theme.value === 'dark' ? 'light' : 'dark'
    apply(next)
    try {
      localStorage.setItem(THEME_KEY, next)
    } catch {
      // ignore
    }
  }

  return { isDark: computed(() => theme.value === 'dark'), toggle }
}
