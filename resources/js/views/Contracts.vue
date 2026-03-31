<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Contract Management</h4>
        <div class="text-muted small">Lifecycle, renewals, milestones, clauses, signed documents, and expiry tracking.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading"><i class="ti ti-refresh me-1"></i>Refresh</button>
        <button class="btn btn-primary" @click="openCreate"><i class="ti ti-plus me-1"></i>New Contract</button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-indigo"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Total</div><div class="kpi-value">{{ summary.total }}</div><div class="kpi-sub">All contracts</div></div><div class="kpi-icon"><i class="ti ti-file-description"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-emerald"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Active</div><div class="kpi-value">{{ summary.active }}</div><div class="kpi-sub">In force</div></div><div class="kpi-icon"><i class="ti ti-check"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-amber"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Expiring Soon</div><div class="kpi-value">{{ summary.expiring_soon }}</div><div class="kpi-sub">Next 60 days</div></div><div class="kpi-icon"><i class="ti ti-clock"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-rose"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Auto Renew</div><div class="kpi-value">{{ summary.auto_renew }}</div><div class="kpi-sub">Renewable</div></div><div class="kpi-icon"><i class="ti ti-repeat"></i></div></div></div></div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-4"><label class="form-label">Search</label><input class="form-control" v-model="filters.q" placeholder="Number, title, type, contact..." @keyup.enter="page=1; load()" /></div>
          <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" v-model="filters.status" @change="page=1; load()"><option value="">All</option><option value="draft">Draft</option><option value="active">Active</option><option value="expired">Expired</option><option value="terminated">Terminated</option></select></div>
          <div class="col-md-2"><label class="form-label">Vendor</label><select class="form-select" v-model.number="filters.vendor_id" @change="page=1; load()"><option :value="0">All</option><option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option></select></div>
          <div class="col-md-2"><div class="form-check mt-4"><input id="expiringSoon" class="form-check-input" type="checkbox" v-model="filters.expiring_soon" @change="page=1; load()"><label for="expiringSoon" class="form-check-label">Expiring soon</label></div></div>
          <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary w-100" @click="page=1; load()"><i class="ti ti-search me-1"></i>Apply</button><button class="btn btn-outline-secondary" @click="resetFilters"><i class="ti ti-eraser"></i></button></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr><th>Number</th><th>Title</th><th>Vendor</th><th>Type</th><th>End</th><th>Status</th><th class="text-end">Value</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id">
                <td class="fw-semibold">{{ r.number }}</td>
                <td><div class="fw-semibold">{{ r.title }}</div><div class="text-muted small">{{ r.contact_name || '-' }}</div></td>
                <td>{{ r.vendor?.name || '-' }}</td>
                <td>{{ r.contract_type || '-' }}</td>
                <td><span :class="isExpiring(r.end_date) ? 'text-danger fw-semibold' : ''">{{ r.end_date || '-' }}</span></td>
                <td><span class="badge" :class="statusBadge(r.status)">{{ r.status }}</span></td>
                <td class="text-end">{{ money(r.contract_value) }}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" @click="openEdit(r.id)"><i class="ti ti-eye"></i></button></td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="8" class="text-muted">No contracts found.</td></tr>
            </tbody>
          </table>

          <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">Showing {{ pagination.meta.from || 0 }}–{{ pagination.meta.to || 0 }} of {{ pagination.meta.total || 0 }}</div>
            <div class="d-flex align-items-center gap-2">
              <button class="btn btn-sm btn-outline-secondary" :disabled="page<=1" @click="goToPage(page-1)">Prev</button>
              <button class="btn btn-sm btn-outline-secondary" :disabled="page >= (pagination.meta.last_page || 1)" @click="goToPage(page+1)">Next</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="modal.open" class="modal-mask" tabindex="-1" @keydown.esc="closeModal">
        <div class="modal-wrap" @click.self="closeModal">
          <div class="card shadow-lg border-0 modal-card">
            <div class="card-body modal-body-scroll">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h5 class="mb-1">{{ modal.id ? 'Edit Contract' : 'Create Contract' }}</h5>
                  <div class="text-muted small">Enterprise contract management with milestones, clauses, renewals, and signed documents.</div>
                </div>
                <button class="btn btn-sm btn-outline-secondary" @click="closeModal"><i class="ti ti-x"></i></button>
              </div>

              <ul class="nav nav-pills mt-3 flex-wrap gap-1">
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='general'}" @click="modal.tab='general'">General</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='milestones'}" @click="modal.tab='milestones'">Milestones</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='clauses'}" @click="modal.tab='clauses'">Clauses & Terms</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='documents'}" @click="modal.tab='documents'">Documents</button></li>
              </ul>

              <div v-if="modal.tab==='general'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-4"><label class="form-label">Vendor</label><select class="form-select" v-model="modal.data.vendor_id"><option value="">—</option><option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option></select></div>
                  <div class="col-md-4"><label class="form-label">Title</label><input class="form-control" v-model="modal.data.title" /></div>
                  <div class="col-md-4"><label class="form-label">Contract Type</label><input class="form-control" v-model="modal.data.contract_type" placeholder="e.g. MSA, SLA, Lease" /></div>

                  <div class="col-md-4"><label class="form-label">Contact Name</label><input class="form-control" v-model="modal.data.contact_name" /></div>
                  <div class="col-md-4"><label class="form-label">Contact Email</label><input class="form-control" v-model="modal.data.contact_email" /></div>
                  <div class="col-md-4"><label class="form-label">Contact Phone</label><input class="form-control" v-model="modal.data.contact_phone" /></div>

                  <div class="col-md-4"><label class="form-label">Start Date</label><input class="form-control" type="date" v-model="modal.data.start_date" /></div>
                  <div class="col-md-4"><label class="form-label">End Date</label><input class="form-control" type="date" v-model="modal.data.end_date" /></div>
                  <div class="col-md-4"><label class="form-label">Signed Date</label><input class="form-control" type="date" v-model="modal.data.signed_date" /></div>

                  <div class="col-md-4"><label class="form-label">Contract Value</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.contract_value" /></div>
                  <div class="col-md-4"><label class="form-label">Amount Paid</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.amount_paid" /></div>
                  <div class="col-md-4"><label class="form-label">Currency</label><input class="form-control" v-model="modal.data.currency" /></div>

                  <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" v-model="modal.data.status"><option value="draft">Draft</option><option value="active">Active</option><option value="expired">Expired</option><option value="terminated">Terminated</option></select></div>
                  <div class="col-md-3"><label class="form-label">Owner</label><input class="form-control" v-model="modal.data.owner" /></div>
                  <div class="col-md-3"><label class="form-label">Department</label><input class="form-control" v-model="modal.data.department" /></div>
                  <div class="col-md-3"><label class="form-label">Counterparty Ref</label><input class="form-control" v-model="modal.data.counterparty_reference" /></div>

                  <div class="col-md-3"><div class="form-check mt-4"><input id="autoRenew" class="form-check-input" type="checkbox" v-model="modal.data.auto_renew"><label for="autoRenew" class="form-check-label">Auto renew</label></div></div>
                  <div class="col-md-3"><label class="form-label">Renewal Term (months)</label><input class="form-control" type="number" v-model.number="modal.data.renewal_term_months" /></div>
                  <div class="col-md-3"><label class="form-label">Notice Days</label><input class="form-control" type="number" v-model.number="modal.data.renewal_notice_days" /></div>
                  <div class="col-md-3"><label class="form-label">Next Renewal</label><input class="form-control" type="date" v-model="modal.data.next_renewal_date" /></div>

                  <div class="col-12"><label class="form-label">Summary</label><textarea class="form-control" rows="2" v-model="modal.data.summary"></textarea></div>
                  <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="3" v-model="modal.data.description"></textarea></div>
                </div>
              </div>

              <div v-if="modal.tab==='milestones'" class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <div><div class="fw-semibold">Milestones</div><div class="text-muted small">Dynamic payment and delivery plan.</div></div>
                  <button class="btn btn-sm btn-outline-primary" @click="modal.data.milestones.push({ title:'', date:'', amount:0, status:'pending', notes:'' })"><i class="ti ti-plus me-1"></i>Add</button>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-striped align-middle table-ux">
                    <thead class="table-head-sticky"><tr><th>Milestone</th><th>Date</th><th>Amount</th><th>Status</th><th>Notes</th><th></th></tr></thead>
                    <tbody>
                      <tr v-for="(m,i) in modal.data.milestones" :key="i">
                        <td><input class="form-control form-control-sm" v-model="m.title" /></td>
                        <td><input class="form-control form-control-sm" type="date" v-model="m.date" /></td>
                        <td><input class="form-control form-control-sm" type="number" step="0.01" v-model.number="m.amount" /></td>
                        <td><select class="form-select form-select-sm" v-model="m.status"><option value="pending">Pending</option><option value="completed">Completed</option><option value="delayed">Delayed</option></select></td>
                        <td><input class="form-control form-control-sm" v-model="m.notes" /></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-danger" @click="modal.data.milestones.splice(i,1)"><i class="ti ti-x"></i></button></td>
                      </tr>
                      <tr v-if="!modal.data.milestones.length"><td colspan="6" class="text-muted">No milestones.</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <div v-if="modal.tab==='clauses'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center">
                      <div><div class="fw-semibold">Clauses</div><div class="text-muted small">Structured clauses JSON.</div></div>
                      <button class="btn btn-sm btn-outline-primary" @click="modal.data.clauses.push({ title:'', text:'' })">Add</button>
                    </div>
                    <div class="mt-2" v-for="(c,i) in modal.data.clauses" :key="'c'+i">
                      <div class="input-group mb-2">
                        <input class="form-control" v-model="c.title" placeholder="Clause title" />
                        <button class="btn btn-outline-danger" @click="modal.data.clauses.splice(i,1)"><i class="ti ti-x"></i></button>
                      </div>
                      <textarea class="form-control" rows="3" v-model="c.text" placeholder="Clause text"></textarea>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center">
                      <div><div class="fw-semibold">Terms</div><div class="text-muted small">Structured terms JSON.</div></div>
                      <button class="btn btn-sm btn-outline-primary" @click="modal.data.terms.push({ key:'', value:'' })">Add</button>
                    </div>
                    <div class="mt-2" v-for="(t,i) in modal.data.terms" :key="'t'+i">
                      <div class="input-group mb-2">
                        <input class="form-control" v-model="t.key" placeholder="Term key" />
                        <input class="form-control" v-model="t.value" placeholder="Term value" />
                        <button class="btn btn-outline-danger" @click="modal.data.terms.splice(i,1)"><i class="ti ti-x"></i></button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="modal.tab==='documents'" class="mt-3">
                <div class="row g-2">
                  <div class="col-md-3"><label class="form-label">Type</label><select class="form-select" v-model="doc.type"><option value="signed_contract">Signed Contract</option><option value="supporting">Supporting Document</option></select></div>
                  <div class="col-md-3"><label class="form-label">Title</label><input class="form-control" v-model="doc.title" /></div>
                  <div class="col-md-4"><label class="form-label">Notes</label><input class="form-control" v-model="doc.notes" /></div>
                  <div class="col-md-2"><label class="form-label">File</label><input class="form-control" type="file" @change="pickDoc" /></div>
                </div>
                <div class="d-flex justify-content-end mt-2"><button class="btn btn-outline-primary" @click="uploadDoc" :disabled="!modal.id || !doc.file"><i class="ti ti-upload me-1"></i>Upload</button></div>

                <div class="table-responsive mt-3">
                  <table class="table table-sm table-hover align-middle table-ux">
                    <thead class="table-head-sticky"><tr><th>Type</th><th>Title</th><th>Path</th><th class="text-end">Size</th></tr></thead>
                    <tbody>
                      <tr v-for="(d,i) in (modal.data.supporting_documents || [])" :key="i">
                        <td>{{ d.type }}</td>
                        <td>{{ d.title || '-' }}</td>
                        <td class="text-muted text-truncate" style="max-width:320px">{{ d.file_path }}</td>
                        <td class="text-end">{{ bytes(d.size_bytes) }}</td>
                      </tr>
                      <tr v-if="!(modal.data.supporting_documents || []).length"><td colspan="4" class="text-muted">No documents uploaded.</td></tr>
                    </tbody>
                  </table>
                </div>

                <div class="alert alert-warning mt-2 mb-0" v-if="!modal.id">Save the contract first before uploading documents.</div>
              </div>

              <div v-if="modal.error" class="alert alert-danger mt-3 mb-0">{{ modal.error }}</div>
              <div class="d-flex justify-content-between align-items-center mt-3">
                <button v-if="modal.id" class="btn btn-outline-danger" @click="remove" :disabled="savingModal"><i class="ti ti-trash me-1"></i>Delete</button>
                <div class="d-flex gap-2 ms-auto">
                  <button class="btn btn-outline-secondary" @click="closeModal" :disabled="savingModal">Cancel</button>
                  <button class="btn btn-primary" @click="save" :disabled="savingModal"><i class="ti ti-device-floppy me-1"></i>Save</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

  </div>
