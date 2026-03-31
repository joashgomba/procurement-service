<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Warehouse Management</h4>
        <div class="text-muted small">Enterprise warehouse setup, operational controls, and stock visibility.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading"><i class="ti ti-refresh me-1"></i>Refresh</button>
        <button class="btn btn-primary" @click="openCreate"><i class="ti ti-plus me-1"></i>New Warehouse</button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-indigo"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Warehouses</div><div class="kpi-value">{{ summary.total }}</div><div class="kpi-sub">All sites</div></div><div class="kpi-icon"><i class="ti ti-building-warehouse"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-emerald"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Active</div><div class="kpi-value">{{ summary.active }}</div><div class="kpi-sub">Operational</div></div><div class="kpi-icon"><i class="ti ti-circle-check"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-amber"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Stock Qty</div><div class="kpi-value">{{ shortNum(summary.stock_qty) }}</div><div class="kpi-sub">On hand</div></div><div class="kpi-icon"><i class="ti ti-packages"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-rose"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Low Stock Items</div><div class="kpi-value">{{ summary.low_stock_items }}</div><div class="kpi-sub">Needs attention</div></div><div class="kpi-icon"><i class="ti ti-alert-circle"></i></div></div></div></div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-4"><label class="form-label">Search</label><input class="form-control" v-model="filters.q" placeholder="Code, name, manager, location..." @keyup.enter="page=1; load()" /></div>
          <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" v-model="filters.status" @change="page=1; load()"><option value="">All</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="maintenance">Maintenance</option></select></div>
          <div class="col-md-5 d-flex gap-2"><button class="btn btn-outline-primary w-100" @click="page=1; load()">Apply</button><button class="btn btn-outline-secondary" @click="resetFilters"><i class="ti ti-eraser"></i></button></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky"><tr><th>Warehouse</th><th>Type</th><th>Manager</th><th>Status</th><th>Temp Ctrl</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <tr v-for="w in rows" :key="w.id">
                <td><div class="fw-semibold">{{ w.name }}</div><div class="text-muted small">{{ w.code }} • {{ w.location || '-' }}</div></td>
                <td>{{ w.warehouse_type || '-' }}</td>
                <td>{{ w.manager || '-' }}</td>
                <td><span class="badge" :class="statusBadge(w.status)">{{ w.status }}</span></td>
                <td>{{ w.temperature_controlled ? 'Yes' : 'No' }}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" @click="openEdit(w.id)"><i class="ti ti-eye"></i></button></td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="6" class="text-muted">No warehouses found.</td></tr>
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
              <div><h5 class="mb-1">{{ modal.id ? 'Edit Warehouse' : 'Create Warehouse' }}</h5><div class="text-muted small">Structure, controls, zones, and contact details.</div></div>
              <button class="btn btn-sm btn-outline-secondary" @click="closeModal"><i class="ti ti-x"></i></button>
            </div>

            <div class="row g-3 mt-1">
              <div class="col-md-4"><label class="form-label">Code</label><input class="form-control" v-model="modal.data.code" /></div>
              <div class="col-md-4"><label class="form-label">Name</label><input class="form-control" v-model="modal.data.name" /></div>
              <div class="col-md-4"><label class="form-label">Type</label><input class="form-control" v-model="modal.data.warehouse_type" placeholder="Main DC, Retail, Cold Room..." /></div>

              <div class="col-md-4"><label class="form-label">Location</label><input class="form-control" v-model="modal.data.location" /></div>
              <div class="col-md-4"><label class="form-label">Manager</label><input class="form-control" v-model="modal.data.manager" /></div>
              <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" v-model="modal.data.status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="maintenance">Maintenance</option></select></div>

              <div class="col-md-4"><label class="form-label">Contact Phone</label><input class="form-control" v-model="modal.data.contact_phone" /></div>
              <div class="col-md-4"><label class="form-label">Contact Email</label><input class="form-control" v-model="modal.data.contact_email" /></div>
              <div class="col-md-4"><label class="form-label">Capacity Units</label><input class="form-control" type="number" step="0.01" v-model.number="modal.data.capacity_units" /></div>

              <div class="col-md-4"><label class="form-label">Country</label><input class="form-control" v-model="modal.data.country" /></div>
              <div class="col-md-4"><label class="form-label">City</label><input class="form-control" v-model="modal.data.city" /></div>
              <div class="col-md-4"><label class="form-label">Address</label><input class="form-control" v-model="modal.data.address" /></div>

              <div class="col-md-4"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="temp" v-model="modal.data.temperature_controlled"><label class="form-check-label" for="temp">Temperature controlled</label></div></div>
              <div class="col-md-4"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="neg" v-model="modal.data.allow_negative_stock"><label class="form-check-label" for="neg">Allow negative stock</label></div></div>

              <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                  <div><div class="fw-semibold">Zones</div><div class="text-muted small">Structured warehouse zones JSON.</div></div>
                  <button class="btn btn-sm btn-outline-primary" @click="modal.data.zones.push({ code:'', name:'', notes:'' })">Add</button>
                </div>
                <div class="table-responsive mt-2">
                  <table class="table table-sm table-striped align-middle table-ux">
                    <thead class="table-head-sticky"><tr><th>Code</th><th>Name</th><th>Notes</th><th></th></tr></thead>
                    <tbody>
                      <tr v-for="(z,i) in modal.data.zones" :key="i">
                        <td><input class="form-control form-control-sm" v-model="z.code" /></td>
                        <td><input class="form-control form-control-sm" v-model="z.name" /></td>
                        <td><input class="form-control form-control-sm" v-model="z.notes" /></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-danger" @click="modal.data.zones.splice(i,1)"><i class="ti ti-x"></i></button></td>
                      </tr>
                      <tr v-if="!modal.data.zones.length"><td colspan="4" class="text-muted">No zones.</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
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
const summary = reactive({ total: 0, active: 0, stock_qty: 0, low_stock_items: 0 })
const filters = reactive({ q: '', status: '' })
const page = ref(1)
const modal = reactive({
  open: false,
  id: null,
  error: '',
  data: {
    code: '', name: '', location: '', manager: '', status: 'active', warehouse_type: '',
    contact_phone: '', contact_email: '', country: '', city: '', address: '',
    capacity_units: null, temperature_controlled: false, allow_negative_stock: false, zones: [],
  },
})

