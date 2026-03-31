<!-- ============================================================================
FILE: resources/js/views/Requisitions.vue
Enterprise Requisitions (aligned to your backend schema)
- Correct http import for this repo: ../api/http
- Server KPI tiles: GET /requisitions/summary
- SAP-style pagination with page numbers
- View modal: GET /requisitions/{id}
- Edit loads full requisition (including items) from show endpoint
- Form fields: status, requested_by, gl_account, meta(JSON), required_date
- Line items use item_name (backend expects it)
============================================================================ -->
<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Requisitions</h4>
        <div class="text-muted small">Manage purchase requisitions and approvals.</div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="resetFilters" :disabled="loading">
          Reset
        </button>
        <button class="btn btn-primary" @click="openCreate" :disabled="loading">
          <i class="ti ti-plus me-1"></i>New PR
        </button>
      </div>
    </div>

    <!-- KPI Tiles (server-side totals) -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Total Requisitions</div>
              <div class="kpi-value">{{ summary.total }}</div>
              <div class="kpi-sub">All matching rows</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-file-text"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Pending Approval</div>
              <div class="kpi-value">{{ summary.pending_approval }}</div>
              <div class="kpi-sub">Submitted / Pending</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-user-check"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">High / Critical</div>
              <div class="kpi-value">{{ summary.high_critical }}</div>
              <div class="kpi-sub">Priority based</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-alert-triangle"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Total Value</div>
              <div class="kpi-value">{{ money(summary.total_value) }}</div>
              <div class="kpi-sub">All matching rows</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-cash"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters + List -->
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-xl-3 col-md-6">
            <label class="form-label">Search</label>
            <input
              class="form-control"
              v-model.trim="filters.q"
              placeholder="Number, title..."
              @keyup.enter="page = 1; reloadAll()"
            />
          </div>

          <div class="col-xl-2 col-md-6">
            <label class="form-label">Status</label>
            <select class="form-select" v-model="filters.status" @change="page = 1; reloadAll()">
              <option value="">All</option>
              <option v-for="s in STATUS_OPTIONS" :key="s.value" :value="s.value">
                {{ s.label }}
              </option>
            </select>
          </div>

          <div class="col-xl-2 col-md-6">
            <label class="form-label">Priority</label>
            <select class="form-select" v-model="filters.priority" @change="page = 1; reloadAll()">
              <option value="">All</option>
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="critical">Critical</option>
            </select>
          </div>

          <div class="col-xl-3 col-md-6">
            <label class="form-label">Department</label>
            <input
              class="form-control"
              v-model.trim="filters.department"
              placeholder="e.g. IT"
              @keyup.enter="page = 1; reloadAll()"
            />
          </div>

          <div class="col-xl-2 col-md-6 d-grid">
            <button class="btn btn-outline-primary" @click="page = 1; reloadAll()" :disabled="loading">
              <i class="ti ti-search me-1"></i>{{ loading ? "Loading..." : "Apply" }}
            </button>
          </div>
        </div>

        <div class="mt-3 table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th style="width:170px;">Number</th>
                <th>Title</th>
                <th style="width:170px;">Department</th>
                <th style="width:140px;">Priority</th>
                <th style="width:160px;">Status</th>
                <th style="width:170px;" class="text-end">Total</th>
                <th style="width:220px;" class="text-end">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-if="!loading && !requisitions.length">
                <td colspan="7" class="text-muted">No requisitions found.</td>
              </tr>

              <tr v-for="r in requisitions" :key="r.id">
                <td class="fw-semibold">{{ r.number || `REQ-${r.id}` }}</td>
                <td>
                  <div class="fw-semibold">{{ r.title || "—" }}</div>
                  <div class="text-muted small">
                    <span v-if="r.required_date">Required: {{ fmtDate(r.required_date) }}</span>
                  </div>
                </td>
                <td>{{ r.department || "—" }}</td>
                <td>
                  <span class="badge" :class="priorityBadge(r.priority)">
                    {{ (r.priority || "—").toString().toUpperCase() }}
                  </span>
                </td>
                <td>
                  <span class="badge" :class="statusBadge(r.status)">
                    {{ prettyStatus(r.status) }}
                  </span>
                </td>
                <td class="text-end fw-semibold">{{ money(Number(r.total_amount || 0)) }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-info me-2" @click="openView(r)" :disabled="viewLoadingId === r.id">
                    <i class="ti ti-eye"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-primary me-2" @click="openEdit(r)" :disabled="editLoadingId === r.id">
                    <i class="ti ti-edit"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-danger" @click="remove(r)" :disabled="deletingId === r.id">
                    <i class="ti ti-trash"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Pagination -->
          <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
              Showing {{ pagination.meta.from || 0 }}–{{ pagination.meta.to || 0 }} of {{ pagination.meta.total || 0 }}
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
              <select class="form-select form-select-sm" style="width: 90px" v-model.number="perPage" @change="page = 1; reloadAll()">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>

              <button class="btn btn-sm btn-outline-secondary" :disabled="page <= 1" @click="goToPage(page - 1)">
                Prev
              </button>

              <div class="btn-group" role="group" aria-label="Pagination">
                <button
                  v-for="p in pageButtons"
                  :key="String(p)"
                  type="button"
                  class="btn btn-sm"
                  :class="p === page ? 'btn-primary' : 'btn-outline-secondary'"
                  :disabled="p === '…'"
                  @click="p !== '…' && goToPage(p)"
                >
                  {{ p }}
                </button>
              </div>

              <button
                class="btn btn-sm btn-outline-secondary"
                :disabled="page >= (pagination.meta.last_page || 1)"
                @click="goToPage(page + 1)"
              >
                Next
              </button>
            </div>
          </div>

          <div v-if="error" class="alert alert-danger mt-3 mb-0">{{ error }}</div>
        </div>
      </div>
    </div>

    <!-- Form -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0">{{ form.id ? "Edit PR" : "Create PR" }}</h5>
          <div class="text-muted small">Approvals-ready requisition capture.</div>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-outline-secondary" @click="clearForm" :disabled="saving || editLoading">Clear</button>
          <button class="btn btn-primary" @click="save" :disabled="saving || editLoading">
            <i class="ti ti-device-floppy me-1"></i>{{ saving ? "Saving..." : "Save" }}
          </button>
        </div>
      </div>

      <div class="card-body">
        <div v-if="editLoading" class="alert alert-info">Loading requisition details...</div>

        <!-- Header -->
        <div class="cc-section mb-4">
          <div class="cc-section-title"><i class="ti ti-clipboard-text me-2"></i>Header</div>

          <div class="row g-3">
            <div class="col-lg-4">
              <label class="form-label">Title</label>
              <input class="form-control" v-model.trim="form.title" />
            </div>

            <div class="col-lg-2">
              <label class="form-label">Status</label>
              <select class="form-select" v-model="form.status">
                <option v-for="s in STATUS_OPTIONS" :key="s.value" :value="s.value">{{ s.label }}</option>
              </select>
            </div>

            <div class="col-lg-2">
              <label class="form-label">Department</label>
              <input class="form-control" v-model.trim="form.department" />
            </div>

            <div class="col-lg-2">
              <label class="form-label">Priority</label>
              <select class="form-select" v-model="form.priority">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>

            <div class="col-lg-2">
              <label class="form-label">Required Date</label>
              <input class="form-control" type="date" v-model="form.required_date" />
            </div>

            <div class="col-lg-3">
              <label class="form-label">Requested By</label>
              <input class="form-control" v-model.trim="form.requested_by" placeholder="User ID / name" />
            </div>

            <div class="col-lg-3">
              <label class="form-label">Warehouse</label>
              <select class="form-select" v-model="form.warehouse_id">
                <option value="">—</option>
                <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
              </select>
            </div>

            <div class="col-lg-6">
              <label class="form-label">Description</label>
              <textarea class="form-control" rows="3" v-model.trim="form.description" />
            </div>
          </div>
        </div>

        <!-- Finance -->
        <div class="cc-section mb-4">
          <div class="cc-section-title"><i class="ti ti-cash-banknote me-2"></i>Finance</div>
          <div class="row g-3">
            <div class="col-lg-4">
              <label class="form-label">GL Account</label>
              <input class="form-control" v-model.trim="form.gl_account" placeholder="e.g. 6100-IT-EQUIP" />
            </div>
          </div>
        </div>

        <!-- Meta -->
        <div class="cc-section mb-4">
          <div class="d-flex justify-content-between align-items-center">
            <div class="cc-section-title mb-0"><i class="ti ti-database me-2"></i>Meta (Additional Attributes)</div>
            <button class="btn btn-sm btn-outline-primary" @click="addMetaRow"><i class="ti ti-plus me-1"></i>Add</button>
          </div>

          <div class="table-responsive mt-3">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th style="width:35%;">Key</th>
                  <th>Value</th>
                  <th style="width:60px;" class="text-end"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!metaRows.length">
                  <td colspan="3" class="text-muted">No meta fields.</td>
                </tr>
                <tr v-for="(m, i) in metaRows" :key="i">
                  <td><input class="form-control form-control-sm" v-model.trim="m.key" placeholder="e.g. cost_center" /></td>
                  <td><input class="form-control form-control-sm" v-model.trim="m.value" placeholder="e.g. CC-IT-001" /></td>
                  <td class="text-end">
                    <button class="btn btn-sm btn-outline-danger" @click="removeMetaRow(i)"><i class="ti ti-x"></i></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Line Items -->
        <div class="cc-section">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="cc-section-title mb-0"><i class="ti ti-list-details me-2"></i>Line Items</div>
            <button class="btn btn-outline-primary btn-sm" @click="addItem"><i class="ti ti-plus me-1"></i>Add Item</button>
          </div>

          <div class="table-responsive">
            <table class="table table-striped align-middle">
              <thead>
                <tr>
                  <th style="width:32%;">Item Name</th>
                  <th style="width:16%;">UoM</th>
                  <th style="width:12%;" class="text-end">Qty</th>
                  <th style="width:18%;" class="text-end">Unit Price</th>
                  <th style="width:18%;" class="text-end">Line Total</th>
                  <th style="width:4%;" class="text-end"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!form.items.length">
                  <td colspan="6" class="text-muted">No items yet.</td>
                </tr>

                <tr v-for="(it, idx) in form.items" :key="idx">
                  <td><input class="form-control" v-model.trim="it.item_name" placeholder="e.g. Dell Latitude 5440" /></td>
                  <td><input class="form-control" v-model.trim="it.uom" placeholder="pcs" /></td>
                  <td><input class="form-control text-end" type="number" min="0" step="1" v-model.number="it.quantity" /></td>
                  <td><input class="form-control text-end" type="number" min="0" step="0.01" v-model.number="it.unit_price" /></td>
                  <td class="text-end fw-semibold">{{ money(lineTotal(it)) }}</td>
                  <td class="text-end">
                    <button class="btn btn-sm btn-outline-danger" @click="removeItem(idx)"><i class="ti ti-x"></i></button>
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="4" class="text-end">Total</th>
                  <th class="text-end fw-bold">{{ money(formTotal) }}</th>
                  <th></th>
                </tr>
              </tfoot>
            </table>
          </div>

          <div v-if="saveError" class="alert alert-danger mt-3 mb-0">{{ saveError }}</div>
        </div>
      </div>
    </div>

    <!-- VIEW MODAL -->
    <div v-if="viewOpen" class="cc-modal-backdrop" @click.self="closeView">
      <div class="cc-modal">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <h5 class="mb-1">Requisition Details</h5>
            <div class="text-muted small">
              {{ viewData.number || `REQ-${viewData.id || ""}` }}
              • <span class="badge" :class="statusBadge(viewData.status)">{{ prettyStatus(viewData.status) }}</span>
            </div>
          </div>
          <button class="btn btn-sm btn-outline-secondary" @click="closeView"><i class="ti ti-x"></i></button>
        </div>

        <div v-if="viewLoading" class="text-muted">Loading...</div>

        <template v-else>
          <div class="row g-2 mb-2">
            <div class="col-md-6">
              <div class="text-muted small">Title</div>
              <div class="fw-semibold">{{ viewData.title || "—" }}</div>
            </div>
            <div class="col-md-3">
              <div class="text-muted small">Requested By</div>
              <div class="fw-semibold">{{ viewData.requested_by || "—" }}</div>
            </div>
            <div class="col-md-3">
              <div class="text-muted small">GL Account</div>
              <div class="fw-semibold">{{ viewData.gl_account || "—" }}</div>
            </div>
            <div class="col-md-12">
              <div class="text-muted small">Total</div>
              <div class="fw-semibold">{{ money(Number(viewData.total_amount || 0)) }}</div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Item</th>
                  <th style="width:110px;">UoM</th>
                  <th style="width:110px;" class="text-end">Qty</th>
                  <th style="width:140px;" class="text-end">Unit Price</th>
                  <th style="width:150px;" class="text-end">Line Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!viewItems.length">
                  <td colspan="5" class="text-muted">No line items.</td>
                </tr>
                <tr v-for="(it, i) in viewItems" :key="i">
                  <td>{{ it.item_name || "—" }}</td>
                  <td>{{ it.uom || "—" }}</td>
                  <td class="text-end">{{ Number(it.quantity || 0) }}</td>
                  <td class="text-end">{{ money(Number(it.unit_price || 0)) }}</td>
                  <td class="text-end">{{ money(Number(it.line_total || (Number(it.quantity || 0) * Number(it.unit_price || 0)))) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>

        <div v-if="viewError" class="alert alert-danger mt-3 mb-0">{{ viewError }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { http } from "../api/http"; // ✅ correct for your repo

const STATUS_OPTIONS = [
  { value: "draft", label: "Draft" },
  { value: "submitted", label: "Submitted" },
  { value: "pending_approval", label: "Pending Approval" },
  { value: "approved", label: "Approved" },
  { value: "rejected", label: "Rejected" },
  { value: "closed", label: "Closed" },
];

const loading = ref(false);
const saving = ref(false);
const deletingId = ref(null);

const error = ref("");
const saveError = ref("");

const requisitions = ref([]);
const warehouses = ref([]);

const page = ref(1);
const perPage = ref(10);
const pagination = ref({ meta: null, links: null });

const filters = reactive({ q: "", status: "", priority: "", department: "" });

const summary = reactive({ total: 0, pending_approval: 0, high_critical: 0, total_value: 0 });

// View modal
const viewOpen = ref(false);
const viewLoading = ref(false);
const viewLoadingId = ref(null);
const viewError = ref("");
const viewData = ref({});
const viewItems = computed(() => {
  const items = viewData.value?.items || [];
  return Array.isArray(items) ? items : [];
});

// Edit loading
const editLoading = ref(false);
const editLoadingId = ref(null);

const form = reactive({
  id: null,
  title: "",
  status: "draft",
  department: "",
  priority: "medium",
  required_date: "",
  warehouse_id: "",
  description: "",
  requested_by: "",
  gl_account: "",
  items: [],
});

const metaRows = ref([]);

function buildFilterParams() {
  const p = {};
  if (filters.q) p.q = filters.q;
  if (filters.status) p.status = filters.status;
  if (filters.priority) p.priority = filters.priority;
  if (filters.department) p.department = filters.department;
  return p;
}

function normalizeIndexResponse(res) {
  const d = res?.data;
  if (d && Array.isArray(d.data)) {
    pagination.value = { meta: d.meta || null, links: d.links || null };
    return d.data;
  }
  pagination.value = { meta: null, links: null };
  return Array.isArray(d) ? d : [];
}

async function loadWarehouses() {
  try {
    const res = await http.get("/warehouses", { params: { per_page: 200 } });
    const rows = Array.isArray(res?.data?.data) ? res.data.data : (Array.isArray(res?.data) ? res.data : []);
    warehouses.value = rows.map((w) => ({ id: w.id, name: w.name || `Warehouse ${w.id}` }));
  } catch {
    warehouses.value = [];
  }
}

async function loadList() {
  const params = { page: page.value, per_page: perPage.value, ...buildFilterParams() };
  const res = await http.get("/requisitions", { params });
  requisitions.value = normalizeIndexResponse(res);
}

async function loadSummary() {
  const res = await http.get("/requisitions/summary", { params: buildFilterParams() });
  summary.total = Number(res.data?.total || 0);
  summary.pending_approval = Number(res.data?.pending_approval || 0);
  summary.high_critical = Number(res.data?.high_critical || 0);
  summary.total_value = Number(res.data?.total_value || 0);
}

async function reloadAll() {
  loading.value = true;
  error.value = "";
  try {
    await Promise.all([loadList(), loadSummary()]);
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || "Failed to load requisitions";
  } finally {
    loading.value = false;
  }
}

function goToPage(p) {
  const last = pagination.value?.meta?.last_page || 1;
  page.value = Math.min(Math.max(1, Number(p)), Number(last));
  reloadAll();
}

const pageButtons = computed(() => {
  const meta = pagination.value?.meta;
  if (!meta) return [];
  const current = Number(meta.current_page || page.value || 1);
  const last = Number(meta.last_page || 1);
  const w = 2;

  const pages = [1];
  const start = Math.max(2, current - w);
  const end = Math.min(last - 1, current + w);

  if (start > 2) pages.push("…");
  for (let i = start; i <= end; i++) pages.push(i);
  if (end < last - 1) pages.push("…");
  if (last > 1) pages.push(last);

  return pages.filter((v, idx) => idx === 0 || v !== pages[idx - 1]);
});

function resetFilters() {
  filters.q = "";
  filters.status = "";
  filters.priority = "";
  filters.department = "";
  page.value = 1;
  reloadAll();
}

function clearForm() {
  form.id = null;
  form.title = "";
  form.status = "draft";
  form.department = "";
  form.priority = "medium";
  form.required_date = "";
  form.warehouse_id = "";
  form.description = "";
  form.requested_by = "";
  form.gl_account = "";
  form.items = [];
  metaRows.value = [];
  saveError.value = "";
}

function openCreate() {
  clearForm();
  addItem();
  addMetaRow();
}

async function openEdit(r) {
  clearForm();
  editLoading.value = true;
  editLoadingId.value = r.id;

  try {
    const res = await http.get(`/requisitions/${r.id}`);
    const full = res.data || {};

    form.id = full.id;
    form.title = full.title || "";
    form.status = (full.status || "draft").toLowerCase();
    form.department = full.department || "";
    form.priority = (full.priority || "medium").toLowerCase();
    form.required_date = (full.required_date || "").slice(0, 10);
    form.warehouse_id = full.warehouse_id || "";
    form.description = full.description || "";
    form.requested_by = full.requested_by || "";
    form.gl_account = full.gl_account || "";

    const items = full.items || [];
    form.items = Array.isArray(items)
      ? items.map((it) => ({
          item_name: it.item_name || "",
          uom: it.uom || "",
          quantity: Number(it.quantity || 0),
          unit_price: Number(it.unit_price || 0),
          item_code: it.item_code ?? null,
          specification: it.specification ?? null,
          budget_line: it.budget_line ?? null,
        }))
      : [];

    if (!form.items.length) addItem();

    const meta = (full.meta && typeof full.meta === "object") ? full.meta : {};
    metaRows.value = Object.entries(meta).map(([k, v]) => ({ key: k, value: String(v ?? "") }));
    if (!metaRows.value.length) addMetaRow();
  } catch (e) {
    alert(e?.response?.data?.message || e?.message || "Failed to load requisition for edit");
  } finally {
    editLoading.value = false;
    editLoadingId.value = null;
  }
}

async function openView(r) {
  viewOpen.value = true;
  viewLoading.value = true;
  viewError.value = "";
  viewData.value = {};
  viewLoadingId.value = r.id;

  try {
    const res = await http.get(`/requisitions/${r.id}`);
    viewData.value = res.data || {};
  } catch (e) {
    viewError.value = e?.response?.data?.message || e?.message || "Failed to load requisition details";
  } finally {
    viewLoading.value = false;
    viewLoadingId.value = null;
  }
}

function closeView() {
  viewOpen.value = false;
  viewError.value = "";
  viewData.value = {};
}

async function remove(r) {
  if (!confirm("Delete this requisition?")) return;
  deletingId.value = r.id;
  try {
    await http.delete(`/requisitions/${r.id}`);
    if (requisitions.value.length === 1 && page.value > 1) page.value -= 1;
    await reloadAll();
  } catch (e) {
    alert(e?.response?.data?.message || e?.message || "Failed to delete");
  } finally {
    deletingId.value = null;
  }
}

function addItem() {
  form.items.push({
    item_name: "",
    uom: "",
    quantity: 1,
    unit_price: 0,
    item_code: null,
    specification: null,
    budget_line: null,
  });
}
function removeItem(i) {
  form.items.splice(i, 1);
}
function lineTotal(it) {
  return Number(it.quantity || 0) * Number(it.unit_price || 0);
}
const formTotal = computed(() => form.items.reduce((s, it) => s + lineTotal(it), 0));

function addMetaRow() {
  metaRows.value.push({ key: "", value: "" });
}
function removeMetaRow(i) {
  metaRows.value.splice(i, 1);
}
function compileMetaFromRows() {
  const out = {};
  for (const r of metaRows.value) {
    const k = (r.key || "").trim();
    if (!k) continue;
    out[k] = (r.value ?? "").toString();
  }
  return out;
}

async function save() {
  saving.value = true;
  saveError.value = "";
  try {
    const payload = {
      title: form.title,
      status: form.status,
      department: form.department,
      required_date: form.required_date || null,
      priority: form.priority,
      gl_account: form.gl_account || null,
      description: form.description || null,
      requested_by: form.requested_by || null,
      meta: compileMetaFromRows(),
      items: form.items.map((it) => ({
        item_name: it.item_name,
        item_code: it.item_code ?? null,
        uom: it.uom || null,
        quantity: it.quantity,
        unit_price: it.unit_price,
        specification: it.specification ?? null,
        budget_line: it.budget_line ?? null,
      })),
    };

    if (form.id) await http.put(`/requisitions/${form.id}`, payload);
    else await http.post("/requisitions", payload);

    clearForm();
    await reloadAll();
  } catch (e) {
    saveError.value = e?.response?.data?.message || e?.message || "Failed to save requisition";
  } finally {
    saving.value = false;
  }
}

function money(n) {
  return new Intl.NumberFormat(undefined, { style: "currency", currency: "KES", maximumFractionDigits: 0 })
    .format(Number(n || 0));
}
function fmtDate(d) {
  if (!d) return "—";
  try {
    return new Intl.DateTimeFormat(undefined, { year: "numeric", month: "short", day: "2-digit" }).format(new Date(d));
  } catch {
    return String(d);
  }
}
function prettyStatus(s) {
  const x = (s || "—").toString().replaceAll("_", " ");
  return x.charAt(0).toUpperCase() + x.slice(1);
}
function statusBadge(status) {
  const s = (status || "").toLowerCase();
  if (s === "approved") return "bg-label-success";
  if (s === "rejected") return "bg-label-danger";
  if (s === "pending_approval" || s === "submitted" || s === "pending") return "bg-label-warning";
  if (s === "draft") return "bg-label-secondary";
  return "bg-label-primary";
}
function priorityBadge(priority) {
  const p = (priority || "").toLowerCase();
  if (p === "critical") return "bg-label-danger";
  if (p === "high") return "bg-label-warning";
  if (p === "medium") return "bg-label-primary";
  if (p === "low") return "bg-label-secondary";
  return "bg-label-secondary";
}

onMounted(async () => {
  await loadWarehouses();
  await reloadAll();
});
</script>

<style scoped>
.kpi { border:0; color:#fff; overflow:hidden; position:relative; }
.kpi .kpi-label { font-size:.78rem; letter-spacing:.04em; text-transform:uppercase; opacity:.85; }
.kpi .kpi-value { font-size:1.7rem; font-weight:800; line-height:1.15; margin-top:.15rem; }
.kpi .kpi-sub { font-size:.78rem; opacity:.85; margin-top:.35rem; }
.kpi .kpi-icon { width:42px; height:42px; border-radius:14px; background:rgba(255,255,255,.18);
  display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
.kpi::after { content:""; position:absolute; right:-60px; top:-60px; width:140px; height:140px;
  border-radius:999px; background:rgba(255,255,255,.12); }
.kpi-indigo { background:linear-gradient(135deg,#4f46e5,#22c55e); }
.kpi-amber { background:linear-gradient(135deg,#f59e0b,#ef4444); }
.kpi-rose { background:linear-gradient(135deg,#f43f5e,#8b5cf6); }
.kpi-emerald { background:linear-gradient(135deg,#059669,#34d399); }

.cc-section { border:1px solid rgba(0,0,0,.08); border-radius:14px; padding:14px; background:#fff; }
.cc-section-title { font-weight:800; margin-bottom:12px; display:flex; align-items:center; }

.cc-modal-backdrop { position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1050;
  display:flex; align-items:flex-start; justify-content:center; padding:3rem 1rem; overflow:auto; }
.cc-modal { width:min(980px,100%); background:#fff; border-radius:16px; padding:16px;
  box-shadow:0 20px 60px rgba(0,0,0,.25); }
</style>