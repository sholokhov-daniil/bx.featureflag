import { computed, reactive, ref, type Ref } from 'vue'
import type {
  ActionConfig,
  FeatureFlagDetailMeta,
  FeatureFlagEditableField,
  FeatureFlagForm,
  FeatureFlagItem,
  FeatureFlagStrategyFormItem,
  FeatureFlagStrategyItem,
  FeatureFlagUser,
  FieldErrors,
  ModalMode,
  Notice,
  NoticeType,
  StrategyField,
  StrategyTypeItem,
} from '@/types/featureFlag'
import { extractErrorList, extractErrorText } from '@/utils/apiErrors'
import { dateToInputFormat, dateToServerFormat } from '@/utils/featureFlagDates'
import { createFieldErrors, extractFeatureFlagFormErrorState } from '@/utils/featureFlagErrors'
import { Loc } from '@/utils/localization'

type EditorActions = Pick<ActionConfig, 'get' | 'create' | 'update' | 'delete'>
type AdminActionRunner = <T>(action: string, data?: Record<string, unknown>) => Promise<T>

interface FeatureFlagEditorOptions {
  canWrite: () => boolean
  actions: EditorActions
  flags: Ref<FeatureFlagItem[]>
  strategyTypes: Ref<StrategyTypeItem[]>
  runAdminAction: AdminActionRunner
  showNotice: (type: NoticeType, text: string) => void
  genericErrorMessage: () => string
}

