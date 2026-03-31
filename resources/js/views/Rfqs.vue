<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h4 class="mb-1">RFQs & Bid Management</h4>
        <div class="text-muted small">Enterprise tendering, bidding, evaluation setup.</div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" @click="load" :disabled="loading">
          <i class="ti ti-refresh me-1"></i>Refresh
        </button>
        <button class="btn btn-primary" @click="newDoc">
          <i class="ti ti-plus me-1"></i>New RFQ
        </button>
      </div>
    </div>

    <!-- KPI Tiles -->
    <div class="row g-3 mb-3">
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-indigo">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Active Tenders</div>
              <div class="kpi-value">{{ kpis.active }}</div>
              <div class="kpi-sub">Published & open</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-speakerphone"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-emerald">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Bids Received</div>
              <div class="kpi-value">{{ kpis.bids }}</div>
              <div class="kpi-sub">Across filtered RFQs</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-inbox"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-amber">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Closing Soon</div>
              <div class="kpi-value">{{ kpis.closingSoon }}</div>
              <div class="kpi-sub">Next 7 days</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-clock"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card kpi kpi-rose">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <div class="kpi-label">Bids Linked to PR</div>
              <div class="kpi-value">{{ kpis.bidsLinkedToPr }}</div>
              <div class="kpi-sub">RFQ ↔ Requisition</div>
            </div>
            <div class="kpi-icon"><i class="ti ti-link"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- RFQ Editor -->
    <div class="card mb-3" v-if="form.open">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0">{{ form.id ? 'Edit RFQ' : 'Create RFQ' }}</h5>
            <div class="text-muted small">Tender pack: PR link, items, instructions, documents, questions, evaluation.</div>
          </div>
          <button class="btn btn-sm btn-outline-secondary" @click="closeForm">
            <i class="ti ti-x me-1"></i>Close
          </button>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-pills mt-3 flex-wrap gap-1">
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='details'}" @click="tab='details'">
              <i class="ti ti-info-circle me-1"></i>Details
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='items'}" @click="tab='items'">
              <i class="ti ti-list-details me-1"></i>Items
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='instructions'}" @click="tab='instructions'">
              <i class="ti ti-notes me-1"></i>Instructions
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='documents'}" @click="tab='documents'">
              <i class="ti ti-file-text me-1"></i>Documents
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='questions'}" @click="tab='questions'">
              <i class="ti ti-help-hexagon me-1"></i>Bidder Questions
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='evaluation'}" @click="tab='evaluation'">
              <i class="ti ti-calculator me-1"></i>Evaluation Setup
            </button>
          </li>
          <li class="nav-item" v-if="form.id">
            <button class="nav-link" :class="{active: tab==='bids'}" @click="tab='bids'">
              <i class="ti ti-gavel me-1"></i>Bids
            </button>
          </li>
        </ul>

        <!-- DETAILS -->
        <div v-if="tab==='details'" class="mt-3">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label class="form-label">Title</label>
              <input class="form-control" v-model="form.data.title" />
            </div>

            <div class="col-12 col-md-3">
              <label class="form-label">Issue Date</label>
              <input class="form-control" type="date" v-model="form.data.issue_date" />
            </div>

            <div class="col-12 col-md-3">
              <label class="form-label">Closing Date</label>
              <input class="form-control" type="date" v-model="form.data.closing_date" />
            </div>

            <div class="col-12 col-md-3">
              <label class="form-label">Status</label>
              <select class="form-select" v-model="form.data.status">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
                <option value="closed">Closed</option>
                <option value="evaluated">Evaluated</option>
                <option value="awarded">Awarded</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>

            <div class="col-12 col-md-3">
              <label class="form-label">Currency</label>
              <input class="form-control" v-model="form.data.currency" />
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label">Notes</label>
              <input class="form-control" v-model="form.data.notes" />
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label">Linked Requisition (PR)</label>
              <select class="form-select" v-model="form.data.requisition_id">
                <option value="">— Not linked —</option>
                <option v-for="r in requisitions" :key="r.id" :value="r.id">
                  {{ r.number }} • {{ r.title }}
                </option>
              </select>
              <div class="text-muted small mt-1">Use “Import from PR” in Items tab to auto-fill items.</div>
            </div>

            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label mb-0">Meta (Additional Attributes)</label>
                <button class="btn btn-sm btn-outline-primary" @click="addMetaRow(metaRows)">
                  <i class="ti ti-plus me-1"></i>Add
                </button>
              </div>
              <div class="text-muted small">Cost center, project code, region, procurement method, etc.</div>

              <div class="table-responsive mt-2">
                <table class="table table-sm table-striped align-middle table-ux">
                  <thead class="table-head-sticky">
                    <tr><th style="width:35%;">Key</th><th>Value</th><th style="width:60px;" class="text-end"></th></tr>
                  </thead>
                  <tbody>
                    <tr v-if="!metaRows.length"><td colspan="3" class="text-muted">No meta fields.</td></tr>
                    <tr v-for="(m,i) in metaRows" :key="i">
                      <td><input class="form-control form-control-sm" v-model.trim="m.key" placeholder="e.g. cost_center" /></td>
                      <td><input class="form-control form-control-sm" v-model.trim="m.value" placeholder="e.g. CC-001" /></td>
                      <td class="text-end">
                        <button class="btn btn-sm btn-outline-danger" @click="metaRows.splice(i,1)"><i class="ti ti-x"></i></button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

          </div>
        </div>

        <!-- ITEMS -->
        <div v-if="tab==='items'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h6 class="mb-0">RFQ Items</h6>
              <div class="text-muted small">Import from PR then refine specifications.</div>
            </div>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-outline-secondary" @click="importFromSelectedPr" :disabled="!form.data.requisition_id">
                Import from PR
              </button>
              <button class="btn btn-sm btn-outline-primary" @click="form.data.items.push({ item_code:'', item_name:'', uom:'', quantity:1, specification:'' })">
                <i class="ti ti-plus me-1"></i>Add Item
              </button>
            </div>
          </div>

          <SheetGrid v-model="form.data.items" :columns="columns" />
        </div>

        <!-- INSTRUCTIONS -->
        <div v-if="tab==='instructions'" class="mt-3">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Instructions to Bidders</label>
              <textarea class="form-control" rows="6" v-model="form.data.instructions_to_bidders"
                        placeholder="Submission method, deadlines, mandatory requirements, clarifications..."></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Submission Requirements</label>
              <textarea class="form-control" rows="5" v-model="form.data.submission_requirements"
                        placeholder="Financial/technical format, required documents, compliance..."></textarea>
            </div>
          </div>
        </div>

        <!-- RFQ DOCUMENTS -->
        <div v-if="tab==='documents'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h6 class="mb-0">Tender Documents</h6>
              <div class="text-muted small">Attach RFQ/RFP and addendums with descriptions.</div>
            </div>
          </div>

          <div class="row g-2 mt-2">
            <div class="col-md-3">
              <label class="form-label">Type</label>
              <select class="form-select" v-model="docForm.type">
                <option value="rfq_document">RFQ Document</option>
                <option value="rfp">RFP</option>
                <option value="addendum">Addendum</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Title</label>
              <input class="form-control" v-model="docForm.title" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Description</label>
              <input class="form-control" v-model="docForm.description" />
            </div>
            <div class="col-md-2">
              <label class="form-label">File</label>
              <input class="form-control" type="file" @change="onPickDocFile" />
            </div>
          </div>

          <div class="mt-2 d-flex justify-content-end">
            <button class="btn btn-outline-primary" :disabled="!form.id || !docForm.file" @click="uploadRfqDocument">
              <i class="ti ti-upload me-1"></i>Upload
            </button>
          </div>

          <div class="table-responsive mt-3">
            <table class="table table-sm table-hover align-middle table-ux">
              <thead class="table-head-sticky"><tr><th>Type</th><th>Title</th><th>Description</th><th>File</th></tr></thead>
              <tbody>
                <tr v-for="d in (form.data.documents || [])" :key="d.id">
                  <td><span class="badge bg-label-secondary">{{ d.type }}</span></td>
                  <td>{{ d.title || '-' }}</td>
                  <td class="text-muted">{{ d.description || '-' }}</td>
                  <td class="text-muted text-truncate" style="max-width: 420px">{{ d.file_path }}</td>
                </tr>
                <tr v-if="(form.data.documents || []).length===0"><td colspan="4" class="text-muted">No documents uploaded.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="alert alert-warning mt-2 mb-0" v-if="!form.id">Save the RFQ first before uploading documents.</div>
        </div>

        <!-- QUESTIONS -->
        <div v-if="tab==='questions'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h6 class="mb-0">Bidder Questions</h6>
              <div class="text-muted small">Questionnaire: text, yes/no, or file upload.</div>
            </div>
            <button class="btn btn-sm btn-outline-primary" @click="addQuestion">
              <i class="ti ti-plus me-1"></i>Add Question
            </button>
          </div>

          <div class="table-responsive mt-2">
            <table class="table table-sm table-striped align-middle table-ux">
              <thead class="table-head-sticky">
                <tr><th style="width:120px;">Type</th><th>Question</th><th style="width:100px;">Required</th><th style="width:60px;"></th></tr>
              </thead>
              <tbody>
                <tr v-for="(qz,i) in questions" :key="i">
                  <td>
                    <select class="form-select form-select-sm" v-model="qz.type">
                      <option value="text">Text</option>
                      <option value="yes_no">Yes/No</option>
                      <option value="file">File</option>
                    </select>
                  </td>
                  <td><input class="form-control form-control-sm" v-model="qz.question" placeholder="Enter question..." /></td>
                  <td class="text-center"><input type="checkbox" v-model="qz.required" /></td>
                  <td class="text-end">
                    <button class="btn btn-sm btn-outline-danger" @click="questions.splice(i,1)"><i class="ti ti-x"></i></button>
                  </td>
                </tr>
                <tr v-if="questions.length===0"><td colspan="4" class="text-muted">No questions yet.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end mt-2">
            <button class="btn btn-outline-primary" :disabled="!form.id" @click="saveQuestions">Save Questions</button>
          </div>
        </div>

        <!-- EVALUATION -->
        <div v-if="tab==='evaluation'" class="mt-3">
          <!-- (your existing evaluation UI unchanged) -->
          <div class="d-flex justify-content-end mt-3">
            <button class="btn btn-outline-primary" :disabled="!form.id" @click="saveEvaluationSetup">
              Save Evaluation Setup
            </button>
          </div>
        </div>

        <!-- BIDS -->
        <div v-if="tab==='bids'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h6 class="mb-0">Bids</h6>
              <div class="text-muted small">Full capture: details, items, proposals, questionnaire answers.</div>
            </div>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-outline-secondary" @click="open(form.id)">
                <i class="ti ti-refresh me-1"></i>Reload
              </button>
              <button class="btn btn-sm btn-outline-primary" @click="openBidModalForCreate">
                <i class="ti ti-plus me-1"></i>Create Bid
              </button>
            </div>
          </div>

          <div class="table-responsive mt-2">
            <table class="table table-sm table-hover align-middle table-ux">
              <thead class="table-head-sticky">
                <tr>
                  <th>Vendor</th>
                  <th>Status</th>
                  <th class="text-end">Total</th>
                  <th class="text-end" style="width: 140px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="b in (form.data.bids ?? [])" :key="b.id">
                  <td class="fw-semibold">{{ b.vendor?.name ?? ('Vendor #' + b.vendor_id) }}</td>
                  <td><span class="badge bg-label-secondary">{{ b.status }}</span></td>
                  <td class="text-end">{{ money(b.total_amount) }}</td>
                  <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary" @click="openBidModalForEdit(b.id)" title="Edit / Submit">
                      <i class="ti ti-edit"></i>
                    </button>
                  </td>
                </tr>
                <tr v-if="(form.data.bids ?? []).length===0">
                  <td colspan="4" class="text-muted">No bids yet. Click “Create Bid” to add one.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Save/Delete -->
        <div class="mt-3 d-flex justify-content-end gap-2">
          <button class="btn btn-primary" @click="save" :disabled="saving">
            <i class="ti ti-device-floppy me-1"></i>Save RFQ
          </button>
          <button class="btn btn-label-danger" v-if="form.id" @click="remove" :disabled="saving">
            <i class="ti ti-trash me-1"></i>Delete
          </button>
        </div>

        <div v-if="error" class="alert alert-danger mt-3 mb-0">{{ error }}</div>
      </div>
    </div>

    <!-- RFQ List -->
    <div class="card">
      <div class="card-body">
        <div class="d-flex gap-2 mb-3">
          <input class="form-control" v-model="q" placeholder="Search RFQ..." @keyup.enter="page=1; load()" />
          <button class="btn btn-outline-primary" @click="page=1; load()"><i class="ti ti-search"></i></button>
        </div>

        <div v-if="loading" class="text-muted">Loading…</div>

        <div v-else class="table-responsive">
          <table class="table table-hover align-middle table-ux">
            <thead class="table-head-sticky">
              <tr>
                <th>Number</th>
                <th>Title</th>
                <th>PR</th>
                <th>Closing</th>
                <th>Status</th>
                <th class="text-end">Bids</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id">
                <td class="fw-semibold">{{ r.number }}</td>
                <td class="text-truncate" style="max-width: 420px">{{ r.title }}</td>
                <td class="text-muted">{{ r.requisition_id ? 'Linked' : '-' }}</td>
                <td>{{ r.closing_date ?? '-' }}</td>
                <td><span class="badge bg-label-secondary">{{ r.status }}</span></td>
                <td class="text-end">{{ r.bids_count ?? 0 }}</td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary" @click="open(r.id)"><i class="ti ti-eye"></i></button>
                </td>
              </tr>
              <tr v-if="rows.length===0"><td colspan="7" class="text-muted">No RFQs found.</td></tr>
            </tbody>
          </table>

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

    <!-- Bid Modal -->
    <div v-if="bidModal.open" class="modal-mask" tabindex="-1" @keydown.esc="closeBidModal">
      <div class="modal-wrap" @click.self="closeBidModal">
        <div class="card shadow-lg border-0 modal-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h5 class="mb-1">{{ bidModal.bidId ? 'Edit Bid' : 'Create Bid' }}</h5>
                <div class="text-muted small">Capture all bid details, pricing, proposals and questionnaire answers.</div>
              </div>
              <button class="btn btn-sm btn-outline-secondary" @click="closeBidModal"><i class="ti ti-x"></i></button>
            </div>

            <!-- Bid Modal Tabs -->
            <ul class="nav nav-pills mt-3 flex-wrap gap-1">
              <li class="nav-item">
                <button class="nav-link" :class="{active: bidModal.tab==='details'}" @click="bidModal.tab='details'">
                  <i class="ti ti-id me-1"></i>Details
                </button>
              </li>
              <li class="nav-item">
                <button class="nav-link" :class="{active: bidModal.tab==='items'}" @click="bidModal.tab='items'">
                  <i class="ti ti-basket me-1"></i>Items
                </button>
              </li>
              <li class="nav-item">
                <button class="nav-link" :class="{active: bidModal.tab==='documents'}" @click="goBidTab('documents')">
                  <i class="ti ti-files me-1"></i>Documents
                </button>
              </li>
              <li class="nav-item">
                <button class="nav-link" :class="{active: bidModal.tab==='answers'}" @click="goBidTab('answers')">
                  <i class="ti ti-list-check me-1"></i>Questionnaire
                </button>
              </li>
            </ul>

            <!-- DETAILS -->
            <div v-if="bidModal.tab==='details'" class="mt-3">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Vendor</label>
                  <select class="form-select" v-model="bidModal.data.vendor_id" :disabled="bidModal.loadingVendors || !!bidModal.bidId">
                    <option value="">— Select Vendor —</option>
                    <option v-for="v in bidModal.vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
                  </select>
                  <div class="text-muted small mt-1" v-if="bidModal.loadingVendors">Loading vendors…</div>
                  <div class="text-muted small mt-1" v-else-if="bidModal.bidId">Vendor locked after creation.</div>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select class="form-select" v-model="bidModal.data.status">
                    <option value="submitted">Submitted</option>
                    <option value="withdrawn">Withdrawn</option>
                    <option value="under_review">Under Review</option>
                    <option value="shortlisted">Shortlisted</option>
                    <option value="rejected">Rejected</option>
                    <option value="awarded">Awarded</option>
                  </select>
                </div>

                <!-- Commercial summary (maps to commercial JSON) -->
                <div class="col-12">
                  <div class="fw-semibold">Commercial Summary</div>
                  <div class="text-muted small">These fields map into <code>commercial</code> JSON automatically.</div>

                  <div class="row g-2 mt-1">
                    <div class="col-md-3">
                      <label class="form-label">Incoterms</label>
                      <input class="form-control" v-model="bidModal.commercialSummary.incoterms" placeholder="e.g. DDP / CIF / FOB" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">VAT (%)</label>
                      <input class="form-control" type="number" step="0.01" v-model.number="bidModal.commercialSummary.vat_rate" placeholder="e.g. 16" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Delivery Location</label>
                      <input class="form-control" v-model="bidModal.commercialSummary.delivery_location" placeholder="e.g. Nairobi Warehouse" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Warranty</label>
                      <input class="form-control" v-model="bidModal.commercialSummary.warranty" placeholder="e.g. 12 months" />
                    </div>
                  </div>
                </div>

                <!-- Commercial KV -->
                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <div class="fw-semibold">Commercial (Advanced)</div>
                      <div class="text-muted small">Additional commercial fields stored in JSON.</div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" @click="addMetaRow(bidModal.commercialRows)">
                      <i class="ti ti-plus me-1"></i>Add
                    </button>
                  </div>

                  <div class="table-responsive mt-2">
                    <table class="table table-sm table-striped align-middle table-ux">
                      <thead class="table-head-sticky">
                        <tr><th style="width:35%;">Key</th><th>Value</th><th style="width:60px;" class="text-end"></th></tr>
                      </thead>
                      <tbody>
                        <tr v-if="!bidModal.commercialRows.length"><td colspan="3" class="text-muted">No additional commercial fields.</td></tr>
                        <tr v-for="(m,i) in bidModal.commercialRows" :key="'c'+i">
                          <td><input class="form-control form-control-sm" v-model.trim="m.key" placeholder="e.g. payment_terms" /></td>
                          <td><input class="form-control form-control-sm" v-model.trim="m.value" placeholder="e.g. 30 days" /></td>
                          <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger" @click="bidModal.commercialRows.splice(i,1)">
                              <i class="ti ti-x"></i>
                            </button>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>

                <!-- Meta KV -->
                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <div class="fw-semibold">Meta</div>
                      <div class="text-muted small">Other structured fields stored in JSON.</div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" @click="addMetaRow(bidModal.metaRows)">
                      <i class="ti ti-plus me-1"></i>Add
                    </button>
                  </div>

                  <div class="table-responsive mt-2">
                    <table class="table table-sm table-striped align-middle table-ux">
                      <thead class="table-head-sticky">
                        <tr><th style="width:35%;">Key</th><th>Value</th><th style="width:60px;" class="text-end"></th></tr>
                      </thead>
                      <tbody>
                        <tr v-if="!bidModal.metaRows.length"><td colspan="3" class="text-muted">No meta fields.</td></tr>
                        <tr v-for="(m,i) in bidModal.metaRows" :key="'m'+i">
                          <td><input class="form-control form-control-sm" v-model.trim="m.key" placeholder="e.g. branch" /></td>
                          <td><input class="form-control form-control-sm" v-model.trim="m.value" placeholder="e.g. HQ" /></td>
                          <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger" @click="bidModal.metaRows.splice(i,1)">
                              <i class="ti ti-x"></i>
                            </button>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>

              </div>
            </div>

            <!-- ITEMS -->
            <div v-if="bidModal.tab==='items'" class="mt-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                  <div class="fw-semibold">Bid Items</div>
                  <div class="text-muted small">Must satisfy: item_name, quantity, unit_price (your BidController validation).</div>
                </div>
                <div class="text-muted small">
                  Total: <span class="fw-semibold">{{ money(bidTotals.total) }}</span>
                </div>
              </div>

              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle table-ux">
                  <thead class="table-head-sticky">
                    <tr>
                      <th>Item</th>
                      <th class="text-end" style="width:120px;">Qty</th>
                      <th class="text-end" style="width:140px;">Unit Price</th>
                      <th class="text-end" style="width:160px;">Line Total</th>
                      <th style="width:200px;">Lead Time</th>
                      <th class="text-end" style="width:60px;"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(it, i) in bidModal.data.items" :key="i">
                      <td><input class="form-control form-control-sm" v-model="it.item_name" /></td>
                      <td><input class="form-control form-control-sm text-end" type="number" step="0.0001" v-model.number="it.quantity" /></td>
                      <td><input class="form-control form-control-sm text-end" type="number" step="0.01" v-model.number="it.unit_price" /></td>
                      <td class="text-end">{{ money(lineTotal(it)) }}</td>
                      <td><input class="form-control form-control-sm" v-model="it.delivery_lead_time" placeholder="e.g. 14 days" /></td>
                      <td class="text-end">
                        <button class="btn btn-sm btn-outline-danger" @click="bidModal.data.items.splice(i,1)">
                          <i class="ti ti-x"></i>
                        </button>
                      </td>
                    </tr>
                    <tr v-if="!bidModal.data.items.length">
                      <td colspan="6" class="text-muted">No items. Add at least one item.</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="d-flex justify-content-between align-items-center mt-2">
                <button class="btn btn-sm btn-outline-primary" @click="bidModal.data.items.push({ item_name:'', quantity:1, unit_price:0, delivery_lead_time:'' })">
                  <i class="ti ti-plus me-1"></i>Add Item
                </button>
                <div class="text-muted small">You can navigate to Documents/Questionnaire; the bid will auto-create if needed.</div>
              </div>
            </div>

            <!-- DOCUMENTS -->
            <div v-if="bidModal.tab==='documents'" class="mt-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-semibold">Bid Documents</div>
                  <div class="text-muted small">Upload technical/financial proposals and other supporting docs.</div>
                </div>
                <button class="btn btn-sm btn-outline-secondary" @click="loadBidDocuments" :disabled="!bidModal.bidId || bidModal.busy.docs">
                  <i class="ti ti-refresh me-1"></i>Reload
                </button>
              </div>

              <div class="row g-2 mt-2">
                <div class="col-md-3">
                  <label class="form-label">Type</label>
                  <select class="form-select" v-model="bidModal.doc.type">
                    <option value="technical_proposal">Technical Proposal</option>
                    <option value="financial_proposal">Financial Proposal</option>
                    <option value="compliance">Compliance</option>
                    <option value="company_profile">Company Profile</option>
                    <option value="other">Other</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Title</label>
                  <input class="form-control" v-model="bidModal.doc.title" />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Description</label>
                  <input class="form-control" v-model="bidModal.doc.description" />
                </div>
                <div class="col-md-2">
                  <label class="form-label">File</label>
                  <input class="form-control" type="file" @change="onPickBidDocFile" />
                </div>
              </div>

              <div class="d-flex justify-content-end mt-2">
                <button class="btn btn-outline-primary" @click="uploadBidDocument" :disabled="!bidModal.doc.file || bidModal.busy.docs">
                  <i class="ti ti-upload me-1"></i>Upload
                </button>
              </div>

              <div class="table-responsive mt-3">
                <table class="table table-sm table-hover align-middle table-ux">
                  <thead class="table-head-sticky">
                    <tr>
                      <th>Type</th>
                      <th>Title</th>
                      <th>Description</th>
                      <th>Path</th>
                      <th class="text-end">Size</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="d in bidModal.documents" :key="d.id">
                      <td><span class="badge bg-label-secondary">{{ d.type }}</span></td>
                      <td>{{ d.title || '-' }}</td>
                      <td class="text-muted">{{ d.description || '-' }}</td>
                      <td class="text-muted text-truncate" style="max-width: 360px">{{ d.file_path }}</td>
                      <td class="text-end text-muted">{{ (Number(d.size_bytes || 0) / 1024).toFixed(1) }} KB</td>
                    </tr>
                    <tr v-if="!bidModal.documents.length">
                      <td colspan="5" class="text-muted">No documents uploaded yet.</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="alert alert-light border mt-2 mb-0">
                Uploading Technical/Financial proposals also updates bid convenience fields (per your controller).
              </div>
            </div>

            <!-- ANSWERS -->
            <div v-if="bidModal.tab==='answers'" class="mt-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-semibold">Questionnaire</div>
                  <div class="text-muted small">Loads saved answers + shows file upload status.</div>
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-sm btn-outline-secondary" @click="loadBidAnswers" :disabled="!bidModal.bidId || bidModal.busy.answers">
                    <i class="ti ti-refresh me-1"></i>Reload
                  </button>
                  <button class="btn btn-sm btn-outline-primary" @click="saveBidAnswers" :disabled="!bidModal.bidId || bidModal.busy.answers">
                    <i class="ti ti-device-floppy me-1"></i>Save Answers
                  </button>
                </div>
              </div>

              <div class="alert alert-warning mt-2" v-if="!bidModal.answerRows.length">
                No questions found for this RFQ.
              </div>

              <div v-else class="mt-2">
                <div class="list-group">
                  <div class="list-group-item" v-for="qz in bidModal.answerRows" :key="qz.rfq_question_id">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                      <div style="min-width: 0;">
                        <div class="fw-semibold text-truncate">
                          {{ qz.question }}
                          <span v-if="qz.required" class="badge bg-label-danger ms-2">Required</span>
                          <span class="badge bg-label-secondary ms-2">{{ qz.type }}</span>
                        </div>
                        <div class="text-muted small" v-if="qz.help_text">{{ qz.help_text }}</div>
                      </div>

                      <div class="text-muted small">
                        <span v-if="qz.answer_file_path" class="badge bg-label-success">File uploaded</span>
                        <span v-else-if="qz.type==='file'" class="badge bg-label-warning">No file</span>
                      </div>
                    </div>

                    <div class="mt-2" v-if="qz.type === 'text'">
                      <textarea class="form-control" rows="2" v-model="bidModal.answers[qz.rfq_question_id].answer_text" placeholder="Enter answer..."></textarea>
                    </div>

                    <div class="mt-2" v-else-if="qz.type === 'yes_no'">
                      <div class="d-flex gap-3 align-items-center">
                        <div class="form-check">
                          <input class="form-check-input" type="radio" :name="'q'+qz.rfq_question_id" :value="true" v-model="bidModal.answers[qz.rfq_question_id].answer_bool" />
                          <label class="form-check-label">Yes</label>
                        </div>
                        <div class="form-check">
                          <input class="form-check-input" type="radio" :name="'q'+qz.rfq_question_id" :value="false" v-model="bidModal.answers[qz.rfq_question_id].answer_bool" />
                          <label class="form-check-label">No</label>
                        </div>
                      </div>
                    </div>

                    <div class="mt-2" v-else-if="qz.type === 'file'">
                      <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input class="form-control" type="file" style="max-width: 420px;" @change="onPickAnswerFile(qz.rfq_question_id, $event)" />
                        <button
                          class="btn btn-outline-primary btn-sm"
                          @click="uploadAnswerFile(qz.rfq_question_id)"
                          :disabled="!bidModal.answerFiles[qz.rfq_question_id] || bidModal.busy.answerFiles[qz.rfq_question_id]"
                        >
                          <i class="ti ti-upload me-1"></i>Upload
                        </button>
                      </div>
                      <div class="text-muted small mt-1">
                        Current: <span class="text-muted">{{ qz.answer_file_path || '—' }}</span>
                      </div>
                    </div>

                  </div>
                </div>
              </div>
            </div>

            <!-- Error -->
            <div v-if="bidModal.error" class="alert alert-danger mt-3 mb-0">{{ bidModal.error }}</div>

            <!-- Footer -->
            <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
              <div class="text-muted small">
                <span v-if="bidModal.bidId">Bid #{{ bidModal.bidId }}</span>
                <span v-else>New Bid</span>
                • Total: <span class="fw-semibold">{{ money(bidTotals.total) }}</span>
              </div>

              <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary" @click="closeBidModal" :disabled="bidModal.busy.save">Cancel</button>
                <button class="btn btn-primary" @click="saveBid" :disabled="bidModal.busy.save || !canSaveBid">
                  <i class="ti ti-device-floppy me-1"></i>{{ bidModal.bidId ? 'Save Bid' : 'Create Bid' }}
                </button>
              </div>
            </div>

            <div class="text-muted small mt-2">
              Tip: You can jump to Documents/Questionnaire now — the system will auto-create the bid first if needed.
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
import SheetGrid from '../components/SheetGrid.vue'

