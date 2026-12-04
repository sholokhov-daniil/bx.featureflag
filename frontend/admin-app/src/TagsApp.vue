<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { collectErrorsFromPayload, extractErrorList, extractErrorText, type UiErrorItem } from '@/utils/apiErrors'
import AdminFooter from './components/AdminFooter.vue'
import FeatureTagBadge from './components/FeatureTagBadge.vue'
import TagsTable from './components/TagsTable.vue'
import type { FeatureTagItem } from './types/featureFlag'
import { DEFAULT_TAG_COLOR, TAG_COLORS, getTagColorName } from './utils/tagColors'
import './assets/styles/adminHero.css'
import './assets/styles/adminShell.css'
import './assets/styles/buttons.css'
import './assets/styles/featureFlagsTable.css'
import './assets/styles/form.css'
import './assets/styles/modal.css'
import './assets/styles/notice.css'
import './assets/styles/panel.css'
import './assets/styles/state.css'
import './assets/styles/tagsPage.css'
import './assets/styles/tagEditor.css'
import './assets/styles/textUtilities.css'

interface TagItem extends FeatureTagItem {
  featureFlagsCount?: number
  enabledFlagsCount?: number
}

interface BootstrapConfig {
  actions: Record<string, string>
  canWrite?: boolean
  messages: Record<string, string>
  urls?: Record<string, string>
}

interface ActionConfig {
  tagList: string
  tagCreate: string
  tagUpdate: string
  tagDelete: string
}

type NoticeType = 'success' | 'error'
type ModalMode = 'create' | 'edit'
type TagFieldKey = 'id' | 'name'

interface FieldErrors {
  id: string[]
  name: string[]
}

interface FormErrorState {
  common: string[]
  fields: FieldErrors
}

const props = defineProps<{
  canWrite: boolean
  embedded?: boolean
}>()

const emit = defineEmits<{
  back: []
  showFlags: [tagId: number]
}>()

const bootstrap: BootstrapConfig = window.SholokhovFeatureFlagAdmin ?? {
  actions: {},
  messages: {},
}

const messages = {
  pageSubtitle: 'Организуйте фича-флаги по модулям, проектам и назначению.',
  add: 'Добавить тег',
  createTitle: 'Новый тег',
  editTitle: 'Настройки тега',
  save: 'Сохранить',
  cancel: 'Отменить',
  delete: 'Удалить',
  loading: 'Загрузка...',
  empty: 'Теги не найдены',
  name: 'Название тега',
  createdSuccess: 'Тег успешно создан',
  updatedSuccess: 'Тег успешно обновлён',
  deletedSuccess: 'Тег успешно удалён',
  genericError: 'Не удалось выполнить операцию',
  loadError: 'Не удалось загрузить теги',
  deleteConfirm: 'Удалить тег?',
  closeLabel: 'Закрыть',
  openDetail: 'Открыть настройки тега',
  namePlaceholder: 'Например, Checkout',
  colorLabel: 'Цвет тега',
  colorHint: 'Выберите цвет, чтобы отличать группы фича-флагов.',
  previewTitle: 'Предпросмотр',
  previewHint: 'Так тег будет выглядеть в списках флагов.',
  goToFlags: 'К фича-флагам',
  documentation: 'Документация',
  ...bootstrap.messages,
}

const urls = {
  flagsPage: bootstrap.urls?.flagsPage ?? '',
}

const canGoToFlags = computed(() => props.embedded || Boolean(urls.flagsPage))

const actions: ActionConfig = {
  tagList: bootstrap.actions.tagList ?? '',
  tagCreate: bootstrap.actions.tagCreate ?? '',
  tagUpdate: bootstrap.actions.tagUpdate ?? '',
  tagDelete: bootstrap.actions.tagDelete ?? '',
}

const tags = ref<TagItem[]>([])
const isListLoading = ref(true)
const isModalOpen = ref(false)
const isSaving = ref(false)
const isDeleting = ref(false)
const modalMode = ref<ModalMode>('create')
const editingId = ref<number>(0)
const listError = ref('')
const formErrors = ref<string[]>([])
const fieldErrors = reactive<FieldErrors>({ id: [], name: [] })
const formNotice = ref<{ type: NoticeType; text: string } | null>(null)
const notice = ref<{ type: NoticeType; text: string } | null>(null)

const form = reactive({
  name: '',
  color: DEFAULT_TAG_COLOR,
})

