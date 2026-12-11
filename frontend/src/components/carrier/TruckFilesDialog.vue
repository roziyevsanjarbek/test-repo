<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Document, Plus, Upload, VideoPlay } from '@element-plus/icons-vue'
import { truckMarketApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { TRUCK_DOCUMENT_TYPES, TRUCK_MEDIA_CATEGORIES, type TruckDocumentType, type TruckListing, type TruckMediaCategory } from '@/types/carrier'
import { formatDate } from '@/utils/date'

/** Photos/videos (by category) and documents of one of our listings. */
const props = defineProps<{ listing: TruckListing | null; tab?: 'media' | 'documents' }>()
const emit = defineEmits<{ close: []; changed: [] }>()

const { t } = useI18n()

const MAX_PHOTO_MB = 50
const MAX_DOC_MB = 20
const PHOTO_ACCEPT = '.jpg,.jpeg,.png,.webp,.mp4,.mov,.3gp'
const DOC_ACCEPT = '.jpg,.jpeg,.png,.pdf'

const active = ref<'media' | 'documents'>('media')
const category = ref<TruckMediaCategory>('old')
const docType = ref<TruckDocumentType>('tex_pasport')
const uploading = ref<{ name: string; percent: number }[]>([])
const busyId = ref<number | null>(null)
const mediaInput = ref<HTMLInputElement | null>(null)
const docInput = ref<HTMLInputElement | null>(null)

watch(
  () => props.listing?.id,
  (id) => {
    if (id) active.value = props.tab ?? 'media'
  },
)

const media = computed(() => props.listing?.media ?? [])
const documents = computed(() => props.listing?.documents ?? [])
/** Categories that already have something, so the seller sees what is missing. */
const filled = computed(() => new Set(media.value.map((m) => m.category)))
const isVideoCategory = (c: string) => c.startsWith('video_')

function failMessage(e: unknown): string {
  const parsed = parseApiError(e)
  return tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params)
}

/** After an upload, move on to the next photo side that has nothing yet. */
function advanceCategory(): void {
  const photos = TRUCK_MEDIA_CATEGORIES.filter((c) => !isVideoCategory(c))
  if (isVideoCategory(category.value)) return
  const done = new Set([...filled.value, category.value])
  const next = photos.slice(photos.indexOf(category.value) + 1).find((c) => !done.has(c))
  if (next) category.value = next
}

async function onMediaPicked(ev: Event): Promise<void> {
  const input = ev.target as HTMLInputElement
  const files = Array.from(input.files ?? [])
  input.value = ''
  if (!props.listing || !files.length) return
  const listingId = props.listing.id
  let added = 0
  for (const file of files) {
    if (file.size > MAX_PHOTO_MB * 1024 * 1024) {
      ElMessage.error(t('carrier.truck.files.too_big', { name: file.name, mb: MAX_PHOTO_MB }))
      continue
    }
    // reactive() so the progress updates render and the row can be found again
    const row = reactive({ name: file.name, percent: 0 })
    uploading.value.push(row)
    try {
      await truckMarketApi.addMedia(listingId, file, category.value, (p) => (row.percent = p))
      added++
    } catch (e) {
      ElMessage.error(`${file.name}: ${failMessage(e)}`)
    } finally {
      uploading.value = uploading.value.filter((r) => r !== row)
    }
  }
  if (added) {
    ElMessage.success(t('carrier.truck.files.uploaded', { n: added }))
    emit('changed')
    advanceCategory()
  }
}

async function onDocPicked(ev: Event): Promise<void> {
  const input = ev.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!props.listing || !file) return
  if (file.size > MAX_DOC_MB * 1024 * 1024) {
    ElMessage.error(t('carrier.truck.files.too_big', { name: file.name, mb: MAX_DOC_MB }))
    return
  }
  const row = reactive({ name: file.name, percent: 0 })
  uploading.value.push(row)
  try {
    await truckMarketApi.addDocument(props.listing.id, file, docType.value)
    ElMessage.success(t('carrier.truck.files.doc_uploaded'))
    emit('changed')
  } catch (e) {
    ElMessage.error(failMessage(e))
  } finally {
    uploading.value = uploading.value.filter((r) => r !== row)
  }
}

