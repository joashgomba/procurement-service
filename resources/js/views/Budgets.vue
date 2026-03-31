// ============================================================
// FILE: resources/js/pages/Budgets.vue
// ============================================================
<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Budget Management</h4>
        <div class="text-muted small">Enterprise budgeting, control, commitments, encumbrance, and spend tracking.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading"><i class="ti ti-refresh me-1"></i>Refresh</button>
        <button class="btn btn-primary" @click="openCreate"><i class="ti ti-plus me-1"></i>New Budget Line</button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-indigo"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Allocated</div><div class="kpi-value">{{ money(summary.allocated) }}</div><div class="kpi-sub">Revised where available</div></div><div class="kpi-icon"><i class="ti ti-wallet"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-emerald"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Available</div><div class="kpi-value">{{ money(summary.available) }}</div><div class="kpi-sub">Free budget</div></div><div class="kpi-icon"><i class="ti ti-check"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-amber"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Committed</div><div class="kpi-value">{{ money(summary.committed) }}</div><div class="kpi-sub">Open obligations</div></div><div class="kpi-icon"><i class="ti ti-lock"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-rose"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Spent</div><div class="kpi-value">{{ money(summary.spent) }}</div><div class="kpi-sub">Actual consumption</div></div><div class="kpi-icon"><i class="ti ti-cash"></i></div></div></div></div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-3"><label class="form-label">FY</label><input class="form-control" v-model="filters.fiscal_year" @keyup.enter="page=1; load()" /></div>
          <div class="col-md-3"><label class="form-label">Department</label><input class="form-control" v-model="filters.department" @keyup.enter="page=1; load()" /></div>
          <div class="col-md-3"><label class="form-label">Cost Center</label><input class="form-control" v-model="filters.cost_center" @keyup.enter="page=1; load()" /></div>
          <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" v-model="filters.status" @change="page=1; load()"><option value="">All</option><option value="draft">Draft</option><option value="submitted">Submitted</option><option value="approved">Approved</option><option value="locked">Locked</option><option value="closed">Closed</option></select></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr><th>Budget Line</th><th>FY</th><th>Department</th><th>Status</th><th class="text-end">Allocated</th><th class="text-end">Committed</th><th class="text-end">Spent</th><th class="text-end">Available</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <tr v-for="b in rows" :key="b.id">
                <td><div class="fw-semibold">{{ b.budget_line }}</div><div class="text-muted small">{{ b.account_code || '-' }} • {{ b.cost_center || '-' }}</div></td>
                <td>{{ b.fiscal_year }}</td>
                <td>{{ b.department || '-' }}</td>
                <td><span class="badge" :class="statusBadge(b.status)">{{ b.status }}</span></td>
                <td class="text-end">{{ money(effectiveAllocated(b)) }}</td>
                <td class="text-end">{{ money(b.committed + b.encumbered) }}</td>
                <td class="text-end">{{ money(b.spent) }}</td>
                <td class="text-end" :class="available(b) < 0 ? 'text-danger fw-semibold' : ''">{{ money(available(b)) }}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" @click="openEdit(b.id)"><i class="ti ti-eye"></i></button></td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="9" class="text-muted">No budget lines found.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div v-if="modal.open" class="modal-mask" tabindex="-1" @keydown.esc="closeModal">
      <div class="modal-wrap" @click.self="closeModal">
        <div class="card shadow-lg border-0 modal-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div><h5 class="mb-1">{{ modal.id ? 'Edit Budget Line' : 'Create Budget Line' }}</h5><div class="text-muted small">Planning, control, revision, and variance management.</div></div>
              <button class="btn btn-sm btn-outline-secondary" @click="closeModal"><i class="ti ti-x"></i></button>
            </div>

            <div class="row g-3 mt-1">
              <div class="col-md-3"><label class="form-label">Fiscal Year</label><input class="form-control" v-model="modal.data.fiscal_year" /></div>
              <div class="col-md-5"><label class="form-label">Budget Line</label><input class="form-control" v-model="modal.data.budget_line" /></div>
              <div class="col-md-4"><label class="form-label">Owner</label><input class="form-control" v-model="modal.data.owner" /></div>

              <div class="col-md-3"><label class="form-label">Department</label><input class="form-control" v-model="modal.data.department" /></div>
              <div class="col-md-3"><label class="form-label">Cost Center</label><input class="form-control" v-model="modal.data.cost_center" /></div>
              <div class="col-md-3"><label class="form-label">Account Code</label><input class="form-control" v-model="modal.data.account_code" /></div>
              <div class="col-md-3"><label class="form-label">Currency</label><input class="form-control" v-model="modal.data.currency" /></div>

              <div class="col-md-3"><label class="form-label">Allocated</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.allocated" /></div>
              <div class="col-md-3"><label class="form-label">Revised Allocated</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.revised_allocated" /></div>
              <div class="col-md-2"><label class="form-label">Committed</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.committed" /></div>
              <div class="col-md-2"><label class="form-label">Encumbered</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.encumbered" /></div>
              <div class="col-md-2"><label class="form-label">Spent</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.spent" /></div>

              <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" v-model="modal.data.status"><option value="draft">Draft</option><option value="submitted">Submitted</option><option value="approved">Approved</option><option value="locked">Locked</option><option value="closed">Closed</option></select></div>
              <div class="col-md-3"><label class="form-label">Period Start</label><input class="form-control" type="date" v-model="modal.data.period_start" /></div>
              <div class="col-md-3"><label class="form-label">Period End</label><input class="form-control" type="date" v-model="modal.data.period_end" /></div>
              <div class="col-md-3"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="carryForward" v-model="modal.data.carry_forward_allowed"><label class="form-check-label" for="carryForward">Carry forward allowed</label></div></div>

              <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" rows="3" v-model="modal.data.notes"></textarea></div>
            </div>

            <div v-if="modal.error" class="alert alert-danger mt-3 mb-0">{{ modal.error }}</div>
            <div class="d-flex justify-content-between align-items-center mt-3">
              <button v-if="modal.id" class="btn btn-outline-danger" @click="remove" :disabled="savingModal">Delete</button>
              <div class="d-flex gap-2 ms-auto">
                <button class="btn btn-outline-secondary" @click="closeModal" :disabled="savingModal">Cancel</button>
                <button class="btn btn-primary" @click="save" :disabled="savingModal">Save</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { http } from '../api/http'

