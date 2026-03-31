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
              Mode: {{ data.rfq.evaluation_mode || 'weighted_sum' }}
              • Template: {{ data.rfq.scoring_formula?.template || 'min_price_normalized' }}
            </div>
          </div>

          <div class="d-flex gap-2">
            <button class="btn btn-outline-primary btn-sm" @click="compute" :disabled="computing">
              <i class="ti ti-calculator me-1"></i>{{ computing ? 'Computing…' : 'Compute Ranking' }}
            </button>
          </div>
        </div>

        <ul class="nav nav-pills mt-3">
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='opening'}" @click="tab='opening'">
              Opening Register
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='technical'}" @click="tab='technical'">
              Technical
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='financial'}" @click="tab='financial'">
              Financial
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{active: tab==='ranking'}" @click="tab='ranking'">
              Ranking & Award
            </button>
          </li>
        </ul>

        <!-- OPENING -->
        <div v-if="tab==='opening'" class="mt-3">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Opened At</label>
              <input class="form-control" type="datetime-local" v-model="opening.opened_at" :disabled="openingLocked" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Location</label>
              <input class="form-control" v-model="opening.location" :disabled="openingLocked" />
            </div>
            <div class="col-md-4">
              <label class="form-label">Reference No</label>
              <input class="form-control" v-model="opening.reference_no" :disabled="openingLocked" />
            </div>

            <div class="col-12">
              <label class="form-label">Minutes</label>
              <textarea class="form-control" rows="4" v-model="opening.minutes" :disabled="openingLocked" />
            </div>

            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center">
                <div class="fw-semibold">Committee</div>
                <button
                  class="btn btn-sm btn-outline-primary"
                  @click="openingMembers.push({ user_id: null, name: '', role: 'member' })"
                  :disabled="openingLocked"
                >
                  Add Member
                </button>
              </div>

              <div class="table-responsive mt-2">
                <table class="table table-sm table-striped align-middle">
                  <thead>
                    <tr>
                      <th>Name</th>
                      <th style="width: 180px;">Role</th>
                      <th style="width: 60px;"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(m, i) in openingMembers" :key="i">
                      <td>
                        <input class="form-control form-control-sm" v-model="m.name" :disabled="openingLocked" />
                      </td>
                      <td>
                        <input class="form-control form-control-sm" v-model="m.role" :disabled="openingLocked" />
                      </td>
                      <td class="text-end">
                        <button
                          class="btn btn-sm btn-outline-danger"
                          @click="openingMembers.splice(i, 1)"
                          :disabled="openingLocked"
                        >
                          <i class="ti ti-x"></i>
                        </button>
                      </td>
                    </tr>
                    <tr v-if="openingMembers.length === 0">
                      <td colspan="3" class="text-muted">No committee members.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12">
              <div class="fw-semibold">Opening Totals</div>
              <pre class="bg-light p-2 rounded small mb-0">{{ JSON.stringify(data.opening.register?.totals || {}, null, 2) }}</pre>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
              <button class="btn btn-outline-primary" @click="saveOpening" :disabled="openingLocked">
                Save Register
              </button>
              <button class="btn btn-outline-danger" @click="lockOpening" :disabled="openingLocked || !data.opening.register">
                Lock
              </button>
            </div>
          </div>
        </div>

        <!-- TECHNICAL -->
        <div v-if="tab==='technical'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Technical Scoring</div>
            <div class="text-muted small">
              Enter your score per criterion per bid. System averages committee scores during compute.
            </div>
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
                  <td class="fw-semibold">Bid #{{ b.id }} • Vendor #{{ b.vendor_id }}</td>
                  <td v-for="c in techCriteria" :key="c.id" class="text-end">
                    <input
                      class="form-control form-control-sm text-end"
                      type="number"
                      step="0.01"
                      :max="Number(c.max_marks || 0)"
                      v-model.number="scoreGrid[b.id][c.id]"
                      @change="queueScore(b.id, c.id)"
                    />
                  </td>
                </tr>
                <tr v-if="data.evaluation.bids.length === 0">
                  <td :colspan="1 + techCriteria.length" class="text-muted">No bids.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end mt-2">
            <button
              class="btn btn-outline-primary"
              @click="saveScores"
              :disabled="savingScores || pendingScores.length === 0"
            >
              {{ savingScores ? 'Saving…' : 'Save My Scores' }}
            </button>
          </div>
        </div>

        <!-- FINANCIAL -->
        <div v-if="tab==='financial'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Financial Evaluation</div>
            <div class="text-muted small">
              Compute ranking to refresh financial scores. Template:
              <span class="fw-semibold">{{ data.rfq.scoring_formula?.template || 'min_price_normalized' }}</span>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Bid</th>
                  <th class="text-end">Bid Amount</th>
                  <th class="text-end">Financial Score</th>
                  <th>Passed</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="b in financialRows" :key="b.bid_id">
                  <td>Bid #{{ b.bid_id }}</td>
                  <td class="text-end">{{ money(b.bid_amount) }}</td>
                  <td class="text-end">{{ b.financial_score }}</td>
                  <td>
                    <span class="badge" :class="b.passed ? 'bg-label-success' : 'bg-label-danger'">
                      {{ b.passed ? 'Yes' : 'No' }}
                    </span>
                  </td>
                </tr>
                <tr v-if="financialRows.length === 0">
                  <td colspan="4" class="text-muted">No financial results yet. Click Compute Ranking.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- RANKING & AWARD -->
        <div v-if="tab==='ranking'" class="mt-3">
          <div class="alert alert-light border">
            <div class="fw-semibold">Ranking</div>
            <div class="text-muted small">Compute ranking to refresh. Then save award decision.</div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>Rank</th>
                  <th>Bid</th>
                  <th class="text-end">Tech</th>
                  <th class="text-end">Fin</th>
                  <th class="text-end">Overall</th>
                  <th>Recommended</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in (data.evaluation.rankings || [])" :key="r.bid_id">
                  <td>{{ r.rank ?? '-' }}</td>
                  <td>Bid #{{ r.bid_id }}</td>
                  <td class="text-end">{{ r.technical_score }}</td>
                  <td class="text-end">{{ r.financial_score }}</td>
                  <td class="text-end fw-semibold">{{ r.overall_score }}</td>
                  <td>
                    <span class="badge" :class="r.recommended ? 'bg-label-success' : 'bg-label-secondary'">
                      {{ r.recommended ? 'Yes' : 'No' }}
                    </span>
                  </td>
                </tr>
                <tr v-if="(data.evaluation.rankings || []).length === 0">
                  <td colspan="6" class="text-muted">No ranking yet. Click Compute Ranking.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <hr class="my-3" />

          <div class="row g-2">
            <div class="col-md-4">
              <label class="form-label">Award Bid</label>
              <select class="form-select" v-model.number="award.bid_id">
                <option :value="null">—</option>
                <option v-for="r in (data.evaluation.rankings || [])" :key="r.bid_id" :value="r.bid_id">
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
              <input class="form-control" v-model="award.award_reason" placeholder="Reason / justification" />
            </div>

            <div class="col-12 text-end">
              <button class="btn btn-outline-primary" @click="saveAward" :disabled="!award.bid_id">
                Save Award Decision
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

