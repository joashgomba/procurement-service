<template>
  <div>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h4 class="mb-0">Dashboard</h4>
        <div class="text-muted small">
          Tenant: company_id={{ me.company_id || '-' }}, user_id={{ me.user_id || '-' }}
        </div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="resetFilters" :disabled="loading">
          Reset
        </button>
        <button class="btn btn-primary" @click="applyFilters" :disabled="loading">
          <i class="ti ti-filter me-1"></i>{{ loading ? 'Loading…' : 'Apply' }}
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-xl-2 col-md-3">
            <label class="form-label">Year</label>
            <select class="form-select" v-model="filters.year">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
            </select>
          </div>

          <div class="col-xl-2 col-md-3">
            <label class="form-label">From Month</label>
            <input class="form-control" type="month" v-model="filters.from_month" />
          </div>

          <div class="col-xl-2 col-md-3">
            <label class="form-label">To Month</label>
            <input class="form-control" type="month" v-model="filters.to_month" />
          </div>

          <div class="col-xl-2 col-md-3">
            <label class="form-label">Department</label>
            <input class="form-control" v-model.trim="filters.department" placeholder="e.g. IT, Finance" />
          </div>

          <div class="col-xl-2 col-md-6">
            <label class="form-label">Supplier</label>
            <select class="form-select" v-model="filters.supplier_id">
              <option :value="''">All</option>
              <option v-for="s in suppliers" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
            </select>
          </div>

          <div class="col-xl-2 col-md-6">
            <label class="form-label">Warehouse</label>
            <select class="form-select" v-model="filters.warehouse_id">
              <option :value="''">All</option>
              <option v-for="w in warehouses" :key="w.id" :value="String(w.id)">{{ w.name }}</option>
            </select>
          </div>
        </div>

        <div class="mt-3 text-muted small">
          Tip: use Month range for a custom period; otherwise the selected Year is used.
        </div>
      </div>
    </div>

    <div v-if="loading" class="card">
      <div class="card-body">Loading...</div>
    </div>

    <template v-else>
      <!-- (keep your existing KPI tiles + charts + table exactly as they are) -->
      <!-- Nothing below needs to change, because we keep the same response keys. -->

      <!-- KPI Tiles -->
      <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
          <div class="card kpi kpi-indigo">
            <div class="card-body d-flex justify-content-between align-items-start">
              <div>
                <div class="kpi-label">Spend (Period)</div>
                <div class="kpi-value">{{ money(data.kpis.spend_ytd || 0) }}</div>
                <div class="kpi-sub">Filtered by your selection</div>
              </div>
              <div class="kpi-icon"><i class="ti ti-credit-card"></i></div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6">
          <div class="card kpi kpi-emerald">
            <div class="card-body d-flex justify-content-between align-items-start">
              <div>
                <div class="kpi-label">Inventory Value</div>
                <div class="kpi-value">{{ money(data.kpis.inventory_value || 0) }}</div>
                <div class="kpi-sub">Ledger → PO received proxy</div>
              </div>
              <div class="kpi-icon"><i class="ti ti-box"></i></div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6">
          <div class="card kpi kpi-amber">
            <div class="card-body d-flex justify-content-between align-items-start">
              <div>
                <div class="kpi-label">Savings (Bids)</div>
                <div class="kpi-value">{{ money(data.kpis.bid_savings || 0) }}</div>
                <div class="kpi-sub">If your schema supports baseline/winner</div>
              </div>
              <div class="kpi-icon"><i class="ti ti-discount-2"></i></div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6">
          <div class="card kpi kpi-fuchsia">
            <div class="card-body d-flex justify-content-between align-items-start">
              <div>
                <div class="kpi-label">On-time Delivery</div>
                <div class="kpi-value">{{ pct(data.kpis.supplier_otd || 0) }}</div>
                <div class="kpi-sub">Filtered</div>
              </div>
              <div class="kpi-icon"><i class="ti ti-clock"></i></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="row g-3">
        <div class="col-xl-8">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0">Monthly Spend</h5>
              <span class="badge bg-label-primary">Area</span>
            </div>
            <div class="card-body">
              <apexchart
                v-if="spend12Series[0].data.length"
                type="area"
                height="260"
                :options="spend12Options"
                :series="spend12Series"
              />
              <div v-else class="text-muted">No spend data yet.</div>
            </div>
          </div>
        </div>

        <div class="col-xl-4">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0">Spend by Category</h5>
              <span class="badge bg-label-success">Donut</span>
            </div>
            <div class="card-body">
              <apexchart
                v-if="categorySeries.length"
                type="donut"
                height="260"
                :options="categoryOptions"
                :series="categorySeries"
              />
              <div v-else class="text-muted">No category data yet.</div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mt-1">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0">Spend Trend (Selected Year)</h5>
              <span class="badge bg-label-warning">Line</span>
            </div>
            <div class="card-body">
              <apexchart
                v-if="trendSeries[0].data.length"
                type="line"
                height="260"
                :options="trendOptions"
                :series="trendSeries"
              />
              <div v-else class="text-muted">No trend data yet.</div>
            </div>
          </div>
        </div>

        <div class="col-xl-6">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0">Top Vendors</h5>
              <span class="badge bg-label-info">Bar</span>
            </div>
            <div class="card-body">
              <apexchart
                v-if="vendorSeries[0].data.length"
                type="bar"
                height="260"
                :options="vendorOptions"
                :series="vendorSeries"
              />
              <div v-else class="text-muted">No vendor data yet.</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Supplier OTD -->
      <div class="row g-3 mt-1">
        <div class="col-12">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0">Supplier On-time Delivery</h5>
              <span class="badge bg-label-secondary">Filtered period</span>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table">
                  <thead>
                    <tr>
                      <th>Vendor</th>
                      <th class="text-end">Deliveries</th>
                      <th class="text-end">On-time</th>
                      <th class="text-end">OTD %</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="!data.supplier_otd.top.length">
                      <td colspan="4" class="text-muted">No OTD data yet.</td>
                    </tr>
                    <tr v-for="r in data.supplier_otd.top" :key="r.vendor">
                      <td>{{ r.vendor }}</td>
                      <td class="text-end">{{ r.deliveries }}</td>
                      <td class="text-end">{{ r.on_time }}</td>
                      <td class="text-end">{{ pct(r.pct) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div v-if="error" class="alert alert-danger mt-3 mb-0">
                {{ error }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { http } from '@/plugins/http'
import { computed, onMounted, ref } from 'vue'

const loading = ref(true)
const error = ref('')
const me = ref({})

const yearOptions = (() => {
  const y = new Date().getFullYear()
  return [y - 3, y - 2, y - 1, y, y + 1]
})()

const filters = ref({
  year: new Date().getFullYear(),
  from_month: '',
  to_month: '',
  department: '',
  supplier_id: '',
  warehouse_id: '',
})

const suppliers = ref([])
const warehouses = ref([])

const data = ref({
  requisitions: { total: 0, draft: 0, submitted: 0 },
  rfqs: { total: 0, published: 0, closed: 0 },
  purchase_orders: { total: 0, issued: 0, received: 0 },
  payments: { total: 0, pending: 0, paid: 0 },
  kpis: { spend_ytd: 0, inventory_value: 0, bid_savings: 0, supplier_otd: 0, active_contracts: 0 },
  spend_by_month: [],
  spend_trend_year: [],
  spend_by_category: [],
  top_vendors: [],
  supplier_otd: { overall: 0, top: [] },
})

function buildParams() {
  const p = {}

  if (filters.value.year) p.year = filters.value.year
  if (filters.value.from_month) p.from_month = filters.value.from_month
  if (filters.value.to_month) p.to_month = filters.value.to_month
  if (filters.value.department) p.department = filters.value.department
  if (filters.value.supplier_id) p.supplier_id = filters.value.supplier_id
  if (filters.value.warehouse_id) p.warehouse_id = filters.value.warehouse_id

  return p
}

async function loadLookups() {
  try {
    const [vendorsRes, warehousesRes] = await Promise.all([
      http.get('/vendors', { params: { per_page: 200 } }).catch(() => ({ data: { data: [] } })),
      http.get('/warehouses', { params: { per_page: 200 } }).catch(() => ({ data: { data: [] } })),
    ])

    suppliers.value = (vendorsRes.data?.data || vendorsRes.data || []).map(v => ({ id: v.id, name: v.name }))
    warehouses.value = (warehousesRes.data?.data || warehousesRes.data || []).map(w => ({ id: w.id, name: w.name }))
  } catch {
    // ignore lookups if endpoints differ
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = buildParams()
    const [meRes, dashRes] = await Promise.all([
      http.get('/me'),
      http.get('/dashboard', { params }),
    ])
    me.value = meRes.data
    data.value = dashRes.data
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'Failed to load dashboard'
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  // If only one month filled, auto-copy into the other for a 1-month window
  if (filters.value.from_month && !filters.value.to_month) filters.value.to_month = filters.value.from_month
  if (!filters.value.from_month && filters.value.to_month) filters.value.from_month = filters.value.to_month
  load()
}

function resetFilters() {
  filters.value = {
    year: new Date().getFullYear(),
    from_month: '',
    to_month: '',
    department: '',
    supplier_id: '',
    warehouse_id: '',
  }
  load()
}

function money(n) {
  const v = Number(n || 0)
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(v)
}
function pct(n) {
  return `${Number(n || 0).toFixed(2)}%`
}

const spend12Series = computed(() => [{
  name: 'Spend',
  data: (data.value.spend_by_month || []).map(x => Number(x.total || 0)),
}])

const spend12Options = computed(() => ({
  chart: { toolbar: { show: false } },
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2 },
  xaxis: { categories: (data.value.spend_by_month || []).map(x => x.month) },
  tooltip: { y: { formatter: (v) => money(v) } },
}))

const trendSeries = computed(() => [{
  name: 'Spend',
  data: (data.value.spend_trend_year || []).map(x => Number(x.total || 0)),
}])

const trendOptions = computed(() => ({
  chart: { toolbar: { show: false } },
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 3 },
  xaxis: { categories: (data.value.spend_trend_year || []).map(x => x.month) },
  tooltip: { y: { formatter: (v) => money(v) } },
}))

const categorySeries = computed(() => (data.value.spend_by_category || []).map(x => Number(x.total || 0)))
const categoryOptions = computed(() => ({
  labels: (data.value.spend_by_category || []).map(x => x.category),
  legend: { position: 'bottom' },
  tooltip: { y: { formatter: (v) => money(v) } },
}))

const vendorSeries = computed(() => [{
  name: 'Spend',
  data: (data.value.top_vendors || []).map(x => Number(x.total || 0)),
}])

const vendorOptions = computed(() => ({
  chart: { toolbar: { show: false } },
  plotOptions: { bar: { horizontal: true, borderRadius: 6 } },
  dataLabels: { enabled: false },
  xaxis: { categories: (data.value.top_vendors || []).map(x => x.vendor) },
  tooltip: { y: { formatter: (v) => money(v) } },
}))

onMounted(async () => {
  await loadLookups()
  await load()
})
</script>

<style scoped>
.kpi {
  border: 0;
  color: #fff;
  overflow: hidden;
  position: relative;
}
.kpi .kpi-label {
  font-size: .78rem;
  letter-spacing: .04em;
  text-transform: uppercase;
  opacity: .85;
}
.kpi .kpi-value {
  font-size: 1.65rem;
  font-weight: 700;
  line-height: 1.2;
  margin-top: .15rem;
}
.kpi .kpi-sub {
  font-size: .78rem;
  opacity: .8;
  margin-top: .35rem;
}
.kpi .kpi-icon {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  background: rgba(255,255,255,.18);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
}
.kpi::after {
  content: "";
  position: absolute;
  right: -60px;
  top: -60px;
  width: 140px;
  height: 140px;
  border-radius: 999px;
  background: rgba(255,255,255,.12);
}
.kpi-indigo { background: linear-gradient(135deg, #4f46e5, #22c55e); }
.kpi-emerald { background: linear-gradient(135deg, #059669, #34d399); }
.kpi-amber { background: linear-gradient(135deg, #f59e0b, #ef4444); }
.kpi-fuchsia { background: linear-gradient(135deg, #c026d3, #6366f1); }
.kpi-slate { background: linear-gradient(135deg, #0f172a, #475569); }
.mini-stat {
  padding: .5rem .25rem;
}
</style>