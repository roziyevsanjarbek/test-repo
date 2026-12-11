import type { Role } from '@/types/auth'

/** The landing photo each auth page leans on, framed for a tall side panel or a short banner. */
export const BRAND_PHOTOS: Record<Role, { src: string; position: string; mirror?: boolean }> = {
  carrier: { src: '/landing/mountains.webp', position: '74% 50%' },
  // The hero truck faces left; mirrored it sits on the right like on the landing page.
  admin: { src: '/landing/hero.webp', position: '62% 55%', mirror: true },
  carrier_admin: { src: '/landing/hero.webp', position: '62% 55%', mirror: true },
}