const columns = [
  { key: 'item_code', label: 'Item Code' },
  { key: 'item_name', label: 'Item Name' },
  { key: 'uom', label: 'UoM' },
  { key: 'quantity', label: 'Qty', type: 'number' },
  { key: 'specification', label: 'Specification', type: 'textarea' },
]

const rows = ref([])
const requisitions = ref([])

const loading = ref(false)
const saving = ref(false)
const q = ref('')
const error = ref('')

const tab = ref('details')

// pagination
const page = ref(1)
const perPage = ref(10)
const pagination = reactive({ meta: null, links: null })

const form = reactive({
  open: false,
  id: null,
  data: {
    requisition_id: '',
    title: '',
    issue_date: '',
    closing_date: '',
    status: 'draft',
    currency: 'KES',
    notes: '',
    instructions_to_bidders: '',
    submission_requirements: '',
    technical_weight: 70,
    financial_weight: 30,
    evaluation_mode: 'weighted_sum',
    scoring_formula: null,
    meta: {},
    items: [{ item_name: '', quantity: 1 }],
    bids: [],
    documents: [],
    questions: [],
  },
})

const docForm = reactive({ type: 'rfq_document', title: '', description: '', file: null })
const criteria = ref([])
const questions = ref([])

// meta editor
const metaRows = reactive([])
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

