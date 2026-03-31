<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Inventory Management</h4>
        <div class="text-muted small">Enterprise inventory visibility, receipts, issues, transfers, and reorder monitoring.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading"><i class="ti ti-refresh me-1"></i>Refresh</button>
        <button class="btn btn-primary" @click="openItemModal"><i class="ti ti-plus me-1"></i>New Inventory Item</button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-indigo"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Items</div><div class="kpi-value">{{ summary.items }}</div><div class="kpi-sub">Tracked SKUs</div></div><div class="kpi-icon"><i class="ti ti-package"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-emerald"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Qty On Hand</div><div class="kpi-value">{{ shortNum(summary.quantity_on_hand) }}</div><div class="kpi-sub">Across warehouses</div></div><div class="kpi-icon"><i class="ti ti-box-seam"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-amber"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Reserved</div><div class="kpi-value">{{ shortNum(summary.quantity_reserved) }}</div><div class="kpi-sub">Allocated stock</div></div><div class="kpi-icon"><i class="ti ti-lock"></i></div></div></div></div>
      <div class="col-xl-3 col-md-6"><div class="card kpi kpi-rose"><div class="card-body d-flex justify-content-between align-items-start"><div><div class="kpi-label">Low Stock</div><div class="kpi-value">{{ summary.low_stock_items }}</div><div class="kpi-sub">At reorder level</div></div><div class="kpi-icon"><i class="ti ti-alert-circle"></i></div></div></div></div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-4"><label class="form-label">Search</label><input class="form-control" v-model="filters.q" placeholder="SKU or item name..." @keyup.enter="loadStock" /></div>
          <div class="col-md-4"><label class="form-label">Warehouse</label><select class="form-select" v-model.number="filters.warehouse_id" @change="loadStock"><option :value="0">All</option><option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option></select></div>
          <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-outline-success w-100" @click="openMoveModal('receipt')">Receive</button>
            <button class="btn btn-outline-warning w-100" @click="openMoveModal('issue')">Issue</button>
            <button class="btn btn-outline-primary w-100" @click="openMoveModal('transfer')">Transfer</button>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h6 class="mb-3">Stock Balances</h6>
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky"><tr><th>Item</th><th>Warehouse</th><th class="text-end">On Hand</th><th class="text-end">Reserved</th><th class="text-end">Avg Cost</th><th class="text-end">Reorder</th></tr></thead>
            <tbody>
              <tr v-for="r in stockRows" :key="r.id">
                <td><div class="fw-semibold">{{ r.name }}</div><div class="text-muted small">{{ r.sku }} • {{ r.uom || '-' }}</div></td>
                <td>{{ r.warehouse_name }}</td>
                <td class="text-end">{{ shortNum(r.quantity_on_hand) }}</td>
                <td class="text-end">{{ shortNum(r.quantity_reserved) }}</td>
                <td class="text-end">{{ money(r.average_unit_cost) }}</td>
                <td class="text-end" :class="Number(r.quantity_on_hand) <= Number(r.reorder_level || 0) ? 'text-danger fw-semibold' : ''">{{ shortNum(r.reorder_level) }}</td>
              </tr>
              <tr v-if="stockRows.length===0"><td colspan="6" class="text-muted">No stock records found.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h6 class="mb-3">Recent Movements</h6>
        <div class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky"><tr><th>Type</th><th>Item</th><th>From</th><th>To</th><th class="text-end">Qty</th><th>Ref</th><th>Date</th></tr></thead>
            <tbody>
              <tr v-for="m in movements" :key="m.id">
                <td><span class="badge bg-label-secondary">{{ m.movement_type }}</span></td>
                <td><div class="fw-semibold">{{ m.item_name }}</div><div class="text-muted small">{{ m.sku }}</div></td>
                <td>{{ m.warehouse_name || '-' }}</td>
                <td>{{ m.to_warehouse_name || '-' }}</td>
                <td class="text-end">{{ shortNum(m.quantity) }}</td>
                <td>{{ m.reference_number || '-' }}</td>
                <td>{{ m.created_at }}</td>
              </tr>
              <tr v-if="movements.length===0"><td colspan="7" class="text-muted">No movements yet.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div v-if="itemModal.open" class="modal-mask" tabindex="-1" @keydown.esc="itemModal.open=false">
      <div class="modal-wrap" @click.self="itemModal.open=false">
        <div class="card shadow-lg border-0 modal-card">
          <div class="card-body">
            <h5 class="mb-3">Create Inventory Item</h5>
            <div class="row g-3">
              <div class="col-md-3"><label class="form-label">SKU</label><input class="form-control" v-model="itemModal.data.sku" /></div>
              <div class="col-md-5"><label class="form-label">Name</label><input class="form-control" v-model="itemModal.data.name" /></div>
              <div class="col-md-2"><label class="form-label">UoM</label><input class="form-control" v-model="itemModal.data.uom" /></div>
              <div class="col-md-2"><label class="form-label">Category</label><input class="form-control" v-model="itemModal.data.category" /></div>
              <div class="col-md-4"><label class="form-label">Barcode</label><input class="form-control" v-model="itemModal.data.barcode" /></div>
              <div class="col-md-4"><label class="form-label">Reorder Level</label><input class="form-control" type="number" step="0.0001" v-model.number="itemModal.data.reorder_level" /></div>
              <div class="col-md-4"><label class="form-label">Reorder Qty</label><input class="form-control" type="number" step="0.0001" v-model.number="itemModal.data.reorder_qty" /></div>
              <div class="col-md-6"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="trackBatches" v-model="itemModal.data.track_batches"><label class="form-check-label" for="trackBatches">Track batches</label></div></div>
              <div class="col-md-6"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="trackSerials" v-model="itemModal.data.track_serials"><label class="form-check-label" for="trackSerials">Track serials</label></div></div>
            </div>
            <div v-if="itemModal.error" class="alert alert-danger mt-3 mb-0">{{ itemModal.error }}</div>
            <div class="d-flex justify-content-end gap-2 mt-3">
              <button class="btn btn-outline-secondary" @click="itemModal.open=false">Cancel</button>
              <button class="btn btn-primary" @click="saveItem">Save Item</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div v-if="moveModal.open" class="modal-mask" tabindex="-1" @keydown.esc="moveModal.open=false">
      <div class="modal-wrap" @click.self="moveModal.open=false">
        <div class="card shadow-lg border-0 modal-card">
          <div class="card-body">
            <h5 class="mb-3 text-capitalize">{{ moveModal.type }} Stock</h5>
            <div class="row g-3">
              <div class="col-md-4"><label class="form-label">Item ID</label><input class="form-control" type="number" v-model.number="moveModal.data.inventory_item_id" placeholder="Use known item ID" /></div>
              <div class="col-md-4"><label class="form-label">Warehouse</label><select class="form-select" v-model.number="moveModal.data.warehouse_id"><option :value="0">—</option><option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option></select></div>
              <div class="col-md-4" v-if="moveModal.type==='transfer'"><label class="form-label">To Warehouse</label><select class="form-select" v-model.number="moveModal.data.to_warehouse_id"><option :value="0">—</option><option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option></select></div>
              <div class="col-md-4"><label class="form-label">Quantity</label><input class="form-control" type="number" step="0.0001" v-model.number="moveModal.data.quantity" /></div>
              <div class="col-md-4"><label class="form-label">Unit Cost</label><input class="form-control" type="number" step="0.0001" v-model.number="moveModal.data.unit_cost" /></div>
              <div class="col-md-4"><label class="form-label">Reference No.</label><input class="form-control" v-model="moveModal.data.reference_number" /></div>
              <div class="col-12"><label class="form-label">Remarks</label><input class="form-control" v-model="moveModal.data.remarks" /></div>
            </div>
            <div v-if="moveModal.error" class="alert alert-danger mt-3 mb-0">{{ moveModal.error }}</div>
            <div class="d-flex justify-content-end gap-2 mt-3">
              <button class="btn btn-outline-secondary" @click="moveModal.open=false">Cancel</button>
              <button class="btn btn-primary" @click="submitMove">Submit</button>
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
const stockRows = ref([])
const movements = ref([])
const warehouses = ref([])
const summary = reactive({ items: 0, quantity_on_hand: 0, quantity_reserved: 0, low_stock_items: 0 })
const filters = reactive({ q: '', warehouse_id: 0 })

