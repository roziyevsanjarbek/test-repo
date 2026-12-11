<script setup lang="ts">
const accepted = defineModel<boolean>({ required: true })
/** The policy being agreed to (carriers have their own once IziCarrier's admins publish it). */
withDefaults(defineProps<{ href?: string }>(), { href: '/privacy-policy' })
</script>

<template>
  <el-checkbox v-model="accepted">
    <i18n-t keypath="auth.register.privacy" tag="span">
      <template #link>
        <a :href="href" target="_blank" rel="noopener">{{ $t('auth.register.privacy_link') }}</a>
      </template>
    </i18n-t>
  </el-checkbox>
</template>
