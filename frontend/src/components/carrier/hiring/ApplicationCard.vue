<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { VacancyApplication } from '@/types/carrier'
import { formatDate } from '@/utils/date'
import { initials } from '@/utils/carrier'

/** One candidate on the hiring board. */
const props = defineProps<{ application: VacancyApplication; draggable?: boolean }>()
defineEmits<{ open: [id: number] }>()

const { t } = useI18n()
const a = computed(() => props.application)

const avatar = computed(() => a.value.avatar?.url || a.value.driver?.avatar?.url || null)
const licenses = computed(() => a.value.driver?.resume?.license_categories ?? [])
const experience = computed(() => a.value.driver?.resume?.experience_years)

/** Time in the current stage: "5 h" / "3 d". */
const inStage = computed(() => {
  const since = a.value.status_changed_at || a.value.applied_at || a.value.created_at
  const hours = Math.max(0, Math.floor((Date.now() - new Date(since.replace(' ', 'T')).getTime()) / 3600000))
  return hours < 24 ? t('carrier.hiring.age.hours', { n: hours }) : t('carrier.hiring.age.days', { n: Math.floor(hours / 24) })
})
const showAge = computed(() => !!a.value.stage_deadline_at)

const match = computed(() => a.value.match?.score ?? null)
const matchTone = computed(() => (match.value == null ? '' : match.value >= 80 ? 'hi' : match.value >= 55 ? 'mid' : 'lo'))

const docs = computed(() => a.value.documents_summary)
const interviewAt = computed(() => {
  const at = a.value.interview?.at
  return at ? `${formatDate(at)} · ${at.slice(11, 16)}` : null
})
</script>

<template>
  <article
    class="card"
    :class="{ 'card--late': a.is_late }"
    :draggable="draggable"
    tabindex="0"
    @click="$emit('open', a.id)"
    @keydown.enter="$emit('open', a.id)"
  >
    <header class="top">
      <span class="avatar">
        <img v-if="avatar" :src="avatar" alt="" />
        <template v-else>{{ initials(a.driver?.fio) }}</template>
      </span>
      <div class="who">
        <b class="name">{{ a.driver?.fio || $t('carrier.application.no_name') }}</b>
        <span class="vac">{{ a.vacancy?.title }}</span>
      </div>
    </header>

    <div class="chips">
      <span v-for="l in licenses" :key="l" class="chip chip--lic">{{ l }}</span>
      <span v-if="experience != null" class="chip">{{ $t('carrier.application.experience', { n: experience }) }}</span>
      <el-tooltip v-if="match != null" :content="$t('carrier.hiring.match_hint')">
        <span class="chip match" :class="`match--${matchTone}`">{{ $t('carrier.hiring.match', { n: match }) }}</span>
      </el-tooltip>
    </div>

    <p v-if="a.status === 'interview' && interviewAt" class="info">📅 {{ interviewAt }}</p>
    <div v-if="a.status === 'documents' && docs && docs.total" class="docs">
      <div class="docs__line">
        <span>{{ $t('carrier.hiring.card.documents', { ok: docs.approved, total: docs.total }) }}</span>
        <span v-if="docs.to_review" class="flag">{{ $t('carrier.hiring.card.to_review', { n: docs.to_review }) }}</span>
      </div>
      <div class="bar"><i :style="{ width: `${(docs.approved / docs.total) * 100}%` }" /></div>
    </div>
    <p v-if="a.status === 'offer'" class="info">
      {{ a.offer?.is_expired ? $t('carrier.hiring.card.offer_expired') : $t('carrier.hiring.card.offer_waiting') }}
    </p>
    <p v-if="(a.status === 'rejected' || a.status === 'withdrawn') && a.rejection_reason" class="reason">{{ a.rejection_reason }}</p>

    <footer class="foot">
      <span v-if="a.driver?.rating" class="rating">★ {{ a.driver.rating }}</span>
      <span class="spacer" />
      <el-tooltip v-if="showAge" :content="$t('carrier.hiring.card.deadline', { date: formatDate(a.stage_deadline_at!) })">
        <span class="age" :class="{ 'age--late': a.is_late }">{{ inStage }}</span>
      </el-tooltip>
    </footer>
  </article>
</template>

<style scoped>
/* CRM: a surface card inside the board's nested column well. */
.card {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--surface);
  cursor: pointer;
  text-align: left;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.card[draggable='true'] {
  cursor: grab;
}
.card:hover,
.card:focus-visible {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
  outline: none;
}
.card--late {
  border-left: 3px solid var(--tone-red-ico-fg);
}
.top {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 34px;
  height: 34px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 12px var(--font-sans);
}
.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.who {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.name {
  font-size: 13px;
  font-weight: 500;
  line-height: 1.3;
  color: var(--text);
}
html.dark .name {
  color: #fff;
}
.vac {
  overflow: hidden;
  color: var(--text-muted);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.chip {
  padding: 1px 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 500;
  line-height: 18px;
}
.chip--lic {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
  font-weight: 600;
}
.match {
  font-variant-numeric: tabular-nums;
}
.match--hi {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.match--mid {
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.match--lo {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
.info {
  margin: 0;
  padding: 3px 8px;
  border-radius: 6px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
  color: var(--accent-text);
  font-size: 12px;
  font-weight: 500;
}
.reason {
  margin: 0;
  color: var(--text-muted);
  font-size: 12px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.docs__line {
  display: flex;
  justify-content: space-between;
  gap: 6px;
  margin-bottom: 4px;
  color: var(--text-muted);
  font-size: 12px;
}
.flag {
  padding: 0 6px;
  border-radius: 6px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 11px;
  font-weight: 600;
}
.bar {
  height: 6px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--track);
}
.bar i {
  display: block;
  height: 100%;
  border-radius: 999px;
  background: var(--chart-1);
}
.foot {
  display: flex;
  align-items: center;
  gap: 6px;
  color: var(--text-muted);
  font-size: 12px;
}
.rating {
  color: var(--status-warn);
  font-weight: 500;
}
.spacer {
  flex: 1;
}
.age {
  padding: 1px 6px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 11px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
}
.age--late {
  background: var(--tone-red-bg);
  color: var(--tone-red-fg);
}
</style>
