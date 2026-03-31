<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Bid Evaluation</h4>
        <div class="text-muted small">Opening register → Technical → Financial → Ranking → Award</div>
      </div>
      <button class="btn btn-primary" @click="start"><i class="ti ti-plus me-1"></i>Open Workbench</button>
    </div>

    <!-- KPI Tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Bids Under Evaluation</div>
              <div class="kpi-value">{{ summary.bids_under_evaluation }}</div>
              <div class="kpi-sub">Evaluations in progress</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-progress"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Evaluated</div>
              <div class="kpi-value">{{ summary.evaluated }}</div>
              <div class="kpi-sub">Completed evaluations</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-checks"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Bids Analysed</div>
              <div class="kpi-value">{{ summary.bids_analysed }}</div>
              <div class="kpi-sub">Scored bid lines</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-chart-bar"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">AVG. Savings</div>
              <div class="kpi-value">{{ summary.avg_savings_pct }}%</div>
              <div class="kpi-sub">Awarded vs PR baseline</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-discount-2"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Workbench drawer -->
    <div class="card mb-3" v-if="wizard.open">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Evaluation Workbench</h5>
          <button class="btn btn-sm btn-outline-secondary" @click="wizard.open = false">Close</button>
        </div>

        <div class="row g-2 mt-2">
          <div class="col-12 col-md-6">
            <label class="form-label">RFQ</label>
            <select class="form-select" v-model="wizard.rfq_id" @change="onPickRfq">
              <option value="">Select RFQ</option>
              <option v-for="r in rfqs" :key="r.id" :value="r.id">{{ r.number }} - {{ r.title }}</option>
            </select>
          </div>
          <div class="col-12 col-md-6 d-flex align-items-end justify-content-end">
            <button class="btn btn-outline-primary" :disabled="!wizard.rfq_id" @click="reloadWorkbench">
              Load Workbench
            </button>
          </div>
        </div>

        <BidEvaluationWorkbench
          v-if="wizard.rfq_id"
          class="mt-3"
          :rfq-id="wizard.rfq_id"
          @computed="afterCompute"
          @awardSaved="afterAwardSaved"
        />
      </div>
    </div>

    <!-- Evaluations list + pagination -->
    <div class="card">
      <div class="card-body">
        <div class="d-flex gap-2 mb-3">
          <input class="form-control" v-model="search" placeholder="Search (RFQ number / title)..." @keyup.enter="page=1; load()" />
          <button class="btn btn-outline-primary" @click="page=1; load()"><i class="ti ti-search"></i></button>
        </div>

        <div v-if="loading" class="text-muted">Loading…</div>

        <div v-else class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>ID</th><th>RFQ</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <tr v-for="e in rows" :key="e.id">
                <td class="fw-semibold">EV-{{ e.id }}</td>
                <td>{{ e.rfq?.number ?? ('RFQ #' + e.rfq_id) }}</td>
                <td><span class="badge bg-label-secondary">{{ e.status }}</span></td>
                <td>{{ (e.created_at || '').slice(0,10) }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary me-2" @click="view(e.id)">
                    <i class="ti ti-eye"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-info" @click="openWorkbenchForRfq(e.rfq_id)">
                    <i class="ti ti-layout-dashboard"></i>
                  </button>
                </td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="5" class="text-muted">No evaluations found.</td></tr>
            </tbody>
          </table>

          <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
              Showing {{ pagination.meta.from || 0 }}–{{ pagination.meta.to || 0 }} of {{ pagination.meta.total || 0 }}
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
              <select class="form-select form-select-sm" style="width:90px" v-model.number="perPage" @change="page=1; load()">
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>

              <button class="btn btn-sm btn-outline-secondary" :disabled="page<=1" @click="goToPage(page-1)">Prev</button>

              <div class="btn-group" role="group" aria-label="Pagination">
                <button
                  v-for="p in pageButtons"
                  :key="String(p)"
                  class="btn btn-sm"
                  :class="p===page ? 'btn-primary' : 'btn-outline-secondary'"
                  :disabled="p==='…'"
                  @click="p!=='…' && goToPage(p)"
                >
                  {{ p }}
                </button>
              </div>

              <button class="btn btn-sm btn-outline-secondary" :disabled="page >= (pagination.meta.last_page||1)" @click="goToPage(page+1)">Next</button>
            </div>
          </div>
        </div>

        <div class="mt-2" v-if="selected">
          <div class="border rounded p-2">
            <div class="fw-semibold mb-2">Evaluation Details</div>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead><tr><th>Bid</th><th class="text-end">Overall</th><th>Recommendation</th></tr></thead>
                <tbody>
                  <tr v-for="l in selected.lines" :key="l.id">
                    <td>{{ l.bid?.vendor?.name ?? ('Bid #' + l.bid_id) }}</td>
                    <td class="text-end">{{ l.overall_score }}</td>
                    <td>{{ l.recommendation ?? '-' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div v-if="error" class="alert alert-danger mt-3 mb-0">{{ error }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { http } from '../api/http'
import BidEvaluationWorkbench from '../components/BidEvaluationWorkbench.vue'

const rows = ref([])
const rfqs = ref([])
const selected = ref(null)

const loading = ref(false)
const error = ref('')

const search = ref('')
const page = ref(1)
const perPage = ref(20)
const pagination = reactive({ meta: null, links: null })

const summary = reactive({
  bids_under_evaluation: 0,
  evaluated: 0,
  bids_analysed: 0,
  avg_savings_pct: 0,
})

const wizard = reactive({ open: false, rfq_id: '' })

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

async function loadSummary() {
  const res = await http.get('/bid-evaluations/summary')
  Object.assign(summary, res.data)
}

async function loadRfqs() {
  const res = await http.get('/rfqs', { params: { per_page: 200 } })
  rfqs.value = res.data.data ?? res.data ?? []
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await http.get('/bid-evaluations', { params: { q: search.value, page: page.value, per_page: perPage.value } })
    rows.value = normalizePaginated(res)
  } catch (e) {
    error.value = e?.response?.data?.message ?? 'Failed to load evaluations.'
  } finally {
    loading.value = false
  }
}

function start() {
  wizard.open = true
  wizard.rfq_id = ''
}

function openWorkbenchForRfq(id) {
  wizard.open = true
  wizard.rfq_id = id
}

function onPickRfq() {}

async function reloadWorkbench() {}

async function view(id) {
  const res = await http.get(`/bid-evaluations/${id}`)
  selected.value = res.data
}

async function afterCompute() {
  await load()
  await loadSummary()
}

async function afterAwardSaved() {
  await loadSummary()
}

load()
loadRfqs()
loadSummary()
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
</style>