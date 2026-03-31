import { defineStore } from 'pinia'

export const useTabsStore = defineStore('tabs', {
  state: () => ({
    tabs: [],
    activePath: '/',
  }),
  actions: {
    ensureTab(route) {
      const path = route.path
      const title = route.meta?.title ?? route.name ?? path
      const icon = route.meta?.icon ?? 'ti ti-file'
      if (!this.tabs.find((t) => t.path === path)) {
        this.tabs.push({ path, title, icon })
      }
      this.activePath = path
    },
    close(path) {
      const idx = this.tabs.findIndex((t) => t.path === path)
      if (idx === -1) return
      this.tabs.splice(idx, 1)
      if (this.activePath === path) {
        const fallback = this.tabs[idx - 1] ?? this.tabs[idx] ?? { path: '/' }
        this.activePath = fallback.path
      }
    },
    setActive(path) {
      this.activePath = path
    },
  },
})
