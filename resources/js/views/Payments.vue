<template>
  <div>
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">Payments Management</h4>
        <div class="text-muted small">Standalone AP workflow or push-ready outbound payment processing for FMS.</div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="reloadAll" :disabled="loading">
          <i class="ti ti-refresh me-1"></i>Refresh
        </button>
        <button class="btn btn-primary" @click="openCreate">
          <i class="ti ti-plus me-1"></i>New Payment
        </button>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Total Payments</div>
              <div class="kpi-value">{{ summary.total }}</div>
              <div class="kpi-sub">All requests</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-credit-card-pay"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Paid</div>
              <div class="kpi-value">{{ summary.paid }}</div>
              <div class="kpi-sub">{{ money(summary.paid_amount) }}</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-circle-check"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Outstanding</div>
              <div class="kpi-value">{{ money(summary.balance_amount) }}</div>
              <div class="kpi-sub">Net unpaid</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-hourglass-high"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Overdue / Failed Push</div>
              <div class="kpi-value">{{ summary.overdue }} / {{ summary.failed_pushes }}</div>
              <div class="kpi-sub">Action required</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-alert-triangle"></i></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Search</label>
            <input class="form-control" v-model="filters.q" placeholder="Number, invoice no, vendor, beneficiary..." @keyup.enter="page=1; load()" />
          </div>
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" v-model="filters.status" @change="page=1; load()">
              <option value="">All</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="processing">Processing</option>
              <option value="partially_paid">Partially Paid</option>
              <option value="paid">Paid</option>
              <option value="rejected">Rejected</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Approval</label>
            <select class="form-select" v-model="filters.approval_status" @change="page=1; load()">
              <option value="">All</option>
              <option value="draft">Draft</option>
              <option value="submitted">Submitted</option>
              <option value="under_review">Under Review</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">FMS Push</label>
            <select class="form-select" v-model="filters.integration_status" @change="page=1; load()">
              <option value="">All</option>
              <option value="not_pushed">Not Pushed</option>
              <option value="queued">Queued</option>
              <option value="pushed">Pushed</option>
              <option value="failed">Failed</option>
              <option value="synced">Synced</option>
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
          <div class="col-12">
            <div class="form-check mt-2">
              <input id="overdueOnly" class="form-check-input" type="checkbox" v-model="filters.overdue_only" @change="page=1; load()">
              <label class="form-check-label" for="overdueOnly">Overdue only</label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-muted">Loading…</div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr>
                <th>Payment</th>
                <th>Vendor</th>
                <th>Invoice</th>
                <th>Status</th>
                <th>Approval</th>
                <th>FMS</th>
                <th class="text-end">Net</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id">
                <td>
                  <div class="fw-semibold">{{ r.number }}</div>
                  <div class="text-muted small">{{ r.payment_type || '-' }} • {{ r.payment_method || '-' }}</div>
                </td>
                <td>{{ r.vendor?.name || '-' }}</td>
                <td>
                  <div class="fw-semibold">{{ r.invoice_number || '-' }}</div>
                  <div class="text-muted small">Due: {{ r.due_date || '-' }}</div>
                </td>
                <td><span class="badge" :class="paymentStatusBadge(r.status)">{{ r.status }}</span></td>
                <td><span class="badge" :class="approvalBadge(r.approval_status)">{{ r.approval_status }}</span></td>
                <td><span class="badge" :class="integrationBadge(r.integration_status)">{{ r.integration_status }}</span></td>
                <td class="text-end">{{ money(r.net_amount || r.invoice_amount) }}</td>
                <td class="text-end">{{ money(r.paid_amount) }}</td>
                <td class="text-end" :class="Number(r.balance_amount || 0) > 0 ? 'text-danger fw-semibold' : ''">{{ money(r.balance_amount) }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary" @click="openEdit(r.id)">
                    <i class="ti ti-eye"></i>
                  </button>
                </td>
              </tr>
              <tr v-if="rows.length===0">
                <td colspan="10" class="text-muted">No payments found.</td>
              </tr>
            </tbody>
          </table>

          <div v-if="pagination.meta" class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
              Showing {{ pagination.meta.from || 0 }}–{{ pagination.meta.to || 0 }} of {{ pagination.meta.total || 0 }}
            </div>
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
                  <h5 class="mb-1">{{ modal.id ? 'Edit Payment' : 'Create Payment' }}</h5>
                  <div class="text-muted small">Standalone payables workflow or outbound push-ready payload for FMS processing.</div>
                </div>
                <button class="btn btn-sm btn-outline-secondary" @click="closeModal"><i class="ti ti-x"></i></button>
              </div>

              <ul class="nav nav-pills mt-3 flex-wrap gap-1">
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='general'}" @click="modal.tab='general'">General</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='amounts'}" @click="modal.tab='amounts'">Amounts</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='approval'}" @click="modal.tab='approval'">Approval</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='integration'}" @click="modal.tab='integration'">FMS Integration</button></li>
                <li class="nav-item"><button class="nav-link" :class="{active: modal.tab==='documents'}" @click="modal.tab='documents'">Documents</button></li>
              </ul>

              <div v-if="modal.tab==='general'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">Vendor</label>
                    <select class="form-select" v-model="modal.data.vendor_id">
                      <option value="">—</option>
                      <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Purchase Order</label>
                    <select class="form-select" v-model="modal.data.purchase_order_id">
                      <option value="">—</option>
                      <option v-for="po in purchaseOrders" :key="po.id" :value="po.id">{{ po.number }}</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Invoice Number</label>
                    <input class="form-control" v-model="modal.data.invoice_number" />
                  </div>

                  <div class="col-md-4">
                    <label class="form-label">Payment Type</label>
                    <select class="form-select" v-model="modal.data.payment_type">
                      <option value="">—</option>
                      <option value="invoice">Invoice</option>
                      <option value="advance">Advance</option>
                      <option value="reimbursement">Reimbursement</option>
                      <option value="retention">Retention</option>
                      <option value="direct_payment">Direct Payment</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Payment Method</label>
                    <select class="form-select" v-model="modal.data.payment_method">
                      <option value="">—</option>
                      <option value="bank_transfer">Bank Transfer</option>
                      <option value="cheque">Cheque</option>
                      <option value="cash">Cash</option>
                      <option value="mobile_money">Mobile Money</option>
                      <option value="card">Card</option>
                      <option value="fms_push">FMS Push</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Currency</label>
                    <input class="form-control" v-model="modal.data.currency" />
                  </div>

                  <div class="col-md-4">
                    <label class="form-label">Invoice Date</label>
                    <input class="form-control" type="date" v-model="modal.data.invoice_date" />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Invoice Received</label>
                    <input class="form-control" type="date" v-model="modal.data.invoice_received_date" />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Due Date</label>
                    <input class="form-control" type="date" v-model="modal.data.due_date" />
                  </div>

                  <div class="col-md-4">
                    <label class="form-label">Payment Date</label>
                    <input class="form-control" type="date" v-model="modal.data.payment_date" />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select class="form-select" v-model="modal.data.status">
                      <option value="pending">Pending</option>
                      <option value="approved">Approved</option>
                      <option value="processing">Processing</option>
                      <option value="partially_paid">Partially Paid</option>
                      <option value="paid">Paid</option>
                      <option value="rejected">Rejected</option>
                      <option value="cancelled">Cancelled</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Matching Status</label>
                    <select class="form-select" v-model="modal.data.matching_status">
                      <option value="unmatched">Unmatched</option>
                      <option value="po_matched">PO Matched</option>
                      <option value="grn_matched">GRN Matched</option>
                      <option value="exception">Exception</option>
                    </select>
                  </div>

                  <div class="col-md-3">
                    <label class="form-label">Beneficiary Name</label>
                    <input class="form-control" v-model="modal.data.beneficiary_name" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Beneficiary Account</label>
                    <input class="form-control" v-model="modal.data.beneficiary_account" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Beneficiary Bank</label>
                    <input class="form-control" v-model="modal.data.beneficiary_bank" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Bank Branch</label>
                    <input class="form-control" v-model="modal.data.beneficiary_bank_branch" />
                  </div>

                  <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" rows="3" v-model="modal.data.notes"></textarea>
                  </div>
                </div>
              </div>

              <div v-if="modal.tab==='amounts'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-3">
                    <label class="form-label">Invoice Amount</label>
                    <input class="form-control" type="number" step="0.01" v-model.number="modal.data.invoice_amount" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Tax Amount</label>
                    <input class="form-control" type="number" step="0.01" v-model.number="modal.data.tax_amount" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Withholding Tax</label>
                    <input class="form-control" type="number" step="0.01" v-model.number="modal.data.withholding_tax_amount" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Discount</label>
                    <input class="form-control" type="number" step="0.01" v-model.number="modal.data.discount_amount" />
                  </div>

                  <div class="col-md-4">
                    <label class="form-label">Paid Amount</label>
                    <input class="form-control" type="number" step="0.01" v-model.number="modal.data.paid_amount" />
                  </div>
                  <div class="col-md-4">
                    <div class="alert alert-light border mt-4 mb-0">
                      <div class="text-muted small">Computed Net</div>
                      <div class="fw-semibold">{{ money(computedNet) }}</div>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="alert alert-light border mt-4 mb-0">
                      <div class="text-muted small">Computed Balance</div>
                      <div class="fw-semibold" :class="computedBalance > 0 ? 'text-danger' : 'text-success'">{{ money(computedBalance) }}</div>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="modal.tab==='approval'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">Approval Status</label>
                    <select class="form-select" v-model="modal.data.approval_status">
                      <option value="draft">Draft</option>
                      <option value="submitted">Submitted</option>
                      <option value="under_review">Under Review</option>
                      <option value="approved">Approved</option>
                      <option value="rejected">Rejected</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Requested By</label>
                    <input class="form-control" :value="modal.data.requested_by || '-'" readonly />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Approved By</label>
                    <input class="form-control" :value="modal.data.approved_by || '-'" readonly />
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Approved At</label>
                    <input class="form-control" :value="modal.data.approved_at || '-'" readonly />
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Integration Status</label>
                    <input class="form-control" :value="modal.data.integration_status || 'not_pushed'" readonly />
                  </div>
                </div>
              </div>

              <div v-if="modal.tab==='integration'" class="mt-3">
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">External System</label>
                    <input class="form-control" v-model="modal.integration.external_system" placeholder="e.g. FMS, SAP, Oracle" />
                  </div>
                  <div class="col-md-8">
                    <label class="form-label">Reference</label>
                    <input class="form-control" :value="modal.data.integration_reference || '-'" readonly />
                  </div>

                  <div class="col-12">
                    <label class="form-label">Payload Preview</label>
                    <textarea class="form-control" rows="10" :value="JSON.stringify(fmsPayloadPreview, null, 2)" readonly></textarea>
                  </div>

                  <div class="col-12" v-if="modal.data.integration_error">
                    <div class="alert alert-danger mb-0">{{ modal.data.integration_error }}</div>
                  </div>
                </div>

                <div class="d-flex justify-content-end mt-3">
                  <button class="btn btn-outline-primary" :disabled="!modal.id || integrationBusy" @click="pushToFms">
                    <i class="ti ti-send me-1"></i>Push to FMS
                  </button>
                </div>
              </div>

              <div v-if="modal.tab==='documents'" class="mt-3">
                <div class="row g-2">
                  <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select class="form-select" v-model="doc.type">
                      <option value="invoice">Invoice</option>
                      <option value="receipt">Receipt</option>
                      <option value="approval_memo">Approval Memo</option>
                      <option value="bank_advice">Bank Advice</option>
                      <option value="other">Other</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Title</label>
                    <input class="form-control" v-model="doc.title" />
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Notes</label>
                    <input class="form-control" v-model="doc.notes" />
                  </div>
                  <div class="col-md-2">
                    <label class="form-label">File</label>
                    <input class="form-control" type="file" @change="pickDoc" />
                  </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                  <button class="btn btn-outline-primary" @click="uploadDoc" :disabled="!modal.id || !doc.file">
                    <i class="ti ti-upload me-1"></i>Upload
                  </button>
                </div>

                <div class="table-responsive mt-3">
                  <table class="table table-sm table-hover align-middle table-ux">
                    <thead class="table-head-sticky">
                      <tr><th>Type</th><th>Title</th><th>Path</th><th class="text-end">Size</th></tr>
                    </thead>
                    <tbody>
                      <tr v-for="(d,i) in (modal.data.documents || [])" :key="i">
                        <td>{{ d.type }}</td>
                        <td>{{ d.title || '-' }}</td>
                        <td class="text-muted text-truncate" style="max-width:320px">{{ d.file_path }}</td>
                        <td class="text-end">{{ bytes(d.size_bytes) }}</td>
                      </tr>
                      <tr v-if="!(modal.data.documents || []).length">
                        <td colspan="4" class="text-muted">No documents uploaded.</td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <div class="alert alert-warning mt-2 mb-0" v-if="!modal.id">Save the payment first before uploading documents.</div>
              </div>

              <div v-if="modal.error" class="alert alert-danger mt-3 mb-0">{{ modal.error }}</div>

              <div class="d-flex justify-content-between align-items-center mt-3">
                <button v-if="modal.id" class="btn btn-outline-danger" @click="remove" :disabled="savingModal">
                  <i class="ti ti-trash me-1"></i>Delete
                </button>
                <div class="d-flex gap-2 ms-auto">
                  <button class="btn btn-outline-secondary" @click="closeModal" :disabled="savingModal">Cancel</button>
                  <button class="btn btn-primary" @click="save" :disabled="savingModal">
                    <i class="ti ti-device-floppy me-1"></i>Save
                  </button>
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
import { computed, reactive, ref, Teleport } from 'vue'
import { http } from '../api/http'

