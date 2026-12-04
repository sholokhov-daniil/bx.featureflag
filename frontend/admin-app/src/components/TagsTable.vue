<script setup lang="ts">
import { computed, ref } from 'vue'
import type { FeatureTagItem } from '@/types/featureFlag'
import { DEFAULT_TAG_COLOR } from '@/utils/tagColors'
import '../assets/styles/table.css'
import '../assets/styles/tagsTable.css'

interface TagItem extends FeatureTagItem {
  featureFlagsCount?: number
  enabledFlagsCount?: number
}

const props = defineProps<{
  tags: TagItem[]
  isLoading: boolean
  error: string
  canWrite: boolean
  loadingLabel: string
  emptyLabel: string
  addLabel: string
}>()

const emit = defineEmits<{
  edit: [tag: TagItem]
  add: []
  showFlags: [tagId: number]
}>()

const searchQuery = ref('')
const filteredTags = computed(() => {
  const query = searchQuery.value.trim().toLocaleLowerCase('ru')
  if (!query) {
    return props.tags
  }

  return props.tags.filter(tag => tag.name.toLocaleLowerCase('ru').includes(query))
})
</script>

<template>
  <section class="ff-panel ff-tags-table" aria-labelledby="ff-tags-table-title">
    <div class="ff-tags-table__toolbar">
      <h2 id="ff-tags-table-title" class="ff-tags-table__title">
        Все теги
        <span class="ff-tags-table__count">{{ tags.length }}</span>
      </h2>

      <label class="ff-tags-table__search">
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <circle cx="8.5" cy="8.5" r="5.5" />
          <path d="m13 13 4 4" />
        </svg>
        <input v-model="searchQuery" type="search" placeholder="Найти тег" aria-label="Найти тег" />
      </label>
    </div>

    <div v-if="isLoading" class="ff-state">{{ loadingLabel }}</div>
    <div v-else-if="error" class="ff-state ff-state--error">{{ error }}</div>
    <div v-else-if="filteredTags.length === 0" class="ff-tags-table__empty">
      <span>{{ emptyLabel }}</span>
      <button v-if="canWrite && tags.length === 0" type="button" class="ff-button ff-button--primary" @click="emit('add')">
        {{ addLabel }}
      </button>
    </div>
    <div v-else class="ff-table-wrap">
      <table class="ff-table ff-table--tags ff-tags-table__grid">
        <colgroup>
          <col class="ff-tags-table__name-column" />
          <col class="ff-tags-table__flags-column" />
          <col class="ff-tags-table__enabled-column" />
          <col class="ff-tags-table__action-column" />
        </colgroup>
        <thead>
          <tr>
            <th scope="col">Название тега</th>
            <th scope="col">Фича-флаги</th>
            <th scope="col">Включённые</th>
            <th scope="col"><span class="ff-visually-hidden">Действия</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="tag in filteredTags" :key="tag.id">
            <td>
              <span class="ff-tags-table__tag-name">
                <span
                  class="ff-tags-table__color-dot"
                  :style="{ '--tag-color': tag.color || DEFAULT_TAG_COLOR }"
                  aria-hidden="true"
                ></span>
                <span>{{ tag.name }}</span>
              </span>
            </td>
            <td>
              <button
                type="button"
                class="ff-tags-table__flags-link"
                :aria-label="`Показать фича-флаги с тегом ${tag.name}: ${tag.featureFlagsCount ?? 0}`"
                :disabled="(tag.featureFlagsCount ?? 0) === 0"
                @click="emit('showFlags', tag.id)"
              >
                <span>{{ tag.featureFlagsCount ?? 0 }}</span>
                <svg viewBox="0 0 16 16" aria-hidden="true">
                  <path d="m6 3 5 5-5 5" />
                </svg>
              </button>
            </td>
            <td>{{ tag.enabledFlagsCount ?? 0 }}</td>
            <td class="ff-tags-table__action-cell">
              <button
                v-if="canWrite"
                type="button"
                class="ff-tags-table__edit"
                :aria-label="`Редактировать тег ${tag.name}`"
                @click="emit('edit', tag)"
              >
                <svg viewBox="0 0 20 20" aria-hidden="true">
                  <path d="m12.8 4.2 3 3M4 16l3.3-.7L16 6.6a2.1 2.1 0 0 0-3-3l-8.7 8.7L4 16Z" />
                </svg>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="ff-tags-table__footer">Всего тегов: {{ tags.length }}</div>
  </section>
</template>
