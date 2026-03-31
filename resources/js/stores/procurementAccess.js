import { http } from '@/api/http'
import { reactive } from 'vue'

const state = reactive({
  loaded: false,
  userId: 0,
  companyId: 0,
  roles: [],
  permissions: [],
})

const normalize = data => {
  state.loaded = true
  state.userId = Number(data?.user_id || 0)
  state.companyId = Number(data?.company_id || 0)
  state.roles = Array.isArray(data?.roles) ? data.roles : []
  state.permissions = Array.isArray(data?.permissions) ? data.permissions : []
}

export const procurementAccess = {
  state,
  async load() {
    const res = await http.get('/procurement-access/me')
    normalize(res.data || {})
  },
  has(permission) {
    return state.permissions.includes(permission)
  },
  hasAny(permissions = []) {
    return permissions.some(p => state.permissions.includes(p))
  },
  hasAll(permissions = []) {
    return permissions.every(p => state.permissions.includes(p))
  },
}