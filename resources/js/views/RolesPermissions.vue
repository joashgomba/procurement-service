<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Roles & Permissions</h4>
        <div class="text-muted small">Module security matrix and direct user role assignment for the full procurement suite.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="load" :disabled="loading">
          <i class="ti ti-refresh me-1"></i>Refresh
        </button>
        <button v-if="activeTab === 'roles'" class="btn btn-primary" @click="openRoleModal">
          <i class="ti ti-plus me-1"></i>New Role
        </button>
      </div>
    </div>

    <!-- KPI tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Roles</div>
              <div class="kpi-value">{{ roles.length }}</div>
              <div class="kpi-sub">Configured profiles</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-users-group"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Permissions</div>
              <div class="kpi-value">{{ permissions.length }}</div>
              <div class="kpi-sub">Available controls</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-lock-access"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Modules</div>
              <div class="kpi-value">{{ modules.length }}</div>
              <div class="kpi-sub">Protected areas</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-layout-grid"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Assigned Users</div>
              <div class="kpi-value">{{ userAssignments.length }}</div>
              <div class="kpi-sub">Users in matrix</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-user-check"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="card mb-3">
      <div class="card-body py-2">
        <ul class="nav nav-pills gap-2">
          <li class="nav-item">
            <button
              class="nav-link"
              :class="{ active: activeTab === 'roles' }"
              @click="activeTab = 'roles'"
            >
              <i class="ti ti-lock-access me-1"></i>Roles
            </button>
          </li>
          <li class="nav-item">
            <button
              class="nav-link"
              :class="{ active: activeTab === 'assignments' }"
              @click="activeTab = 'assignments'"
            >
         <i class="ti ti-user-check me-1"></i>User Role Assignment
            </button>
          </li>
        </ul>
      </div>
    </div>

    <!-- Roles tab -->
    <div v-if="activeTab === 'roles'" class="card mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
          <div>
            <h6 class="mb-0">Roles</h6>
            <div class="text-muted small">Manage role profiles and permission coverage.</div>
          </div>
          <div style="min-width: 280px;">
            <input class="form-control" v-model="search" placeholder="Search role code, name, description..." />
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Description</th>
                <th class="text-center">Permissions</th>
                <th class="text-end">Coverage</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in filteredRoles" :key="r.id">
                <td class="fw-semibold">{{ r.code }}</td>
                <td>{{ r.name }}</td>
                <td class="text-muted">{{ r.description || '-' }}</td>
                <td class="text-center">
                  <span class="badge bg-label-secondary">{{ r.permissions?.length || 0 }}</span>
                </td>
                <td class="text-end" style="min-width: 180px;">
                  <div class="d-flex align-items-center justify-content-end gap-2">
                    <div class="progress role-progress">
                      <div
                        class="progress-bar"
                        role="progressbar"
                        :style="{ width: permissionPercent(r) + '%' }"
                        :aria-valuenow="permissionPercent(r)"
                        aria-valuemin="0"
                        aria-valuemax="100"
                      />
                    </div>
                    <span class="small fw-semibold">{{ permissionPercent(r) }}%</span>
                  </div>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary" @click="editRole(r)">
                    <i class="ti ti-edit"></i>
                  </button>
                </td>
              </tr>
              <tr v-if="!filteredRoles.length">
                <td colspan="6" class="text-muted">No roles found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Assignments tab -->
    <div v-if="activeTab === 'assignments'" class="card mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
          <div>
            <h6 class="mb-0">User Role Assignment</h6>
            <div class="text-muted small">Assign one or more procurement roles directly to each user.</div>
          </div>

          <div class="d-flex gap-2 flex-wrap">
            <input
              class="form-control"
              style="min-width: 220px;"
              v-model="userSearch"
              placeholder="Search user ID..."
            />
            <button class="btn btn-outline-primary" @click="addAssignmentRow">
              <i class="ti ti-plus me-1"></i>Add User
            </button>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr>
                <th style="width: 180px;">User ID</th>
                <th>Assigned Roles</th>
                <th style="width: 210px;" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in filteredAssignments" :key="row._key">
                <td>
                  <input
                    class="form-control form-control-sm"
                    type="number"
                    min="1"
                    v-model.number="row.user_id"
                    placeholder="Enter user ID"
                  />
                </td>
                <td>
                  <div class="row g-2">
                    <div
                      v-for="role in roles"
                      :key="role.id"
                      class="col-xl-3 col-lg-4 col-md-6"
                    >
                      <label class="border rounded px-2 py-2 w-100 small d-flex align-items-center gap-2 role-chip">
                        <input
                          type="checkbox"
                          :checked="row.role_ids.includes(role.id)"
                          @change="toggleAssignedRole(row, role.id)"
                        />
                        <span>
                          <span class="fw-semibold d-block">{{ role.name }}</span>
                          <span class="text-muted">{{ role.code }}</span>
                        </span>
                      </label>
                    </div>
                  </div>
                </td>
                <td class="text-end">
                  <div class="d-flex justify-content-end gap-2">
                    <button class="btn btn-sm btn-outline-success" @click="saveAssignment(row)">
                      <i class="ti ti-device-floppy"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" @click="removeAssignmentRow(index)">
                      <i class="ti ti-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!filteredAssignments.length">
                <td colspan="3" class="text-muted">No user assignments loaded.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="assignmentMessage" class="alert alert-success mt-3 mb-0">
          {{ assignmentMessage }}
        </div>
        <div v-if="assignmentError" class="alert alert-danger mt-3 mb-0">
          {{ assignmentError }}
        </div>
      </div>
    </div>

    <!-- Role modal -->
    <Teleport to="body">
      <div v-if="roleModal.open" class="modal-mask" tabindex="-1" @keydown.esc="roleModal.open=false">
        <div class="modal-wrap" @click.self="roleModal.open=false">
          <div class="card modal-card border-0 shadow-lg">
            <div class="card-body modal-body-scroll">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <h5 class="mb-1">{{ roleModal.id ? 'Edit Role' : 'Create Role' }}</h5>
                  <div class="text-muted small">Build a reusable security profile across all procurement modules.</div>
                </div>
                <button class="btn btn-sm btn-outline-secondary" @click="roleModal.open=false">
                  <i class="ti ti-x"></i>
                </button>
              </div>

              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Code</label>
                  <input class="form-control" v-model="roleModal.data.code" :disabled="!!roleModal.id" placeholder="e.g. procurement_manager" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Name</label>
                  <input class="form-control" v-model="roleModal.data.name" placeholder="e.g. Procurement Manager" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Description</label>
                  <input class="form-control" v-model="roleModal.data.description" placeholder="Describe this role..." />
                </div>
              </div>

              <div class="card border mt-3">
                <div class="card-body py-3">
                  <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <div>
                      <div class="fw-semibold">Permission Matrix</div>
                      <div class="text-muted small">Toggle permissions by module or by action.</div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                      <button class="btn btn-sm btn-outline-primary" @click="selectAllPermissions">
                        <i class="ti ti-check me-1"></i>Select All
                      </button>
                      <button class="btn btn-sm btn-outline-secondary" @click="clearAllPermissions">
                        <i class="ti ti-square me-1"></i>Clear All
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div class="table-responsive mt-3 permission-table-wrap">
                <table class="table table-sm align-middle table-bordered permission-matrix">
                  <thead class="table-head-sticky">
                    <tr>
                      <th class="module-col">Module</th>
                      <th v-for="a in actions" :key="a" class="text-center action-col">
                        <div class="d-flex flex-column align-items-center gap-1">
                          <span class="text-capitalize">{{ prettyAction(a) }}</span>
                          <button class="btn btn-xs btn-outline-primary" @click="toggleActionColumn(a)">
                            {{ isActionFullySelected(a) ? 'Clear' : 'All' }}
                          </button>
                        </div>
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="m in modules" :key="m">
                      <td class="fw-semibold module-col">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                          <span>{{ prettyModule(m) }}</span>
                          <button class="btn btn-xs btn-outline-secondary" @click="toggleModuleRow(m)">
                            {{ isModuleFullySelected(m) ? 'Clear' : 'All' }}
                          </button>
                        </div>
                      </td>
                      <td v-for="a in actions" :key="`${m}.${a}`" class="text-center action-col">
                        <input type="checkbox" :checked="selected(`${m}.${a}`)" @change="toggle(`${m}.${a}`)" />
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="alert alert-light border mt-3 mb-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div>
                    <div class="fw-semibold">Selected Permissions</div>
                    <div class="text-muted small">{{ roleModal.data.permission_codes.length }} selected</div>
                  </div>
                  <div class="small fw-semibold">
                    Coverage: {{ roleModal.data.permission_codes.length }}/{{ permissions.length }}
                  </div>
                </div>
              </div>

              <div v-if="roleModal.error" class="alert alert-danger mt-3 mb-0">{{ roleModal.error }}</div>

              <div class="d-flex justify-content-end gap-2 mt-3">
                <button class="btn btn-outline-secondary" @click="roleModal.open=false">Cancel</button>
                <button class="btn btn-primary" @click="saveRole">
                  <i class="ti ti-device-floppy me-1"></i>Save
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { http } from '@/api/http'
import { computed, reactive, ref, Teleport } from 'vue'

