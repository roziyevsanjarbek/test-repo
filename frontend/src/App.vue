<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import uzUz from 'element-plus/es/locale/lang/uz-uz'
import ru from 'element-plus/es/locale/lang/ru'
import en from 'element-plus/es/locale/lang/en'

const { locale } = useI18n()

// Element Plus has no Uzbek Cyrillic pack, so it falls back to Latin.
const elementLocale = computed(() => {
  if (locale.value === 'ru') return ru
  if (locale.value === 'en') return en
  return uzUz
})
</script>

<template>
  <el-config-provider :locale="elementLocale">
    <router-view />
  </el-config-provider>
</template>
