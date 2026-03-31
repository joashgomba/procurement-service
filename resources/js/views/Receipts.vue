<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Goods Receipts (GRN)</h4>
        <div class="text-muted small">Enterprise GRN: PO lookup, delivery note upload, inspection, QC checklist, ready-for-payment.</div>
      </div>
      <button class="btn btn-primary" @click="openCreate"><i class="ti ti-plus me-1"></i>New GRN</button>
    </div>

    <!-- KPI Tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Pending Receipts</div><div class="kpi-value">{{ kpi.pending_receipts }}</div><div class="kpi-sub">Awaiting QC</div></div>
            <div class="kpi-icon"><i class="ti ti-alert-circle"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">In Inspection</div><div class="kpi-value">{{ kpi.in_inspection }}</div><div class="kpi-sub">QC ongoing</div></div>
            <div class="kpi-icon"><i class="ti ti-microscope"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Rejected / Partial</div><div class="kpi-value">{{ kpi.rejected_partial }}</div><div class="kpi-sub">Disposition required</div></div>
            <div class="kpi-icon"><i class="ti ti-ban"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div><div class="kpi-label">Ready for Payment</div><div class="kpi-value">{{ kpi.ready_for_payment }}</div><div class="kpi-sub">Passed QC</div></div>
            <div class="kpi-icon"><i class="ti ti-cash"></i></div>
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
            <input class="form-control" v-model="filters.q" @keyup.enter="page=1;load()" placeholder="GRN number or delivery note..." />
          </div>
          <div class="col-md-2">
            <label class="form-label">Inspection</label>
            <select class="form-select" v-model="filters.inspection_status" @change="page=1;load()">
              <option value="">All</option>
              <option value="pending">Pending</option>
              <option value="in_inspection">In Inspection</option>
              <option value="passed">Passed</option>
              <option value="failed">Failed</option>
              <option value="partial">Partial</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
        <div class="col-md-3">
          <label class="form-label">Warehouse</label>
          <select class="form-select" v-model="filters.warehouse" @change="load">
            <option value="">All</option>
            <option v-for="w in warehouses" :key="w.id" :value="w.name">
              {{ w.name }}
            </option>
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
                <th>PO</th>
                <th>Vendor</th>
                <th>Receipt</th>
                <th>Inspection</th>
                <th>Warehouse</th>
                <th class="text-end">Items</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id">
                <td class="fw-semibold">{{ r.number }}</td>
                <td>{{ r.purchase_order?.number ?? ('PO #' + r.purchase_order_id) }}</td>
                <td>{{ r.purchase_order?.vendor?.name ?? '-' }}</td>
                <td>{{ r.receipt_date ?? '-' }}</td>
                <td><span class="badge bg-label-secondary">{{ r.inspection_status }}</span></td>
                <td>{{ r.warehouse ?? '-' }}</td>
                <td class="text-end">{{ r.items_count ?? 0 }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary me-1" @click="openView(r.id)"><i class="ti ti-eye"></i></button>
                  <button class="btn btn-sm btn-outline-secondary" @click="openEdit(r.id)"><i class="ti ti-edit"></i></button>
                  <button class="btn btn-sm btn-outline-success" @click="downloadPdf(r.id)"><i class="ti ti-download"></i></button>
                </td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="8" class="text-muted">No GRNs found.</td></tr>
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

    <!-- GRN Workbench Modal -->
    <div v-if="wb.open" class="cc-modal-backdrop" @click.self="closeWb">
      <div class="cc-modal">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">{{ wb.mode==='create' ? 'Create GRN' : wb.mode==='edit' ? 'Edit GRN' : 'View GRN' }}</div>
            <div class="text-muted small">{{ wb.data.number || '—' }}</div>
          </div>
          <button class="btn btn-sm btn-outline-secondary" @click="closeWb"><i class="ti ti-x"></i></button>
        </div>

        <ul class="nav nav-pills mt-3">
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='header'}" @click="wb.tab='header'">Header</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='items'}" @click="wb.tab='items'">Items Received</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: wb.tab==='qc'}" @click="wb.tab='qc'">QC / Inspection</button></li>
        </ul>

        <!-- Header -->
        <div v-if="wb.tab==='header'" class="mt-3">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Purchase Order</label>
              <select class="form-select" v-model.number="wb.data.purchase_order_id" :disabled="wb.mode!=='create'" @change="onPickPo">
                <option value="">Select PO</option>
                <option v-for="p in pos" :key="p.id" :value="p.id">{{ p.number }} • {{ p.vendor?.name }}</option>
              </select>
              <div class="text-muted small mt-1">Selecting a PO auto-loads remaining quantities.</div>
            </div>

            <div class="col-md-3">
              <label class="form-label">Receipt Date</label>
              <input class="form-control" type="date" v-model="wb.data.receipt_date" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-3">
              <label class="form-label">Delivery Date</label>
              <input class="form-control" type="date" v-model="wb.data.delivery_date" :disabled="wb.mode==='view'" />
            </div>
            
            <div class="col-md-4">
              <label class="form-label">Warehouse</label>
              <select class="form-select" v-model="selectedWarehouse" :disabled="wb.mode==='view'">
                <option value="">— Select Warehouse —</option>
                <option v-for="w in warehouses" :key="w.id" :value="w.id">
                  {{ w.name }}<span v-if="w.code"> ({{ w.code }})</span>
                </option>
              </select>
              <div class="text-muted small mt-1" v-if="form.data.warehouse">
                Selected: {{ form.data.warehouse }}
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Delivery Note #</label>
              <input class="form-control" v-model="wb.data.delivery_note_number" :disabled="wb.mode==='view'" />
            </div>

            <div class="col-md-4">
              <label class="form-label">Delivery Note File</label>
              <input class="form-control" type="file" @change="onPickDeliveryNote" :disabled="wb.mode==='view'" />
              <div class="text-muted small mt-1" v-if="wb.data.delivery_note_path">
                Current: <a :href="fileUrl(wb.data.delivery_note_path)" target="_blank">Download</a>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Receipt Notes</label>
              <textarea class="form-control" rows="2" v-model="wb.data.notes" :disabled="wb.mode==='view'"></textarea>
            </div>
          </div>
        </div>

        <!-- Items -->
        <div v-if="wb.tab==='items'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Items Received</div>
            <div class="text-muted small">Capture received/accepted/rejected quantities per PO line.</div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Item</th><th>UoM</th>
                  <th class="text-end">Ordered</th>
                  <th class="text-end">Received</th>
                  <th class="text-end">Accepted</th>
                  <th class="text-end">Rejected</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(it,i) in wb.data.items" :key="i">
                  <td class="fw-semibold">{{ it.item_name }}</td>
                  <td>{{ it.uom || '-' }}</td>
                  <td class="text-end">{{ it.ordered_qty }}</td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.received_qty" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.accepted_qty" :disabled="wb.mode==='view'" /></td>
                  <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.rejected_qty" :disabled="wb.mode==='view'" /></td>
                </tr>
                <tr v-if="wb.data.items.length===0"><td colspan="6" class="text-muted">No items loaded. Select PO first.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- QC -->
        <div v-if="wb.tab==='qc'" class="mt-3">
          <div class="row g-2">
            <div class="col-md-4">
              <label class="form-label">Inspection Status</label>
              <select class="form-select" v-model="wb.data.inspection_status" :disabled="wb.mode==='view'">
                <option value="pending">Pending</option>
                <option value="in_inspection">In Inspection</option>
                <option value="passed">Passed</option>
                <option value="failed">Failed</option>
                <option value="partial">Partial</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Ready for Payment</label>
              <select class="form-select" v-model="wb.data.ready_for_payment" :disabled="wb.mode==='view'">
                <option :value="false">No</option>
                <option :value="true">Yes</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">QC Checklist (simple)</label>
              <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-primary w-100" @click="wb.data.qc_checklist.push({label:'',passed:true,notes:''})">
                Add Check
              </button>
            </div>

            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm table-striped">
                  <thead><tr><th>Check</th><th style="width:120px;">Passed</th><th>Notes</th><th style="width:60px;"></th></tr></thead>
                  <tbody>
                    <tr v-for="(c,i) in wb.data.qc_checklist" :key="i">
                      <td><input class="form-control form-control-sm" v-model="c.label" :disabled="wb.mode==='view'" /></td>
                      <td>
                        <select class="form-select form-select-sm" v-model="c.passed" :disabled="wb.mode==='view'">
                          <option :value="true">Yes</option>
                          <option :value="false">No</option>
                        </select>
                      </td>
                      <td><input class="form-control form-control-sm" v-model="c.notes" :disabled="wb.mode==='view'" /></td>
                      <td class="text-end">
                        <button v-if="wb.mode!=='view'" class="btn btn-sm btn-outline-danger" @click="wb.data.qc_checklist.splice(i,1)"><i class="ti ti-x"></i></button>
                      </td>
                    </tr>
                    <tr v-if="wb.data.qc_checklist.length===0"><td colspan="4" class="text-muted">No checks.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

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

