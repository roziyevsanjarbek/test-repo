import { onBeforeUnmount } from 'vue'

const CLASS = 'theme-brand'
let users = 0

/**
 * Puts the brand theme (styles/brand-theme.css) on <html> while the calling
 * component is mounted — on <html> so teleported popups get it too. Counted,
 * because the next page mounts before the previous one unmounts (sign-in →
 * admin panel) and must not lose the class to the old page's cleanup.
 */
export function useBrandTheme(): void {
  users++
  document.documentElement.classList.add(CLASS)
  onBeforeUnmount(() => {
    users = Math.max(0, users - 1)
    if (!users) document.documentElement.classList.remove(CLASS)
  })
}
