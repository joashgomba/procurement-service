<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Approvals</h4>
        <div class="text-muted small">Cross-module approval inbox, workflow setup, and action history.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading">
          <i class="ti ti-refresh me-1"></i>Refresh
        </button>
        <button class="btn btn-primary" @click="openWorkflowModal">
          <i class="ti ti-plus me-1"></i>New Workflow
        </button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-4">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Approval Inbox</div>
              <div class="kpi-value">{{ inbox.length }}</div>
              <div class="kpi-sub">Requests loaded</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-checklist"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-4">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Configured Workflows</div>
              <div class="kpi-value">{{ workflows.length }}</div>
              <div class="kpi-sub">Approval routes</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-git-branch"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-4">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Quick Actions</div>
              <div class="kpi-value">Approve</div>
              <div class="kpi-sub">Or reject from one place</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-bolt"></i></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h6 class="mb-3">Approval Requests</h6>
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Module</th>
                <th>Record</th>
                <th>Status</th>
                <th class="text-end">Amount</th>
                <th>Submitted</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in inbox" :key="r.id">
                <td>{{ r.module }}</td>
                <td>
                  <div class="fw-semibold">{{ r.record_number || ('#' + r.record_id) }}</div>
                  <div class="text-muted small">{{ r.workflow?.name || '-' }}</div>
                </td>
                <td><span class="badge bg-label-secondary">{{ r.status }}</span></td>
                <td class="text-end">{{ money(r.amount) }}</td>
                <td>{{ r.submitted_at || '-' }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-success me-1" @click="approve(r)" :disabled="r.status !== 'pending'">
                    Approve
                  </button>
                  <button class="btn btn-sm btn-outline-danger" @click="reject(r)" :disabled="r.status !== 'pending'">
                    Reject
                  </button>
                </td>
              </tr>
              <tr v-if="!inbox.length">
                <td colspan="6" class="text-muted">No approval requests.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h6 class="mb-3">Workflows</h6>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Module</th>
                <th>Name</th>
                <th>Active</th>
                <th>Steps</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="w in workflows" :key="w.id">
                <td>{{ w.module }}</td>
                <td>{{ w.name }}</td>
                <td>{{ w.is_active ? 'Yes' : 'No' }}</td>
                <td>{{ w.steps?.length || 0 }}</td>
              </tr>
              <tr v-if="!workflows.length">
                <td colspan="4" class="text-muted">No workflows configured.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="workflowModal.open" class="modal-mask">
        <div class="modal-wrap" @click.self="workflowModal.open=false">
          <div class="card modal-card border-0 shadow-lg">
            <div class="card-body modal-body-scroll">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Create Approval Workflow</h5>
                <button class="btn btn-sm btn-outline-secondary" @click="workflowModal.open=false">
                  <i class="ti ti-x"></i>
                </button>
              </div>

              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Module</label>
                  <select class="form-select" v-model="workflowModal.data.module">
                    <option v-for="m in modules" :key="m" :value="m">{{ prettyLabel(m) }}</option>
                  </select>
                </div>
                <div class="col-md-8">
                  <label class="form-label">Name</label>
                  <input class="form-control" v-model="workflowModal.data.name" placeholder="e.g. Purchase Order Approval Workflow" />
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
                <div>
                  <div class="fw-semibold">Steps</div>
                  <div class="text-muted small">Role-based or user-based routing.</div>
                </div>
                <button class="btn btn-sm btn-outline-primary" @click="addStep">
                  <i class="ti ti-plus me-1"></i>Add Step
                </button>
              </div>

              <div class="table-responsive">
                <table class="table table-sm align-middle">
                  <thead>
                    <tr>
                      <th style="width: 90px;">Order</th>
                      <th style="width: 140px;">Type</th>
                      <th style="min-width: 240px;">Role</th>
                      <th style="min-width: 180px;">User ID</th>
                      <th style="width: 140px;">Min Amount</th>
                      <th style="width: 140px;">Max Amount</th>
                      <th style="width: 70px;"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(s, i) in workflowModal.data.steps" :key="i">
                      <td>
                        <input class="form-control form-control-sm" type="number" v-model.number="s.step_order" />
                      </td>

                      <td>
                        <select class="form-select form-select-sm" v-model="s.approval_type" @change="onApprovalTypeChange(s)">
                          <option value="role">Role</option>
                          <option value="user">User</option>
                        </select>
                      </td>

                      <td>
                        <select
                          class="form-select form-select-sm"
                          v-model.number="s.role_id"
                          :disabled="s.approval_type !== 'role'"
                        >
                          <option :value="null">Select role</option>
                          <option v-for="role in roles" :key="role.id" :value="role.id">
                            {{ role.name }} <span v-if="role.code">({{ role.code }})</span>
                          </option>
                        </select>
                      </td>

                      <td>
                        <input
                          class="form-control form-control-sm"
                          type="number"
                          v-model.number="s.user_id"
                          :disabled="s.approval_type !== 'user'"
                          placeholder="Enter user ID"
                        />
                      </td>

                      <td>
                        <input class="form-control form-control-sm" type="number" step="0.01" v-model.number="s.min_amount" />
                      </td>

                      <td>
                        <input class="form-control form-control-sm" type="number" step="0.01" v-model.number="s.max_amount" />
                      </td>

                      <td class="text-end">
                        <button class="btn btn-sm btn-outline-danger" @click="workflowModal.data.steps.splice(i,1)">
                          <i class="ti ti-x"></i>
                        </button>
                      </td>
                    </tr>

                    <tr v-if="!workflowModal.data.steps.length">
                      <td colspan="7" class="text-muted text-center py-3">No workflow steps added yet.</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div v-if="workflowModal.error" class="alert alert-danger mt-3 mb-0">
                {{ workflowModal.error }}
              </div>

              <div class="d-flex justify-content-end gap-2 mt-3">
                <button class="btn btn-outline-secondary" @click="workflowModal.open=false">Cancel</button>
                <button class="btn btn-primary" @click="saveWorkflow">Save Workflow</button>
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
import { reactive, ref, Teleport } from 'vue'

const loading = ref(false)
const inbox = ref([])
const workflows = ref([])
const roles = ref([])

const modules = [
  'requisitions', 'rfqs', 'evaluations', 'purchase_orders', 'receipts',
  'payments', 'vendors', 'contracts', 'warehouses', 'inventory', 'budgets', 'assets',
]

const workflowModal = reactive({
  open: false,
  error: '',
  data: {
    module: 'requisitions',
    name: '',
    steps: [],
  },
})

const money = v =>
  Number(v || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })

const prettyLabel = value =>
  String(value || '')
    .replaceAll('_', ' ')
    .replace(/\b\w/g, c => c.toUpperCase())

const loadInbox = async () => {
  const res = await http.get('/approvals/inbox')
  inbox.value = res.data?.data ?? []
}

const loadWorkflows = async () => {
  const res = await http.get('/approvals/workflows')
  workflows.value = Array.isArray(res.data) ? res.data : []
}

const loadRoles = async () => {
  const res = await http.get('/procurement-access/roles')
  roles.value = Array.isArray(res.data) ? res.data : []
}

const reloadAll = async () => {
  loading.value = true
  try {
    await Promise.all([loadInbox(), loadWorkflows(), loadRoles()])
  } finally {
    loading.value = false
  }
}

const openWorkflowModal = () => {
  workflowModal.open = true
  workflowModal.error = ''
  workflowModal.data = {
    module: 'requisitions',
    name: '',
    steps: [],
  }
}

const addStep = () => {
  workflowModal.data.steps.push({
    step_order: workflowModal.data.steps.length + 1,
    approval_type: 'role',
    role_id: null,
    user_id: null,
    min_amount: null,
    max_amount: null,
    is_mandatory: true,
  })
}

const onApprovalTypeChange = step => {
  if (step.approval_type === 'role') {
    step.user_id = null
  } else if (step.approval_type === 'user') {
    step.role_id = null
  }
}

const validateWorkflow = () => {
  if (!workflowModal.data.name?.trim()) {
    return 'Workflow name is required.'
  }

  if (!workflowModal.data.steps.length) {
    return 'Please add at least one workflow step.'
  }

  for (const [index, step] of workflowModal.data.steps.entries()) {
    if (!step.step_order) {
      return `Step ${index + 1}: step order is required.`
    }

    if (step.approval_type === 'role' && !step.role_id) {
      return `Step ${index + 1}: please select a role.`
    }

    if (step.approval_type === 'user' && !step.user_id) {
      return `Step ${index + 1}: user ID is required for user-based routing.`
    }
  }

  return ''
}

const saveWorkflow = async () => {
  workflowModal.error = ''
  const validationError = validateWorkflow()
  if (validationError) {
    workflowModal.error = validationError
    return
  }

  try {
    await http.post('/approvals/workflows', workflowModal.data)
    workflowModal.open = false
    await reloadAll()
  } catch (e) {
    workflowModal.error = e?.response?.data?.message ?? 'Failed to save workflow.'
  }
}

const approve = async row => {
  await http.post(`/approvals/${row.id}/approve`, { comments: 'Approved from inbox' })
  await reloadAll()
}

const reject = async row => {
  await http.post(`/approvals/${row.id}/reject`, { comments: 'Rejected from inbox' })
  await reloadAll()
}

reloadAll()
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

.modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:24px;z-index:2000}
.modal-wrap{width:min(980px, calc(100vw - 48px))}
.modal-card{border-radius:16px;max-height:calc(100vh - 48px);overflow:hidden}
.modal-body-scroll{max-height:calc(100vh - 48px);overflow:auto}
</style>