const loading = ref(false)
const savingModal = ref(false)
const integrationBusy = ref(false)
const rows = ref([])
const vendors = ref([])
const purchaseOrders = ref([])
const page = ref(1)
const pagination = reactive({ meta: null })

const summary = reactive({
  total: 0,
  pending: 0,
  approved: 0,
  paid: 0,
  rejected: 0,
  invoice_amount: 0,
  net_amount: 0,
  paid_amount: 0,
  balance_amount: 0,
  overdue: 0,
  failed_pushes: 0,
})

const filters = reactive({
  q: '',
  status: '',
  approval_status: '',
  integration_status: '',
  overdue_only: false,
})

const doc = reactive({ type: 'invoice', title: '', notes: '', file: null })

const modal = reactive({
  open: false,
  id: null,
  tab: 'general',
  error: '',
  integration: {
    external_system: 'FMS',
  },
  data: {
    vendor_id: '',
    purchase_order_id: '',
    invoice_number: '',
    payment_type: 'invoice',
    payment_method: 'bank_transfer',
    beneficiary_name: '',
    beneficiary_account: '',
    beneficiary_bank: '',
    beneficiary_bank_branch: '',
    status: 'pending',
    approval_status: 'draft',
    matching_status: 'unmatched',
    invoice_date: '',
    invoice_received_date: '',
    due_date: '',
    payment_date: '',
    invoice_amount: 0,
    tax_amount: 0,
    withholding_tax_amount: 0,
    discount_amount: 0,
    net_amount: 0,
    paid_amount: 0,
    balance_amount: 0,
    currency: 'KES',
    external_system: '',
    integration_status: 'not_pushed',
    integration_reference: '',
    integration_payload: null,
    integration_error: '',
    documents: [],
    notes: '',
    meta: {},
  },
})