const itemModal = reactive({
  open: false,
  error: '',
  data: { sku: '', name: '', uom: '', category: '', barcode: '', reorder_level: 0, reorder_qty: 0, track_batches: false, track_serials: false },
})

const moveModal = reactive({
  open: false,
  type: 'receipt',
  error: '',
  data: { inventory_item_id: null, warehouse_id: 0, to_warehouse_id: 0, quantity: 0, unit_cost: 0, reference_number: '', remarks: '' },
})

const shortNum = (v) => Number(v || 0).toLocaleString()
const money = (v) => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const loadWarehouses = async () => {
  const res = await http.get('/warehouses', { params: { per_page: 200 } })
  warehouses.value = (res.data?.data ?? res.data ?? []).map(w => ({ id: w.id, name: w.name }))
}
const loadSummary = async () => Object.assign(summary, (await http.get('/inventory/summary')).data || {})
const loadStock = async () => {
  loading.value = true
  try {
    const res = await http.get('/inventory/stock', { params: { q: filters.q || undefined, warehouse_id: filters.warehouse_id || undefined } })
    stockRows.value = res.data?.data ?? []
  } finally { loading.value = false }
}
const loadMovements = async () => { movements.value = (await http.get('/inventory/movements')).data?.data ?? [] }
const reloadAll = async () => Promise.allSettled([loadSummary(), loadStock(), loadMovements(), loadWarehouses()])