const isEditMode = computed(() => modalMode.value === 'edit')
const modalTitle = computed(() => (isEditMode.value ? messages.editTitle : messages.createTitle))
const selectedColorName = computed(() => getTagColorName(form.color))

void loadTags()

async function loadTags(): Promise<void> {
  isListLoading.value = true
  listError.value = ''

  try {
    const response = await runAction<{ items: TagItem[] }>(actions.tagList)
    tags.value = response.items ?? []
  } catch (error) {
    listError.value = extractErrorText(error, messages.loadError)
    showNotice('error', listError.value)
  } finally {
    isListLoading.value = false
  }
}

function openCreateModal(): void {
  if (!props.canWrite) {
    return
  }

  modalMode.value = 'create'
  editingId.value = 0
  resetForm()
  form.color = '#3974cf'
  resetFieldErrors()
  formErrors.value = []
  formNotice.value = null
  isModalOpen.value = true
}

function openEditModal(tag: TagItem): void {
  modalMode.value = 'edit'
  editingId.value = tag.id
  form.name = tag.name
  form.color = tag.color || DEFAULT_TAG_COLOR
  resetFieldErrors()
  formErrors.value = []
  formNotice.value = null
  isModalOpen.value = true
}

function dismissModal(): void {
  if (isSaving.value || isDeleting.value) {
    return
  }

  isModalOpen.value = false
  formNotice.value = null
  formErrors.value = []
  resetFieldErrors()
}

async function submitForm(): Promise<void> {
  if (!props.canWrite || isSaving.value) {
    return
  }

  isSaving.value = true
  formErrors.value = []
  resetFieldErrors()
  formNotice.value = null

  try {
    if (isEditMode.value) {
      const response = await runAction<{ tag: TagItem }>(actions.tagUpdate, {
        id: editingId.value,
        name: form.name.trim(),
        color: form.color,
      })
      replaceTag(response.tag)
      form.name = response.tag.name
      form.color = response.tag.color
      formNotice.value = { type: 'success', text: messages.updatedSuccess }
    } else {
      const response = await runAction<{ tag: TagItem }>(actions.tagCreate, {
        name: form.name.trim(),
        color: form.color,
      })
      tags.value = [response.tag, ...tags.value]
      modalMode.value = 'edit'
      editingId.value = response.tag.id
      form.name = response.tag.name
      form.color = response.tag.color
      formNotice.value = { type: 'success', text: messages.createdSuccess }
    }
  } catch (error) {
    const errorState = extractFormErrorState(error, messages.genericError)
    formErrors.value = errorState.common
    fieldErrors.id = [...errorState.fields.id]
    fieldErrors.name = [...errorState.fields.name]
  } finally {
    isSaving.value = false
  }
}

async function deleteCurrentTag(): Promise<void> {
  if (!props.canWrite || !isEditMode.value || isDeleting.value || !confirm(messages.deleteConfirm)) {
    return
  }

  isDeleting.value = true
  formErrors.value = []

  try {
    await runAction(actions.tagDelete, { id: editingId.value })
    tags.value = tags.value.filter((item) => item.id !== editingId.value)
    isModalOpen.value = false
    showNotice('success', messages.deletedSuccess)
  } catch (error) {
    formErrors.value = extractErrorList(error, messages.genericError)
  } finally {
    isDeleting.value = false
  }
}

function goToFlags(): void {
  if (props.embedded) {
    emit('back')
    return
  }

  if (!urls.flagsPage) {
    return
  }

  window.location.href = urls.flagsPage
}

function showFlagsForTag(tagId: number): void {
  emit('showFlags', tagId)
}

function replaceTag(tag: TagItem): void {
  const index = tags.value.findIndex((item) => item.id === tag.id)
  if (index === -1) {
    tags.value = [tag, ...tags.value]
    return
  }

  const previous = tags.value[index]
  if (!previous) {
    return
  }

  const next = [...tags.value]
  next[index] = {
    ...tag,
    featureFlagsCount: previous.featureFlagsCount,
    enabledFlagsCount: previous.enabledFlagsCount,
  }
  tags.value = next
}

function resetForm(): void {
  form.name = ''
  form.color = DEFAULT_TAG_COLOR
}

function resetFieldErrors(): void {
  fieldErrors.id = []
  fieldErrors.name = []
}