const money = (v) => Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const bytes = (v) => `${(Number(v || 0) / 1024).toFixed(1)} KB`

const paymentStatusBadge = (s) => {
  if (s === 'paid') return 'bg-label-success'
  if (s === 'approved' || s === 'processing') return 'bg-label-info'
  if (s === 'partially_paid') return 'bg-label-warning'
  if (s === 'rejected' || s === 'cancelled') return 'bg-label-danger'
  return 'bg-label-secondary'
}

const approvalBadge = (s) => {
  if (s === 'approved') return 'bg-label-success'
  if (s === 'submitted' || s === 'under_review') return 'bg-label-warning'
  if (s === 'rejected') return 'bg-label-danger'
  return 'bg-label-secondary'
}

const integrationBadge = (s) => {
  if (s === 'pushed' || s === 'synced') return 'bg-label-success'
  if (s === 'queued') return 'bg-label-warning'
  if (s === 'failed') return 'bg-label-danger'
  return 'bg-label-secondary'
}

const computedNet = computed(() => {
  const invoice = Number(modal.data.invoice_amount || 0)
  const tax = Number(modal.data.tax_amount || 0)
  const wht = Number(modal.data.withholding_tax_amount || 0)
  const discount = Number(modal.data.discount_amount || 0)
  return Math.max(0, invoice + tax - wht - discount)
})

