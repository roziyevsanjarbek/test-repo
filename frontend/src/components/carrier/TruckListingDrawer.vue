<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ArrowLeft, ArrowRight, Close, CopyDocument, Document, Phone, VideoPlay } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { useI18n } from 'vue-i18n'
import ChatButton from '@/components/chat/ChatButton.vue'
import StarRating from '@/components/carrier/StarRating.vue'
import TruckCard from '@/components/carrier/TruckCard.vue'
import { truckMarketApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { useAuthStore } from '@/stores/auth'
import type { TruckDetailBlock, TruckListing } from '@/types/carrier'
import type { ChatParticipantType } from '@/types/chat'
import { formatDate, formatMoney } from '@/utils/date'
import { DETAIL_BLOCKS, DETAIL_LISTS, detailRows, detailValue, truckPlace } from '@/utils/truckMarket'

/**
 * A truck for sale in full: gallery, facts, technical blocks, documents and
 * the seller. `owner` loads our own listing (all documents, no phone card);
 * otherwise the public detail, which carries the seller's phone.
 */
const props = defineProps<{ id: number | null; owner?: boolean }>()
const emit = defineEmits<{ close: []; open: [id: number] }>()

const { t } = useI18n()
const auth = useAuthStore()
/** Our own listing has nobody to write to. */
const sellerIsMe = computed(() => listing.value?.seller.type === 'carrier' && listing.value.seller.id === auth.user('carrier')?.id)

const listing = ref<TruckListing | null>(null)
const similar = ref<TruckListing[]>([])
const loading = ref(false)
const error = ref('')
const shot = ref(0)
const phoneShown = ref(false)

async function load(id: number): Promise<void> {
  loading.value = true
  error.value = ''
  shot.value = 0
  phoneShown.value = false
  similar.value = []
  try {
    listing.value = props.owner ? await truckMarketApi.show(id) : await truckMarketApi.publicShow(id)
    if (!props.owner) truckMarketApi.similar(id).then((s) => (similar.value = s)).catch(() => {})
  } catch (e) {
    listing.value = null
    const parsed = parseApiError(e)
    error.value = tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => id !== null && load(id),
  { immediate: true },
)
defineExpose({ reload: () => listing.value && load(listing.value.id), listing })

const media = computed(() => listing.value?.media ?? [])
const current = computed(() => media.value[shot.value] ?? null)
const step = (d: number) => (shot.value = (shot.value + d + media.value.length) % media.value.length)

const facts = computed(() => {
  const l = listing.value
  if (!l) return []
  return [
    { k: 'transport_type', v: l.transport_type?.name },
    { k: 'year', v: l.year_commissioned ? `${l.year_manufactured} (${t('carrier.truck.commissioned', { y: l.year_commissioned })})` : l.year_manufactured },
    { k: 'mileage', v: `${formatMoney(l.mileage_km)} km` },
    { k: 'mileage_status', v: l.mileage_status ? t(`carrier.truck.mileage_statuses.${l.mileage_status}`) : null },
    { k: 'location', v: truckPlace(l) },
    { k: 'vin', v: l.vin ? `${l.vin}${l.vin_verified ? ' ✓' : ''}` : null },
    { k: 'plate', v: l.plate_number ?? (l.plate_hidden ? t('carrier.truck.plate_hidden') : null) },
    { k: 'service_history', v: l.service_history_exists ? t(`carrier.truck.values.${l.service_history_exists}`) : null },
    { k: 'had_accident', v: l.had_accident_quick ? t(`carrier.truck.values.${l.had_accident_quick}`) : null },
    { k: 'published', v: l.published_at ? formatDate(l.published_at) : null },
  ].filter((f) => f.v != null && f.v !== '')
})

const conditions = computed(() => {
  const l = listing.value
  if (!l) return []
  return (['engine_condition_quick', 'transmission_condition_quick', 'tires_condition_quick'] as const)
    .filter((k) => l[k])
    .map((k) => ({ k, v: l[k]! }))
})

const terms = computed(() => {
  const l = listing.value
  if (!l) return []
  return (['barter_allowed', 'credit_allowed', 'installment_allowed'] as const).filter((k) => l[k])
})

/** Filled single blocks (cabin is shown as feature chips instead). */
const blocks = computed(() =>
  DETAIL_BLOCKS.filter((b) => b !== 'cabin')
    .map((b) => ({ key: b, rows: detailRows(listing.value?.details?.[b] ?? null) }))
    .filter((b) => b.rows.length),
)
const cabinFeatures = computed(() => {
  const c = listing.value?.details?.cabin
  if (!c) return []
  return Object.entries(c)
    .filter(([k, v]) => v === true && k !== 'id')
    .map(([k]) => k)
})
const cabinCondition = computed(() => detailValue('condition_rating', listing.value?.details?.cabin?.condition_rating ?? null))
const lists = computed(() =>
  DETAIL_LISTS.map((key) => ({ key, items: (listing.value?.details?.[key] ?? []) as TruckDetailBlock[] })).filter((l) => l.items.length),
)
const hasDetails = computed(() => blocks.value.length || cabinFeatures.value.length || cabinCondition.value || lists.value.length)

/** A list row as one line: its fields' values joined. */
const listLine = (item: TruckDetailBlock) =>
  Object.entries(item)
    .filter(([k]) => k !== 'id')
    .map(([k, v]) => (k === 'quantity' ? (Number(v) > 1 ? `×${v}` : null) : k === 'is_new' ? (v ? t('carrier.truck.fields.is_new') : null) : detailValue(k, v)))
    .filter(Boolean)
    .join(' · ')

async function copyPhone(phone: string): Promise<void> {
  await navigator.clipboard?.writeText(phone).catch(() => {})
  ElMessage.success(t('carrier.truck.phone_copied'))
}
</script>

<template>
  <el-drawer :model-value="id !== null" size="960px" :with-header="false" class="truck-drawer" @close="emit('close')">
    <div class="drawer">
      <el-skeleton v-if="loading && !listing" :rows="12" animated class="pad" />
      <el-result v-else-if="error" icon="warning" :title="error" />

      <template v-else-if="listing">
        <header class="head">
          <div class="head__main">
            <slot name="status" :listing="listing" />
            <h2 class="title">{{ listing.brand }} {{ listing.model }}, {{ listing.year_manufactured }}</h2>
            <p class="sub">{{ [listing.transport_type?.name, `${formatMoney(listing.mileage_km)} km`, truckPlace(listing)].filter(Boolean).join(' · ') }}</p>
          </div>
          <div class="price">
            <b>{{ formatMoney(listing.price, listing.currency?.code) }}</b>
            <span>{{ listing.price_type ? $t(`carrier.truck.price_types.${listing.price_type}`) : '' }}</span>
          </div>
          <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
        </header>

        <div class="body">
          <slot name="top" :listing="listing" />

          <div class="layout">
            <div class="main">
              <!-- gallery -->
              <section class="gallery">
                <div class="stage">
                  <template v-if="current">
                    <video v-if="current.media_type === 'video'" :key="current.id" :src="current.url ?? undefined" controls preload="metadata" />
                    <img v-else :src="current.url ?? undefined" :alt="$t(`carrier.truck.media_categories.${current.category}`)" />
                    <span class="stage__tag">{{ $t(`carrier.truck.media_categories.${current.category}`) }}</span>
                    <template v-if="media.length > 1">
                      <button type="button" class="stage__nav stage__nav--prev" @click="step(-1)"><el-icon><ArrowLeft /></el-icon></button>
                      <button type="button" class="stage__nav stage__nav--next" @click="step(1)"><el-icon><ArrowRight /></el-icon></button>
                    </template>
                  </template>
                  <div v-else class="stage__empty">{{ $t('carrier.truck.no_photos') }}</div>
                </div>
                <div v-if="media.length > 1" class="thumbs">
                  <button v-for="(m, i) in media" :key="m.id" type="button" class="thumb" :class="{ 'thumb--on': i === shot }" @click="shot = i">
                    <img v-if="m.media_type === 'photo'" :src="m.url ?? undefined" alt="" loading="lazy" />
                    <span v-else class="thumb__video"><el-icon :size="20"><VideoPlay /></el-icon></span>
                  </button>
                </div>
              </section>

              <section class="section">
                <h3>{{ $t('carrier.truck.drawer.facts') }}</h3>
                <dl class="grid">
                  <div v-for="f in facts" :key="f.k"><dt>{{ $t(`carrier.truck.drawer.f.${f.k}`) }}</dt><dd>{{ f.v }}</dd></div>
                </dl>
              </section>

              <section v-if="conditions.length" class="section">
                <h3>{{ $t('carrier.truck.drawer.condition') }}</h3>
                <div class="conds">
                  <div v-for="c in conditions" :key="c.k" class="cond" :class="`cond--${c.v}`">
                    <span>{{ $t(`carrier.truck.drawer.f.${c.k}`) }}</span>
                    <b>{{ $t(`carrier.truck.values.${c.v}`) }}</b>
                  </div>
                </div>
              </section>

              <section v-if="hasDetails" class="section">
                <h3>{{ $t('carrier.truck.drawer.technical') }}</h3>
                <el-collapse class="tech">
                  <el-collapse-item v-for="b in blocks" :key="b.key" :name="b.key" :title="$t(`carrier.truck.blocks.${b.key}`)">
                    <dl class="grid grid--tight">
                      <div v-for="r in b.rows" :key="r.label"><dt>{{ r.label }}</dt><dd>{{ r.value }}</dd></div>
                    </dl>
                  </el-collapse-item>
                  <el-collapse-item v-if="cabinFeatures.length || cabinCondition" name="cabin" :title="$t('carrier.truck.blocks.cabin')">
                    <p v-if="cabinCondition" class="cabin-cond">{{ $t('carrier.truck.fields.condition_rating') }}: <b>{{ cabinCondition }}</b></p>
                    <div class="features">
                      <span v-for="f in cabinFeatures" :key="f" class="feature">✓ {{ $t(`carrier.truck.fields.${f}`) }}</span>
                    </div>
                  </el-collapse-item>
                  <el-collapse-item v-for="l in lists" :key="l.key" :name="l.key">
                    <template #title>{{ $t(`carrier.truck.blocks.${l.key}`) }} <span class="count">{{ l.items.length }}</span></template>
                    <ul class="rows">
                      <li v-for="(item, i) in l.items" :key="i">{{ listLine(item) }}</li>
                    </ul>
                  </el-collapse-item>
                </el-collapse>
              </section>

              <section v-if="listing.documents?.length" class="section">
                <h3>{{ $t('carrier.truck.drawer.documents') }}</h3>
                <div class="docs">
                  <a
                    v-for="d in listing.documents"
                    :key="d.id"
                    class="doc"
                    :href="(owner ? d.original_file_url : d.file_url) ?? undefined"
                    target="_blank"
                    rel="noopener"
                  >
                    <el-icon :size="18"><Document /></el-icon>
                    <span>{{ $t(`carrier.truck.doc_types.${d.doc_type}`) }}</span>
                    <em v-if="owner" :class="{ ok: d.is_redacted }">{{ d.is_redacted ? $t('carrier.truck.doc_checked') : $t('carrier.truck.doc_pending') }}</em>
                  </a>
                </div>
              </section>
            </div>

            <aside class="side">
              <slot name="side" :listing="listing">
                <section class="seller">
                  <span class="seller__label">{{ $t(`carrier.truck.seller_types.${listing.seller.type}`) }}</span>
                  <b class="seller__name">{{ listing.seller.name ?? '—' }}</b>
                  <div v-if="listing.seller.rating_count" class="seller__rating">
                    <StarRating :value="listing.seller.rating ?? 0" />
                    <span>{{ listing.seller.rating?.toFixed(1) }} · {{ $t('carrier.truck.reviews', { n: listing.seller.rating_count }) }}</span>
                  </div>
                  <template v-if="listing.contact_phone">
                    <a v-if="phoneShown" class="phone" :href="`tel:${listing.contact_phone}`">{{ listing.contact_phone }}</a>
                    <div class="seller__btns">
                      <el-button v-if="!phoneShown" type="primary" size="large" :icon="Phone" @click="phoneShown = true">{{ $t('carrier.truck.show_phone') }}</el-button>
                      <el-button v-else size="large" :icon="CopyDocument" @click="copyPhone(listing.contact_phone)">{{ $t('carrier.truck.copy_phone') }}</el-button>
                    </div>
                  </template>
                  <ChatButton v-if="!sellerIsMe" :type="listing.seller.type as ChatParticipantType" :id="listing.seller.id" class="seller__chat" />
                </section>
              </slot>
              <section class="score">
                <div class="score__row">
                  <span>{{ $t('carrier.truck.trust') }}</span>
                  <b>{{ listing.trust_score ?? 0 }}/100</b>
                </div>
                <el-progress :percentage="listing.trust_score ?? 0" :show-text="false" :stroke-width="6" color="var(--chart-2)" />
                <div class="score__row">
                  <span>{{ $t('carrier.truck.completeness') }}</span>
                  <b>{{ listing.completeness_percent }}%</b>
                </div>
                <el-progress :percentage="listing.completeness_percent" :show-text="false" :stroke-width="6" color="var(--chart-1)" />
                <div v-if="terms.length" class="terms">
                  <span v-for="k in terms" :key="k" class="feature">✓ {{ $t(`carrier.truck.terms.${k}`) }}</span>
                </div>
              </section>
            </aside>
          </div>

          <section v-if="similar.length" class="section">
            <h3>{{ $t('carrier.truck.drawer.similar') }}</h3>
            <div class="similar">
              <TruckCard v-for="s in similar" :key="s.id" :listing="s" @open="emit('open', s.id)" />
            </div>
          </section>
        </div>

        <slot name="actions" :listing="listing" />
      </template>
    </div>
  </el-drawer>
</template>

<style scoped>
.drawer {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.pad {
  padding: 24px;
}
.head {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 22px 24px 18px;
  border-bottom: 1px solid var(--border);
}
.head__main {
  flex: 1;
  min-width: 0;
}
.title {
  margin: 6px 0 0;
  font-size: 20px;
  font-weight: 500;
  line-height: 1.3;
}
.sub {
  margin: 4px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.price {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  padding-top: 6px;
  white-space: nowrap;
}
.price b {
  font: 700 22px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .price b {
  color: #fff;
}
.price span {
  color: var(--text-soft);
  font-size: 12px;
}
.close {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.close:hover {
  color: var(--text);
  background: var(--nested-hover);
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .close:hover {
  background: rgba(255, 255, 255, 0.2);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 18px 24px 26px;
}
.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 280px;
  gap: 20px;
  align-items: start;
}
.gallery {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.stage {
  position: relative;
  overflow: hidden;
  aspect-ratio: 16 / 10;
  border-radius: 12px;
  background: #111827;
}
.stage img,
.stage video {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.stage__empty {
  display: grid;
  place-items: center;
  height: 100%;
  color: var(--text-soft);
  background: var(--nested-bg);
}
.stage__tag {
  position: absolute;
  left: 12px;
  top: 12px;
  padding: 2px 8px;
  border-radius: 6px;
  background: rgb(17 24 39 / 0.65);
  color: #fff;
  font-size: 12px;
  font-weight: 500;
}
.stage__nav {
  position: absolute;
  top: 50%;
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  margin-top: -19px;
  border: 0;
  border-radius: 50%;
  background: rgb(255 255 255 / 0.9);
  color: #111827;
  cursor: pointer;
}
.stage__nav--prev {
  left: 12px;
}
.stage__nav--next {
  right: 12px;
}
.thumbs {
  display: flex;
  gap: 6px;
  overflow-x: auto;
  padding-bottom: 2px;
}
.thumb {
  flex: 0 0 76px;
  height: 54px;
  padding: 0;
  overflow: hidden;
  border: 2px solid transparent;
  border-radius: 8px;
  background: var(--nested-bg);
  cursor: pointer;
}
.thumb--on {
  border-color: var(--el-color-primary);
}
.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.thumb__video {
  display: grid;
  place-items: center;
  height: 100%;
  background: #111827;
  color: #fff;
}
.section {
  margin-top: 20px;
}
.section h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 12px;
  font: 500 16px var(--font-sans);
  color: var(--text);
}
.count {
  margin-left: 8px;
  padding: 0 7px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  font-variant-numeric: tabular-nums;
}
.grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 20px;
  margin: 0;
}
.grid--tight {
  gap: 10px 18px;
}
.grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.grid dd {
  margin: 3px 0 0;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
  overflow-wrap: anywhere;
}
.conds {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.cond {
  --cond-fg: var(--text);
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid var(--nested-border);
  background: var(--nested-bg);
  font-size: 12px;
  color: var(--text-muted);
}
.cond b {
  color: var(--cond-fg);
  font-size: 14px;
  font-weight: 500;
}
.cond--juda_yaxshi,
.cond--yaxshi {
  --cond-fg: var(--tone-green-ico-fg);
}
.cond--ortacha {
  --cond-fg: var(--tone-amber-ico-fg);
}
.cond--tamir_kerak {
  --cond-fg: var(--tone-red-ico-fg);
}
.tech :deep(.el-collapse-item__header) {
  font-weight: 500;
}
.cabin-cond {
  margin: 0 0 10px;
}
.features,
.terms {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.feature {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
}
.rows {
  margin: 0;
  padding-left: 18px;
  line-height: 1.8;
}
.docs {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}
.doc {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
  color: var(--text);
  text-decoration: none;
  font-weight: 500;
  font-size: 13px;
}
.doc:hover {
  color: var(--text);
  opacity: 1;
  background: var(--nested-hover);
}
.doc > .el-icon {
  color: var(--accent-text);
}
.doc em {
  margin-left: auto;
  padding: 0 8px;
  border-radius: 6px;
  font-style: normal;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
}
.doc em.ok {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.side {
  position: sticky;
  top: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.seller,
.score {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}
.seller__label {
  font-size: 12px;
  color: var(--text-muted);
}
.seller__name {
  font-size: 16px;
  font-weight: 500;
  color: var(--text);
}
html.dark .seller__name {
  color: #fff;
}
.seller__rating {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--text-muted);
}
.phone {
  font: 700 18px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--accent-text);
  text-decoration: none;
}
.seller__btns .el-button,
.seller__chat {
  width: 100%;
  margin: 0;
}
.score__row {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  color: var(--text-muted);
}
.score__row b {
  color: var(--text);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.score :deep(.el-progress-bar__outer) {
  background-color: var(--track);
}

.terms {
  margin-top: 6px;
}
.similar {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}
@media (max-width: 860px) {
  .layout {
    grid-template-columns: 1fr;
  }
  .side {
    position: static;
  }
  .grid,
  .similar {
    grid-template-columns: 1fr 1fr;
  }
}
@media (max-width: 560px) {
  .head {
    flex-wrap: wrap;
  }
  .price {
    order: 3;
    align-items: flex-start;
    width: 100%;
  }
  .conds,
  .docs,
  .similar {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
.truck-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 1000px) {
  .truck-drawer {
    width: 100% !important;
  }
}
</style>
