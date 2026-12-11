<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, CircleClose, Refresh, Upload } from '@element-plus/icons-vue'
import ReasonDialog from '@/components/users/ReasonDialog.vue'
import { carrierAdminModerationApi, type Page } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { TruckDocument, TruckListing, TruckListingStatus } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { truckPlace } from '@/utils/truckMarket'

/**
 * Truck market listings sent for review: the moderator looks at the photos and
 * the original documents, puts up a covered copy of each document for buyers,
 * then publishes the listing or sends it back with a reason.
 */
const { t } = useI18n()
const STATUSES: TruckListingStatus[] = ['moderatsiyada', 'faol', 'qoralama', 'sotilgan', 'arxivlangan']

const status = ref<TruckListingStatus | ''>('moderatsiyada')
const pageNo = ref(1)
const result = ref<Page<TruckListing> | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    result.value = await carrierAdminModerationApi.listings({ status: status.value || undefined, page: pageNo.value, per_page: 20 })
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}
onMounted(load)
watch(status, () => {
  pageNo.value = 1
  load()
})
watch(pageNo, load)

/* ---------- one listing ---------- */
const open = ref<TruckListing | null>(null)
const openLoading = ref(false)
const busy = ref<string | null>(null)

async function show(row: unknown): Promise<void> {
  const id = (row as TruckListing).id
  open.value = row as TruckListing
  openLoading.value = true
  try {
    open.value = await carrierAdminModerationApi.listing(id)
  } catch (e) {
    ElMessage.error(tr(parseApiError(e).message))
  } finally {
    openLoading.value = false
  }
}

const inModeration = computed(() => open.value?.status === 'moderatsiyada')
const photos = computed(() => (open.value?.media ?? []).filter((m) => m.media_type === 'photo' && m.url).map((m) => m.url as string))
const title = (l: TruckListing) => [l.brand, l.model, l.year_manufactured].filter(Boolean).join(' ')

async function act(kind: string, call: () => Promise<TruckListing>, done: string): Promise<boolean> {
  busy.value = kind
  try {
    const updated = await call()
    open.value = { ...open.value!, ...updated, media: open.value!.media, documents: open.value!.documents }
    ElMessage.success(done)
    load()
    return true
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
    return false
  } finally {
    busy.value = null
  }
}

async function approve(): Promise<void> {
  const id = open.value!.id
  try {
    await ElMessageBox.confirm(t('carrier_admin.moderation.listings.approve_text'), t('carrier_admin.moderation.listings.approve'), {
      confirmButtonText: t('carrier_admin.moderation.listings.approve'),
      cancelButtonText: t('common.cancel'),
      type: 'info',
    })
  } catch {
    return
  }
  await act('approve', () => carrierAdminModerationApi.approveListing(id), t('carrier_admin.moderation.listings.approved'))
}

const rejectOpen = ref(false)
async function reject(reason: string): Promise<void> {
  const id = open.value!.id
  if (await act('reject', () => carrierAdminModerationApi.rejectListing(id, reason), t('carrier_admin.moderation.listings.rejected'))) {
    rejectOpen.value = false
  }
}

/* ---------- covered copies of documents ---------- */
const uploading = ref<number | null>(null)
async function uploadRedacted(doc: TruckDocument, file: File): Promise<void> {
  uploading.value = doc.id
  try {
    const updated = await carrierAdminModerationApi.uploadRedacted(doc.id, file)
    if (open.value?.documents) open.value.documents = open.value.documents.map((d) => (d.id === doc.id ? { ...d, ...updated } : d))
    ElMessage.success(t('carrier_admin.moderation.listings.redacted_saved'))
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    uploading.value = null
  }
}
function pick(doc: TruckDocument, event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (file) uploadRedacted(doc, file)
}

const asListing = (row: unknown) => row as TruckListing
</script>