const computedBalance = computed(() => {
  return Math.max(0, computedNet.value - Number(modal.data.paid_amount || 0))
})

const fmsPayloadPreview = computed(() => ({
  number: modal.data.number || null,
  invoice_number: modal.data.invoice_number || null,
  vendor_id: modal.data.vendor_id || null,
  purchase_order_id: modal.data.purchase_order_id || null,
  currency: modal.data.currency || 'KES',
  payment_type: modal.data.payment_type || null,
  payment_method: modal.data.payment_method || null,
  net_amount: computedNet.value,
  due_date: modal.data.due_date || null,
  beneficiary_name: modal.data.beneficiary_name || null,
  beneficiary_account: modal.data.beneficiary_account || null,
  beneficiary_bank: modal.data.beneficiary_bank || null,
}))

const normalizePaginated = (res) => {
  const d = res.data
  pagination.meta = d.meta || null
  return Array.isArray(d.data) ? d.data : []
}

const loadVendors = async () => {
  const res = await http.get('/vendors', { params: { per_page: 200 } })
  vendors.value = (res.data?.data ?? res.data ?? []).map(v => ({ id: v.id, name: v.name }))
}

const loadPurchaseOrders = async () => {
  const res = await http.get('/purchase-orders', { params: { per_page: 200 } })
  purchaseOrders.value = (res.data?.data ?? res.data ?? []).map(po => ({ id: po.id, number: po.number }))
}

