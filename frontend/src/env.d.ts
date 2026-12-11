/// <reference types="vite/client" />

interface ImportMetaEnv {
  readonly VITE_API_URL?: string
  readonly VITE_BACKEND_URL?: string
  readonly VITE_PUSHER_APP_KEY?: string
  readonly VITE_PUSHER_APP_CLUSTER?: string
  /** Maps JavaScript API key; restrict it to the panel's domains in Google Cloud. */
  readonly VITE_GOOGLE_MAPS_API_KEY?: string
  /** Map ID for advanced markers; falls back to Google's DEMO_MAP_ID. */
  readonly VITE_GOOGLE_MAPS_MAP_ID?: string
}