const loading = ref(false)
const search = ref('')
const userSearch = ref('')
const activeTab = ref('roles')

const roles = ref([])
const permissions = ref([])
const userAssignments = ref([])
const assignmentMessage = ref('')
const assignmentError = ref('')

const modules = [
  'dashboard', 'requisitions', 'rfqs', 'evaluations', 'purchase_orders', 'receipts',
  'payments', 'vendors', 'contracts', 'warehouses', 'inventory', 'budgets', 'assets',
  'approvals', 'roles_permissions',
]

const actions = ['view', 'create', 'update', 'delete', 'submit', 'approve', 'reject', 'push_fms']

const roleModal = reactive({
  open: false,
  id: null,
  error: '',
  data: {
    code: '',
    name: '',
    description: '',
    permission_codes: [],
  },
})

const filteredRoles = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return roles.value

  return roles.value.filter(role => {
    return [role.code, role.name, role.description].some(v =>
      String(v || '').toLowerCase().includes(q),
    )
  })
})

const filteredAssignments = computed(() => {
  const q = userSearch.value.trim().toLowerCase()
  if (!q) return userAssignments.value

  return userAssignments.value.filter(row =>
    String(row.user_id || '').toLowerCase().includes(q),
  )
})

const prettyModule = m => String(m || '')
  .replaceAll('_', ' ')
  .replace(/\b\w/g, s => s.toUpperCase())

