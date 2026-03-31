<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Purchase Orders</h4>
        <div class="text-muted small">Enterprise PO workbench (approval, delivery, financials, documents, PDF).</div>
      </div>
      <button class="btn btn-primary" @click="openCreate"><i class="ti ti-plus me-1"></i>New PO</button>
    </div>

    <!-- KPI Tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Total POs</div><div class="kpi-value">{{ kpi.total_pos }}</div><div class="kpi-sub">All statuses</div></div>
            <div class="kpi-icon"><i class="ti ti-file-invoice"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Pending Approval</div><div class="kpi-value">{{ kpi.pending_approval }}</div><div class="kpi-sub">Workflow</div></div>
            <div class="kpi-icon"><i class="ti ti-clock"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Partially Received</div><div class="kpi-value">{{ kpi.partially_received }}</div><div class="kpi-sub">GRNs exist</div></div>
            <div class="kpi-icon"><i class="ti ti-truck-delivery"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Total Value (YTD)</div><div class="kpi-value">{{ money(kpi.total_value_ytd) }}</div><div class="kpi-sub">{{ year }}</div></div>
            <div class="kpi-icon"><i class="ti ti-currency-dollar"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Search</label>
            <input class="form-control" v-model="filters.q" @keyup.enter="page=1;load()" placeholder="PO number or vendor..." />
          </div>
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" v-model="filters.status" @change="page=1;load()">
              <option value="">All</option>
              <option value="draft">Draft</option>
              <option value="issued">Issued</option>
              <option value="acknowledged">Acknowledged</option>
              <option value="partially_received">Partially Received</option>
              <option value="received">Received</option>
              <option value="closed">Closed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Approval</label>
            <select class="form-select" v-model="filters.approval_status" @change="page=1;load()">
              <option value="">All</option>
              <option value="draft">Draft</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">From</label>
            <input class="form-control" type="date" v-model="filters.from" @change="page=1;load()" />
          </div>
          <div class="col-md-2">
            <label class="form-label">To</label>
            <input class="form-control" type="date" v-model="filters.to" @change="page=1;load()" />
          </div>
          <div class="col-md-1 d-grid">
            <button class="btn btn-outline-primary" @click="page=1;load()"><i class="ti ti-search"></i></button>
          </div>
        </div>
      </div>
    </div>

    <!-- List -->
    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>

        <div v-else class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>Number</th>
                <th>Vendor</th>
                <th>Status</th>
                <th>Approval</th>
                <th>Issue</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id">
                <td class="fw-semibold">{{ r.number }}</td>
                <td>{{ r.vendor?.name ?? ('Vendor #' + r.vendor_id) }}</td>
                <td><span class="badge bg-label-secondary">{{ r.status }}</span></td>
                <td><span class="badge bg-label-secondary">{{ r.approval_status }}</span></td>
                <td>{{ r.issue_date ?? '-' }}</td>
                <td class="text-end fw-semibold">{{ money(r.grand_total ?? r.total_amount) }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary me-1" @click="openView(r.id)"><i class="ti ti-eye"></i></button>
                  <button class="btn btn-sm btn-outline-secondary me-1" @click="openEdit(r.id)"><i class="ti ti-edit"></i></button>
                  <button class="btn btn-sm btn-outline-success" @click="downloadPdf(r.id)"><i class="ti ti-download"></i></button>
                </td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="7" class="text-muted">No purchase orders found.</td></tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
          <div class="text-muted small">
            Showing {{ pagination.meta.from||0 }}–{{ pagination.meta.to||0 }} of {{ pagination.meta.total||0 }}
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <select class="form-select form-select-sm" style="width:90px" v-model.number="perPage" @change="page=1;load()">
              <option :value="10">10</option>
              <option :value="20">20</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
            <button class="btn btn-sm btn-outline-secondary" :disabled="page<=1" @click="goToPage(page-1)">Prev</button>
            <div class="btn-group">
              <button v-for="p in pageButtons" :key="String(p)" class="btn btn-sm"
                      :class="p===page ? 'btn-primary' : 'btn-outline-secondary'"
                      :disabled="p==='…'"
                      @click="p!=='…' && goToPage(p)">
                {{ p }}
              </button>
            </div>
            <button class="btn btn-sm btn-outline-secondary" :disabled="page >= (pagination.meta.last_page||1)" @click="goToPage(page+1)">Next</button>
          </div>
        </div>

      </div>
    </div>

    <!-- Workbench Modal -->
    <div v-if="wb.open" class="cc-modal-backdrop" @click.self="closeWb">
      <div class="cc-modal">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">{{ wb.mode==='create' ? 'Create Purchase Order' : wb.mode==='edit' ? 'Edit Purchase Order' : 'View Purchase Order' }}</div>
            <div class="text-muted small">{{ wb.data.number || '—' }}</div>
          </div>
          <button class="btn btn-sm btn-outline-secondary" @click="closeWb"><i class="ti ti-x"></i></button>
        </div>

        <ul class="nav nav-pills mt-3">
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='header'}" @click="wb.tab='header'">Header</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='items'}" @click="wb.tab='items'">Items</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='docs'}" @click="wb.tab='docs'">Documents</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='meta'}" @click="wb.tab='meta'">Meta</button></li>
        </ul>

        <!-- Header -->
        <div v-if="wb.tab==='header'" class="mt-3">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Vendor</label>
              <input class="form-control" v-model="wb.data.vendor_id" :disabled="true" v-if="wb.mode==='view'" />
              <select v-else class="form-select" v-model.number="wb.data.vendor_id">
                <option value="">Select vendor</option>
                <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.code }} - {{ v.name }}</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select class="form-select" v-model="wb.data.status" :disabled="wb.mode==='view'">
                <option value="draft">Draft</option>
                <option value="issued">Issued</option>
                <option value="acknowledged">Acknowledged</option>
                <option value="partially_received">Partially Received</option>
                <option value="received">Received</option>
                <option value="closed">Closed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Approval</label>
              <select class="form-select" v-model="wb.data.approval_status" :disabled="wb.mode==='view'">
                <option value="draft">Draft</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Issue Date</label>
              <input class="form-control" type="date" v-model="wb.data.issue_date" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-3">
              <label class="form-label">Expected Delivery</label>
              <input class="form-control" type="date" v-model="wb.data.expected_delivery_date" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-3">
              <label class="form-label">Currency</label>
              <input class="form-control" v-model="wb.data.currency" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-3">
              <label class="form-label">Incoterms</label>
              <input class="form-control" v-model="wb.data.incoterms" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-6">
              <label class="form-label">Payment Terms</label>
              <input class="form-control" v-model="wb.data.payment_terms" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-6">
              <label class="form-label">Delivery Address</label>
              <textarea class="form-control" rows="2" v-model="wb.data.delivery_address" :disabled="wb.mode==='view'"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Billing Address</label>
              <textarea class="form-control" rows="2" v-model="wb.data.billing_address" :disabled="wb.mode==='view'"></textarea>
            </div>

            <div class="col-md-4">
              <label class="form-label">Tax Amount</label>
              <input class="form-control" type="number" step="0.01" v-model.number="wb.data.tax_amount" :disabled="wb.mode==='view'" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Discount Amount</label>
              <input class="form-control" type="number" step="0.01" v-model.number="wb.data.discount_amount" :disabled="wb.mode==='view'" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Grand Total</label>
              <input class="form-control" :value="money(grandTotalPreview)" disabled />
            </div>
          </div>
        </div>

        <!-- Items -->
        <div v-if="wb.tab==='items'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold">Items</div>
            <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-primary" @click="addItem"><i class="ti ti-plus me-1"></i>Add</button>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Item</th><th>UoM</th>
                  <th class="text-end">Qty</th><th class="text-end">Unit</th><th class="text-end">Tax %</th>
                  <th class="text-end">Line</th>
                  <th style="width:60px;"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(it,i) in wb.data.items" :key="i">
                  <td><input class="form-control form-control-sm" v-model="it.item_name" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm" v-model="it.uom" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.quantity" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.unit_price" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.tax_rate" :disabled="wb.mode==='view'" /></td>
                  <td class="text-end fw-semibold">{{ money(lineTotal(it)) }}</td>
                  <td class="text-end">
                    <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-danger" @click="wb.data.items.splice(i,1)"><i class="ti ti-x"></i></button>
                  </td>
                </tr>
                <tr v-if="wb.data.items.length===0"><td colspan="7" class="text-muted">No items.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Docs -->
        <div v-if="wb.tab==='docs'" class="mt-3">
          <div class="row g-2 align-items-end" v-if="wb.mode!=='view'">
            <div class="col-md-3">
              <label class="form-label">Type</label>
              <select class="form-select" v-model="doc.type">
                <option value="attachment">Attachment</option>
                <option value="contract">Contract</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Title</label>
              <input class="form-control" v-model="doc.title" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Description</label>
              <input class="form-control" v-model="doc.description" />
            </div>
            <div class="col-md-2">
              <label class="form-label">File</label>
              <input class="form-control" type="file" @change="onPickDoc" />
            </div>
          </div>

          <div class="text-end mt-2" v-if="wb.mode!=='view'">
            <button class="btn btn-outline-primary" :disabled="!wb.data.id || !doc.file" @click="uploadDoc">
              Upload
            </button>
          </div>

          <div class="table-responsive mt-3">
            <table class="table table-sm">
              <thead><tr><th>Type</th><th>Title</th><th>Description</th><th>Download</th></tr></thead>
              <tbody>
                <tr v-for="d in (wb.data.documents||[])" :key="d.id">
                  <td><span class="badge bg-label-secondary">{{ d.type }}</span></td>
                  <td>{{ d.title || '-' }}</td>
                  <td class="text-muted">{{ d.description || '-' }}</td>
                  <td><a :href="fileUrl(d.file_path)" target="_blank">Download</a></td>
                </tr>
                <tr v-if="(wb.data.documents||[]).length===0"><td colspan="4" class="text-muted">No documents.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="alert alert-warning mt-2 mb-0" v-if="!wb.data.id">Save PO first to upload documents.</div>
        </div>

        <!-- Meta -->
        <div v-if="wb.tab==='meta'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center">
            <div class="fw-semibold">Meta</div>
            <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-primary" @click="metaRows.push({key:'',value:''})">Add</button>
          </div>
          <div class="table-responsive mt-2">
            <table class="table table-sm table-striped">
              <thead><tr><th style="width:35%;">Key</th><th>Value</th><th style="width:60px;"></th></tr></thead>
              <tbody>
                <tr v-for="(m,i) in metaRows" :key="i">
                  <td><input class="form-control form-control-sm" v-model="m.key" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm" v-model="m.value" :disabled="wb.mode==='view'" /></td>
                  <td class="text-end">
                    <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-danger" @click="metaRows.splice(i,1)"><i class="ti ti-x"></i></button>
                  </td>
                </tr>
                <tr v-if="metaRows.length===0"><td colspan="3" class="text-muted">No meta fields.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
          <button class="btn btn-outline-secondary" @click="closeWb">Close</button>
          <button v-if="wb.mode!=='view'" class="btn btn-primary" :disabled="saving" @click="saveWb">
            <i class="ti ti-device-floppy me-1"></i>Save
          </button>
        </div>

        <div v-if="wbError" class="alert alert-danger mt-3 mb-0">{{ wbError }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { http } from '../api/http'

const year = new Date().getFullYear()

const kpi = reactive({ total_pos: 0, pending_approval: 0, partially_received: 0, total_value_ytd: 0 })
const filters = reactive({ q: '', status: '', approval_status: '', from: '', to: '' })

const rows = ref([])
const vendors = ref([])

const loading = ref(false)
const saving = ref(false)

const page = ref(1)
const perPage = ref(20)
const pagination = reactive({ meta: null, links: null })

const wb = reactive({ open: false, mode: 'view', tab: 'header', data: { items: [], documents: [] } })
const wbError = ref('')

const doc = reactive({ type: 'attachment', title: '', description: '', file: null })
const metaRows = reactive([])

const money = (v) => Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

function normalizePaginated(res) {
  const d = res?.data
  if (d && Array.isArray(d.data)) {
    pagination.meta = d.meta || null
    pagination.links = d.links || null
    return d.data
  }
  pagination.meta = null
  pagination.links = null
  return Array.isArray(d) ? d : []
}

const pageButtons = computed(() => {
  const meta = pagination.meta
  if (!meta) return []
  const current = Number(meta.current_page || page.value || 1)
  const last = Number(meta.last_page || 1)
  const w = 2
  const pages = [1]
  const start = Math.max(2, current - w)
  const end = Math.min(last - 1, current + w)
  if (start > 2) pages.push('…')
  for (let i = start; i <= end; i++) pages.push(i)
  if (end < last - 1) pages.push('…')
  if (last > 1) pages.push(last)
  return pages.filter((v, idx) => idx === 0 || v !== pages[idx - 1])
})

function goToPage(p) {
  const last = pagination.meta?.last_page || 1
  page.value = Math.min(Math.max(1, Number(p)), Number(last))
  load()
}

function fileUrl(path) {
  if (!path) return '#'
  const p = String(path)
  if (p.startsWith('http')) return p
  if (p.startsWith('/storage/')) return p
  if (p.startsWith('storage/')) return '/' + p
  return '/storage/' + p.replace(/^\/+/, '')
}

async function loadSummary() {
  const res = await http.get('/purchase-orders/summary', { params: { year } })
  Object.assign(kpi, res.data)
}

async function loadVendors() {
  const res = await http.get('/vendors', { params: { per_page: 200 } })
  vendors.value = res.data.data ?? res.data ?? []
}

async function load() {
  loading.value = true
  try {
    const res = await http.get('/purchase-orders', {
      params: { ...filters, page: page.value, per_page: perPage.value },
    })
    rows.value = normalizePaginated(res)
  } finally {
    loading.value = false
  }
}

function resetWb() {
  wb.tab = 'header'
  wb.data = {
    id: null, number: null,
    vendor_id: '', status: 'draft', approval_status: 'draft',
    issue_date: '', expected_delivery_date: '',
    currency: 'KES',
    incoterms: '', payment_terms: '',
    delivery_address: '', billing_address: '',
    tax_amount: 0, discount_amount: 0,
    meta: {},
    items: [],
    documents: [],
  }
  metaRows.splice(0, metaRows.length)
  doc.file = null; doc.title = ''; doc.description = ''; doc.type = 'attachment'
  wbError.value = ''
}

function metaToObj() {
  const out = {}
  for (const r of metaRows) {
    const k = (r.key || '').trim()
    if (!k) continue
    out[k] = String(r.value ?? '')
  }
  return out
}

function objToMetaRows(obj) {
  metaRows.splice(0, metaRows.length)
  if (!obj || typeof obj !== 'object') return
  for (const [k, v] of Object.entries(obj)) metaRows.push({ key: k, value: String(v ?? '') })
}

const lineTotal = (it) => Number(it.quantity ?? 0) * Number(it.unit_price ?? 0)
const itemsTotal = computed(() => (wb.data.items || []).reduce((s, it) => s + lineTotal(it), 0))
const itemsTax = computed(() => (wb.data.items || []).reduce((s, it) => {
  const lt = lineTotal(it)
  const r = Number(it.tax_rate ?? 0)
  return s + (r > 0 ? lt * (r/100) : 0)
}, 0))
const grandTotalPreview = computed(() => (itemsTotal.value + (Number(wb.data.tax_amount ?? 0) || itemsTax.value) - Number(wb.data.discount_amount ?? 0)))

function addItem() {
  wb.data.items.push({ item_name: '', uom: '', quantity: 1, unit_price: 0, tax_rate: 0 })
}

function openCreate() {
  resetWb()
  wb.mode = 'create'
  wb.open = true
}

async function openView(id) {
  resetWb()
  wb.mode = 'view'
  wb.open = true
  const res = await http.get(`/purchase-orders/${id}`)
  wb.data = res.data
  objToMetaRows(wb.data.meta || {})
}

async function openEdit(id) {
  resetWb()
  wb.mode = 'edit'
  wb.open = true
  const res = await http.get(`/purchase-orders/${id}`)
  wb.data = res.data
  objToMetaRows(wb.data.meta || {})
}

function closeWb() {
  wb.open = false
}

async function saveWb() {
  saving.value = true
  wbError.value = ''
  try {
    wb.data.meta = metaToObj()
    wb.data.tax_amount = Number(wb.data.tax_amount ?? 0) || itemsTax.value
    wb.data.grand_total = grandTotalPreview.value

    if (wb.mode === 'create') {
      const res = await http.post('/purchase-orders', wb.data)
      wb.data = res.data
      wb.mode = 'edit'
    } else {
      const res = await http.put(`/purchase-orders/${wb.data.id}`, wb.data)
      wb.data = res.data
    }

    await load()
    await loadSummary()
  } catch (e) {
    wbError.value = e?.response?.data?.message ?? 'Failed to save PO.'
  } finally {
    saving.value = false
  }
}

function onPickDoc(e) {
  doc.file = e.target.files?.[0] ?? null
}

async function uploadDoc() {
  if (!wb.data.id || !doc.file) return
  const fd = new FormData()
  fd.append('type', doc.type)
  fd.append('title', doc.title || '')
  fd.append('description', doc.description || '')
  fd.append('file', doc.file)
  await http.post(`/purchase-orders/${wb.data.id}/documents`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  const res = await http.get(`/purchase-orders/${wb.data.id}`)
  wb.data = res.data
  doc.file = null; doc.title = ''; doc.description = ''
}

function downloadPdf(id) {
  window.open(`/api/v1/purchase-orders/${id}/pdf`, '_blank')
}

load()
loadVendors()
loadSummary()
</script>

<style scoped>
.cc-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1050;display:flex;align-items:flex-start;justify-content:center;padding:3rem 1rem;overflow:auto}
.cc-modal{width:min(1100px,100%);background:#fff;border-radius:16px;padding:16px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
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
</style>