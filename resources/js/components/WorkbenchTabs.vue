<template>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <a
      v-for="t in tabsStore.tabs"
      :key="t.path"
      href="javascript:void(0)"
      class="badge rounded-pill d-inline-flex align-items-center gap-2"
      :class="t.path === tabsStore.activePath ? 'bg-primary' : 'bg-label-primary'"
      @click.prevent="activate(t.path)"
    >
      <i :class="t.icon"></i>
      <span>{{ t.title }}</span>
      <i class="ti ti-x" style="cursor: pointer" @click.stop="close(t.path)"></i>
    </a>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useTabsStore } from '../stores/tabs'

const router = useRouter()
const tabsStore = useTabsStore()

const activate = async (path) => {
  tabsStore.setActive(path)
  await router.push(path)
}

const close = async (path) => {
  tabsStore.close(path)
  if (tabsStore.activePath !== router.currentRoute.value.path) {
    await router.push(tabsStore.activePath)
  }
}
</script>