const warehouses = ref([])

const form = reactive({
  id: null,
  data: {
    purchase_order_id: '',
    receipt_date: '',
    delivery_date: '',
    status: 'received',
    inspection_status: 'pending',
    warehouse: '',
    delivery_note_number: '',
    notes: '',
    qc_checklist: [],
    meta: {},
    items: [],
  },
})

const loadWarehouses = async () => {
  const res = await http.get('/warehouses', { params: { per_page: 200 } })
  const rows = res.data?.data ?? res.data ?? []
  warehouses.value = Array.isArray(rows) ? rows : []
}

const selectedWarehouse = computed({
  get() {
    return warehouses.value.find(w => w.name === form.data.warehouse)?.id ?? ''
  },
  set(id) {
    const row = warehouses.value.find(w => Number(w.id) === Number(id))
    form.data.warehouse = row?.name ?? ''
  },
})

const saveReceipt = async () => {
  const payload = { ...form.data }

  if (form.id) {
    await http.put(`/goods-receipts/${form.id}`, payload)
  } else {
    await http.post('/goods-receipts', payload)
  }
}

loadWarehouses()

const kpi = reactive({ pending_receipts: 0, in_inspection: 0, rejected_partial: 0, ready_for_payment: 0 })
const filters = reactive({ q: '', inspection_status: '', warehouse: '', from: '', to: '' })