const prettyAction = a => {
  if (a === 'push_fms') return 'Push FMS'
  return String(a || '').replace(/\b\w/g, s => s.toUpperCase())
}

const permissionPercent = role => {
  const total = permissions.value.length || 1
  const count = role?.permissions?.length || 0
  return Math.round((count / total) * 100)
}

const normalizeAssignmentRows = rolesData => {
  const rows = []
  for (const role of rolesData) {
    for (const user of role.users || []) {
      const existing = rows.find(r => Number(r.user_id) === Number(user.id))
      if (existing) {
        if (!existing.role_ids.includes(role.id)) existing.role_ids.push(role.id)
      } else {
        rows.push({
          _key: `${user.id}-${role.id}-${Math.random().toString(36).slice(2, 8)}`,
          user_id: user.id,
          role_ids: [role.id],
        })
      }
    }
  }
  return rows
}

const load = async () => {
  loading.value = true
  assignmentMessage.value = ''
  assignmentError.value = ''
  try {
    const [rolesRes, permRes] = await Promise.all([
      http.get('/procurement-access/roles'),
      http.get('/procurement-access/permissions'),
    ])

    roles.value = Array.isArray(rolesRes.data) ? rolesRes.data : []
    permissions.value = Array.isArray(permRes.data) ? permRes.data : []

    userAssignments.value = normalizeAssignmentRows(roles.value)
  } finally {
    loading.value = false
  }
}

const openRoleModal = () => {
  roleModal.open = true
  roleModal.id = null
  roleModal.error = ''
  roleModal.data = { code: '', name: '', description: '', permission_codes: [] }
}

const editRole = role => {
  roleModal.open = true
  roleModal.id = role.id
  roleModal.error = ''
  roleModal.data = {
    code: role.code,
    name: role.name,
    description: role.description || '',
    permission_codes: (role.permissions || []).map(p => p.code),
  }
}

const selected = code => roleModal.data.permission_codes.includes(code)

const toggle = code => {
  if (selected(code)) {
    roleModal.data.permission_codes = roleModal.data.permission_codes.filter(c => c !== code)
  } else {
    roleModal.data.permission_codes.push(code)
  }
}

const moduleCodes = moduleName => actions.map(action => `${moduleName}.${action}`)
const actionCodes = actionName => modules.map(moduleName => `${moduleName}.${actionName}`)

const isModuleFullySelected = moduleName =>
  moduleCodes(moduleName).every(code => selected(code))

const isActionFullySelected = actionName =>
  actionCodes(actionName).every(code => selected(code))

const toggleModuleRow = moduleName => {
  const codes = moduleCodes(moduleName)
  if (codes.every(code => selected(code))) {
    roleModal.data.permission_codes = roleModal.data.permission_codes.filter(code => !codes.includes(code))
    return
  }

  const set = new Set(roleModal.data.permission_codes)
  codes.forEach(code => set.add(code))
  roleModal.data.permission_codes = Array.from(set)
}

const toggleActionColumn = actionName => {
  const codes = actionCodes(actionName)
  if (codes.every(code => selected(code))) {
    roleModal.data.permission_codes = roleModal.data.permission_codes.filter(code => !codes.includes(code))
    return
  }

  const set = new Set(roleModal.data.permission_codes)
  codes.forEach(code => set.add(code))
  roleModal.data.permission_codes = Array.from(set)
}

