import { createApp } from 'vue'
import { createPinia } from 'pinia'
import ElementPlus from 'element-plus'
import '@fontsource-variable/inter'
import '@fontsource-variable/manrope'
import '@fontsource-variable/instrument-sans'
import '@fontsource-variable/geist'
import '@fontsource-variable/geist-mono'
import 'element-plus/dist/index.css'
import 'element-plus/theme-chalk/dark/css-vars.css'
import './styles/main.css'
import './styles/crm-theme.css'
import './styles/brand-theme.css'
import './styles/admin-live.css'
import './styles/cabinet-brand.css'

import App from './App.vue'
import { router } from './router'
import { i18n } from './i18n'
import { installSessionExpiry } from './api/session'
import { initTheme } from './composables/useTheme'

initTheme()

const app = createApp(App).use(createPinia()).use(i18n).use(router).use(ElementPlus)
installSessionExpiry(router)
app.mount('#app')
