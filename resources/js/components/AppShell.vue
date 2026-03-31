<template>
  <teleport to="#spa-menu">
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Modules</span>
    </li>

    <li v-for="r in menuRoutes" :key="r.path" class="menu-item" :class="{ active: $route.path === r.path }">
      <a class="menu-link" href="javascript:void(0)" @click.prevent="go(r.path)">
        <i class="menu-icon tf-icons" :class="r.meta.icon"></i>
        <div>{{ r.meta.title }}</div>
      </a>
    </li>
  </teleport>

  <div class="card mb-3">
    <div class="card-body py-2">
      <WorkbenchTabs />
    </div>
  </div>

  <router-view />
</template>

<script setup>
import { computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useTabsStore } from '../stores/tabs'
import WorkbenchTabs from './WorkbenchTabs.vue'

const router = useRouter()
const route = useRoute()
const tabs = useTabsStore()

const menuRoutes = computed(() =>
  router.getRoutes().filter((r) => r.meta?.title).sort((a, b) => (a.path > b.path ? 1 : -1)),
)

const go = (path) => router.push(path)

watch(
  () => route.fullPath,
  () => tabs.ensureTab(route),
  { immediate: true },
)
</script>
