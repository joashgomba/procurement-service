<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Vendor Management</h4>
        <div class="text-muted small">Master data, risk & compliance, contracts, onboarding, and performance.</div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading">
          <i class="ti ti-refresh me-1"></i>Refresh
        </button>
        <button class="btn btn-primary" @click="openCreate">
          <i class="ti ti-plus me-1"></i>New Vendor
        </button>
      </div>
    </div>

    <!-- KPI Tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Total Vendors</div>
              <div class="kpi-value">{{ summary.total }}</div>
              <div class="kpi-sub">All statuses</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-building"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Active</div>
              <div class="kpi-value">{{ summary.active }}</div>
              <div class="kpi-sub">Approved & usable</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-circle-check"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Reviews Due</div>
              <div class="kpi-value">{{ summary.reviews_due }}</div>
              <div class="kpi-sub">Due diligence</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-calendar-exclamation"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">High/Critical Risk</div>
              <div class="kpi-value">{{ summary.high_risk }}</div>
              <div class="kpi-sub">Risk tier</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-shield-exclamation"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Search</label>
            <input class="form-control" v-model="filters.q" placeholder="Name, code, PIN, email, phone..." @keyup.enter="page=1; load()" />
          </div>

          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" v-model="filters.status" @change="page=1; load()">
              <option value="">All</option>
              <option value="active">Active</option>
              <option value="suspended">Suspended</option>
              <option value="blacklisted">Blacklisted</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Risk Tier</label>
            <select class="form-select" v-model="filters.risk_tier" @change="page=1; load()">
              <option value="">All</option>
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="critical">Critical</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Board RAG</label>
            <select class="form-select" v-model="filters.board_rag" @change="page=1; load()">
              <option value="">All</option>
              <option value="green">Green</option>
              <option value="amber">Amber</option>
              <option value="red">Red</option>
            </select>
          </div>

          <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary w-100" @click="page=1; load()">
              <i class="ti ti-search me-1"></i>Apply
            </button>
            <button class="btn btn-outline-secondary" @click="resetFilters">
              <i class="ti ti-eraser"></i>
            </button>
          </div>

          <div class="col-12 d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="overdueOnly" v-model="filters.overdue_only" @change="page=1; load()">
              <label class="form-check-label" for="overdueOnly">Overdue only</label>
            </div>

            <div class="text-muted small">
              Expiring contracts (30d): <span class="fw-semibold">{{ summary.contracts_expiring }}</span>
              • Overdue flag: <span class="fw-semibold">{{ summary.overdue }}</span>
              • Blacklisted: <span class="fw-semibold">{{ summary.blacklisted }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- List -->
    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>

        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr>
                <th>Vendor</th>
                <th>Category</th>
                <th>Risk</th>
                <th>RAG</th>
                <th>Next Review</th>
                <th>Status</th>
                <th class="text-end">Performance</th>
                <th class="text-end" style="width: 150px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in rows" :key="v.id">
                <td style="min-width: 260px;">
                  <div class="fw-semibold">{{ v.name }}</div>
                  <div class="text-muted small">
                    <span class="badge bg-label-secondary me-1">{{ v.code }}</span>
                    <span v-if="v.tax_pin" class="me-1">PIN: {{ v.tax_pin }}</span>
                    <span v-if="v.email" class="me-1">• {{ v.email }}</span>
                    <span v-if="v.phone">• {{ v.phone }}</span>
                  </div>
                </td>
                <td>{{ v.category || '-' }}</td>
                <td>
                  <span class="badge" :class="riskBadge(v.risk_tier)">{{ v.risk_tier || '-' }}</span>
                </td>
                <td>
                  <span class="badge" :class="ragBadge(v.board_rag)">{{ v.board_rag || '-' }}</span>
                </td>
                <td>
                  <span :class="v.overdue_flag ? 'text-danger fw-semibold' : ''">
                    {{ v.next_review_at || '-' }}
                  </span>
                </td>
                <td>
                  <span class="badge" :class="statusBadge(v.status)">{{ v.status }}</span>
                </td>
                <td class="text-end">
                  <span class="fw-semibold">{{ v.performance_score ?? '-' }}</span>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary" @click="openEdit(v.id)" title="Open">
                    <i class="ti ti-eye"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-secondary ms-1" @click="quickSetStatus(v, 'suspended')" title="Suspend">
                    <i class="ti ti-ban"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-danger ms-1" @click="quickSetStatus(v, 'blacklisted')" title="Blacklist">
                    <i class="ti ti-alert-triangle"></i>
                  </button>
                </td>
              </tr>

              <tr v-if="rows.length === 0">
                <td colspan="8" class="text-muted">No vendors found.</td>
              </tr>
            </tbody>
          </table>

          <!-- Pagination -->
          <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
              Showing {{ pagination.meta.from || 0 }}–{{ pagination.meta.to || 0 }} of {{ pagination.meta.total || 0 }}
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
              <select class="form-select form-select-sm" style="width: 90px" v-model.number="perPage" @change="page = 1; load()">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>

              <button class="btn btn-sm btn-outline-secondary" :disabled="page <= 1" @click="goToPage(page - 1)">Prev</button>

              <div class="btn-group" role="group" aria-label="Pagination">
                <button
                  v-for="p in pageButtons"
                  :key="String(p)"
                  class="btn btn-sm"
                  :class="p === page ? 'btn-primary' : 'btn-outline-secondary'"
                  :disabled="p === '…'"
                  @click="p !== '…' && goToPage(p)"
                >
                  {{ p }}
                </button>
              </div>

              <button class="btn btn-sm btn-outline-secondary" :disabled="page >= (pagination.meta.last_page || 1)" @click="goToPage(page + 1)">
                Next
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Vendor Modal -->
    <div v-if="modal.open" class="modal-mask" tabindex="-1" @keydown.esc="closeModal">
      <div class="modal-wrap" @click.self="closeModal">
        <div class="card shadow-lg border-0 modal-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h5 class="mb-1">{{ modal.id ? 'Edit Vendor' : 'Create Vendor' }}</h5>
                <div class="text-muted small">ERP-grade vendor master: identity, risk, compliance, contracts, banking, contacts.</div>
              </div>
              <button class="btn btn-sm btn-outline-secondary" @click="closeModal"><i class="ti ti-x"></i></button>
            </div>

            <ul class="nav nav-pills mt-3 flex-wrap gap-1">
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='general'}" @click="modal.tab='general'"><i class="ti ti-id me-1"></i>General</button></li>
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='risk'}" @click="modal.tab='risk'"><i class="ti ti-shield me-1"></i>Risk & Compliance</button></li>
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='contract'}" @click="modal.tab='contract'"><i class="ti ti-file-description me-1"></i>Contract</button></li>
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='bank'}" @click="modal.tab='bank'"><i class="ti ti-building-bank me-1"></i>Banking</button></li>
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='contacts'}" @click="modal.tab='contacts'"><i class="ti ti-users me-1"></i>Contacts</button></li>
              <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='notes'}" @click="modal.tab='notes'"><i class="ti ti-notes me-1"></i>Notes</button></li>
            </ul>

            <!-- GENERAL -->
            <div v-if="modal.tab==='general'" class="mt-3">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Code</label>
                  <input class="form-control" v-model="modal.data.code" placeholder="e.g. VND-001" />
                </div>
                <div class="col-md-8">
                  <label class="form-label">Vendor Name</label>
                  <input class="form-control" v-model="modal.data.name" placeholder="Legal entity name" />
                </div>

                <div class="col-md-4">
                  <label class="form-label">Tax PIN</label>
                  <input class="form-control" v-model="modal.data.tax_pin" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Email</label>
                  <input class="form-control" v-model="modal.data.email" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Phone</label>
                  <input class="form-control" v-model="modal.data.phone" />
                </div>

                <div class="col-md-4">
                  <label class="form-label">Country</label>
                  <input class="form-control" v-model="modal.data.country" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">City</label>
                  <input class="form-control" v-model="modal.data.city" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Address</label>
                  <input class="form-control" v-model="modal.data.address" />
                </div>

                <div class="col-md-4">
                  <label class="form-label">Category</label>
                  <input class="form-control" v-model="modal.data.category" placeholder="e.g. ICT, Logistics, Consulting" />
                </div>
                <div class="col-md-8">
                  <label class="form-label">Service Description</label>
                  <input class="form-control" v-model="modal.data.service_description" placeholder="What they provide" />
                </div>

                <div class="col-md-4">
                  <label class="form-label">Status</label>
                  <select class="form-select" v-model="modal.data.status">
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="blacklisted">Blacklisted</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Onboarding Status</label>
                  <select class="form-select" v-model="modal.data.onboarding_status">
                    <option value="draft">Draft</option>
                    <option value="invited">Invited</option>
                    <option value="verified">Verified</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Performance Score (0–100)</label>
                  <input class="form-control" type="number" step="0.01" v-model.number="modal.data.performance_score" />
                </div>
              </div>
            </div>

            <!-- RISK -->
            <div v-if="modal.tab==='risk'" class="mt-3">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Risk Tier</label>
                  <select class="form-select" v-model="modal.data.risk_tier">
                    <option value="">—</option>
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Board RAG</label>
                  <select class="form-select" v-model="modal.data.board_rag">
                    <option value="">—</option>
                    <option value="green">Green</option>
                    <option value="amber">Amber</option>
                    <option value="red">Red</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Overdue Flag</label>
                  <select class="form-select" v-model="modal.data.overdue_flag">
                    <option :value="false">No</option>
                    <option :value="true">Yes</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Business Owner</label>
                  <input class="form-control" v-model="modal.data.business_owner" placeholder="Internal owner" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Vendor Manager</label>
                  <input class="form-control" v-model="modal.data.vendor_manager" placeholder="Relationship manager" />
                </div>

                <div class="col-12">
                  <div class="d-flex flex-wrap gap-3">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" v-model="modal.data.handles_systems_data" id="sysData">
                      <label class="form-check-label" for="sysData">Handles systems/data</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" v-model="modal.data.handles_personal_data" id="pii">
                      <label class="form-check-label" for="pii">Handles personal data</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" v-model="modal.data.cross_border" id="xb">
                      <label class="form-check-label" for="xb">Cross-border processing</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" v-model="modal.data.has_security_clauses" id="secClauses">
                      <label class="form-check-label" for="secClauses">Security clauses in contract</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <label class="form-label">Systems/Data Notes</label>
                  <textarea class="form-control" rows="3" v-model="modal.data.systems_data_notes"></textarea>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Last Due Diligence</label>
                  <input class="form-control" type="date" v-model="modal.data.last_due_diligence_at" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Next Review</label>
                  <input class="form-control" type="date" v-model="modal.data.next_review_at" />
                </div>

                <div class="col-12">
                  <label class="form-label">Incident History</label>
                  <textarea class="form-control" rows="3" v-model="modal.data.incident_history"></textarea>
                </div>
              </div>
            </div>

            <!-- CONTRACT -->
            <div v-if="modal.tab==='contract'" class="mt-3">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Contract Start</label>
                  <input class="form-control" type="date" v-model="modal.data.contract_start_at" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Contract End</label>
                  <input class="form-control" type="date" v-model="modal.data.contract_end_at" />
                </div>

                <div class="col-md-6">
                  <label class="form-label">SLA</label>
                  <input class="form-control" v-model="modal.data.sla" placeholder="e.g. 99.9% uptime" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Payment Terms</label>
                  <input class="form-control" v-model="modal.data.payment_terms" placeholder="e.g. Net 30" />
                </div>

                <div class="col-md-4">
                  <label class="form-label">Currency</label>
                  <input class="form-control" v-model="modal.data.currency" placeholder="e.g. KES" />
                </div>

                <div class="col-12">
                  <label class="form-label">Exit Plan</label>
                  <textarea class="form-control" rows="3" v-model="modal.data.exit_plan"></textarea>
                </div>
              </div>
            </div>

            <!-- BANK -->
            <div v-if="modal.tab==='bank'" class="mt-3">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Bank Name</label>
                  <input class="form-control" v-model="modal.data.bank_name" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Branch</label>
                  <input class="form-control" v-model="modal.data.bank_branch" />
                </div>

                <div class="col-md-6">
                  <label class="form-label">Account Name</label>
                  <input class="form-control" v-model="modal.data.bank_account_name" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Account Number</label>
                  <input class="form-control" v-model="modal.data.bank_account_number" />
                </div>

                <div class="col-md-6">
                  <label class="form-label">SWIFT</label>
                  <input class="form-control" v-model="modal.data.swift_code" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">IBAN</label>
                  <input class="form-control" v-model="modal.data.iban" />
                </div>
              </div>
            </div>

            <!-- CONTACTS -->
            <div v-if="modal.tab==='contacts'" class="mt-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                  <div class="fw-semibold">Contacts</div>
                  <div class="text-muted small">Store as structured JSON (primary contact supported).</div>
                </div>
                <button class="btn btn-sm btn-outline-primary" @click="modal.data.contacts.push({name:'', email:'', phone:'', role:'', is_primary:false})">
                  <i class="ti ti-plus me-1"></i>Add
                </button>
              </div>

              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle table-ux">
                  <thead class="table-head-sticky">
                    <tr>
                      <th>Name</th>
                      <th>Email</th>
                      <th>Phone</th>
                      <th>Role</th>
                      <th style="width:120px;">Primary</th>
                      <th style="width:60px;"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(c, i) in modal.data.contacts" :key="i">
                      <td><input class="form-control form-control-sm" v-model="c.name" /></td>
                      <td><input class="form-control form-control-sm" v-model="c.email" /></td>
                      <td><input class="form-control form-control-sm" v-model="c.phone" /></td>
                      <td><input class="form-control form-control-sm" v-model="c.role" /></td>
                      <td class="text-center">
                        <input type="checkbox" v-model="c.is_primary" @change="enforceSinglePrimary(i)" />
                      </td>
                      <td class="text-end">
                        <button class="btn btn-sm btn-outline-danger" @click="modal.data.contacts.splice(i,1)">
                          <i class="ti ti-x"></i>
                        </button>
                      </td>
                    </tr>
                    <tr v-if="!modal.data.contacts.length">
                      <td colspan="6" class="text-muted">No contacts added.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- NOTES -->
            <div v-if="modal.tab==='notes'" class="mt-3">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Comments</label>
                  <textarea class="form-control" rows="4" v-model="modal.data.comments"></textarea>
                </div>

                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label mb-0">Extra Meta (Key/Value)</label>
                    <button class="btn btn-sm btn-outline-primary" @click="addMetaRow(modal.metaRows)">
                      <i class="ti ti-plus me-1"></i>Add
                    </button>
                  </div>
                  <div class="text-muted small">For anything else without schema changes.</div>

                  <div class="table-responsive mt-2">
                    <table class="table table-sm table-striped align-middle table-ux">
                      <thead class="table-head-sticky">
                        <tr><th style="width:35%;">Key</th><th>Value</th><th style="width:60px;" class="text-end"></th></tr>
                      </thead>
                      <tbody>
                        <tr v-if="!modal.metaRows.length"><td colspan="3" class="text-muted">No extra meta fields.</td></tr>
                        <tr v-for="(m,i) in modal.metaRows" :key="i">
                          <td><input class="form-control form-control-sm" v-model.trim="m.key" /></td>
                          <td><input class="form-control form-control-sm" v-model.trim="m.value" /></td>
                          <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger" @click="modal.metaRows.splice(i,1)"><i class="ti ti-x"></i></button>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                </div>
              </div>
            </div>

            <div v-if="modal.error" class="alert alert-danger mt-3 mb-0">{{ modal.error }}</div>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <button v-if="modal.id" class="btn btn-outline-danger" @click="removeVendor" :disabled="modal.saving">
                <i class="ti ti-trash me-1"></i>Delete
              </button>
              <div class="d-flex gap-2 ms-auto">
                <button class="btn btn-outline-secondary" @click="closeModal" :disabled="modal.saving">Cancel</button>
                <button class="btn btn-primary" @click="saveVendor" :disabled="modal.saving">
                  <i class="ti ti-device-floppy me-1"></i>Save
                </button>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { http } from '../api/http'