export function useFeatureFlagEditor(options: FeatureFlagEditorOptions) {
  const isModalOpen = ref(false)
  const isModalLoading = ref(false)
  const isSaving = ref(false)
  const isDeleting = ref(false)
  const modalMode = ref<ModalMode>('create')
  const editingCode = ref('')
  const formErrors = ref<string[]>([])
  const formNotice = ref<Notice | null>(null)
  const fieldErrors = reactive<FieldErrors>(createFieldErrors())
  const form = reactive<FeatureFlagForm>({
    code: '',
    name: '',
    description: '',
    enabled: false,
    tagId: '',
    removePlannedAt: '',
    strategies: [],
  })
  const detailMeta = reactive<FeatureFlagDetailMeta>({
    createdBy: createEmptyUser(),
    createdAt: '',
    updatedAt: '',
  })

  const isEditMode = computed(() => modalMode.value === 'edit')
  const modalTitle = computed(() => isEditMode.value
    ? Loc('SHOLOKHOV_FEATUREFLAG_POPUP_EDIT_TITLE')
    : Loc('SHOLOKHOV_FEATUREFLAG_POPUP_CREATE_TITLE'))
  const hasStrategyTypes = computed(() => options.strategyTypes.value.some(isStrategyTypeAvailable))

  let strategyUid = 0

  function openCreateModal(): void {
    if (!options.canWrite()) {
      return
    }

    modalMode.value = 'create'
    editingCode.value = ''
    resetForm()
    clearMeta()
    formErrors.value = []
    resetFieldErrors()
    formNotice.value = null
    isModalLoading.value = false
    isModalOpen.value = true
  }

  async function openEditModal(code: string): Promise<void> {
    modalMode.value = 'edit'
    editingCode.value = code
    resetForm()
    clearMeta()
    formErrors.value = []
    resetFieldErrors()
    formNotice.value = null
    isModalLoading.value = true
    isModalOpen.value = true

    try {
      const feature = await options.runAdminAction<FeatureFlagItem>(options.actions.get, { code })
      hydrateForm(feature)
    } catch (error) {
      isModalOpen.value = false
      options.showNotice('error', extractErrorText(error, options.genericErrorMessage()))
    } finally {
      isModalLoading.value = false
    }
  }

  function closeModal(force = false): void {
    if (!force && (isSaving.value || isDeleting.value)) {
      return
    }

    isModalOpen.value = false
    isModalLoading.value = false
    formErrors.value = []
    resetFieldErrors()
    formNotice.value = null
  }

  function dismissModal(): void {
    closeModal()
  }

  async function submitForm(): Promise<void> {
    if (!options.canWrite() || isSaving.value) {
      return
    }

    isSaving.value = true
    formErrors.value = []
    resetFieldErrors()
    formNotice.value = null

    const payload = {
      code: isEditMode.value ? editingCode.value : form.code.trim(),
      name: form.name.trim(),
      description: form.description.trim(),
      enabled: form.enabled,
      tagId: form.tagId,
      removePlannedAt: dateToServerFormat(form.removePlannedAt),
      strategies: serializeStrategies(),
    }
    const action = isEditMode.value ? options.actions.update : options.actions.create

    try {
      const feature = await options.runAdminAction<FeatureFlagItem>(action, payload)

      if (isEditMode.value) {
        replaceFlag(feature)
        hydrateForm(feature)
        formNotice.value = { type: 'success', text: Loc('SHOLOKHOV_FEATUREFLAG_TAGS_MSG_UPDATED') }
      } else {
        options.flags.value = [feature, ...options.flags.value]
        modalMode.value = 'edit'
        hydrateForm(feature)
        formNotice.value = { type: 'success', text: Loc('SHOLOKHOV_FEATUREFLAG_TAGS_MSG_ADDED') }
      }

      formErrors.value = []
      resetFieldErrors()
    } catch (error) {
      const errorState = extractFeatureFlagFormErrorState(error, options.genericErrorMessage())
      formErrors.value = errorState.common
      applyFieldErrors(errorState.fields)
      formNotice.value = null
    } finally {
      isSaving.value = false
    }
  }

  async function deleteCurrentFlag(): Promise<void> {
    if (!options.canWrite() || !isEditMode.value || isDeleting.value || !confirm(Loc('SHOLOKHOV_FEATUREFLAG_TAGS_CONFIRM_DELETE'))) {
      return
    }

    isDeleting.value = true
    formErrors.value = []

    try {
      await options.runAdminAction(options.actions.delete, { code: editingCode.value })
      options.flags.value = options.flags.value.filter((item) => item.code !== editingCode.value)
      closeModal(true)
      options.showNotice('success', Loc('SHOLOKHOV_FEATUREFLAG_TAGS_MSG_DELETED'))
    } catch (error) {
      formErrors.value = extractErrorList(error, options.genericErrorMessage())
    } finally {
      isDeleting.value = false
    }
  }

  function updateFormField(field: FeatureFlagEditableField, value: string | boolean): void {
    if (!options.canWrite()) {
      return
    }

    switch (field) {
      case 'enabled':
        form.enabled = Boolean(value)
        break
      case 'code':
        form.code = String(value)
        break
      case 'name':
        form.name = String(value)
        break
      case 'description':
        form.description = String(value)
        break
      case 'tagId':
        form.tagId = String(value)
        break
      case 'removePlannedAt':
        form.removePlannedAt = String(value)
        break
    }
  }

  function addStrategy(): void {
    if (!options.canWrite()) {
      return
    }

    const type = options.strategyTypes.value.find(isStrategyTypeAvailable)?.code ?? ''
    if (!type) {
      return
    }

    form.strategies = [...form.strategies, createStrategyFormItem(type)]
  }

  function removeStrategy(index: number): void {
    if (options.canWrite()) {
      form.strategies = form.strategies.filter((_, itemIndex) => itemIndex !== index)
    }
  }

  function changeStrategyType(strategy: FeatureFlagStrategyFormItem, type: string): void {
    if (!options.canWrite() || !isStrategyTypeAvailable(getStrategyType(type))) {
      return
    }

    strategy.type = type
    strategy.config = createDefaultStrategyConfig(type)
  }

  function handleStrategyFieldChange(
    value: string,
    strategy: FeatureFlagStrategyFormItem,
    field: StrategyField,
  ): void {
    if (options.canWrite()) {
      strategy.config[field.code] = value
    }
  }

  function getStrategyFields(code: string): StrategyField[] {
    const strategyType = getStrategyType(code)
    return isStrategyTypeAvailable(strategyType) ? strategyType?.fields ?? [] : []
  }

  function getStrategyType(code: string): StrategyTypeItem | null {
    return options.strategyTypes.value.find((item) => item.code === code) ?? null
  }

  function isStrategyTypeAvailable(strategyType: StrategyTypeItem | null | undefined): boolean {
    return strategyType?.available !== false
  }

  function createStrategyFormItem(type: string, config: Record<string, unknown> = {}): FeatureFlagStrategyFormItem {
    const normalizedConfig = createDefaultStrategyConfig(type)
    const fields = getStrategyFields(type)

    if (fields.length === 0) {
      for (const [key, value] of Object.entries(config)) {
        normalizedConfig[key] = formatStrategyConfigValue(value)
      }
    } else {
      for (const field of fields) {
        if (config[field.code] !== undefined) {
          normalizedConfig[field.code] = formatStrategyConfigValue(config[field.code])
        }
      }
    }

    return {
      uid: `strategy-${++strategyUid}`,
      type,
      config: normalizedConfig,
    }
  }

  function createDefaultStrategyConfig(type: string): Record<string, string> {
    return Object.fromEntries(getStrategyFields(type).map((field) => [field.code, '']))
  }

  function formatStrategyConfigValue(value: unknown): string {
    if (Array.isArray(value)) {
      return value.map((item) => String(item)).join('\n')
    }

    return value === null || value === undefined ? '' : String(value)
  }

  function serializeStrategies(): FeatureFlagStrategyItem[] {
    return form.strategies
      .filter((strategy) => strategy.type !== '')
      .map((strategy) => ({ type: strategy.type, config: { ...strategy.config } }))
  }

  function hydrateForm(flag: FeatureFlagItem): void {
    editingCode.value = flag.code
    form.code = flag.code
    form.name = flag.name
    form.description = flag.description
    form.enabled = flag.enabled
    form.removePlannedAt = dateToInputFormat(flag.removePlannedAt)
    form.tagId = flag.tagId ? String(flag.tagId) : ''
    form.strategies = (flag.strategies ?? []).map((strategy) => createStrategyFormItem(strategy.type, strategy.config))
    detailMeta.createdBy = flag.createdBy
    detailMeta.createdAt = flag.createdAt
    detailMeta.updatedAt = flag.updatedAt
  }

  function resetForm(): void {
    form.code = ''
    form.name = ''
    form.description = ''
    form.enabled = false
    form.tagId = ''
    form.removePlannedAt = ''
    form.strategies = []
  }

  function clearMeta(): void {
    detailMeta.createdBy = createEmptyUser()
    detailMeta.createdAt = ''
    detailMeta.updatedAt = ''
  }

  function replaceFlag(flag: FeatureFlagItem): void {
    const index = options.flags.value.findIndex((item) => item.code === flag.code)
    if (index === -1) {
      options.flags.value = [flag, ...options.flags.value]
      return
    }

    const next = [...options.flags.value]
    next[index] = flag
    options.flags.value = next
  }

  function resetFieldErrors(): void {
    applyFieldErrors(createFieldErrors())
  }

  function applyFieldErrors(errors: FieldErrors): void {
    fieldErrors.code = [...errors.code]
    fieldErrors.name = [...errors.name]
    fieldErrors.description = [...errors.description]
    fieldErrors.enabled = [...errors.enabled]
    fieldErrors.tagId = [...errors.tagId]
    fieldErrors.strategies = [...errors.strategies]
  }

  return {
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
    closeModal,
    dismissModal,
    submitForm,
    deleteCurrentFlag,
    updateFormField,
    addStrategy,
    removeStrategy,
    changeStrategyType,
    handleStrategyFieldChange,
    getStrategyFields,
  }
}

function createEmptyUser(): FeatureFlagUser {
  return { id: 0, title: '', url: '' }
}