</template>

<script setup>
import { reactive, ref, Teleport } from 'vue'
import { http } from '../api/http'

const loading = ref(false)
const savingModal = ref(false)
const rows = ref([])
const vendors = ref([])
const summary = reactive({ total: 0, active: 0, expiring_soon: 0, auto_renew: 0 })
const filters = reactive({ q: '', status: '', vendor_id: 0, expiring_soon: false })
const page = ref(1)
const pagination = reactive({ meta: null })
const doc = reactive({ type: 'signed_contract', title: '', notes: '', file: null })

const modal = reactive({
  open: false,
  id: null,
  tab: 'general',
  error: '',
  data: {
    vendor_id: '',
    title: '',
    contract_type: '',
    contact_name: '',
    contact_email: '',
    contact_phone: '',
    start_date: '',
    end_date: '',
    signed_date: '',
    contract_value: 0,
    amount_paid: 0,
    currency: 'KES',
    status: 'draft',
    summary: '',
    description: '',
    auto_renew: false,
    renewal_term_months: null,
    renewal_notice_days: 30,
    next_renewal_date: '',
    owner: '',
    department: '',
    counterparty_reference: '',
    milestones: [],
    clauses: [],
    terms: [],
    supporting_documents: [],
  },
})

const money = (v) => Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const bytes = (v) => `${(Number(v || 0) / 1024).toFixed(1)} KB`
const isExpiring = (dateStr) => !!dateStr && new Date(dateStr) <= new Date(new Date().getTime() + 60 * 24 * 60 * 60 * 1000)

