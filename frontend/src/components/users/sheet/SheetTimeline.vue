<script setup lang="ts">
import { computed } from 'vue'
import { formatDate, formatRelative } from '@/utils/date'

/** One line of a record's timeline, already in words. */
export interface TimelineRow {
  at: string
  text: string
  tone: 'green' | 'red' | 'blue' | 'grey'
  meta?: string | null
  note?: string | null
  by?: string | null
}

/** A record sheet's "History" section: events grouped by day, newest first. */
const props = defineProps<{ rows: TimelineRow[]; loading: boolean; error: string; title: string; empty: string }>()

const clock = (at: string) => new Date(at).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit', hour12: false })
/** "20 minutes ago" only while it says more than the clock does. */
const recent = (at: string) => {
  const ago = Date.now() - new Date(at).getTime()
  return ago >= 0 && ago < 86_400_000
}
/** The day heading shown above the first event of each day. */
const days = computed(() => props.rows.map((r) => formatDate(r.at)))
const newDay = (i: number) => i === 0 || days.value[i] !== days.value[i - 1]
</script>

<template>
  <section class="rs-card">
    <h3>{{ title }}</h3>
    <el-skeleton v-if="loading && !rows.length" :rows="6" animated />
    <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false" />
    <p v-else-if="!rows.length" class="rs-muted">{{ empty }}</p>

    <ol v-else class="tl">
      <template v-for="(e, i) in rows" :key="i">
        <li v-if="newDay(i)" class="tl__day">{{ days[i] }}</li>
        <li class="tl__item">
          <i class="tl__dot" :class="`tl__dot--${e.tone}`" />
          <div class="tl__body">
            <p class="tl__text">{{ e.text }}</p>
            <p v-if="e.meta" class="tl__meta">{{ e.meta }}</p>
            <p v-if="e.note" class="tl__note">{{ e.note }}</p>
            <p class="tl__meta">
              <span :title="formatDate(e.at, true)">{{ clock(e.at) }}<template v-if="recent(e.at)"> · {{ formatRelative(e.at) }}</template></span>
              <span v-if="e.by"> · {{ $t('users.sheet.history.by', { name: e.by }) }}</span>
            </p>
          </div>
        </li>
      </template>
    </ol>
  </section>
</template>

<style scoped>
.tl {
  position: relative;
  margin: 0;
  padding: 0;
  list-style: none;
}
.tl__day {
  margin: 14px 0 8px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.tl__day:first-child {
  margin-top: 0;
}
.tl__item {
  position: relative;
  display: flex;
  gap: 14px;
  padding: 0 0 14px 2px;
}
.tl__item::before {
  content: '';
  position: absolute;
  top: 14px;
  bottom: -2px;
  left: 6px;
  width: 1px;
  background: var(--border);
}
.tl__item:last-child::before,
.tl__item:has(+ .tl__day)::before {
  display: none;
}
.tl__dot {
  position: relative;
  flex-shrink: 0;
  width: 10px;
  height: 10px;
  margin-top: 5px;
  border-radius: 50%;
  box-shadow: 0 0 0 3px var(--surface);
}
.tl__dot--green {
  background: #12a160;
}
.tl__dot--red {
  background: #d92d20;
}
.tl__dot--blue {
  background: #2f6fde;
}
.tl__dot--grey {
  background: var(--border-strong);
}
.tl__body {
  min-width: 0;
}
.tl__body p {
  margin: 0;
}
.tl__text {
  font-size: 14px;
  font-weight: 550;
}
.tl__note {
  margin-top: 3px !important;
  font-size: 13px;
  color: var(--el-color-danger);
}
.tl__meta {
  margin-top: 2px !important;
  font-size: 12.5px;
  color: var(--text-muted);
}
</style>