const rows = ref([])
const pos = ref([])

const loading = ref(false)
const saving = ref(false)

const page = ref(1)
const perPage = ref(20)
const pagination = reactive({ meta: null, links: null })

const wb = reactive({ open: false, mode: 'view', tab: 'header', data: { items: [], qc_checklist: [] } })
const wbError = ref('')
const deliveryNoteFile = ref(null)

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


function downloadPdf(id) {
  window.open(`/api/v1/goods-receipts/${id}/pdf`, '_blank')
}

async function loadSummary() {
  const res = await http.get('/goods-receipts/summary')
  Object.assign(kpi, res.data)
}

async function loadPos() {
  const res = await http.get('/purchase-orders', { params: { per_page: 200 } })
  pos.value = res.data.data ?? res.data ?? []
}

async function load() {
  loading.value = true
  try {
    const res = await http.get('/goods-receipts', {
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
    purchase_order_id: '',
    receipt_date: '', delivery_date: '',
    status: 'received',
    inspection_status: 'pending',
    warehouse: '',
    delivery_note_number: '',
    delivery_note_path: '',
    notes: '',
    ready_for_payment: false,
    qc_checklist: [],
    items: [],
  }
  wbError.value = ''
  deliveryNoteFile.value = null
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
  const res = await http.get(`/goods-receipts/${id}`)
  wb.data = res.data
  wb.data.qc_checklist = wb.data.qc_checklist || []
}

async function openEdit(id) {
  resetWb()
  wb.mode = 'edit'
  wb.open = true
  const res = await http.get(`/goods-receipts/${id}`)
  wb.data = res.data
  wb.data.qc_checklist = wb.data.qc_checklist || []
}

function closeWb() {
  wb.open = false
}

function onPickDeliveryNote(e) {
  deliveryNoteFile.value = e.target.files?.[0] ?? null
}

async function onPickPo() {
  if (!wb.data.purchase_order_id) return
  // load PO details and map remaining qty
  const res = await http.get(`/purchase-orders/${wb.data.purchase_order_id}`)
  const po = res.data
  const items = (po.items || []).map(i => {
    const ordered = Number(i.quantity ?? 0)
    const received = Number(i.received_qty ?? 0)
    const remaining = Math.max(0, ordered - received)
    return {
      purchase_order_item_id: i.id,
      item_name: i.item_name,
      uom: i.uom,
      ordered_qty: ordered,
      unit_price: Number(i.unit_price ?? 0),
      received_qty: remaining,
      accepted_qty: remaining,
      rejected_qty: 0,
      qc_notes: '',
      qc_checklist: null,
    }
  })
  wb.data.items = items
}

async function saveWb() {
  saving.value = true
  wbError.value = ''
  try {
    if (wb.mode === 'create') {
      const fd = new FormData()
      for (const [k, v] of Object.entries(wb.data)) {
        if (k === 'items' || k === 'qc_checklist') continue
        fd.append(k, v ?? '')
      }
      fd.append('qc_checklist', JSON.stringify(wb.data.qc_checklist || []))
      fd.append('items', JSON.stringify(wb.data.items || []))
      if (deliveryNoteFile.value) fd.append('delivery_note_file', deliveryNoteFile.value)

      const res = await http.post('/goods-receipts', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      wb.data = res.data
      wb.mode = 'edit'
    } else {
      const fd = new FormData()
      for (const [k, v] of Object.entries(wb.data)) {
        if (k === 'items') continue // items immutable for now (enterprise: edit via reversal/adjustment)
        if (k === 'qc_checklist') {
          fd.append('qc_checklist', JSON.stringify(v || []))
          continue
        }
        fd.append(k, v ?? '')
      }
      if (deliveryNoteFile.value) fd.append('delivery_note_file', deliveryNoteFile.value)

      const res = await http.post(`/goods-receipts/${wb.data.id}?_method=PUT`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      wb.data = res.data
    }

    await load()
    await loadSummary()
  } catch (e) {
    wbError.value = e?.response?.data?.message ?? 'Failed to save GRN.'
  } finally {
    saving.value = false
  }
}

load()
loadPos()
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