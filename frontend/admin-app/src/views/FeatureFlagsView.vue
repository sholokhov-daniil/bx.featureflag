<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { runAction } from '@/api/bitrixActions'
import AdminFooter from '@/components/AdminFooter.vue'
import FeatureFlagModal from '@/components/FeatureFlagModal.vue'
import FeatureFlagsHero from '@/components/FeatureFlagsHero.vue'
import FeatureFlagsPanel from '@/components/FeatureFlagsPanel.vue'
import NoticeMessage from '@/components/NoticeMessage.vue'
import type {
  ActionConfig,
  BootstrapConfig,
  FeatureFlagItem,
  FeatureFlagsDisplayMode,
  FeatureFlagsDisplayOption,
  FeatureFlagsFilterCode,
  FeatureFlagsFilterItem,
  FeatureTagItem,
  Notice,
  NoticeType,
  StrategyTypeItem,
} from '@/types/featureFlag'
import { extractErrorText } from '@/utils/apiErrors'
import { isFlagMatchedByFilter, isFlagMatchedBySearch } from '@/utils/featureFlagFilters'
import { Loc } from '@/utils/localization'
import { useFeatureFlagEditor } from '@/composables/useFeatureFlagEditor'
import '../assets/styles/adminShell.css'

const FLAGS_PAGE_SIZE = 10

const props = defineProps<{
  canWrite: boolean
  initialTagId?: string
}>()

const emit = defineEmits<{
  manageTags: []
}>()

const bootstrap: BootstrapConfig = window.SholokhovFeatureFlagAdmin ?? {
  actions: {},
}

const actions: ActionConfig = {
  list: bootstrap.actions.list ?? '',
  get: bootstrap.actions.get ?? '',
  create: bootstrap.actions.create ?? '',
  update: bootstrap.actions.update ?? '',
  delete: bootstrap.actions.delete ?? '',
  toggle: bootstrap.actions.toggle ?? '',
  tagList: bootstrap.actions.tagList ?? '',
  strategyList: bootstrap.actions.strategyList ?? '',
  saveViewOptions: bootstrap.actions.saveViewOptions ?? '',
}

const flags = ref<FeatureFlagItem[]>([])
const tags = ref<FeatureTagItem[]>([])
const strategyTypes = ref<StrategyTypeItem[]>([])
const isListLoading = ref(true)
const processingCodes = ref<string[]>([])
const listError = ref('')
const notice = ref<Notice | null>(null)
const displayMode = ref<FeatureFlagsDisplayMode>(normalizeDisplayMode(bootstrap.viewOptions?.displayMode))
const activeFilter = ref<FeatureFlagsFilterCode>('all')
const searchQuery = ref('')
const selectedTag = ref(props.initialTagId ?? '')
const currentPage = ref(1)

const {
  isModalOpen,
  isModalLoading,
  isSaving,
  isDeleting,
  editingCode,
  formErrors,
  formNotice,
  fieldErrors,
  form,
  detailMeta,
  isEditMode,
  modalTitle,
  hasStrategyTypes,
  openCreateModal,
  openEditModal,
  dismissModal,
  submitForm,
  deleteCurrentFlag,
  updateFormField,
  addStrategy,
  removeStrategy,
  changeStrategyType,
  handleStrategyFieldChange,
  getStrategyFields,
} = useFeatureFlagEditor({
  canWrite: () => props.canWrite,
  actions,
  flags,
  strategyTypes,
  runAdminAction,
  showNotice,
  genericErrorMessage,
})

const displayOptions: FeatureFlagsDisplayOption[] = [
  { code: 'split', label: 'Обзор' },
  { code: 'table', label: 'Таблица' },
  { code: 'cards', label: 'Карточки' },
]

const filteredFlags = computed(() => flags.value
  .filter((flag) => isFlagMatchedByFilter(flag, activeFilter.value))
  .filter((flag) => isFlagMatchedBySearch(flag, searchQuery.value))
  .filter((flag) => !selectedTag.value || String(flag.tagId) === selectedTag.value))
const filterItems = computed<FeatureFlagsFilterItem[]>(() => [
  { code: 'all', label: 'Все', count: flags.value.length, tone: 'blue' },
  { code: 'enabled', label: 'Включённые', count: countFlagsByFilter('enabled'), tone: 'green' },
  { code: 'disabled', label: 'Выключенные', count: countFlagsByFilter('disabled'), tone: 'gray' },
  { code: 'deleting', label: 'Скоро удаление', count: countFlagsByFilter('deleting'), tone: 'yellow' },
  { code: 'expired', label: 'Просроченные', count: countFlagsByFilter('expired'), tone: 'red' },
])
const totalPages = computed(() => Math.max(1, Math.ceil(filteredFlags.value.length / FLAGS_PAGE_SIZE)))
const paginatedFlags = computed(() => {
  const start = (currentPage.value - 1) * FLAGS_PAGE_SIZE
  return filteredFlags.value.slice(start, start + FLAGS_PAGE_SIZE)
})

watch(() => flags.value.length, () => setCurrentPage(currentPage.value))
watch(() => filteredFlags.value.length, () => setCurrentPage(currentPage.value))
watch([activeFilter, searchQuery, selectedTag], () => setCurrentPage(1))

void loadFlags()
void loadTags()
void loadStrategyTypes()

async function loadFlags(): Promise<void> {
  isListLoading.value = true
  listError.value = ''

  try {
    const response = await runAdminAction<{ items: FeatureFlagItem[] }>(actions.list)
    flags.value = response.items ?? []
  } catch (error) {
    listError.value = extractErrorText(error, genericErrorMessage())
    showNotice('error', listError.value)
  } finally {
    isListLoading.value = false
  }
}

