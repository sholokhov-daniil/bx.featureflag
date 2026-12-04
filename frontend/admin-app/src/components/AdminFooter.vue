<script setup lang="ts">
import '../assets/styles/adminFooter.css'

const githubUrl = 'https://github.com/sholokhov-daniil/bx.featureflag'
</script>

<template>
  <footer class="ff-admin-footer">
    <div class="ff-admin-footer__content">
      <nav class="ff-admin-footer__links" aria-label="Полезные ссылки">
        <a class="ff-admin-footer__link" :href="githubUrl" target="_blank" rel="noopener noreferrer">
          <svg class="ff-admin-footer__icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.8c-2.8.6-3.4-1.2-3.4-1.2-.5-1.1-1.1-1.4-1.1-1.4-.9-.6.1-.6.1-.6 1 0 1.6 1 1.6 1 .9 1.5 2.4 1.1 2.9.9.1-.6.4-1.1.7-1.3-2.2-.3-4.6-1.1-4.6-4.9 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .9-.3 2.8 1a9.8 9.8 0 0 1 5 0c1.9-1.3 2.8-1 2.8-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.8-2.3 4.6-4.6 4.9.4.3.7 1 .7 2v2.4c0 .3.2.6.7.5A10 10 0 0 0 12 2Z" />
          </svg>
          <span>GitHub</span>
          <svg class="ff-admin-footer__external" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M6 3h7v7M13 3 6 10M11 13H3V5" />
          </svg>
        </a>
      </nav>
    </div>
  </footer>
</template>