async function remove(kind: 'media' | 'document', id: number): Promise<void> {
  if (!props.listing) return
  try {
    await ElMessageBox.confirm(t('carrier.truck.files.delete_text'), t('carrier.truck.files.delete_title'), {
      confirmButtonText: t('carrier.truck.actions.delete'),
      cancelButtonText: t('common.cancel'),
      confirmButtonClass: 'el-button--danger',
      type: 'warning',
    })
  } catch {
    return
  }
  busyId.value = id
  try {
    if (kind === 'media') await truckMarketApi.removeMedia(props.listing.id, id)
    else await truckMarketApi.removeDocument(props.listing.id, id)
    emit('changed')
  } catch (e) {
    ElMessage.error(failMessage(e))
  } finally {
    busyId.value = null
  }
}
</script>

<template>
  <el-dialog :model-value="listing !== null" :title="$t('carrier.truck.files.title')" width="820px" align-center class="truck-files" @close="emit('close')">
    <template v-if="listing">
      <el-tabs v-model="active">
        <el-tab-pane name="media" :label="`${$t('carrier.truck.files.media_tab')} (${media.length})`">
          <p class="intro">{{ $t('carrier.truck.files.media_intro') }}</p>
          <div class="upload">
            <el-select v-model="category" filterable class="upload__cat">
              <el-option-group :label="$t('carrier.truck.files.photos')">
                <el-option v-for="c in TRUCK_MEDIA_CATEGORIES.filter((c) => !isVideoCategory(c))" :key="c" :value="c" :label="$t(`carrier.truck.media_categories.${c}`)">
                  <span>{{ $t(`carrier.truck.media_categories.${c}`) }}</span>
                  <span v-if="filled.has(c)" class="done">✓</span>
                </el-option>
              </el-option-group>
              <el-option-group :label="$t('carrier.truck.files.videos')">
                <el-option v-for="c in TRUCK_MEDIA_CATEGORIES.filter(isVideoCategory)" :key="c" :value="c" :label="$t(`carrier.truck.media_categories.${c}`)">
                  <span>{{ $t(`carrier.truck.media_categories.${c}`) }}</span>
                  <span v-if="filled.has(c)" class="done">✓</span>
                </el-option>
              </el-option-group>
            </el-select>
            <el-button type="primary" :icon="Upload" @click="mediaInput?.click()">{{ $t('carrier.truck.files.choose') }}</el-button>
            <input ref="mediaInput" type="file" :accept="PHOTO_ACCEPT" multiple hidden @change="onMediaPicked" />
          </div>
          <p class="hint">{{ $t('carrier.truck.files.media_hint', { mb: MAX_PHOTO_MB }) }}</p>

          <div v-for="u in uploading" :key="u.name" class="progress">
            <span>{{ u.name }}</span>
            <el-progress :percentage="u.percent" :stroke-width="6" />
          </div>

          <div v-if="media.length" class="media">
            <figure v-for="m in media" :key="m.id" class="tile">
              <img v-if="m.media_type === 'photo'" :src="m.url ?? undefined" alt="" loading="lazy" />
              <div v-else class="tile__video"><el-icon :size="26"><VideoPlay /></el-icon></div>
              <figcaption>{{ $t(`carrier.truck.media_categories.${m.category}`) }}</figcaption>
              <el-button class="tile__del" :icon="Delete" circle size="small" :loading="busyId === m.id" @click="remove('media', m.id)" />
            </figure>
          </div>
          <div v-else-if="!uploading.length" class="empty">
            <el-icon :size="26"><Plus /></el-icon>
            <span>{{ $t('carrier.truck.files.no_media') }}</span>
          </div>
        </el-tab-pane>

        <el-tab-pane name="documents" :label="`${$t('carrier.truck.files.docs_tab')} (${documents.length})`">
          <p class="intro">{{ $t('carrier.truck.files.docs_intro') }}</p>
          <div class="upload">
            <el-select v-model="docType" class="upload__cat">
              <el-option v-for="d in TRUCK_DOCUMENT_TYPES" :key="d" :value="d" :label="$t(`carrier.truck.doc_types.${d}`)" />
            </el-select>
            <el-button type="primary" :icon="Upload" @click="docInput?.click()">{{ $t('carrier.truck.files.choose') }}</el-button>
            <input ref="docInput" type="file" :accept="DOC_ACCEPT" hidden @change="onDocPicked" />
          </div>
          <p class="hint">{{ $t('carrier.truck.files.docs_hint', { mb: MAX_DOC_MB }) }}</p>
          <div v-for="u in uploading" :key="u.name" class="progress"><span>{{ u.name }}</span><el-progress :percentage="100" :indeterminate="true" :stroke-width="6" :show-text="false" /></div>

          <ul v-if="documents.length" class="docs">
            <li v-for="d in documents" :key="d.id" class="doc">
              <el-icon :size="20"><Document /></el-icon>
              <div class="doc__main">
                <a :href="d.original_file_url ?? undefined" target="_blank" rel="noopener">{{ $t(`carrier.truck.doc_types.${d.doc_type}`) }}</a>
                <span>{{ formatDate(d.created_at) }}</span>
              </div>
              <span class="doc__state" :class="{ 'doc__state--ok': d.is_redacted }">
                {{ d.is_redacted ? $t('carrier.truck.files.doc_public') : $t('carrier.truck.files.doc_private') }}
              </span>
              <el-button :icon="Delete" circle text :loading="busyId === d.id" @click="remove('document', d.id)" />
            </li>
          </ul>
          <div v-else-if="!uploading.length" class="empty">
            <el-icon :size="26"><Document /></el-icon>
            <span>{{ $t('carrier.truck.files.no_docs') }}</span>
          </div>
        </el-tab-pane>
      </el-tabs>
    </template>
    <template #footer>
      <el-button type="primary" @click="emit('close')">{{ $t('carrier.truck.files.done') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.intro {
  margin: 0 0 12px;
  color: var(--text-muted);
  font-size: 13px;
}
.upload {
  display: flex;
  gap: 10px;
}
.upload__cat {
  width: 280px;
}
.done {
  float: right;
  color: var(--pos);
  font-weight: 600;
}
.hint {
  margin: 6px 0 14px;
  font-size: 12px;
  color: var(--text-soft);
}
.progress {
  display: grid;
  grid-template-columns: 200px 1fr;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
  font-size: 12px;
  color: var(--text-muted);
}
.progress :deep(.el-progress-bar__outer) {
  background-color: var(--track);
}
.progress :deep(.el-progress-bar__inner) {
  background-color: var(--chart-1);
}
.progress span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.media {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
}
.tile {
  position: relative;
  margin: 0;
  overflow: hidden;
  border: 1px solid var(--nested-border);
  border-radius: 8px;
  background: var(--nested-bg);
}
.tile img,
.tile__video {
  display: block;
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
}
.tile__video {
  display: grid;
  place-items: center;
  background: #111827;
  color: #fff;
}
.tile figcaption {
  padding: 6px 8px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.tile__del {
  position: absolute;
  top: 6px;
  right: 6px;
}
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 32px 0;
  border: 1px dashed var(--border-strong);
  border-radius: 8px;
  font-size: 13px;
  color: var(--text-muted);
}
.empty > .el-icon {
  box-sizing: content-box;
  padding: 13px;
  border-radius: 50%;
  background: var(--tone-blue-ico-bg);
  color: var(--tone-blue-ico-fg);
}
.docs {
  margin: 0;
  padding: 0;
  list-style: none;
}
.doc {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 4px;
  border-bottom: 1px solid var(--border);
}
.doc__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}
.doc > .el-icon {
  color: var(--accent-text);
}
.doc__main a {
  color: var(--text);
  font-weight: 500;
  text-decoration: none;
}
.doc__main a:hover {
  color: var(--accent-text);
}
.doc__main span {
  font-size: 12px;
  color: var(--text-soft);
}
.doc__state {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--tone-amber-bg);
  color: var(--tone-amber-fg);
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
}
.doc__state--ok {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}

@media (max-width: 720px) {
  .media {
    grid-template-columns: repeat(2, 1fr);
  }
  .upload {
    flex-wrap: wrap;
  }
  .upload__cat {
    width: 100%;
  }
  .progress {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
@media (max-width: 860px) {
  .truck-files {
    width: calc(100% - 24px) !important;
  }
}
</style>