async function loadTags(): Promise<void> {
  if (!actions.tagList) {
    tags.value = []
    return
  }

  try {
    const response = await runAdminAction<{ items: FeatureTagItem[] }>(actions.tagList)
    tags.value = response.items ?? []
  } catch {
    tags.value = []
  }
}

async function loadStrategyTypes(): Promise<void> {
  if (!actions.strategyList) {
    strategyTypes.value = []
    return
  }

  try {
    const response = await runAdminAction<{ items: StrategyTypeItem[] }>(actions.strategyList)
    strategyTypes.value = response.items ?? []
  } catch {
    strategyTypes.value = []
  }
}

async function toggleFlag(flag: FeatureFlagItem, value: boolean): Promise<void> {
  if (!props.canWrite || isProcessing(flag.code)) {
    return
  }

  processingCodes.value = [...processingCodes.value, flag.code]

  try {
    const response = await runAdminAction<{ enabled: boolean }>(actions.toggle, {
      code: flag.code,
      enabled: value ? 1 : 0,
    })

    flag.enabled = response.enabled
    showNotice('success', Loc('SHOLOKHOV_FEATUREFLAG_MSG_STATUS_UPDATED'))
  } catch (error) {
    showNotice('error', extractErrorText(error, genericErrorMessage()))
  } finally {
    processingCodes.value = processingCodes.value.filter((item) => item !== flag.code)
  }
}

function isProcessing(code: string): boolean {
  return processingCodes.value.includes(code)
}

function openTagsPage(): void {
  emit('manageTags')
}

function changeDisplayMode(mode: FeatureFlagsDisplayMode): void {
  if (displayMode.value === mode) {
    return
  }

  displayMode.value = mode
  void saveDisplayMode(mode)
}

async function saveDisplayMode(mode: FeatureFlagsDisplayMode): Promise<void> {
  if (!actions.saveViewOptions) {
    return
  }

  try {
    await runAdminAction(actions.saveViewOptions, { displayMode: mode })
  } catch (error) {
    showNotice('error', extractErrorText(error, 'Не удалось сохранить способ отображения'))
  }
}

function normalizeDisplayMode(mode: unknown): FeatureFlagsDisplayMode {
  return mode === 'table' || mode === 'cards' ? mode : 'split'
}

function changeFilter(filter: FeatureFlagsFilterCode): void {
  activeFilter.value = filter
}

function changeSearchQuery(query: string): void {
  searchQuery.value = query
}

function setCurrentPage(page: number): void {
  currentPage.value = Math.min(Math.max(1, page), totalPages.value)
}

function countFlagsByFilter(filter: FeatureFlagsFilterCode): number {
  return flags.value.filter((flag) => isFlagMatchedByFilter(flag, filter)).length
}

function showNotice(type: NoticeType, text: string): void {
  notice.value = { type, text }
  window.setTimeout(() => {
    if (notice.value?.text === text) {
      notice.value = null
    }
  }, 3500)
}

function runAdminAction<T>(action: string, data: Record<string, unknown> = {}): Promise<T> {
  return runAction<T>(action, data, genericErrorMessage())
}

function genericErrorMessage(): string {
  return Loc('SHOLOKHOV_FEATUREFLAG_MSG_ERROR') || Loc('SHOLOKHOV_FEATUREFLAG_TAGS_MSG_ERROR') || 'Не удалось выполнить операцию'
}
</script>

<template>
  <section class="ff-app">
    <FeatureFlagsHero
      :can-write="canWrite"
      @create="openCreateModal"
      @manage-tags="openTagsPage"
    />

    <NoticeMessage :notice="notice" />

    <FeatureFlagsPanel
      :active-filter="activeFilter"
      :can-write="canWrite"
      :current-page="currentPage"
      :display-mode="displayMode"
      :display-options="displayOptions"
      :filter-items="filterItems"
      :flags="displayMode === 'split' ? filteredFlags : paginatedFlags"
      :is-loading="isListLoading"
      :list-error="listError"
      :page-size="FLAGS_PAGE_SIZE"
      :processing-codes="processingCodes"
      :search-query="searchQuery"
      :tags="tags"
      :selected-tag="selectedTag"
      :source-items="flags.length"
      :strategy-types="strategyTypes"
      :total-items="filteredFlags.length"
      @create="openCreateModal"
      @display-mode-change="changeDisplayMode"
      @edit="openEditModal"
      @filter-change="changeFilter"
      @page-change="setCurrentPage"
      @search-change="changeSearchQuery"
      @tag-change="selectedTag = $event"
      @toggle="toggleFlag"
    />

    <AdminFooter />

    <FeatureFlagModal
      :detail-meta="detailMeta"
      :can-write="canWrite"
      :editing-code="editingCode"
      :field-errors="fieldErrors"
      :form="form"
      :form-errors="formErrors"
      :form-notice="formNotice"
      :get-strategy-fields="getStrategyFields"
      :has-strategy-types="hasStrategyTypes"
      :is-deleting="isDeleting"
      :is-edit-mode="isEditMode"
      :is-loading="isModalLoading"
      :is-open="isModalOpen"
      :is-saving="isSaving"
      :modal-title="modalTitle"
      :strategy-types="strategyTypes"
      :tags="tags"
      @add-strategy="addStrategy"
      @change-strategy-type="changeStrategyType"
      @delete="deleteCurrentFlag"
      @dismiss="dismissModal"
      @remove-strategy="removeStrategy"
      @strategy-field-change="handleStrategyFieldChange"
      @submit="submitForm"
      @update-form-field="updateFormField"
    />
  </section>
</template>