const shortNum = (v) => Number(v || 0).toLocaleString()
const statusBadge = (s) => s === 'active' ? 'bg-label-success' : (s === 'maintenance' ? 'bg-label-warning' : 'bg-label-secondary')

const normalizePaginated = (res) => Array.isArray(res.data?.data) ? res.data.data : []
const loadSummary = async () => Object.assign(summary, (await http.get('/warehouses/summary')).data || {})
const load = async () => {
  loading.value = true
  try { rows.value = normalizePaginated(await http.get('/warehouses', { params: { ...filters, page: page.value } })) }
  finally { loading.value = false }
}
const reloadAll = async () => Promise.allSettled([load(), loadSummary()])
const resetFilters = () => { filters.q=''; filters.status=''; page.value=1; load() }
const openCreate = () => { modal.open = true; modal.id = null; modal.error=''; modal.data = { code:'', name:'', location:'', manager:'', status:'active', warehouse_type:'', contact_phone:'', contact_email:'', country:'', city:'', address:'', capacity_units:null, temperature_controlled:false, allow_negative_stock:false, zones:[] } }
const openEdit = async (id) => { modal.open = true; modal.id = id; modal.error=''; modal.data = (await http.get(`/warehouses/${id}`)).data }
const closeModal = () => { modal.open = false }
const save = async () => {
  savingModal.value = true
  try { modal.id ? await http.put(`/warehouses/${modal.id}`, modal.data) : await http.post('/warehouses', modal.data); modal.open = false; await reloadAll() }
  catch (e) { modal.error = e?.response?.data?.message ?? 'Failed to save.' }
  finally { savingModal.value = false }
}
const remove = async () => {
  if (!modal.id) return
  savingModal.value = true
  try { await http.delete(`/warehouses/${modal.id}`); modal.open = false; await reloadAll() }
  finally { savingModal.value = false }
}

reloadAll()
</script>

<style scoped>
.kpi{border:0;color:#fff;overflow:hidden;position:relative}.kpi .kpi-label{font-size:.78rem;letter-spacing:.04em;text-transform:uppercase;opacity:.85}.kpi .kpi-value{font-size:1.7rem;font-weight:800;line-height:1.15;margin-top:.15rem}.kpi .kpi-sub{font-size:.78rem;opacity:.85;margin-top:.35rem}.kpi .kpi-icon{width:42px;height:42px;border-radius:14px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:1.2rem}.kpi::after{content:"";position:absolute;right:-60px;top:-60px;width:140px;height:140px;border-radius:999px;background:rgba(255,255,255,.12)}.kpi-indigo{background:linear-gradient(135deg,#4f46e5,#22c55e)}.kpi-emerald{background:linear-gradient(135deg,#059669,#34d399)}.kpi-amber{background:linear-gradient(135deg,#f59e0b,#ef4444)}.kpi-rose{background:linear-gradient(135deg,#f43f5e,#8b5cf6)}
.table-ux td,.table-ux th{vertical-align:middle}.table-head-sticky th{position:sticky;top:0;z-index:2;background:var(--bs-body-bg)}
.modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px;z-index:1050}.modal-wrap{width:100%;max-width:1000px}.modal-card{border-radius:16px}
</style>