const loading = ref(false)
const rows = ref([])

const summary = reactive({
  total: 0,
  active: 0,
  suspended: 0,
  blacklisted: 0,
  high_risk: 0,
  overdue: 0,
  reviews_due: 0,
  contracts_expiring: 0,
})

const filters = reactive({
  q: '',
  status: '',
  risk_tier: '',
  board_rag: '',
  category: '',
  overdue_only: false,
})

const page = ref(1)
const perPage = ref(20)
const pagination = reactive({ meta: null, links: null })

const modal = reactive({
  open: false,
  id: null,
  tab: 'general',
  saving: false,
  error: '',
  data: {
    code: '',
    name: '',
    tax_pin: '',
    email: '',
    phone: '',
    country: '',
    city: '',
    address: '',
    status: 'active',

    category: '',
    service_description: '',

    risk_tier: '',
    board_rag: '',
    business_owner: '',
    vendor_manager: '',
    handles_systems_data: false,
    handles_personal_data: false,
    cross_border: false,
    systems_data_notes: '',
    has_security_clauses: false,
    overdue_flag: false,

    contract_start_at: '',
    contract_end_at: '',
    sla: '',
    payment_terms: '',
    currency: '',

    last_due_diligence_at: '',
    next_review_at: '',
    incident_history: '',
    exit_plan: '',

    bank_name: '',
    bank_branch: '',
    bank_account_name: '',
    bank_account_number: '',
    swift_code: '',
    iban: '',

    onboarding_status: 'draft',
    performance_score: null,

    contacts: [],
    comments: '',
    meta: {},
  },
  metaRows: [],
})