const statusBadge = (s) => {
  if (s === 'active') return 'bg-label-success'
  if (s === 'expired') return 'bg-label-warning'
  if (s === 'terminated') return 'bg-label-danger'
  return 'bg-label-secondary'
}

const normalizePaginated = (res) => {
  const d = res.data
  pagination.meta = d.meta || null
  return Array.isArray(d.data) ? d.data : []
}

const loadVendors = async () => {
  const res = await http.get('/vendors', { params: { per_page: 200 } })
  vendors.value = (res.data?.data ?? res.data ?? []).map(v => ({ id: v.id, name: v.name }))
}

const loadSummary = async () => {
  Object.assign(summary, (await http.get('/contracts/summary')).data || {})
}

const load = async () => {
  loading.value = true
  try {
    const res = await http.get('/contracts', { params: { ...filters, vendor_id: filters.vendor_id || undefined, page: page.value } })
    rows.value = normalizePaginated(res)
  } finally {
    loading.value = false
  }
}

const reloadAll = async () => Promise.allSettled([load(), loadSummary(), loadVendors()])
const goToPage = async (p) => { page.value = Math.max(1, Number(p)); await load() }
const resetFilters = () => { filters.q=''; filters.status=''; filters.vendor_id=0; filters.expiring_soon=false; page.value=1; load() }