const loading = ref(false)
const savingModal = ref(false)
const rows = ref([])
const summary = reactive({ allocated: 0, available: 0, committed: 0, spent: 0 })
const filters = reactive({ fiscal_year: '', department: '', cost_center: '', status: '' })
const page = ref(1)
const modal = reactive({
  open: false,
  id: null,
  error: '',
  data: {
    fiscal_year: '', budget_line: '', department: '', currency: 'KES', cost_center: '', account_code: '',
    owner: '', period_start: '', period_end: '', allocated: 0, revised_allocated: 0, committed: 0,
    encumbered: 0, spent: 0, status: 'draft', carry_forward_allowed: false, notes: '',
  },
})

const money = (v) => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const effectiveAllocated = (b) => Number(b.revised_allocated || 0) > 0 ? Number(b.revised_allocated) : Number(b.allocated || 0)
const available = (b) => effectiveAllocated(b) - Number(b.committed || 0) - Number(b.encumbered || 0) - Number(b.spent || 0)
const statusBadge = (s) => s === 'approved' ? 'bg-label-success' : (s === 'locked' ? 'bg-label-warning' : 'bg-label-secondary')

const normalizePaginated = (res) => Array.isArray(res.data?.data) ? res.data.data : []
const loadSummary = async () => Object.assign(summary, (await http.get('/budgets/summary')).data || {})
const load = async () => {
  loading.value = true
  try { rows.value = normalizePaginated(await http.get('/budgets', { params: { ...filters, page: page.value } })) }
  finally { loading.value = false }
}
const reloadAll = async () => Promise.allSettled([load(), loadSummary()])
const openCreate = () => { modal.open = true; modal.id = null; modal.error=''; modal.data = { fiscal_year:'', budget_line:'', department:'', currency:'KES', cost_center:'', account_code:'', owner:'', period_start:'', period_end:'', allocated:0, revised_allocated:0, committed:0, encumbered:0, spent:0, status:'draft', carry_forward_allowed:false, notes:'' } }
const openEdit = async (id) => { modal.open = true; modal.id = id; modal.error=''; modal.data = (await http.get(`/budgets/${id}`)).data }
const closeModal = () => { modal.open = false }
const save = async () => {
  savingModal.value = true
  try { modal.id ? await http.put(`/budgets/${modal.id}`, modal.data) : await http.post('/budgets', modal.data); modal.open = false; await reloadAll() }
  catch (e) { modal.error = e?.response?.data?.message ?? 'Failed to save.' }
  finally { savingModal.value = false }
}
const remove = async () => {
  if (!modal.id) return
  savingModal.value = true
  try { await http.delete(`/budgets/${modal.id}`); modal.open = false; await reloadAll() }
  finally { savingModal.value = false }
}

reloadAll()
</script>

<style scoped>
.kpi{border:0;color:#fff;overflow:hidden;position:relative}.kpi .kpi-label{font-size:.78rem;letter-spacing:.04em;text-transform:uppercase;opacity:.85}.kpi .kpi-value{font-size:1.3rem;font-weight:800;line-height:1.15;margin-top:.15rem}.kpi .kpi-sub{font-size:.78rem;opacity:.85;margin-top:.35rem}.kpi .kpi-icon{width:42px;height:42px;border-radius:14px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:1.2rem}.kpi::after{content:"";position:absolute;right:-60px;top:-60px;width:140px;height:140px;border-radius:999px;background:rgba(255,255,255,.12)}.kpi-indigo{background:linear-gradient(135deg,#4f46e5,#22c55e)}.kpi-emerald{background:linear-gradient(135deg,#059669,#34d399)}.kpi-amber{background:linear-gradient(135deg,#f59e0b,#ef4444)}.kpi-rose{background:linear-gradient(135deg,#f43f5e,#8b5cf6)}
.table-ux td,.table-ux th{vertical-align:middle}.table-head-sticky th{position:sticky;top:0;z-index:2;background:var(--bs-body-bg)}
.modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px;z-index:1050}.modal-wrap{width:100%;max-width:1000px}.modal-card{border-radius:16px}
</style>