function showNotice(type: NoticeType, text: string): void {
  notice.value = { type, text }
  window.setTimeout(() => {
    if (notice.value?.text === text) {
      notice.value = null
    }
  }, 3500)
}

async function runAction<T>(action: string, data: Record<string, unknown> = {}): Promise<T> {
  if (!action || typeof BX?.ajax?.runAction !== 'function') {
    throw new Error(messages.genericError)
  }

  const response = await BX.ajax.runAction(action, { data })
  const actionErrors = collectErrorsFromPayload(response)

  if (response?.status && response.status !== 'success') {
    throw response
  }

  if (actionErrors.length > 0) {
    throw { errors: actionErrors }
  }

  return response.data as T
}

function extractFormErrorState(error: unknown, fallback: string): FormErrorState {
  const state: FormErrorState = {
    common: [],
    fields: { id: [], name: [] },
  }

  const items = collectErrorsFromPayload(error)
  for (const item of items) {
    const field = detectFieldFromErrorItem(item)
    if (field === null) {
      state.common.push(item.message)
      continue
    }

    state.fields[field].push(item.message)
  }

  if (
    state.common.length === 0
    && state.fields.id.length === 0
    && state.fields.name.length === 0
  ) {
    state.common = extractErrorList(error, fallback)
  }

  state.common = Array.from(new Set(state.common))
  state.fields.id = Array.from(new Set(state.fields.id))
  state.fields.name = Array.from(new Set(state.fields.name))

  return state
}

function detectFieldFromErrorItem(item: UiErrorItem): TagFieldKey | null {
  const fromCustomData = extractErrorField(item.customData)
  if (fromCustomData !== null) {
    return fromCustomData
  }

  const code = String(item.code ?? '').toUpperCase()
  if (code.includes('ID')) {
    return 'id'
  }
  if (code.includes('NAME')) {
    return 'name'
  }
  const normalizedMessage = item.message.toLowerCase()
  if (normalizedMessage.includes('идентификатор') || normalizedMessage.includes(' id')) {
    return 'id'
  }
  if (normalizedMessage.includes('назван') || normalizedMessage.includes('name')) {
    return 'name'
  }
  return null
}

function extractErrorField(customData: unknown): TagFieldKey | null {
  if (typeof customData === 'string') {
    try {
      return extractErrorField(JSON.parse(customData))
    } catch {
      return null
    }
  }

  if (typeof customData !== 'object' || customData === null) {
    return null
  }

  const data = customData as Record<string, unknown>
  const candidate = data.field ?? data.FIELD
  if (candidate === 'id' || candidate === 'name') {
    return candidate
  }

  return null
}

</script>