const openCreate = () => {
  modal.open = true
  modal.id = null
  modal.tab = 'general'
  modal.error = ''
  modal.data = {
    vendor_id: '',
    title: '',
    contract_type: '',
    contact_name: '',
    contact_email: '',
    contact_phone: '',
    start_date: '',
    end_date: '',
    signed_date: '',
    contract_value: 0,
    amount_paid: 0,
    currency: 'KES',
    status: 'draft',
    summary: '',
    description: '',
    auto_renew: false,
    renewal_term_months: null,
    renewal_notice_days: 30,
    next_renewal_date: '',
    owner: '',
    department: '',
    counterparty_reference: '',
    milestones: [],
    clauses: [],
    terms: [],
    supporting_documents: [],
  }
}

const openEdit = async (id) => {
  modal.open = true
  modal.id = id
  modal.tab = 'general'
  modal.error = ''
  modal.data = { ...(await http.get(`/contracts/${id}`)).data }
}

const closeModal = () => { modal.open = false }
const save = async () => {
  savingModal.value = true
  modal.error = ''
  try {
    if (modal.id) await http.put(`/contracts/${modal.id}`, modal.data)
    else {
      const res = await http.post('/contracts', modal.data)
      modal.id = res.data?.id
      modal.data = res.data
    }
    await reloadAll()
  } catch (e) {
    modal.error = e?.response?.data?.message ?? 'Failed to save.'
  } finally {
    savingModal.value = false
  }
}

