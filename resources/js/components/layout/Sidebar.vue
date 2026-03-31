<template>
  <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme sidebar-shell">
    <div class="app-brand demo sidebar-brand">
      <a class="app-brand-link" href="/">
        <span class="app-brand-text demo menu-text fw-semibold ms-2">Procurement</span>
      </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <div class="sidebar-menu-scroll">
      <ul class="menu-inner py-1">
        <template v-for="(item, idx) in menu" :key="idx">
          <li v-if="item.heading" class="menu-header small text-uppercase">
            <span class="menu-header-text">{{ item.heading }}</span>
          </li>

          <li v-else-if="item.section" class="menu-header small text-uppercase">
            <span class="menu-header-text">{{ item.section }}</span>
          </li>

          <li v-else class="menu-item" :class="{ active: isActive(item) }">
            <RouterLink class="menu-link" :to="item.to">
              <i class="menu-icon tf-icons" :class="item.icon"></i>
              <div>{{ item.title }}</div>
            </RouterLink>
          </li>
        </template>
      </ul>
    </div>
  </aside>
</template>

<script setup>
import menuConfig from '@/navigation/menu'
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const menu = computed(() => menuConfig)

function isActive(item) {
  if (!item?.to) return false
  if (item.to.name) return route.name === item.to.name
  return false
}
</script>

<style scoped>
.sidebar-shell {
  height: 100vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.sidebar-brand {
  flex: 0 0 auto;
}

.sidebar-menu-scroll {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
  scrollbar-width: thin;
}

.sidebar-menu-scroll::-webkit-scrollbar {
  width: 8px;
}

.sidebar-menu-scroll::-webkit-scrollbar-thumb {
  background: rgba(0, 0, 0, 0.18);
  border-radius: 999px;
}

.sidebar-menu-scroll::-webkit-scrollbar-track {
  background: transparent;
}

.menu-inner {
  margin: 0;
}

.menu-inner-shadow {
  flex: 0 0 auto;
}
</style>