<template>
  <div class="pane">
    <div class="pane__tools">
      <el-select v-model="status" class="pane__filter">
        <el-option value="" :label="$t('carrier_admin.common.all')" />
        <el-option v-for="s in STATUSES" :key="s" :value="s" :label="$t(`carrier.truck.statuses.${s}`)" />
      </el-select>
      <span class="pane__spacer" />
      <el-tooltip :content="$t('carrier_admin.common.refresh')">
        <el-button :icon="Refresh" circle :loading="loading" @click="load" />
      </el-tooltip>
    </div>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <section class="card">
      <el-table v-loading="loading" :data="result?.data ?? []" row-key="id" class="rows" @row-click="show">
        <el-table-column :label="$t('carrier_admin.moderation.listings.truck')" min-width="260">
          <template #default="{ row }">
            <div class="truck">
              <span class="truck__cover">
                <img v-if="asListing(row).cover_url" :src="asListing(row).cover_url!" alt="" />
              </span>
              <div class="who">
                <b>{{ title(asListing(row)) }}</b>
                <span>ID {{ asListing(row).id }} · {{ truckPlace(asListing(row)) }}</span>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.moderation.listings.seller')" min-width="180">
          <template #default="{ row }">
            <div class="who">
              <b class="plain">{{ asListing(row).seller.name ?? '—' }}</b>
              <span>{{ $t(`carrier.chat.types.${asListing(row).seller.type}`) }} #{{ asListing(row).seller.id }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.moderation.listings.price')" min-width="140">
          <template #default="{ row }">{{ formatMoney(asListing(row).price, asListing(row).currency?.code) }}</template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.common.status')" min-width="140">
          <template #default="{ row }">
            <span class="status" :class="`status--${asListing(row).status}`">{{ $t(`carrier.truck.statuses.${asListing(row).status}`) }}</span>
          </template>
        </el-table-column>
        <el-table-column :label="$t('carrier_admin.common.created')" min-width="150">
          <template #default="{ row }"><span class="muted">{{ formatDate(asListing(row).created_at, true) }}</span></template>
        </el-table-column>
        <template #empty>
          <span class="muted">{{ $t('carrier_admin.moderation.listings.empty') }}</span>
        </template>
      </el-table>
      <footer v-if="result && result.last_page > 1" class="pager">
        <el-pagination v-model:current-page="pageNo" :page-size="result.per_page" :total="result.total" layout="prev, pager, next" background />
      </footer>
    </section>

    <el-drawer :model-value="!!open" size="560px" :title="open ? title(open) : ''" append-to-body @close="open = null">
      <div v-if="open" v-loading="openLoading" class="detail">
        <el-alert
          v-if="open.rejection_reason && open.status === 'qoralama'"
          type="warning"
          :title="$t('carrier_admin.moderation.listings.returned_because')"
          :description="open.rejection_reason"
          show-icon
          :closable="false"
        />

        <div v-if="photos.length" class="photos">
          <el-image
            v-for="(url, i) in photos"
            :key="url"
            :src="url"
            :preview-src-list="photos"
            :initial-index="i"
            fit="cover"
            class="photos__item"
            preview-teleported
          />
        </div>

        <dl class="facts">
          <div><dt>{{ $t('carrier_admin.common.status') }}</dt><dd>{{ $t(`carrier.truck.statuses.${open.status}`) }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.seller') }}</dt><dd>{{ open.seller.name ?? '—' }} · #{{ open.seller.id }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.price') }}</dt><dd>{{ formatMoney(open.price, open.currency?.code) }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.place') }}</dt><dd>{{ truckPlace(open) }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.type') }}</dt><dd>{{ open.transport_type?.name ?? '—' }}</dd></div>
          <div><dt>VIN</dt><dd class="mono">{{ open.vin ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.plate') }}</dt><dd class="mono">{{ open.plate_number ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.mileage') }}</dt><dd>{{ open.mileage_km?.toLocaleString('ru-RU') ?? '—' }} km</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.phone') }}</dt><dd>{{ open.contact_phone ?? '—' }}</dd></div>
          <div><dt>{{ $t('carrier_admin.moderation.listings.completeness') }}</dt><dd>{{ open.completeness_percent }}%</dd></div>
        </dl>

        <section>
          <h4>{{ $t('carrier_admin.moderation.listings.documents') }}</h4>
          <p class="field-hint">{{ $t('carrier_admin.moderation.listings.documents_hint') }}</p>
          <p v-if="!open.documents?.length" class="muted">{{ $t('carrier_admin.moderation.listings.no_documents') }}</p>
          <div v-for="d in open.documents ?? []" :key="d.id" class="doc">
            <div class="doc__main">
              <b>{{ $t(`carrier.truck.doc_types.${d.doc_type}`) }}</b>
              <span class="doc__links">
                <a v-if="d.original_file_url" :href="d.original_file_url" target="_blank" rel="noopener">{{ $t('carrier_admin.moderation.listings.original') }}</a>
                <a v-if="d.file_url" :href="d.file_url" target="_blank" rel="noopener">{{ $t('carrier_admin.moderation.listings.covered') }}</a>
              </span>
            </div>
            <el-tag :type="d.is_redacted ? 'success' : 'warning'" size="small" effect="plain">
              {{ $t(d.is_redacted ? 'carrier_admin.moderation.listings.redacted' : 'carrier_admin.moderation.listings.not_redacted') }}
            </el-tag>
            <label class="doc__upload">
              <input type="file" accept=".jpg,.jpeg,.png,.pdf" hidden @change="pick(d, $event)" />
              <el-button :icon="Upload" size="small" :loading="uploading === d.id" tag="span">
                {{ $t('carrier_admin.moderation.listings.upload_covered') }}
              </el-button>
            </label>
          </div>
        </section>
      </div>

      <template v-if="open && inModeration" #footer>
        <el-button size="large" :icon="CircleClose" @click="rejectOpen = true">{{ $t('carrier_admin.moderation.listings.reject') }}</el-button>
        <el-button type="primary" size="large" :icon="Check" :loading="busy === 'approve'" @click="approve">
          {{ $t('carrier_admin.moderation.listings.approve') }}
        </el-button>
      </template>
    </el-drawer>

    <ReasonDialog
      v-model="rejectOpen"
      :title="$t('carrier_admin.moderation.listings.reject')"
      :text="$t('carrier_admin.moderation.listings.reject_text')"
      :loading="busy === 'reject'"
      @submit="reject"
    />
  </div>
</template>

<style scoped src="../panel.css"></style>
<style scoped src="./moderation.css"></style>
<style scoped>
.truck {
  display: flex;
  align-items: center;
  gap: 12px;
}
.truck__cover {
  flex: none;
  width: 56px;
  height: 40px;
  overflow: hidden;
  border-radius: 8px;
  background: var(--surface-muted);
}
.truck__cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.status {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--text-muted);
}
.status--moderatsiyada {
  color: #d97706;
}
.status--faol {
  color: #059669;
}
.photos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
  gap: 8px;
}
.photos__item {
  height: 82px;
  border-radius: 8px;
}
.doc {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--surface-muted);
}
.doc + .doc {
  margin-top: 6px;
}
.doc__main {
  display: grid;
  flex: 1;
  min-width: 160px;
}
.doc__links {
  display: flex;
  gap: 10px;
  font-size: 13px;
}
.doc__upload {
  cursor: pointer;
}
</style>