const props = defineProps({
  rfqId: { type: [Number, String], required: true },
})
const emit = defineEmits(['computed', 'awardSaved'])

const loading = ref(false)
const computing = ref(false)
const savingScores = ref(false)
const err = ref('')
const tab = ref('opening')

const data = reactive({
  rfq: {},
  opening: { register: null, members: [], lines: [] },
  evaluation: { record: null, criteria: [], bids: [], financial: [], rankings: [] },
  award: null,
})

const opening = reactive({ opened_at: '', location: '', reference_no: '', minutes: '' })
const openingMembers = reactive([])

const openingLocked = computed(() => Boolean(data.opening?.register?.is_locked))
const techCriteria = computed(() => (data.evaluation.criteria || []).filter((c) => c.category === 'technical'))
const financialRows = computed(() => data.evaluation.financial || [])

const scoreGrid = reactive({})
const pendingScores = reactive([])

const award = reactive({ bid_id: null, status: 'recommended', award_reason: '' })

const money = (v) =>
  Number(v ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

function hydrateOpening() {
  const reg = data.opening.register
  opening.opened_at = reg?.opened_at ? String(reg.opened_at).replace(' ', 'T').slice(0, 16) : ''
  opening.location = reg?.location || ''
  opening.reference_no = reg?.reference_no || ''
  opening.minutes = reg?.minutes || ''

  openingMembers.splice(0, openingMembers.length)
  for (const m of data.opening.members || []) {
    openingMembers.push({
      user_id: m.user_id ?? null,
      name: m.name ?? '',
      role: m.role ?? 'member',
    })
  }
}

function hydrateScores() {
  for (const b of data.evaluation.bids || []) {
    scoreGrid[b.id] = scoreGrid[b.id] || {}
    for (const c of techCriteria.value) {
      if (scoreGrid[b.id][c.id] === undefined) scoreGrid[b.id][c.id] = 0
    }
  }
}

function hydrateAward() {
  const a = data.award
  const top = (data.evaluation.rankings || []).find((x) => x.recommended)
  award.bid_id = a?.bid_id ?? top?.bid_id ?? null
  award.status = a?.status ?? (top ? 'recommended' : 'draft')
  award.award_reason = a?.award_reason ?? (top ? 'Top ranked bid based on scoring.' : '')
}

async function load() {
  loading.value = true
  err.value = ''
  try {
    const res = await http.get(`/rfqs/${props.rfqId}/evaluation-workbench`)
    Object.assign(data, res.data)
    hydrateOpening()
    hydrateScores()
    hydrateAward()
  } catch (e) {
    err.value = e?.response?.data?.message ?? e?.message ?? 'Failed to load workbench.'
  } finally {
    loading.value = false
  }
}

function queueScore(bidId, criterionId) {
  const key = `${bidId}:${criterionId}`
  if (!pendingScores.find((x) => `${x.bid_id}:${x.criterion_id}` === key)) {
    pendingScores.push({ bid_id: bidId, criterion_id: criterionId })
  }
}

async function saveScores() {
  savingScores.value = true
  err.value = ''
  try {
    const payload = pendingScores.map((x) => ({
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

watch(
  () => props.rfqId,
  () => load(),
  { immediate: true }
)
</script>