const addMetaRow = (target) => target.push({ key: '', value: '' })
const compileMeta = (rows) => {
  const out = {}
  for (const r of rows) {
    const k = (r.key || '').trim()
    if (!k) continue
    out[k] = (r.value ?? '').toString()
  }
  return out
}
const hydrateMetaRows = (obj, target) => {
  target.splice(0, target.length)
  if (!obj || typeof obj !== 'object') return
  for (const [k, v] of Object.entries(obj)) target.push({ key: k, value: String(v ?? '') })
}

const normalizePaginated = (res) => {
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

const loadSummary = async () => {
  const res = await http.get('/vendors/summary')
  Object.assign(summary, res.data || {})
}

const load = async () => {
  loading.value = true
  try {
    const res = await http.get('/vendors', {
      params: {
        q: filters.q || undefined,
        status: filters.status || undefined,
        risk_tier: filters.risk_tier || undefined,
        board_rag: filters.board_rag || undefined,
        category: filters.category || undefined,
        overdue_only: filters.overdue_only ? 1 : 0,
        page: page.value,
        per_page: perPage.value,
      },
    })
    rows.value = normalizePaginated(res)
  } finally {
    loading.value = false
  }
}

const reloadAll = async () => {
  await Promise.allSettled([load(), loadSummary()])
}

const resetFilters = () => {
  filters.q = ''
  filters.status = ''
  filters.risk_tier = ''
  filters.board_rag = ''
  filters.category = ''
  filters.overdue_only = false
  page.value = 1
  load()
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

const goToPage = (p) => {
  const last = pagination.meta?.last_page || 1
  page.value = Math.min(Math.max(1, Number(p)), Number(last))
  load()
}

const openCreate = () => {
  modal.error = ''
  modal.open = true
  modal.id = null
  modal.tab = 'general'
  modal.data = {
    code: '',
    name: '',
    tax_pin: '',
    email: '',
    phone: '',
    country: '',
    city: '',
    address: '',
    status: 'active',

    category: '',
    service_description: '',

    risk_tier: '',
    board_rag: '',
    business_owner: '',
    vendor_manager: '',
    handles_systems_data: false,
    handles_personal_data: false,
    cross_border: false,
    systems_data_notes: '',
    has_security_clauses: false,
    overdue_flag: false,

    contract_start_at: '',
    contract_end_at: '',
    sla: '',
    payment_terms: '',
    currency: '',

    last_due_diligence_at: '',
    next_review_at: '',
    incident_history: '',
    exit_plan: '',

    bank_name: '',
    bank_branch: '',
    bank_account_name: '',
    bank_account_number: '',
    swift_code: '',
    iban: '',

    onboarding_status: 'draft',
    performance_score: null,

    contacts: [],
    comments: '',
    meta: {},
  }
  hydrateMetaRows({}, modal.metaRows)
}

const openEdit = async (id) => {
  modal.error = ''
  modal.open = true
  modal.id = id
  modal.tab = 'general'
  modal.saving = true
  try {
    const res = await http.get(`/vendors/${id}`)
    const v = res.data || {}
    modal.data = {
      ...modal.data,
      ...v,
      contacts: Array.isArray(v.contacts) ? v.contacts : [],
      meta: v.meta || {},
    }
    hydrateMetaRows(modal.data.meta || {}, modal.metaRows)
  } catch (e) {
    modal.error = e?.response?.data?.message ?? 'Failed to load vendor.'
  } finally {
    modal.saving = false
  }
}

const closeModal = () => {
  modal.open = false
}

const enforceSinglePrimary = (idx) => {
  modal.data.contacts = modal.data.contacts.map((c, i) => ({
    ...c,
    is_primary: i === idx ? !!c.is_primary : false,
  }))
}

const saveVendor = async () => {
  modal.error = ''
  modal.saving = true
  try {
    modal.data.meta = compileMeta(modal.metaRows)

    if (modal.id) await http.put(`/vendors/${modal.id}`, modal.data)
    else await http.post('/vendors', modal.data)

    modal.open = false
    await reloadAll()
  } catch (e) {
    modal.error = e?.response?.data?.message ?? 'Failed to save vendor.'
  } finally {
    modal.saving = false
  }
}

const removeVendor = async () => {
  if (!modal.id) return
  modal.error = ''
  modal.saving = true
  try {
    await http.delete(`/vendors/${modal.id}`)
    modal.open = false
    await reloadAll()
  } catch (e) {
    modal.error = e?.response?.data?.message ?? 'Failed to delete vendor.'
  } finally {
    modal.saving = false
  }
}

const quickSetStatus = async (vendor, status) => {
  try {
    await http.put(`/vendors/${vendor.id}`, { status })
    await reloadAll()
  } catch (e) {
    // no-op UI toast system not shown in your stack
  }
}

const statusBadge = (s) => {
  if (s === 'active') return 'bg-label-success'
  if (s === 'suspended') return 'bg-label-warning'
  if (s === 'blacklisted') return 'bg-label-danger'
  return 'bg-label-secondary'
}

const riskBadge = (t) => {
  if (t === 'critical') return 'bg-label-danger'
  if (t === 'high') return 'bg-label-warning'
  if (t === 'medium') return 'bg-label-info'
  if (t === 'low') return 'bg-label-success'
  return 'bg-label-secondary'
}

const ragBadge = (r) => {
  if (r === 'red') return 'bg-label-danger'
  if (r === 'amber') return 'bg-label-warning'
  if (r === 'green') return 'bg-label-success'
  return 'bg-label-secondary'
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

.table-ux td, .table-ux th { vertical-align: middle; }
.table-head-sticky th {
  position: sticky;
  top: 0;
  z-index: 2;
  background: var(--bs-body-bg);
}

.modal-mask{
  position: fixed; inset: 0;
  background: rgba(0,0,0,.45);
  display:flex; align-items:center; justify-content:center;
  padding: 16px;
  z-index: 1050;
}
.modal-wrap{ width: 100%; max-width: 1100px; }
.modal-card{ border-radius: 16px; }
</style>