const loadSummary = async () => {
  Object.assign(summary, (await http.get('/payments/summary')).data || {})
}

const load = async () => {
  loading.value = true
  try {
    const res = await http.get('/payments', { params: { ...filters, overdue_only: filters.overdue_only ? 1 : 0, page: page.value } })
    rows.value = normalizePaginated(res)
  } finally {
    loading.value = false
  }
}

const reloadAll = async () => Promise.allSettled([load(), loadSummary(), loadVendors(), loadPurchaseOrders()])
const goToPage = async (p) => { page.value = Math.max(1, Number(p)); await load() }
const resetFilters = () => {
  filters.q = ''
  filters.status = ''
  filters.approval_status = ''
  filters.integration_status = ''
  filters.overdue_only = false
  page.value = 1
  load()
}

const basePayment = () => ({
  vendor_id: '',
  purchase_order_id: '',
  invoice_number: '',
  payment_type: 'invoice',
  payment_method: 'bank_transfer',
  beneficiary_name: '',
  beneficiary_account: '',
  beneficiary_bank: '',
  beneficiary_bank_branch: '',
  status: 'pending',
  approval_status: 'draft',
  matching_status: 'unmatched',
  invoice_date: '',
  invoice_received_date: '',
  due_date: '',
  payment_date: '',
  invoice_amount: 0,
  tax_amount: 0,
  withholding_tax_amount: 0,
  discount_amount: 0,
  net_amount: 0,
  paid_amount: 0,
  balance_amount: 0,
  currency: 'KES',
  external_system: '',
  integration_status: 'not_pushed',
  integration_reference: '',
  integration_payload: null,
  integration_error: '',
  documents: [],
  notes: '',
  meta: {},
})

const openCreate = () => {
  modal.open = true
  modal.id = null
  modal.tab = 'general'
  modal.error = ''
  modal.integration.external_system = 'FMS'
  modal.data = basePayment()
}

const openEdit = async (id) => {
  modal.open = true
  modal.id = id
  modal.tab = 'general'
  modal.error = ''
  modal.data = { ...(await http.get(`/payments/${id}`)).data }
  modal.integration.external_system = modal.data.external_system || 'FMS'
}

const closeModal = () => { modal.open = false }

const save = async () => {
  savingModal.value = true
  modal.error = ''
  try {
    const payload = {
      ...modal.data,
      net_amount: computedNet.value,
      balance_amount: computedBalance.value,
    }
    if (modal.id) {
      await http.put(`/payments/${modal.id}`, payload)
      modal.data = { ...(await http.get(`/payments/${modal.id}`)).data }
    } else {
      const res = await http.post('/payments', payload)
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
    await http.delete(`/payments/${modal.id}`)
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
  await http.post(`/payments/${modal.id}/documents`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  Object.assign(doc, { type: doc.type, title: '', notes: '', file: null })
  modal.data = { ...(await http.get(`/payments/${modal.id}`)).data }
  await reloadAll()
}

const pushToFms = async () => {
  if (!modal.id) return
  integrationBusy.value = true
  modal.error = ''
  try {
    await http.post(`/payments/${modal.id}/push-to-fms`, {
      external_system: modal.integration.external_system || 'FMS',
      payload: fmsPayloadPreview.value,
    })
    modal.data = { ...(await http.get(`/payments/${modal.id}`)).data }
    await reloadAll()
  } catch (e) {
    modal.error = e?.response?.data?.message ?? 'Failed to push to FMS.'
  } finally {
    integrationBusy.value = false
  }
}

reloadAll()
</script>

<style scoped>
.kpi{border:0;color:#fff;overflow:hidden;position:relative}
.kpi .kpi-label{font-size:.78rem;letter-spacing:.04em;text-transform:uppercase;opacity:.85}
.kpi .kpi-value{font-size:1.45rem;font-weight:800;line-height:1.15;margin-top:.15rem}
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
  width:min(1120px, calc(100vw - 48px));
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
    width:min(1120px, calc(100vw - 260px - 48px));
  }
}
@media (max-width: 1199.98px){
  .modal-mask{padding:16px}
  .modal-wrap{width:calc(100vw - 32px)}
  .modal-card,.modal-body-scroll{max-height:calc(100vh - 32px)}
}
</style>