const openItemModal = () => {
  itemModal.open = true
  itemModal.error = ''
  itemModal.data = { sku: '', name: '', uom: '', category: '', barcode: '', reorder_level: 0, reorder_qty: 0, track_batches: false, track_serials: false }
}
const saveItem = async () => {
  try {
    await http.post('/inventory/items', itemModal.data)
    itemModal.open = false
    await reloadAll()
  } catch (e) {
    itemModal.error = e?.response?.data?.message ?? 'Failed to save item.'
  }
}

const openMoveModal = (type) => {
  moveModal.open = true
  moveModal.type = type
  moveModal.error = ''
  moveModal.data = { inventory_item_id: null, warehouse_id: 0, to_warehouse_id: 0, quantity: 0, unit_cost: 0, reference_number: '', remarks: '' }
}
const submitMove = async () => {
  try {
    const url = moveModal.type === 'receipt' ? '/inventory/receive' : (moveModal.type === 'issue' ? '/inventory/issue' : '/inventory/transfer')
    await http.post(url, moveModal.data)
    moveModal.open = false
    await reloadAll()
  } catch (e) {
    moveModal.error = e?.response?.data?.message ?? 'Failed to post movement.'
  }
}

reloadAll()
</script>

<style scoped>
.kpi{border:0;color:#fff;overflow:hidden;position:relative}.kpi .kpi-label{font-size:.78rem;letter-spacing:.04em;text-transform:uppercase;opacity:.85}.kpi .kpi-value{font-size:1.5rem;font-weight:800;line-height:1.15;margin-top:.15rem}.kpi .kpi-sub{font-size:.78rem;opacity:.85;margin-top:.35rem}.kpi .kpi-icon{width:42px;height:42px;border-radius:14px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:1.2rem}.kpi::after{content:"";position:absolute;right:-60px;top:-60px;width:140px;height:140px;border-radius:999px;background:rgba(255,255,255,.12)}.kpi-indigo{background:linear-gradient(135deg,#4f46e5,#22c55e)}.kpi-emerald{background:linear-gradient(135deg,#059669,#34d399)}.kpi-amber{background:linear-gradient(135deg,#f59e0b,#ef4444)}.kpi-rose{background:linear-gradient(135deg,#f43f5e,#8b5cf6)}
.table-ux td,.table-ux th{vertical-align:middle}.table-head-sticky th{position:sticky;top:0;z-index:2;background:var(--bs-body-bg)}
.modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px;z-index:1050}.modal-wrap{width:100%;max-width:900px}.modal-card{border-radius:16px}
</style>