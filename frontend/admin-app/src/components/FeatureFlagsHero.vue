<script setup lang="ts">
import '../assets/styles/adminHero.css'
import '../assets/styles/buttons.css'

defineProps<{
  canWrite: boolean
}>()

const emit = defineEmits<{
  create: []
  manageTags: []
}>()
</script>

<template>
  <header class="ff-hero">
    <div>
      <p>Управляйте доступностью функций без повторного развёртывания.</p>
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
        <span>Документация</span>
        <svg class="ff-doc-link__external" viewBox="0 0 16 16" aria-hidden="true">
          <path d="M6 3h7v7M13 3 6 10M11 13H3V5" />
        </svg>
      </a>
      <button type="button" class="ff-button ff-button--ghost" @click="emit('manageTags')">
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <path d="M2.5 3h6l8.8 7.5-6.8 6.8L2.5 9.5V3Z" />
          <circle cx="6" cy="6.5" r="1" />
        </svg>
        Управлять тегами
      </button>
      <button v-if="canWrite" type="button" class="ff-button ff-button--primary" @click="emit('create')">
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <path d="M10 4v12M4 10h12" />
        </svg>
        Добавить флаг
      </button>
    </div>
  </header>
</template>