<template>
  <section class="ff-app ff-tags-page">
    <header class="ff-hero ff-tags-hero">
      <div class="ff-hero__content">
        <p>{{ messages.pageSubtitle }}</p>
      </div>
      <div class="ff-actions__group">
        <a
          class="ff-doc-link"
          href="https://github.com/sholokhov-daniil/bx.featureflag/wiki"
          target="_blank"
          rel="noopener noreferrer"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 4h6a2 2 0 0 1 2 2v15a3 3 0 0 0-3-3H4zm16 0h-6a2 2 0 0 0-2 2v15a3 3 0 0 1 3-3h5z" />
          </svg>
          <span>{{ messages.documentation }}</span>
          <svg class="ff-doc-link__external" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M6 3h7v7M13 3 6 10M11 13H3V5" />
          </svg>
        </a>
        <button type="button" class="ff-button ff-button--ghost" :disabled="!canGoToFlags" @click="goToFlags">
          <svg viewBox="0 0 20 20" aria-hidden="true">
            <path d="M12.5 4 6 10l6.5 6M6.5 10H17" />
          </svg>
          {{ messages.goToFlags }}
        </button>
        <button v-if="canWrite" type="button" class="ff-button ff-button--primary" @click="openCreateModal">
          <svg viewBox="0 0 20 20" aria-hidden="true">
            <path d="M10 4v12M4 10h12" />
          </svg>
          {{ messages.add }}
        </button>
      </div>
    </header>

    <div v-if="notice" class="ff-notice" :class="`is-${notice.type}`">
      {{ notice.text }}
    </div>

    <TagsTable
      :tags="tags"
      :is-loading="isListLoading"
      :error="listError"
      :can-write="canWrite"
      :loading-label="messages.loading"
      :empty-label="messages.empty"
      :add-label="messages.add"
      @edit="openEditModal"
      @add="openCreateModal"
      @show-flags="showFlagsForTag"
    />

    <AdminFooter />

    <transition name="ff-modal-fade">
      <div v-if="isModalOpen" class="ff-modal ff-tag-modal">
        <div class="ff-modal__dialog">
          <div class="ff-modal__header">
            <div>
              <h3 class="ff-modal__title">{{ modalTitle }}</h3>
              <p class="ff-tag-modal__subtitle">Группировка фича-флагов по назначению.</p>
            </div>
            <button type="button" class="ff-icon-button" :aria-label="messages.closeLabel" @click="dismissModal">
              ×
            </button>
          </div>

          <form class="ff-form" @submit.prevent="submitForm">
            <div v-if="formErrors.length" class="ff-form-errors">
              <div v-for="error in formErrors" :key="error">{{ error }}</div>
            </div>

            <div v-if="formNotice" class="ff-form-notice" :class="`is-${formNotice.type}`">
              {{ formNotice.text }}
            </div>

            <label v-if="canWrite" class="ff-field">
              <span class="ff-field__label">{{ messages.name }} *</span>
              <input
                v-model="form.name"
                type="text"
                :class="['ff-input', 'ff-input--main', { 'is-invalid': fieldErrors.name.length > 0 }]"
                :placeholder="messages.namePlaceholder"
                :aria-invalid="fieldErrors.name.length > 0 ? 'true' : 'false'"
              />
              <div v-if="fieldErrors.name.length" class="ff-field-errors">
                <div v-for="(error, index) in fieldErrors.name" :key="`name-${index}-${error}`">{{ error }}</div>
              </div>
            </label>
            <div v-else class="ff-field">
              <span class="ff-field__label">{{ messages.name }}</span>
              <span class="ff-field__value">{{ form.name || '—' }}</span>
            </div>

            <section class="ff-tag-color" aria-labelledby="ff-tag-color-label">
              <span id="ff-tag-color-label" class="ff-tag-color__label">{{ messages.colorLabel }}</span>
              <p class="ff-tag-color__hint">{{ messages.colorHint }}</p>
              <div class="ff-tag-color__palette" role="group" :aria-label="messages.colorLabel">
                <button
                  v-for="option in TAG_COLORS"
                  :key="option.color"
                  type="button"
                  class="ff-tag-color__option"
                  :class="{ 'is-selected': form.color === option.color }"
                  :style="{ '--tag-color': option.color }"
                  :aria-label="`${option.name}, ${option.color}`"
                  :aria-pressed="form.color === option.color"
                  :disabled="!canWrite || isSaving || isDeleting"
                  @click="form.color = option.color"
                >
                  <span class="ff-tag-color__swatch" aria-hidden="true">
                    <svg v-if="form.color === option.color" class="ff-tag-color__check" viewBox="0 0 16 16" fill="none">
                      <path d="m3.5 8 3 3 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                    </svg>
                  </span>
                </button>
              </div>
              <p class="ff-tag-color__value">{{ selectedColorName }} · {{ form.color }}</p>
            </section>

            <section class="ff-tag-preview">
              <strong class="ff-tag-preview__title">{{ messages.previewTitle }}</strong>
              <p class="ff-tag-preview__hint">{{ messages.previewHint }}</p>
              <FeatureTagBadge :tag="{ name: form.name.trim() || 'Название тега', color: form.color }" />
            </section>

            <div v-if="canWrite" class="ff-actions">
              <div class="ff-actions__group">
                <button
                  v-if="isEditMode"
                  type="button"
                  class="ff-button ff-button--danger"
                  :disabled="isSaving || isDeleting"
                  @click="deleteCurrentTag"
                >
                  {{ messages.delete }}
                </button>
              </div>
              <div class="ff-actions__group">
                <button type="button" class="ff-button ff-button--ghost" :disabled="isSaving || isDeleting" @click="dismissModal">
                  {{ messages.cancel }}
                </button>
                <button type="submit" class="ff-button ff-button--primary" :disabled="isSaving || isDeleting">
                  {{ messages.save }}
                </button>
              </div>
            </div>
            <div v-else class="ff-actions">
              <div></div>
              <div class="ff-actions__group">
                <button type="button" class="ff-button ff-button--ghost" @click="dismissModal">
                  {{ messages.closeLabel }}
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </transition>
  </section>
</template>