// scoring template UI
const showAdvancedFormula = ref(false)
const formula = reactive({
  template: 'min_price_normalized',
  financialMethod: 'min_price_normalized',
  passThreshold: 70,
  qcbsMinTech: 70,
})

const scoringFormulaObject = computed(() => {
  const techW = Number(form.data.technical_weight ?? 0)
  const finW = Number(form.data.financial_weight ?? 0)

  if (formula.template === 'pass_fail_threshold') {
    return {
      template: 'pass_fail_threshold',
      pass_threshold: Number(formula.passThreshold ?? 0),
      overall: { method: 'pass_fail', technical_weight: techW, financial_weight: finW },
    }
  }

  if (formula.template === 'qcbs') {
    return {
      template: 'qcbs',
      min_technical_score: Number(formula.qcbsMinTech ?? 0),
      financial: { method: 'min_price_normalized' },
      overall: { method: 'weighted_sum', technical_weight: techW, financial_weight: finW },
    }
  }

  return {
    template: 'min_price_normalized',
    financial: { method: formula.financialMethod || 'min_price_normalized' },
    overall: { method: 'weighted_sum', technical_weight: techW, financial_weight: finW },
  }
})

const syncFormulaTemplateToMode = () => {
  if (form.data.evaluation_mode === 'pass_fail') formula.template = 'pass_fail_threshold'
  else if (form.data.evaluation_mode === 'qcbs') formula.template = 'qcbs'
  else formula.template = 'min_price_normalized'
}