const remove = async () => {
  if (!modal.id) return
  savingModal.value = true
  try {
    await http.delete(`/contracts/${modal.id}`)
    modal.open = false
    await reloadAll()
  } finally {
    savingModal.value = false
  }
}

const pickDoc = (e) => { doc.file = e.target.files?.[0] ?? null }
const uploadDoc = async () => {
  if (!modal.id || !doc.file) return
  const fd = new FormData()
  fd.append('type', doc.type)
  fd.append('title', doc.title || '')
  fd.append('notes', doc.notes || '')
  fd.append('file', doc.file)
  await http.post(`/contracts/${modal.id}/documents`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  Object.assign(doc, { type: doc.type, title: '', notes: '', file: null })
  modal.data = { ...(await http.get(`/contracts/${modal.id}`)).data }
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

.table-ux td,.table-ux th{vertical-align:middle}
.table-head-sticky th{position:sticky;top:0;z-index:2;background:var(--bs-body-bg)}

.modal-mask{
  position:fixed;
  inset:0;
  z-index:2000;
  background:rgba(0,0,0,.45);
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:auto;
  padding:24px;
}

.modal-wrap{
  width:min(1180px, calc(100vw - 48px));
  margin-inline:auto;
}

.modal-card{
  border-radius:16px;
  max-height:calc(100vh - 48px);
  overflow:hidden;
}

.modal-body-scroll{
  max-height:calc(100vh - 48px);
  overflow:auto;
  padding-right:4px;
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

@media (max-width: 1199.98px){
  .modal-mask{
    padding:16px;
  }

  .modal-wrap{
    width:calc(100vw - 32px);
  }

  .modal-card,
  .modal-body-scroll{
    max-height:calc(100vh - 32px);
  }
}
</style>