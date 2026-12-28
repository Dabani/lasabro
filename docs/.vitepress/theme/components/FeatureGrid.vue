<script setup lang="ts">
import { withBase } from 'vitepress'

const cards = [
  { title: 'Platform', text: 'Understand the framework, architecture and shared contracts.', href: '/ARCHITECTURE', icon: '◈' },
  { title: 'Plugins', text: 'Explore modular capabilities and the rules that connect them.', href: '/PLUGIN-DEVELOPMENT', icon: '▦' },
  { title: 'Editions', text: 'Assemble complete applications for a sector or organization.', href: '/STARTER-KIT', icon: '◇' },
  { title: 'Contributors', text: 'Learn how to extend, test, document and release LASABRO.', href: '/PLUGIN-DEVELOPMENT', icon: '⌘' },
]
</script>

<template>
  <div class="lasabro-feature-grid">
    <a v-for="card in cards" :key="card.title" class="lasabro-feature-card" :href="withBase(card.href)">
      <span class="lasabro-feature-icon" aria-hidden="true">{{ card.icon }}</span>
      <span class="lasabro-feature-title">{{ card.title }}</span>
      <span class="lasabro-feature-text">{{ card.text }}</span>
      <span class="lasabro-feature-link">Explore <span aria-hidden="true">→</span></span>
    </a>
  </div>
</template>

<style scoped>
.lasabro-feature-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin: 28px 0;
}
.lasabro-feature-card {
  display: flex;
  flex-direction: column;
  min-height: 176px;
  padding: 20px;
  border: 1px solid var(--vp-c-divider);
  border-radius: 14px;
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
  text-decoration: none;
  transition: border-color 160ms ease, transform 160ms ease;
}
.lasabro-feature-card:hover {
  border-color: var(--vp-c-brand-1);
  transform: translateY(-2px);
  text-decoration: none;
}
.lasabro-feature-icon {
  color: var(--vp-c-brand-1);
  font-size: 24px;
  line-height: 1;
  margin-bottom: 15px;
}
.lasabro-feature-title { font-weight: 700; font-size: 16px; }
.lasabro-feature-text { margin-top: 7px; color: var(--vp-c-text-2); font-size: 13px; line-height: 1.55; }
.lasabro-feature-link { margin-top: auto; padding-top: 15px; color: var(--vp-c-brand-1); font-size: 13px; font-weight: 650; }
@media (max-width: 560px) {
  .lasabro-feature-grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
  .lasabro-feature-card { transition: none; }
  .lasabro-feature-card:hover { transform: none; }
}
</style>