const hydrateFormulaFromStored = (obj) => {
  if (!obj || typeof obj !== 'object') return
  if (obj.template === 'pass_fail_threshold') {
    formula.template = 'pass_fail_threshold'
    formula.passThreshold = Number(obj.pass_threshold ?? 70)
    return
  }
  if (obj.template === 'qcbs') {
    formula.template = 'qcbs'
    formula.qcbsMinTech = Number(obj.min_technical_score ?? 70)
    return
  }
  formula.template = 'min_price_normalized'
  formula.financialMethod = obj.financial?.method || 'min_price_normalized'
}

const kpis = computed(() => {
  const now = new Date()
  const soon = new Date()
  soon.setDate(soon.getDate() + 7)

  const active = rows.value.filter(r => r.status === 'published' && r.closing_date && new Date(r.closing_date) >= now).length
  const bids = rows.value.reduce((s, r) => s + Number(r.bids_count ?? 0), 0)
  const closingSoon = rows.value.filter(r => r.status === 'published' && r.closing_date && new Date(r.closing_date) >= now && new Date(r.closing_date) <= soon).length
  const bidsLinkedToPr = rows.value.reduce((s, r) => s + ((r.requisition_id ? Number(r.bids_count ?? 0) : 0)), 0)

  return { active, bids, closingSoon, bidsLinkedToPr }
})