const selectAllPermissions = () => {
  roleModal.data.permission_codes = permissions.value.map(p => p.code)
}

const clearAllPermissions = () => {
  roleModal.data.permission_codes = []
}

const saveRole = async () => {
  roleModal.error = ''
  try {
    if (roleModal.id) {
      await http.put(`/procurement-access/roles/${roleModal.id}`, {
        name: roleModal.data.name,
        description: roleModal.data.description,
        permission_codes: roleModal.data.permission_codes,
      })
    } else {
      await http.post('/procurement-access/roles', roleModal.data)
    }

    roleModal.open = false
    await load()
  } catch (e) {
    roleModal.error = e?.response?.data?.message ?? 'Failed to save role.'
  }
}

const addAssignmentRow = () => {
  userAssignments.value.unshift({
    _key: `new-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    user_id: null,
    role_ids: [],
  })
}

const removeAssignmentRow = index => {
  userAssignments.value.splice(index, 1)
}

const toggleAssignedRole = (row, roleId) => {
  if (row.role_ids.includes(roleId)) {
    row.role_ids = row.role_ids.filter(id => id !== roleId)
  } else {
    row.role_ids = [...row.role_ids, roleId]
  }
}

const saveAssignment = async row => {
  assignmentMessage.value = ''
  assignmentError.value = ''

  if (!row.user_id) {
    assignmentError.value = 'User ID is required before saving role assignments.'
    return
  }

  try {
    await http.post('/procurement-access/assign-user-roles', {
      user_id: row.user_id,
      role_ids: row.role_ids,
    })

    assignmentMessage.value = `Roles updated successfully for user #${row.user_id}.`
    await load()
    activeTab.value = 'assignments'
  } catch (e) {
    assignmentError.value = e?.response?.data?.message ?? 'Failed to assign roles to user.'
  }
}

load()
</script>

<style scoped>
.kpi{border:0;color:#fff;overflow:hidden;position:relative}
.kpi .kpi-label{font-size:.78rem;letter-spacing:.04em;text-transform:uppercase;opacity:.85}
.kpi .kpi-value{font-size:1.7rem;font-weight:800;line-height:1.15;margin-top:.15rem}
.kpi .kpi-sub{font-size:.78rem;opacity:.85;margin-top:.35rem}
.kpi .kpi-icon{width:42px;height:42px;border-radius:14px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:1.2rem}
.kpi::after{content:"";position:absolute;right:-60px;top:-60px;width:140px;height:140px;border-radius:999px;background:rgba(255,255,255,.12)}
.kpi-indigo{background:linear-gradient(135deg,#4f46e5,#22c55e)}
.kpi-emerald{background:linear-gradient(135deg,#059669,#34d399)}
.kpi-amber{background:linear-gradient(135deg,#f59e0b,#ef4444)}
.kpi-rose{background:linear-gradient(135deg,#f43f5e,#8b5cf6)}

.table-ux td,.table-ux th{vertical-align:middle}
.table-head-sticky th{
  position:sticky;
  top:0;
  z-index:2;
  background:var(--bs-body-bg);
}

.role-progress{
  width:110px;
  height:8px;
  background:rgba(0,0,0,.08);
}

.permission-table-wrap{
  max-height:55vh;
  overflow:auto;
}

.permission-matrix .module-col{
  min-width:220px;
  position:sticky;
  left:0;
  z-index:1;
  background:var(--bs-body-bg);
}

.permission-matrix thead .module-col{
  z-index:3;
}

.permission-matrix .action-col{
  min-width:95px;
}

.role-chip{
  cursor:pointer;
  background:#fff;
}

.role-chip:hover{
  background:rgba(0,0,0,.02);
}

.btn-xs{
  font-size:.72rem;
  padding:.15rem .4rem;
  line-height:1.2;
}

.modal-mask{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.45);
  display:flex;
  align-items:center;
  justify-content:center;
  padding:24px;
  z-index:2000;
}

.modal-wrap{
  width:min(1180px, calc(100vw - 48px));
}

.modal-card{
  border-radius:16px;
  max-height:calc(100vh - 48px);
  overflow:hidden;
}

.modal-body-scroll{
  max-height:calc(100vh - 48px);
  overflow:auto;
}

@media (min-width: 1200px){
  .modal-mask{
    padding-left:calc(260px + 24px);
    padding-right:24px;
  }

  .modal-wrap{
    width:min(1180px, calc(100vw - 260px - 48px));
  }
}
</style>