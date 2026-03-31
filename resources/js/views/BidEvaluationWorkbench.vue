<template>
  <div class="card">
    <div class="card-body">
      <div v-if="loading" class="text-muted">Loading workbench…</div>

      <div v-else>
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="fw-semibold">
              {{ data.rfq.number || ('RFQ #' + rfqId) }} • {{ data.rfq.title || '—' }}
            </div>
            <div class="text-muted small">
              Template: <span class="fw-semibold">{{ data.rfq.scoring_formula?.template || 'min_price_normalized' }}</span>
              • Consensus: <span class="fw-semibold">{{ data.evaluation.record?.consensus_method || 'average' }}</span>
              <span v-if="finalized" class="ms-2 badge bg-label-danger">FINALIZED</span>
            </div>
          </div>

          <div class="d-flex gap-2 flex-wrap justify-content-end">
            <button class="btn btn-outline-primary btn-sm" @click="compute" :disabled="computing || finalized">
              <i class="ti ti-calculator me-1"></i>{{ computing ? 'Computing…' : 'Compute Ranking' }}
            </button>

            <select class="form-select form-select-sm" style="width: 170px" v-model="consensusMethod" :disabled="finalized">
              <option value="average">Consensus: Average</option>
              <option value="median">Consensus: Median</option>
            </select>

            <button class="btn btn-outline-danger btn-sm" @click="finalize" :disabled="finalized">
              <i class="ti ti-lock me-1"></i>Finalize
            </button>
          </div>
        </div>

        <ul class="nav nav-pills mt-3">
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='opening'}" @click="tab='opening'">Opening</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='compliance'}" @click="tab='compliance'">Compliance</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='responses'}" @click="tab='responses'">Responses & Docs</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='technical'}" @click="tab='technical'">Technical</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='financial'}" @click="tab='financial'">Financial</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='ranking'}" @click="tab='ranking'">Ranking & Award</button></li>
          <li class="nav-item"><button class="nav-link" :class="{active: tab==='audit'}" @click="tab='audit'">Audit Trail</button></li>
        </ul>

        <!-- OPENING -->
        <div v-if="tab==='opening'" class="mt-3">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Opened At</label>
              <input class="form-control" type="datetime-local" v-model="opening.opened_at" :disabled="openingLocked || finalized" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Location</label>
              <input class="form-control" v-model="opening.location" :disabled="openingLocked || finalized" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Reference No</label>
              <input class="form-control" v-model="opening.reference_no" :disabled="openingLocked || finalized" />
            </div>

            <div class="col-12">
              <label class="form-label">Minutes</label>
              <textarea class="form-control" rows="4" v-model="opening.minutes" :disabled="openingLocked || finalized" />
            </div>

            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center">
                <div class="fw-semibold">Committee</div>
                <button class="btn btn-sm btn-outline-primary" @click="openingMembers.push({ user_id:null, name:'', role:'member' })" :disabled="openingLocked || finalized">
                  Add Member
                </button>
              </div>

              <div class="table-responsive mt-2">
                <table class="table table-sm table-striped align-middle">
                  <thead><tr><th>Name</th><th style="width:180px;">Role</th><th style="width:60px;"></th></tr></thead>
                  <tbody>
                    <tr v-for="(m, i) in openingMembers" :key="i">
                      <td><input class="form-control form-control-sm" v-model="m.name" :disabled="openingLocked || finalized" /></td>
                      <td><input class="form-control form-control-sm" v-model="m.role" :disabled="openingLocked || finalized" /></td>
                      <td class="text-end">
                        <button class="btn btn-sm btn-outline-danger" @click="openingMembers.splice(i, 1)" :disabled="openingLocked || finalized"><i class="ti ti-x"></i></button>
                      </td>
                    </tr>
                    <tr v-if="openingMembers.length === 0"><td colspan="3" class="text-muted">No committee members.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

        <div class="col-12">
          <div class="fw-semibold mb-2">Opening Totals</div>

          <div class="row g-2">
            <div class="col-md-3">
              <div class="border rounded p-2 bg-light">
                <div class="text-muted small">Bids Opened</div>
                <div class="fs-5 fw-bold">{{ openingTotals.bids_opened }}</div>
              </div>
            </div>

            <div class="col-md-9">
              <div class="border rounded p-2 bg-light h-100">
                <div class="text-muted small mb-2">Totals by Currency</div>

                      <div v-if="Object.keys(openingTotals.totals_by_currency).length === 0" class="text-muted">
                        No totals available yet.
                      </div>

                      <div v-else class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                          <thead>
                            <tr><th>Currency</th><th class="text-end">Total</th></tr>
                          </thead>
                          <tbody>
                            <tr v-for="(amt, cur) in openingTotals.totals_by_currency" :key="cur">
                              <td class="fw-semibold">{{ cur }}</td>
                              <td class="text-end fw-semibold">{{ money(amt) }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      <div class="text-muted small mt-2" v-if="openingTotals.generated_at">
                        Generated: {{ openingTotals.generated_at }}
                      </div>
                    </div>
                  </div>
                </div>
              </div>

            <div class="col-12 d-flex justify-content-end gap-2">
              <button class="btn btn-outline-primary" @click="saveOpening" :disabled="openingLocked || finalized">Save Register</button>
              <button class="btn btn-outline-danger" @click="lockOpening" :disabled="openingLocked || finalized || !data.opening.register">Lock</button>
            </div>
          </div>
        </div>

        <!-- COMPLIANCE -->
        <div v-if="tab==='compliance'" class="mt-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold">Compliance Checklist</div>
              <div class="text-muted small">Missing requirements → <b>Non-responsive</b> (excluded from scoring).</div>
            </div>
            <button class="btn btn-sm btn-outline-primary" @click="requiredDocs.push({ code:'', title:'', description:'', required:true })" :disabled="finalized">
              Add Required Doc
            </button>
          </div>

          <div class="table-responsive mt-2">
            <table class="table table-sm table-striped align-middle">
              <thead><tr><th style="width:180px;">Code</th><th>Title</th><th>Description</th><th style="width:90px;">Required</th><th style="width:60px;"></th></tr></thead>
              <tbody>
                <tr v-for="(d,i) in requiredDocs" :key="i">
                  <td><input class="form-control form-control-sm" v-model="d.code" :disabled="finalized" /></td>
                  <td><input class="form-control form-control-sm" v-model="d.title" :disabled="finalized" /></td>
                  <td><input class="form-control form-control-sm" v-model="d.description" :disabled="finalized" /></td>
                  <td class="text-center"><input type="checkbox" v-model="d.required" :disabled="finalized" /></td>
                  <td class="text-end"><button class="btn btn-sm btn-outline-danger" @click="requiredDocs.splice(i,1)" :disabled="finalized"><i class="ti ti-x"></i></button></td>
                </tr>
                <tr v-if="requiredDocs.length===0"><td colspan="5" class="text-muted">No required docs defined.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="text-end">
            <button class="btn btn-outline-primary" @click="saveRequiredDocs" :disabled="finalized">Save Checklist</button>
          </div>

          <hr class="my-3" />

          <div class="fw-semibold mb-2">Bid Compliance Status</div>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead><tr><th>Bid</th><th>Compliant</th><th>Missing Docs</th><th>Missing Required Questions</th></tr></thead>
              <tbody>
                <tr v-for="c in compliance" :key="c.bid_id">
                  <td>Bid #{{ c.bid_id }} • Vendor #{{ c.vendor_id }}</td>
                  <td>
                    <span class="badge" :class="c.compliant ? 'bg-label-success' : 'bg-label-danger'">
                      {{ c.compliant ? 'Compliant' : 'Non-responsive' }}
                    </span>
                  </td>
                  <td class="text-muted">{{ (c.missing_docs||[]).join(', ') || '-' }}</td>
                  <td class="text-muted">{{ (c.missing_required_questions||[]).join(', ') || '-' }}</td>
                </tr>
                <tr v-if="compliance.length===0"><td colspan="4" class="text-muted">No bids.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- RESPONSES -->
        <div v-if="tab==='responses'" class="mt-3">
          <div class="fw-semibold">Bid Submissions (Answers + Documents)</div>
          <div class="text-muted small mb-2">Download and review all bidder submissions.</div>

          <div class="accordion" id="bidsAccordion">
            <div class="accordion-item" v-for="b in data.evaluation.bids" :key="b.id">
              <h2 class="accordion-header" :id="'h'+b.id">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" :data-bs-target="'#c'+b.id">
                  Bid #{{ b.id }} • Vendor #{{ b.vendor_id }}
                  <span v-if="!isCompliantBid(b.id)" class="badge bg-label-danger ms-2">Non-responsive</span>
                </button>
              </h2>

              <div :id="'c'+b.id" class="accordion-collapse collapse" :data-bs-parent="'#bidsAccordion'">
                <div class="accordion-body">
                  <div class="row g-2">
                    <div class="col-md-4">
                      <div class="text-muted small">Bid Amount</div>
                      <div class="fw-semibold">{{ money(b.bid_amount || b.total_amount) }} {{ b.bid_currency || data.rfq.currency }}</div>
                    </div>
                    <div class="col-md-4">
                      <div class="text-muted small">Validity (days)</div>
                      <div class="fw-semibold">{{ b.validity_days || '-' }}</div>
                    </div>
                    <div class="col-md-4">
                      <div class="text-muted small">Proposal Quick Links</div>
                      <div class="d-flex gap-2 flex-wrap">
                        <a v-if="b.financial_proposal_path" :href="fileUrl(b.financial_proposal_path)" target="_blank" class="btn btn-sm btn-outline-primary">
                          Financial Proposal
                        </a>
                        <a v-if="b.technical_proposal_path" :href="fileUrl(b.technical_proposal_path)" target="_blank" class="btn btn-sm btn-outline-primary">
                          Technical Proposal
                        </a>
                        <span v-if="!b.financial_proposal_path && !b.technical_proposal_path" class="text-muted">—</span>
                      </div>
                    </div>
                  </div>

                  <hr class="my-2" />

                  <div class="fw-semibold mb-1">Documents</div>
                  <div class="table-responsive">
                    <table class="table table-sm">
                      <thead><tr><th>Type</th><th>Title</th><th>Description</th><th>Download</th></tr></thead>
                      <tbody>
                        <tr v-for="d in docsForBid(b.id)" :key="d.id">
                          <td><span class="badge bg-label-secondary">{{ d.type }}</span></td>
                          <td>{{ d.title || '-' }}</td>
                          <td class="text-muted">{{ d.description || '-' }}</td>
                          <td>
                            <a :href="fileUrl(d.file_path)" target="_blank">Download</a>
                          </td>
                        </tr>
                        <tr v-if="docsForBid(b.id).length===0"><td colspan="4" class="text-muted">No documents.</td></tr>
                      </tbody>
                    </table>
                  </div>

                  <div class="fw-semibold mt-3 mb-1">Question Responses</div>
                  <div class="table-responsive">
                    <table class="table table-sm table-striped">
                      <thead><tr><th>Question</th><th>Answer</th><th style="width:120px;">File</th></tr></thead>
                      <tbody>
                        <tr v-for="q in data.evaluation.questions" :key="q.id">
                          <td>
                            <div class="fw-semibold">{{ q.question }}</div>
                            <div class="text-muted small">{{ q.type }} <span v-if="q.required">• required</span></div>
                          </td>
                          <td>
                            <template v-if="ans(b.id,q.id)?.answer_bool !== null && ans(b.id,q.id)?.answer_bool !== undefined">
                              <span class="fw-semibold">{{ ans(b.id,q.id).answer_bool ? 'Yes' : 'No' }}</span>
                            </template>
                            <template v-else>
                              <span class="fw-semibold">{{ ans(b.id,q.id)?.answer_text || '-' }}</span>
                            </template>
                          </td>
                          <td>
                            <a v-if="ans(b.id,q.id)?.answer_file_path" :href="fileUrl(ans(b.id,q.id).answer_file_path)" target="_blank">Download</a>
                            <span v-else class="text-muted">—</span>
                          </td>
                        </tr>
                        <tr v-if="(data.evaluation.questions||[]).length===0"><td colspan="3" class="text-muted">No questions configured.</td></tr>
                      </tbody>
                    </table>
                  </div>

                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- TECHNICAL -->
        <div v-if="tab==='technical'" class="mt-3">
          <div class="alert alert-light border d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold">Technical Scoring</div>
              <div class="text-muted small">Chair overrides replace consensus during compute. Finalize locks edits.</div>
            </div>
            <button class="btn btn-sm btn-outline-secondary" @click="openOverrideModal()" :disabled="finalized">Chair Overrides</button>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Bid</th>
                  <th v-for="c in techCriteria" :key="c.id" class="text-end">
                    {{ c.criterion }} ({{ c.max_marks }})
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="b in data.evaluation.bids" :key="b.id">
                  <td class="fw-semibold">
                    Bid #{{ b.id }} • Vendor #{{ b.vendor_id }}
                    <span v-if="!isCompliantBid(b.id)" class="badge bg-label-danger ms-2">Non-responsive</span>
                  </td>
                  <td v-for="c in techCriteria" :key="c.id" class="text-end">
                    <input
                      class="form-control form-control-sm text-end"
                      type="number"
                      step="0.01"
                      :max="Number(c.max_marks||0)"
                      v-model.number="scoreGrid[b.id][c.id]"
                      @change="queueScore(b.id,c.id)"
                      :disabled="finalized"
                    />
                  </td>
                </tr>
                <tr v-if="data.evaluation.bids.length===0"><td :colspan="1+techCriteria.length" class="text-muted">No bids.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end mt-2">
            <button class="btn btn-outline-primary" @click="saveScores" :disabled="finalized || savingScores || pendingScores.length===0">
              {{ savingScores ? 'Saving…' : 'Save My Scores' }}
            </button>
          </div>
        </div>

        <!-- FINANCIAL -->
        <div v-if="tab==='financial'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Financial Evaluation</div>
            <div class="text-muted small">Compute ranking to refresh financial scores.</div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead><tr><th>Bid</th><th class="text-end">Bid Amount</th><th class="text-end">Financial Score</th><th>Passed</th></tr></thead>
              <tbody>
                <tr v-for="b in financialRows" :key="b.bid_id">
                  <td>Bid #{{ b.bid_id }}</td>
                  <td class="text-end">{{ money(b.bid_amount) }}</td>
                  <td class="text-end">{{ b.financial_score }}</td>
                  <td><span class="badge" :class="b.passed ? 'bg-label-success' : 'bg-label-danger'">{{ b.passed ? 'Yes' : 'No' }}</span></td>
                </tr>
                <tr v-if="financialRows.length===0"><td colspan="4" class="text-muted">No financial results yet.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- RANKING -->
        <div v-if="tab==='ranking'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Ranking & Award</div>
            <div class="text-muted small">Compute ranking, then save award decision.</div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead><tr><th>Rank</th><th>Bid</th><th class="text-end">Tech</th><th class="text-end">Fin</th><th class="text-end">Overall</th><th>Recommended</th></tr></thead>
              <tbody>
                <tr v-for="r in (data.evaluation.rankings||[])" :key="r.bid_id">
                  <td>{{ r.rank ?? '-' }}</td>
                  <td>Bid #{{ r.bid_id }}</td>
                  <td class="text-end">{{ r.technical_score }}</td>
                  <td class="text-end">{{ r.financial_score }}</td>
                  <td class="text-end fw-semibold">{{ r.overall_score }}</td>
                  <td><span class="badge" :class="r.recommended ? 'bg-label-success' : 'bg-label-secondary'">{{ r.recommended ? 'Yes' : 'No' }}</span></td>
                </tr>
                <tr v-if="(data.evaluation.rankings||[]).length===0"><td colspan="6" class="text-muted">No ranking yet.</td></tr>
              </tbody>
            </table>
          </div>

          <hr class="my-3" />

          <div class="row g-2">
            <div class="col-md-4">
              <label class="form-label">Award Bid</label>
              <select class="form-select" v-model.number="award.bid_id">
                <option :value="null">—</option>
                <option v-for="r in (data.evaluation.rankings||[])" :key="r.bid_id" :value="r.bid_id">
                  Bid #{{ r.bid_id }} (Rank {{ r.rank ?? '-' }})
                </option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select class="form-select" v-model="award.status">
                <option value="draft">Draft</option>
                <option value="recommended">Recommended</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Award Reason</label>
              <input class="form-control" v-model="award.award_reason" placeholder="Justification" />
            </div>
            <div class="col-12 text-end">
              <button class="btn btn-outline-primary" @click="saveAward" :disabled="!award.bid_id">
                Save Award Decision
              </button>
            </div>
          </div>
        </div>

        <!-- AUDIT -->
        <div v-if="tab==='audit'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Audit Trail</div>
            <div class="text-muted small">Transparent governance: scores, overrides, locking, finalization.</div>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <div class="border rounded p-2">
                <div class="fw-semibold mb-2">Evaluation</div>
                <div class="text-muted small">
                  Finalized: <b>{{ data.audit?.evaluation?.is_finalized ? 'Yes' : 'No' }}</b><br />
                  Consensus: <b>{{ data.audit?.evaluation?.consensus_method || '-' }}</b><br />
                  Finalized At: <b>{{ data.audit?.evaluation?.finalized_at || '-' }}</b><br />
                  Finalized By: <b>{{ data.audit?.evaluation?.finalized_by || '-' }}</b>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="border rounded p-2">
                <div class="fw-semibold mb-2">Opening Register</div>
                <div class="text-muted small">
                  Locked: <b>{{ data.audit?.opening?.is_locked ? 'Yes' : 'No' }}</b><br />
                  Locked At: <b>{{ data.audit?.opening?.locked_at || '-' }}</b><br />
                  Locked By: <b>{{ data.audit?.opening?.locked_by || '-' }}</b>
                </div>
              </div>
            </div>
          </div>

          <hr class="my-3" />

          <div class="fw-semibold mb-2">Member Score Log</div>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>When</th>
                  <th>Member</th>
                  <th>Bid</th>
                  <th>Criterion</th>
                  <th class="text-end">Score</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in (data.audit?.member_scores || [])" :key="s.id">
                  <td class="text-muted">{{ s.updated_at }}</td>
                  <td>{{ s.member_user_id || '-' }}</td>
                  <td>Bid #{{ s.bid_id }}</td>
                  <td>{{ s.rfq_evaluation_criterion_id }}</td>
                  <td class="text-end fw-semibold">{{ s.score }}</td>
                </tr>
                <tr v-if="(data.audit?.member_scores || []).length===0">
                  <td colspan="5" class="text-muted">No member score activity yet.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <hr class="my-3" />

          <div class="fw-semibold mb-2">Chair Overrides</div>
          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>When</th>
                  <th>Chair</th>
                  <th>Bid</th>
                  <th>Criterion</th>
                  <th class="text-end">Override</th>
                  <th>Justification</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="o in (data.audit?.overrides || [])" :key="o.id">
                  <td class="text-muted">{{ o.updated_at }}</td>
                  <td>{{ o.overridden_by || '-' }}</td>
                  <td>Bid #{{ o.bid_id }}</td>
                  <td>{{ o.rfq_evaluation_criterion_id }}</td>
                  <td class="text-end fw-semibold">{{ o.override_score }}</td>
                  <td class="text-muted">{{ o.justification }}</td>
                </tr>
                <tr v-if="(data.audit?.overrides || []).length===0">
                  <td colspan="6" class="text-muted">No overrides.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- OVERRIDE MODAL -->
        <div v-if="overrideModal.open" class="cc-modal-backdrop" @click.self="overrideModal.open=false">
          <div class="cc-modal">
            <div class="d-flex justify-content-between align-items-center">
              <div class="fw-semibold">Chair Overrides (with justification)</div>
              <button class="btn btn-sm btn-outline-secondary" @click="overrideModal.open=false"><i class="ti ti-x"></i></button>
            </div>

            <div class="text-muted small mt-1">Overrides replace consensus for that bid/criterion.</div>

            <div class="row g-2 mt-2">
              <div class="col-md-4">
                <label class="form-label">Bid</label>
                <select class="form-select" v-model.number="overrideModal.bid_id">
                  <option :value="null">Select bid</option>
                  <option v-for="b in data.evaluation.bids" :key="b.id" :value="b.id">Bid #{{ b.id }}</option>
                </select>
              </div>
              <div class="col-md-8">
                <label class="form-label">Justification</label>
                <input class="form-control" v-model="overrideModal.justification" placeholder="Mandatory justification" />
              </div>
            </div>

            <div class="table-responsive mt-2">
              <table class="table table-sm table-striped align-middle">
                <thead><tr><th>Criterion</th><th style="width:160px;" class="text-end">Override Score</th></tr></thead>
                <tbody>
                  <tr v-for="c in techCriteria" :key="c.id">
                    <td>{{ c.criterion }} (max {{ c.max_marks }})</td>
                    <td class="text-end">
                      <input class="form-control form-control-sm text-end" type="number" step="0.01" v-model.number="overrideModal.scores[c.id]" />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="text-end mt-2">
              <button class="btn btn-outline-primary" @click="saveOverrides" :disabled="!overrideModal.bid_id || !overrideModal.justification || finalized">
                Save Overrides
              </button>
            </div>
          </div>
        </div>

        <div v-if="err" class="alert alert-danger mt-3 mb-0">{{ err }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { http } from '../api/http'

const props = defineProps({ rfqId: { type: [Number, String], required: true } })
const emit = defineEmits(['computed','awardSaved'])

const loading = ref(false)
const computing = ref(false)
const savingScores = ref(false)
const err = ref('')
const tab = ref('opening')

const parseMaybeJson = (value) => {
  let v = value
  for (let i = 0; i < 3; i++) {
    if (v && typeof v === 'object') return v
    if (typeof v !== 'string') return {}
    const s = v.trim()
    if (!s) return {}
    try {
      v = JSON.parse(s)
    } catch {
      return {}
    }
  }
  return (v && typeof v === 'object') ? v : {}
}

const openingTotals = computed(() => {
  const raw = data.opening?.register?.totals
  const obj = parseMaybeJson(raw)
  return {
    bids_opened: Number(obj.bids_opened ?? 0),
    totals_by_currency: obj.totals_by_currency ?? {},
    generated_at: obj.generated_at ?? null,
  }
})

const data = reactive({
  rfq: {},
  opening: { register: null, members: [], lines: [] },
  evaluation: {
    record: null,
    criteria: [],
    questions: [],
    required_docs: [],
    bids: [],
    bid_documents: [],
    bid_answers: [],
    overrides: [],
    financial: [],
    rankings: [],
    compliance: [],
  },
  award: null,
  audit: null,
})

const finalized = computed(() => Boolean(data.evaluation.record?.is_finalized))

const opening = reactive({ opened_at:'', location:'', reference_no:'', minutes:'' })
const openingMembers = reactive([])
const openingLocked = computed(() => Boolean(data.opening?.register?.is_locked))

const requiredDocs = reactive([])
const compliance = computed(() => data.evaluation.compliance || [])

const techCriteria = computed(() => (data.evaluation.criteria || []).filter(c => c.category === 'technical'))
const financialRows = computed(() => data.evaluation.financial || [])

const scoreGrid = reactive({})
const pendingScores = reactive([])

const consensusMethod = ref('average')
const award = reactive({ bid_id: null, status: 'recommended', award_reason: '' })
const overrideModal = reactive({ open:false, bid_id:null, justification:'', scores:{} })

const money = (v) => Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

function fileUrl(path) {
  if (!path) return '#'
  const p = String(path)
  if (p.startsWith('http://') || p.startsWith('https://')) return p
  if (p.startsWith('/storage/')) return p
  if (p.startsWith('storage/')) return '/' + p
  return '/storage/' + p.replace(/^\/+/, '')
}

function docsForBid(bidId) {
  return (data.evaluation.bid_documents || []).filter(d => Number(d.bid_id) === Number(bidId))
}
function ans(bidId, qid) {
  return (data.evaluation.bid_answers || []).find(a => Number(a.bid_id) === Number(bidId) && Number(a.rfq_question_id) === Number(qid))
}
function isCompliantBid(bidId) {
  const c = (data.evaluation.compliance || []).find(x => Number(x.bid_id) === Number(bidId))
  return c ? !!c.compliant : true
}

function hydrateOpening() {
  const reg = data.opening.register
  opening.opened_at = reg?.opened_at ? String(reg.opened_at).replace(' ', 'T').slice(0,16) : ''
  opening.location = reg?.location || ''
  opening.reference_no = reg?.reference_no || ''
  opening.minutes = reg?.minutes || ''
  openingMembers.splice(0, openingMembers.length)
  for (const m of (data.opening.members || [])) openingMembers.push({ user_id: m.user_id ?? null, name: m.name ?? '', role: m.role ?? 'member' })
}
function hydrateChecklist() {
  requiredDocs.splice(0, requiredDocs.length)
  for (const d of (data.evaluation.required_docs || [])) requiredDocs.push({ code: d.code || '', title: d.title || '', description: d.description || '', required: !!d.required, sort_order: d.sort_order || 1 })
}
function hydrateScores() {
  for (const b of (data.evaluation.bids || [])) {
    scoreGrid[b.id] = scoreGrid[b.id] || {}
    for (const c of techCriteria.value) if (scoreGrid[b.id][c.id] === undefined) scoreGrid[b.id][c.id] = 0
  }
}
function hydrateAward() {
  const a = data.award
  const top = (data.evaluation.rankings || []).find(x => x.recommended)
  award.bid_id = a?.bid_id ?? top?.bid_id ?? null
  award.status = a?.status ?? (top ? 'recommended' : 'draft')
  award.award_reason = a?.award_reason ?? (top ? 'Top ranked compliant bid based on scoring.' : '')
}
function hydrateConsensus() {
  consensusMethod.value = data.evaluation.record?.consensus_method || 'average'
}

async function load() {
  loading.value = true
  err.value = ''
  try {
    const res = await http.get(`/rfqs/${props.rfqId}/evaluation-workbench`)
    Object.assign(data, res.data)
    hydrateOpening()
    hydrateChecklist()
    hydrateScores()
    hydrateAward()
    hydrateConsensus()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to load workbench.'
  } finally {
    loading.value = false
  }
}

function queueScore(bidId, criterionId) {
  const key = `${bidId}:${criterionId}`
  if (!pendingScores.find(x => `${x.bid_id}:${x.criterion_id}` === key)) pendingScores.push({ bid_id: bidId, criterion_id: criterionId })
}

async function saveScores() {
  savingScores.value = true
  err.value = ''
  try {
    const payload = pendingScores.map(x => ({
      bid_id: x.bid_id,
      criterion_id: x.criterion_id,
      score: Number(scoreGrid[x.bid_id][x.criterion_id] ?? 0),
      notes: null,
    }))
    await http.post(`/rfqs/${props.rfqId}/evaluation/scores`, { scores: payload })
    pendingScores.splice(0, pendingScores.length)
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to save scores.'
  } finally {
    savingScores.value = false
  }
}

async function saveOpening() {
  err.value = ''
  try {
    await http.post(`/rfqs/${props.rfqId}/opening-register`, {
      opened_at: opening.opened_at ? opening.opened_at.replace('T', ' ') + ':00' : null,
      location: opening.location,
      reference_no: opening.reference_no,
      minutes: opening.minutes,
      members: openingMembers,
    })
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to save opening register.'
  }
}

async function lockOpening() {
  err.value = ''
  try {
    await http.post(`/rfqs/${props.rfqId}/opening-register/lock`, {})
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to lock opening register.'
  }
}

async function saveRequiredDocs() {
  err.value = ''
  try {
    await http.put(`/rfqs/${props.rfqId}/required-docs`, { docs: requiredDocs.map((d, idx) => ({ ...d, sort_order: idx + 1 })) })
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to save checklist.'
  }
}

function openOverrideModal() {
  overrideModal.open = true
  overrideModal.bid_id = null
  overrideModal.justification = ''
  overrideModal.scores = {}
  for (const c of techCriteria.value) overrideModal.scores[c.id] = 0
}

async function saveOverrides() {
  err.value = ''
  try {
    const overrides = techCriteria.value.map(c => ({
      bid_id: overrideModal.bid_id,
      criterion_id: c.id,
      override_score: Number(overrideModal.scores[c.id] ?? 0),
      justification: overrideModal.justification,
    }))
    await http.post(`/rfqs/${props.rfqId}/evaluation/overrides`, { overrides })
    overrideModal.open = false
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to save overrides.'
  }
}

async function compute() {
  computing.value = true
  err.value = ''
  try {
    await http.post(`/rfqs/${props.rfqId}/evaluation/compute`, {})
    await load()
    emit('computed')
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to compute ranking.'
  } finally {
    computing.value = false
  }
}

async function finalize() {
  err.value = ''
  try {
    await http.post(`/rfqs/${props.rfqId}/evaluation/finalize`, { consensus_method: consensusMethod.value })
    await load()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to finalize.'
  }
}

async function saveAward() {
  err.value = ''
  try {
    await http.post(`/rfqs/${props.rfqId}/award`, {
      bid_id: award.bid_id,
      status: award.status,
      award_reason: award.award_reason,
      approval_notes: null,
    })
    await load()
    emit('awardSaved')
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to save award.'
  }
}

watch(() => props.rfqId, () => load(), { immediate: true })
</script>

<style scoped>
.cc-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1050;display:flex;align-items:flex-start;justify-content:center;padding:3rem 1rem;overflow:auto}
.cc-modal{width:min(980px,100%);background:#fff;border-radius:16px;padding:16px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
</style>