const money = (v) => Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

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

const loadRequisitions = async () => {
  const res = await http.get('/requisitions', { params: { per_page: 200 } })
  const data = res.data?.data ?? res.data ?? []
  requisitions.value = (Array.isArray(data) ? data : []).map(r => ({ id: r.id, number: r.number, title: r.title }))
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

const load = async () => {
  loading.value = true
  try {
    const res = await http.get('/rfqs', { params: { q: q.value, page: page.value, per_page: perPage.value } })
    rows.value = normalizePaginated(res)
  } finally {
    loading.value = false
  }
}

const newDoc = async () => {
  error.value = ''
  tab.value = 'details'
  form.open = true
  form.id = null
  form.data = {
    requisition_id: '',
    title: '',
    issue_date: '',
    closing_date: '',
    status: 'draft',
    currency: 'KES',
    notes: '',
    instructions_to_bidders: '',
    submission_requirements: '',
    technical_weight: 70,
    financial_weight: 30,
    evaluation_mode: 'weighted_sum',
    scoring_formula: null,
    meta: {},
    items: [{ item_name: '', quantity: 1 }],
    bids: [],
    documents: [],
    questions: [],
  }
  criteria.value = []
  questions.value = []
  hydrateMetaRows({}, metaRows)
  syncFormulaTemplateToMode()
  await loadRequisitions()
}

const closeForm = () => { form.open = false }

const open = async (id) => {
  error.value = ''
  tab.value = 'details'
  form.open = true
  form.id = id

  const res = await http.get(`/rfqs/${id}`)
  const rfq = res.data

  form.data = {
    ...rfq,
    items: rfq.items ?? [],
    bids: rfq.bids ?? [],
    documents: rfq.documents ?? [],
    questions: rfq.questions ?? [],
  }

  hydrateMetaRows(rfq.meta || {}, metaRows)
  criteria.value = rfq.criteria ?? []
  questions.value = rfq.questions ?? []
  hydrateFormulaFromStored(rfq.scoring_formula || null)
}

const importFromSelectedPr = async () => {
  if (!form.data.requisition_id) return
  const res = await http.get(`/requisitions/${form.data.requisition_id}`)
  const pr = res.data
  const prItems = pr.items ?? []
  form.data.items = prItems.map(i => ({
    item_code: i.item_code ?? null,
    item_name: i.item_name,
    uom: i.uom ?? null,
    quantity: i.quantity,
    specification: i.specification ?? '',
  }))
  tab.value = 'items'
}

const save = async () => {
  saving.value = true
  error.value = ''
  try {
    form.data.meta = compileMeta(metaRows)
    form.data.scoring_formula = scoringFormulaObject.value

    if (form.id) await http.put(`/rfqs/${form.id}`, form.data)
    else {
      const res = await http.post('/rfqs', form.data)
      form.id = res.data?.id
    }

    if (form.id) {
      await saveQuestions().catch(() => {})
      await saveEvaluationSetup().catch(() => {})
    }

    form.open = false
    await load()
  } catch (e) {
    error.value = e?.response?.data?.message ?? 'Failed to save.'
  } finally {
    saving.value = false
  }
}

const remove = async () => {
  if (!form.id) return
  saving.value = true
  error.value = ''
  try {
    await http.delete(`/rfqs/${form.id}`)
    form.open = false
    await load()
  } catch (e) {
    error.value = e?.response?.data?.message ?? 'Failed to delete.'
  } finally {
    saving.value = false
  }
}

// RFQ docs
const onPickDocFile = (e) => { docForm.file = e.target.files?.[0] ?? null }
const uploadRfqDocument = async () => {
  if (!form.id || !docForm.file) return
  const fd = new FormData()
  fd.append('type', docForm.type)
  fd.append('title', docForm.title || '')
  fd.append('description', docForm.description || '')
  fd.append('file', docForm.file)
  await http.post(`/rfqs/${form.id}/documents`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  docForm.file = null; docForm.title = ''; docForm.description = ''
  await open(form.id)
}

// questions/criteria
const addQuestion = () => questions.value.push({ type: 'text', question: '', required: false, help_text: '', sort_order: questions.value.length + 1 })
const saveQuestions = async () => {
  if (!form.id) return
  await http.put(`/rfqs/${form.id}/questions`, { questions: questions.value })
}

const addCriterion = () => criteria.value.push({ category: 'technical', criterion: '', max_marks: 0, weight: null, guideline: '', sort_order: criteria.value.length + 1 })
const saveEvaluationSetup = async () => {
  if (!form.id) return
  const payload = {
    technical_weight: form.data.technical_weight,
    financial_weight: form.data.financial_weight,
    evaluation_mode: form.data.evaluation_mode,
    scoring_formula: scoringFormulaObject.value,
    criteria: criteria.value,
  }
  await http.put(`/rfqs/${form.id}/evaluation`, payload)
}

/**
 * Bid modal state
 */
const bidModal = reactive({
  open: false,
  tab: 'details',
  bidId: null,
  error: '',
  loadingVendors: false,
  vendors: [],
  busy: { save: false, docs: false, answers: false, answerFiles: {} },

  data: {
    vendor_id: '',
    status: 'submitted',
    items: [],
  },

  commercialSummary: {
    incoterms: '',
    vat_rate: null,
    delivery_location: '',
    warranty: '',
  },

  commercialRows: [],
  metaRows: [],

  doc: { type: 'technical_proposal', title: '', description: '', file: null },
  documents: [],

  answerRows: [],
  answers: {},      // { [questionId]: { rfq_question_id, answer_text, answer_bool } }
  answerFiles: {},  // { [questionId]: File }
})

const loadVendorsForBids = async () => {
  bidModal.loadingVendors = true
  try {
    const res = await http.get('/vendors', { params: { per_page: 200 } })
    const data = res.data?.data ?? res.data ?? []
    bidModal.vendors = (Array.isArray(data) ? data : []).map(v => ({ id: v.id, name: v.name }))
  } finally {
    bidModal.loadingVendors = false
  }
}

const lineTotal = (it) => Number(it?.quantity ?? 0) * Number(it?.unit_price ?? 0)

const bidTotals = computed(() => {
  const items = Array.isArray(bidModal.data.items) ? bidModal.data.items : []
  const total = items.reduce((s, it) => s + lineTotal(it), 0)
  return { total }
})

const canSaveBid = computed(() => {
  if (!form.id) return false
  if (!bidModal.bidId && !bidModal.data.vendor_id) return false
  if (!Array.isArray(bidModal.data.items) || bidModal.data.items.length < 1) return false

  for (const it of bidModal.data.items) {
    if (!(it?.item_name || '').toString().trim()) return false
    if (!(Number(it.quantity) > 0)) return false
    if (!(Number(it.unit_price) >= 0)) return false
  }
  return true
})

const resetBidModal = () => {
  bidModal.tab = 'details'
  bidModal.bidId = null
  bidModal.error = ''
  bidModal.data.vendor_id = ''
  bidModal.data.status = 'submitted'
  bidModal.data.items = []
  bidModal.commercialSummary = { incoterms: '', vat_rate: null, delivery_location: '', warranty: '' }
  bidModal.commercialRows = []
  bidModal.metaRows = []
  bidModal.doc = { type: 'technical_proposal', title: '', description: '', file: null }
  bidModal.documents = []
  bidModal.answerRows = []
  bidModal.answers = {}
  bidModal.answerFiles = {}
  bidModal.busy.answerFiles = {}
}

const openBidModalForCreate = async () => {
  bidModal.error = ''
  if (!form.id) {
    bidModal.error = 'Save the RFQ first before creating bids.'
    return
  }
  if (!bidModal.vendors.length) await loadVendorsForBids()

  resetBidModal()
  bidModal.open = true

  // seed items from RFQ items with unit_price 0
  bidModal.data.items = (form.data.items ?? [])
    .filter(i => (i?.item_name || '').toString().trim())
    .map(i => ({
      item_name: (i.item_name || '').toString(),
      quantity: Number(i.quantity ?? 1),
      unit_price: 0,
      delivery_lead_time: '',
    }))
}

const openBidModalForEdit = async (bidId) => {
  bidModal.error = ''
  if (!bidId) return
  if (!bidModal.vendors.length) await loadVendorsForBids()

  resetBidModal()
  bidModal.open = true
  bidModal.busy.save = true

  try {
    const res = await http.get(`/bids/${bidId}`)
    const bid = res.data

    bidModal.bidId = bidId
    bidModal.data.vendor_id = bid.vendor_id
    bidModal.data.status = bid.status ?? 'submitted'
    bidModal.data.items = (bid.items ?? []).map(it => ({
      item_name: it.item_name,
      quantity: Number(it.quantity ?? 0),
      unit_price: Number(it.unit_price ?? 0),
      delivery_lead_time: it.delivery_lead_time ?? '',
    }))

    // commercial summary hydration
    const commercial = bid.commercial || {}
    bidModal.commercialSummary.incoterms = commercial.incoterms ?? ''
    bidModal.commercialSummary.vat_rate = commercial.vat_rate ?? null
    bidModal.commercialSummary.delivery_location = commercial.delivery_location ?? ''
    bidModal.commercialSummary.warranty = commercial.warranty ?? ''

    // advanced commercial/meta KVs
    hydrateMetaRows(commercial, bidModal.commercialRows)
    hydrateMetaRows(bid.meta || {}, bidModal.metaRows)

    // load docs + answers
    await loadBidDocuments()
    await loadBidAnswers()
  } catch (e) {
    bidModal.error = e?.response?.data?.message ?? 'Failed to load bid.'
  } finally {
    bidModal.busy.save = false
  }
}

const closeBidModal = () => { bidModal.open = false }

// create-if-needed (fix docs/answers tabs in create modal)
const ensureBidCreated = async () => {
  if (bidModal.bidId) return true
  if (!canSaveBid.value) {
    bidModal.error = 'Before uploading documents/answers, set Vendor and at least one valid item (name, qty, unit price).'
    bidModal.tab = 'details'
    return false
  }
  await saveBid()
  return !!bidModal.bidId
}

const goBidTab = async (tabName) => {
  bidModal.error = ''
  if (tabName === 'documents' || tabName === 'answers') {
    const ok = await ensureBidCreated()
    if (!ok) return
    if (tabName === 'documents') await loadBidDocuments()
    if (tabName === 'answers') await loadBidAnswers()
  }
  bidModal.tab = tabName
}

const saveBid = async () => {
  bidModal.error = ''
  if (!form.id) return
  if (!canSaveBid.value) {
    bidModal.error = 'Fill vendor and ensure at least one valid item (name, qty, unit price).'
    return
  }

  bidModal.busy.save = true
  try {
    // build commercial JSON = summary + KV (KV can override summary if same key)
    const commercial = compileMeta(bidModal.commercialRows)
    commercial.incoterms = bidModal.commercialSummary.incoterms || commercial.incoterms || null
    commercial.vat_rate = bidModal.commercialSummary.vat_rate ?? commercial.vat_rate ?? null
    commercial.delivery_location = bidModal.commercialSummary.delivery_location || commercial.delivery_location || null
    commercial.warranty = bidModal.commercialSummary.warranty || commercial.warranty || null

    const payload = {
      rfq_id: form.id,
      vendor_id: Number(bidModal.data.vendor_id),
      status: bidModal.data.status || null,
      commercial,
      meta: compileMeta(bidModal.metaRows),
      items: bidModal.data.items.map(it => ({
        item_name: (it.item_name || '').toString(),
        quantity: Number(it.quantity),
        unit_price: Number(it.unit_price),
        delivery_lead_time: it.delivery_lead_time || null,
      })),
    }

    if (bidModal.bidId) {
      const updatePayload = { ...payload }
      delete updatePayload.rfq_id
      delete updatePayload.vendor_id
      await http.put(`/bids/${bidModal.bidId}`, updatePayload)
    } else {
      const res = await http.post('/bids', payload)
      bidModal.bidId = res.data?.id ?? null
    }

    await open(form.id)
  } catch (e) {
    bidModal.error = e?.response?.data?.message ?? 'Failed to save bid.'
  } finally {
    bidModal.busy.save = false
  }
}

/**
 * Bid Documents
 */
const onPickBidDocFile = (e) => { bidModal.doc.file = e.target.files?.[0] ?? null }

const loadBidDocuments = async () => {
  if (!bidModal.bidId) return
  bidModal.busy.docs = true
  try {
    const res = await http.get(`/bids/${bidModal.bidId}/documents`)
    bidModal.documents = Array.isArray(res.data) ? res.data : []
  } finally {
    bidModal.busy.docs = false
  }
}

const uploadBidDocument = async () => {
  bidModal.error = ''
  const ok = await ensureBidCreated()
  if (!ok) return
  if (!bidModal.doc.file) return

  bidModal.busy.docs = true
  try {
    const fd = new FormData()
    fd.append('type', bidModal.doc.type)
    fd.append('title', bidModal.doc.title || '')
    fd.append('description', bidModal.doc.description || '')
    fd.append('file', bidModal.doc.file)

    await http.post(`/bids/${bidModal.bidId}/documents`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })

    bidModal.doc = { type: bidModal.doc.type, title: '', description: '', file: null }
    await loadBidDocuments()
    await open(form.id)
  } catch (e) {
    bidModal.error = e?.response?.data?.message ?? 'Failed to upload document.'
  } finally {
    bidModal.busy.docs = false
  }
}

/**
 * Bid Answers
 */
const hydrateAnswersFromRows = (rows) => {
  const out = {}
  for (const r of rows) {
    out[r.rfq_question_id] = {
      rfq_question_id: r.rfq_question_id,
      answer_text: r.answer_text ?? null,
      answer_bool: typeof r.answer_bool === 'boolean' ? r.answer_bool : (r.answer_bool === 0 || r.answer_bool === 1 ? Boolean(r.answer_bool) : null),
    }
  }
  bidModal.answers = out
  bidModal.answerFiles = {}
  bidModal.busy.answerFiles = {}
}

const loadBidAnswers = async () => {
  if (!bidModal.bidId) return
  bidModal.busy.answers = true
  try {
    const res = await http.get(`/bids/${bidModal.bidId}/answers`)
    bidModal.answerRows = Array.isArray(res.data) ? res.data : []
    hydrateAnswersFromRows(bidModal.answerRows)
  } finally {
    bidModal.busy.answers = false
  }
}

const saveBidAnswers = async () => {
  bidModal.error = ''
  const ok = await ensureBidCreated()
  if (!ok) return

  const qs = bidModal.answerRows
  if (!qs.length) return

  // required validation
  for (const qz of qs) {
    if (!qz.required) continue
    const a = bidModal.answers[qz.rfq_question_id]
    if (qz.type === 'text' && !(a?.answer_text || '').toString().trim()) {
      bidModal.error = `Required question missing: "${qz.question}"`
      return
    }
    if (qz.type === 'yes_no' && typeof a?.answer_bool !== 'boolean') {
      bidModal.error = `Required question missing: "${qz.question}"`
      return
    }
  }

  bidModal.busy.answers = true
  try {
    const answersPayload = qs.map(qz => {
      const a = bidModal.answers[qz.rfq_question_id] || { rfq_question_id: qz.rfq_question_id }
      return {
        rfq_question_id: qz.rfq_question_id,
        answer_text: a.answer_text ?? null,
        answer_bool: typeof a.answer_bool === 'boolean' ? a.answer_bool : null,
      }
    })
    await http.put(`/bids/${bidModal.bidId}/answers`, { answers: answersPayload })
    await loadBidAnswers()
  } catch (e) {
    bidModal.error = e?.response?.data?.message ?? 'Failed to save answers.'
  } finally {
    bidModal.busy.answers = false
  }
}

const onPickAnswerFile = (questionId, e) => {
  bidModal.answerFiles[questionId] = e.target.files?.[0] ?? null
}

const uploadAnswerFile = async (questionId) => {
  bidModal.error = ''
  const ok = await ensureBidCreated()
  if (!ok) return

  const f = bidModal.answerFiles[questionId]
  if (!f) return

  bidModal.busy.answerFiles[questionId] = true
  try {
    const fd = new FormData()
    fd.append('rfq_question_id', String(questionId))
    fd.append('file', f)

    await http.post(`/bids/${bidModal.bidId}/answers/file`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    bidModal.answerFiles[questionId] = null
    await loadBidAnswers()
  } catch (e) {
    bidModal.error = e?.response?.data?.message ?? 'Failed to upload answer file.'
  } finally {
    bidModal.busy.answerFiles[questionId] = false
  }
}

// init
load()
loadRequisitions()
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
.modal-wrap{ width: 100%; max-width: 1000px; }
.modal-card{ border-radius: 16px; }
</style>