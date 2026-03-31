<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Rfq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BidEvaluationWorkbenchController
{
    public function showWorkbench(Request $request, Rfq $rfq): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $evaluation = DB::table('bid_evaluations')
            ->where('company_id', $companyId)
            ->where('rfq_id', $rfq->id)
            ->orderByDesc('id')
            ->first();

        $opening = DB::table('bid_opening_registers')->where('company_id', $companyId)->where('rfq_id', $rfq->id)->first();
        $openingMembers = $opening ? DB::table('bid_opening_committee_members')->where('bid_opening_register_id', $opening->id)->get() : collect();
        $openingLines = $opening ? DB::table('bid_opening_lines')->where('bid_opening_register_id', $opening->id)->get() : collect();

        $criteria = DB::table('rfq_evaluation_criteria')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();
        $questions = DB::table('rfq_questions')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();
        $requiredDocs = DB::table('rfq_required_documents')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();

        $bids = DB::table('bids')->where('rfq_id', $rfq->id)->get();
        $bidIds = $bids->pluck('id')->all();

        $bidDocs = empty($bidIds) ? collect() : DB::table('bid_documents')->whereIn('bid_id', $bidIds)->get();
        $answers = empty($bidIds) ? collect() : DB::table('bid_question_answers')->whereIn('bid_id', $bidIds)->get();

        $overrides = $evaluation
            ? DB::table('bid_score_overrides')->where('bid_evaluation_id', $evaluation->id)->get()
            : collect();

        $rankings = $evaluation
            ? DB::table('bid_evaluation_rankings')->where('bid_evaluation_id', $evaluation->id)->orderBy('rank')->get()
            : collect();

        $financial = $evaluation
            ? DB::table('bid_financial_evaluations')->where('bid_evaluation_id', $evaluation->id)->get()
            : collect();

        $award = DB::table('rfq_awards')->where('company_id', $companyId)->where('rfq_id', $rfq->id)->first();

        $compliance = $this->computeCompliance($requiredDocs, $questions, $bids, $bidDocs, $answers);


        // --- Audit (no extra tables) ---
        $audit = [
            'evaluation' => $evaluation ? [
                'id' => $evaluation->id,
                'status' => $evaluation->status,
                'consensus_method' => $evaluation->consensus_method ?? null,
                'is_finalized' => (bool)($evaluation->is_finalized ?? false),
                'finalized_by' => $evaluation->finalized_by ?? null,
                'finalized_at' => $evaluation->finalized_at ?? null,
                'created_by' => $evaluation->created_by ?? null,
                'created_at' => $evaluation->created_at ?? null,
                'updated_at' => $evaluation->updated_at ?? null,
            ] : null,
            'opening' => $opening ? [
                'is_locked' => (bool)$opening->is_locked,
                'locked_by' => $opening->locked_by ?? null,
                'locked_at' => $opening->locked_at ?? null,
                'opened_at' => $opening->opened_at ?? null,
                'created_by' => $opening->created_by ?? null,
            ] : null,
            'member_scores' => [],
            'overrides' => $overrides,
        ];

        // scores history (who scored what)
        if ($evaluation) {
            $audit['member_scores'] = DB::table('bid_member_scores')
                ->where('bid_evaluation_id', $evaluation->id)
                ->orderByDesc('updated_at')
                ->get();
        }

        return response()->json([
            'rfq' => $rfq,
            'opening' => [
                'register' => $opening,
                'members' => $openingMembers,
                'lines' => $openingLines,
            ],
            'evaluation' => [
                'record' => $evaluation,
                'criteria' => $criteria,
                'questions' => $questions,
                'required_docs' => $requiredDocs,
                'bids' => $bids,
                'bid_documents' => $bidDocs,
                'bid_answers' => $answers,
                'overrides' => $overrides,
                'financial' => $financial,
                'rankings' => $rankings,
                'compliance' => $compliance,
            ],
            'award' => $award,
            'audit' => $audit,
        ]);
    }

    public function saveRequiredDocs(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'docs' => ['required', 'array'],
            'docs.*.code' => ['nullable', 'string', 'max:80'],
            'docs.*.title' => ['required', 'string', 'max:255'],
            'docs.*.description' => ['nullable', 'string'],
            'docs.*.required' => ['nullable', 'boolean'],
            'docs.*.sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        DB::transaction(function () use ($rfq, $companyId, $data) {
            DB::table('rfq_required_documents')->where('rfq_id', $rfq->id)->delete();

            foreach ($data['docs'] as $i => $d) {
                DB::table('rfq_required_documents')->insert([
                    'company_id' => $companyId,
                    'rfq_id' => $rfq->id,
                    'code' => $d['code'] ?? null,
                    'title' => $d['title'],
                    'description' => $d['description'] ?? null,
                    'required' => (bool)($d['required'] ?? true),
                    'sort_order' => (int)($d['sort_order'] ?? ($i + 1)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['saved' => true]);
    }

    public function saveOpeningRegister(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'opened_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'minutes' => ['nullable', 'string'],
            'members' => ['nullable', 'array'],
            'members.*.user_id' => ['nullable', 'integer'],
            'members.*.name' => ['nullable', 'string', 'max:255'],
            'members.*.role' => ['nullable', 'string', 'max:80'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        return DB::transaction(function () use ($rfq, $data, $companyId, $userId) {
            DB::table('bid_opening_registers')->updateOrInsert(
                ['company_id' => $companyId, 'rfq_id' => $rfq->id],
                [
                    'opened_at' => $data['opened_at'] ?? null,
                    'location' => $data['location'] ?? null,
                    'reference_no' => $data['reference_no'] ?? null,
                    'minutes' => $data['minutes'] ?? null,
                    'status' => 'opened',
                    'created_by' => $userId ?: null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $reg = DB::table('bid_opening_registers')->where('company_id', $companyId)->where('rfq_id', $rfq->id)->first();

            if (!empty($data['members'])) {
                DB::table('bid_opening_committee_members')->where('bid_opening_register_id', $reg->id)->delete();
                foreach ($data['members'] as $m) {
                    DB::table('bid_opening_committee_members')->insert([
                        'company_id' => $companyId,
                        'bid_opening_register_id' => $reg->id,
                        'user_id' => $m['user_id'] ?? null,
                        'name' => $m['name'] ?? null,
                        'role' => $m['role'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $bids = DB::table('bids')->where('rfq_id', $rfq->id)->get();
            foreach ($bids as $b) {
                DB::table('bid_opening_lines')->updateOrInsert(
                    ['bid_opening_register_id' => $reg->id, 'bid_id' => $b->id],
                    [
                        'company_id' => $companyId,
                        'vendor_id' => $b->vendor_id ?? null,
                        'bid_amount' => $b->bid_amount ?? $b->total_amount ?? null,
                        'bid_currency' => $b->bid_currency ?? $rfq->currency ?? null,
                        'validity_days' => $b->validity_days ?? null,
                        'financial_proposal_path' => $b->financial_proposal_path ?? null,
                        'technical_proposal_path' => $b->technical_proposal_path ?? null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            $lines = DB::table('bid_opening_lines')->where('bid_opening_register_id', $reg->id)->get();
            $totalsByCurrency = [];
            foreach ($lines as $l) {
                $cur = $l->bid_currency ?: 'N/A';
                $totalsByCurrency[$cur] = ($totalsByCurrency[$cur] ?? 0) + (float) ($l->bid_amount ?? 0);
            }
            DB::table('bid_opening_registers')->where('id', $reg->id)->update([
                'totals' => json_encode(['bids_opened' => count($lines), 'totals_by_currency' => $totalsByCurrency]),
            ]);

            return response()->json(['saved' => true, 'register_id' => $reg->id]);
        });
    }

    public function lockOpeningRegister(Request $request, Rfq $rfq): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $reg = DB::table('bid_opening_registers')->where('company_id', $companyId)->where('rfq_id', $rfq->id)->first();
        if (!$reg) return response()->json(['message' => 'Opening register not found'], 404);

        DB::table('bid_opening_registers')->where('id', $reg->id)->update([
            'is_locked' => true,
            'status' => 'locked',
            'locked_by' => $userId ?: null,
            'locked_at' => now(),
        ]);

        return response()->json(['locked' => true]);
    }

    public function saveMemberScores(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'scores' => ['required','array'],
            'scores.*.bid_id' => ['required','integer','exists:bids,id'],
            'scores.*.criterion_id' => ['required','integer','exists:rfq_evaluation_criteria,id'],
            'scores.*.score' => ['required','numeric','min:0'],
            'scores.*.notes' => ['nullable','string'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $evaluationId = $this->ensureEvaluation($companyId, $userId, $rfq);

        $eval = DB::table('bid_evaluations')->where('id', $evaluationId)->first();
        if ($eval && (bool)$eval->is_finalized) return response()->json(['message' => 'Evaluation is finalized/locked.'], 423);

        DB::transaction(function () use ($data, $companyId, $evaluationId, $userId) {
            foreach ($data['scores'] as $s) {
                DB::table('bid_member_scores')->updateOrInsert(
                    [
                        'bid_evaluation_id' => $evaluationId,
                        'bid_id' => $s['bid_id'],
                        'rfq_evaluation_criterion_id' => $s['criterion_id'],
                        'member_user_id' => $userId ?: null,
                    ],
                    [
                        'company_id' => $companyId,
                        'score' => $s['score'],
                        'notes' => $s['notes'] ?? null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return response()->json(['saved' => true, 'bid_evaluation_id' => $evaluationId]);
    }

    public function saveOverrides(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'overrides' => ['required','array'],
            'overrides.*.bid_id' => ['required','integer','exists:bids,id'],
            'overrides.*.criterion_id' => ['required','integer','exists:rfq_evaluation_criteria,id'],
            'overrides.*.override_score' => ['required','numeric','min:0'],
            'overrides.*.justification' => ['required','string','min:3'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $evaluationId = $this->ensureEvaluation($companyId, $userId, $rfq);

        $eval = DB::table('bid_evaluations')->where('id', $evaluationId)->first();
        if ($eval && (bool)$eval->is_finalized) return response()->json(['message' => 'Evaluation is finalized/locked.'], 423);

        DB::transaction(function () use ($data, $companyId, $evaluationId, $userId) {
            foreach ($data['overrides'] as $o) {
                DB::table('bid_score_overrides')->updateOrInsert(
                    [
                        'bid_evaluation_id' => $evaluationId,
                        'bid_id' => $o['bid_id'],
                        'rfq_evaluation_criterion_id' => $o['criterion_id'],
                    ],
                    [
                        'company_id' => $companyId,
                        'override_score' => $o['override_score'],
                        'justification' => $o['justification'],
                        'overridden_by' => $userId ?: null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return response()->json(['saved' => true]);
    }

    public function finalizeEvaluation(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'consensus_method' => ['required','in:average,median'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $evaluationId = $this->ensureEvaluation($companyId, $userId, $rfq);

        DB::table('bid_evaluations')->where('id', $evaluationId)->update([
            'consensus_method' => $data['consensus_method'],
            'is_finalized' => true,
            'finalized_by' => $userId ?: null,
            'finalized_at' => now(),
            'status' => 'completed',
        ]);

        return response()->json(['finalized' => true]);
    }

    public function computeRanking(Request $request, Rfq $rfq): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $evaluationId = $this->ensureEvaluation($companyId, $userId, $rfq);

        $eval = DB::table('bid_evaluations')->where('id', $evaluationId)->first();
        if ($eval && (bool)$eval->is_finalized) return response()->json(['message' => 'Evaluation is finalized/locked.'], 423);

        $criteria = DB::table('rfq_evaluation_criteria')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();
        $questions = DB::table('rfq_questions')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();
        $requiredDocs = DB::table('rfq_required_documents')->where('rfq_id', $rfq->id)->orderBy('sort_order')->get();

        $bids = DB::table('bids')->where('rfq_id', $rfq->id)->get();
        $bidIds = $bids->pluck('id')->all();

        $bidDocs = empty($bidIds) ? collect() : DB::table('bid_documents')->whereIn('bid_id', $bidIds)->get();
        $answers = empty($bidIds) ? collect() : DB::table('bid_question_answers')->whereIn('bid_id', $bidIds)->get();

        $compliance = $this->computeCompliance($requiredDocs, $questions, $bids, $bidDocs, $answers);
        $nonResponsive = [];
        foreach ($compliance as $c) if (!$c['compliant']) $nonResponsive[] = (int)$c['bid_id'];

        $memberScores = DB::table('bid_member_scores')->where('bid_evaluation_id', $evaluationId)->get();

        $overrides = DB::table('bid_score_overrides')->where('bid_evaluation_id', $evaluationId)->get();
        $overrideMap = [];
        foreach ($overrides as $o) $overrideMap[$o->bid_id][$o->rfq_evaluation_criterion_id] = (float)$o->override_score;

        $consensus = $eval && $eval->consensus_method ? $eval->consensus_method : 'average';

        $buckets = [];
        foreach ($memberScores as $ms) $buckets[$ms->bid_id][$ms->rfq_evaluation_criterion_id][] = (float)$ms->score;

        $consensusMap = [];
        foreach ($buckets as $bidId => $byCrit) {
            foreach ($byCrit as $critId => $scores) {
                if (isset($overrideMap[$bidId][$critId])) {
                    $consensusMap[$bidId][$critId] = $overrideMap[$bidId][$critId];
                    continue;
                }
                sort($scores);
                if ($consensus === 'median') {
                    $n = count($scores);
                    $mid = intdiv($n, 2);
                    $consensusMap[$bidId][$critId] = $n % 2 ? $scores[$mid] : (($scores[$mid - 1] + $scores[$mid]) / 2);
                } else {
                    $consensusMap[$bidId][$critId] = array_sum($scores) / max(1, count($scores));
                }
            }
        }

        $techMax = 0.0;
        foreach ($criteria as $c) if ($c->category === 'technical') $techMax += (float)$c->max_marks;
        if ($techMax <= 0) $techMax = 100.0;

        $techTotals = [];
        foreach ($bids as $b) {
            $sum = 0.0;
            foreach ($criteria as $c) {
                if ($c->category !== 'technical') continue;
                $score = (float)($consensusMap[$b->id][$c->id] ?? 0.0);
                $sum += min($score, (float)$c->max_marks);
            }
            $techTotals[$b->id] = round(($sum / $techMax) * 100.0, 2);
        }

        $amounts = [];
        foreach ($bids as $b) $amounts[$b->id] = (float)($b->bid_amount ?? $b->total_amount ?? 0);

        $minPrice = null;
        foreach ($amounts as $amt) if ($amt > 0) $minPrice = $minPrice === null ? $amt : min($minPrice, $amt);

        $formula = $rfq->scoring_formula ?? null;
        $template = is_array($formula) ? ($formula['template'] ?? 'min_price_normalized') : 'min_price_normalized';
        $passThreshold = (float)(is_array($formula) ? ($formula['pass_threshold'] ?? 0) : 0);
        $qcbsMinTech = (float)(is_array($formula) ? ($formula['min_technical_score'] ?? 0) : 0);

        $techW = (float)($rfq->technical_weight ?? 70);
        $finW = (float)($rfq->financial_weight ?? 30);

        $finScores = [];
        $passed = [];

        foreach ($bids as $b) {
            $t = $techTotals[$b->id] ?? 0.0;
            $amt = $amounts[$b->id] ?? 0.0;

            if (in_array((int)$b->id, $nonResponsive, true)) {
                $passed[$b->id] = false;
                $finScores[$b->id] = 0.0;
                continue;
            }

            $p = true;
            $f = 0.0;

            if ($template === 'pass_fail_threshold') {
                $p = $t >= $passThreshold;
                $f = 0.0;
            } elseif ($template === 'qcbs') {
                $p = $t >= $qcbsMinTech;
                $f = ($p && $minPrice && $amt > 0) ? round(($minPrice / $amt) * 100.0, 2) : 0.0;
            } else {
                $p = true;
                $f = ($minPrice && $amt > 0) ? round(($minPrice / $amt) * 100.0, 2) : 0.0;
            }

            $passed[$b->id] = $p;
            $finScores[$b->id] = min(100.0, max(0.0, (float)$f));
        }

        $rows = [];
        foreach ($bids as $b) {
            $t = $techTotals[$b->id] ?? 0.0;
            $f = $finScores[$b->id] ?? 0.0;
            $ok = $passed[$b->id] ?? true;

            $overall = ($template === 'pass_fail_threshold')
                ? ($ok ? $t : 0.0)
                : round(($t * ($techW / 100.0)) + ($f * ($finW / 100.0)), 2);

            $rows[] = [
                'bid_id' => (int)$b->id,
                'technical' => $t,
                'financial' => $f,
                'overall' => $overall,
                'passed' => (bool)$ok,
                'amount' => $amounts[$b->id] ?? 0.0,
            ];
        }

        usort($rows, function ($a, $b) {
            if ($a['passed'] !== $b['passed']) return $a['passed'] ? -1 : 1;
            return $b['overall'] <=> $a['overall'];
        });

        DB::transaction(function () use ($companyId, $evaluationId, $rows, $rfq, $template, $minPrice, $techW, $finW) {
            DB::table('bid_financial_evaluations')->where('bid_evaluation_id', $evaluationId)->delete();
            DB::table('bid_evaluation_rankings')->where('bid_evaluation_id', $evaluationId)->delete();

            $rank = 0;
            $topBidId = null;

            foreach ($rows as $r) {
                if ($r['passed']) $rank++;
                $assignedRank = $r['passed'] ? $rank : null;
                if ($topBidId === null && $r['passed']) $topBidId = $r['bid_id'];

                DB::table('bid_financial_evaluations')->updateOrInsert(
                    ['bid_evaluation_id' => $evaluationId, 'bid_id' => $r['bid_id']],
                    [
                        'company_id' => $companyId,
                        'bid_amount' => $r['amount'],
                        'bid_currency' => $rfq->currency,
                        'financial_score' => $r['financial'],
                        'passed' => (bool)$r['passed'],
                        'details' => json_encode([
                            'template' => $template,
                            'min_price' => $minPrice,
                            'weights' => ['technical' => $techW, 'financial' => $finW],
                        ]),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                DB::table('bid_evaluation_rankings')->updateOrInsert(
                    ['bid_evaluation_id' => $evaluationId, 'bid_id' => $r['bid_id']],
                    [
                        'company_id' => $companyId,
                        'technical_score' => $r['technical'],
                        'financial_score' => $r['financial'],
                        'overall_score' => $r['overall'],
                        'rank' => $assignedRank,
                        'recommended' => ($topBidId !== null && $r['bid_id'] === $topBidId),
                        'explain' => json_encode(['passed' => $r['passed']]),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                DB::table('bid_evaluation_lines')->updateOrInsert(
                    ['bid_evaluation_id' => $evaluationId, 'bid_id' => $r['bid_id']],
                    [
                        'company_id' => $companyId,
                        'technical_score' => $r['technical'],
                        'commercial_score' => $r['financial'],
                        'overall_score' => $r['overall'],
                        'recommendation' => ($topBidId !== null && $r['bid_id'] === $topBidId) ? 'award' : null,
                        'notes' => $r['passed'] ? null : 'Non-responsive / failed threshold',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            DB::table('bid_evaluations')->where('id', $evaluationId)->update(['status' => 'completed']);

            if ($topBidId) {
                DB::table('rfq_awards')->updateOrInsert(
                    ['company_id' => $companyId, 'rfq_id' => $rfq->id],
                    [
                        'bid_id' => $topBidId,
                        'status' => 'recommended',
                        'award_reason' => 'Auto-recommended based on compliance + scoring formula + ranking.',
                        'recommended_at' => now(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return response()->json(['computed' => true, 'bid_evaluation_id' => $evaluationId]);
    }

    public function saveAwardDecision(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'bid_id' => ['required','integer','exists:bids,id'],
            'status' => ['required','in:draft,recommended,approved,rejected,cancelled'],
            'award_reason' => ['nullable','string'],
            'approval_notes' => ['nullable','string'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        DB::table('rfq_awards')->updateOrInsert(
            ['company_id' => $companyId, 'rfq_id' => $rfq->id],
            [
                'bid_id' => $data['bid_id'],
                'status' => $data['status'],
                'award_reason' => $data['award_reason'] ?? null,
                'approval_notes' => $data['approval_notes'] ?? null,
                'recommended_by' => $userId ?: null,
                'recommended_at' => now(),
                'approved_by' => $data['status'] === 'approved' ? ($userId ?: null) : null,
                'approved_at' => $data['status'] === 'approved' ? now() : null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['saved' => true]);
    }

    private function ensureEvaluation(int $companyId, int $userId, Rfq $rfq): int
    {
        $existing = DB::table('bid_evaluations')->where('company_id', $companyId)->where('rfq_id', $rfq->id)->orderByDesc('id')->first();
        if ($existing) return (int) $existing->id;

        return (int) DB::table('bid_evaluations')->insertGetId([
            'company_id' => $companyId,
            'rfq_id' => $rfq->id,
            'status' => 'in_progress',
            'created_by' => $userId ?: null,
            'criteria' => json_encode([
                'template' => $rfq->scoring_formula['template'] ?? 'min_price_normalized',
                'technical_weight' => $rfq->technical_weight ?? 70,
                'financial_weight' => $rfq->financial_weight ?? 30,
            ]),
            'consensus_method' => 'average',
            'is_finalized' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Compliance:
     * - Required docs: match by required doc "title" against bid_documents.title (strict)
     * - Required questions: bid must have a non-empty text/bool/file answer for required questions
     */
    private function computeCompliance($requiredDocs, $questions, $bids, $bidDocs, $answers): array
    {
        $docsByBid = [];
        foreach ($bidDocs as $d) $docsByBid[$d->bid_id][] = $d;

        $answersByBid = [];
        foreach ($answers as $a) $answersByBid[$a->bid_id][$a->rfq_question_id] = $a;

        $reqDocTitles = [];
        foreach ($requiredDocs as $d) {
            if ($d->required) $reqDocTitles[] = strtolower(trim((string)$d->title));
        }

        $reqQuestionIds = [];
        foreach ($questions as $q) {
            if ($q->required) $reqQuestionIds[] = (int)$q->id;
        }

        $out = [];
        foreach ($bids as $b) {
            $bidDocTitles = [];
            foreach (($docsByBid[$b->id] ?? []) as $bd) {
                if (!empty($bd->title)) $bidDocTitles[] = strtolower(trim((string)$bd->title));
            }

            $missingDocs = [];
            foreach ($reqDocTitles as $t) {
                if (!in_array($t, $bidDocTitles, true)) $missingDocs[] = $t;
            }

            $missingQuestions = [];
            foreach ($reqQuestionIds as $qid) {
                $ans = $answersByBid[$b->id][$qid] ?? null;
                $ok = false;
                if ($ans) {
                    if (!is_null($ans->answer_bool)) $ok = true;
                    if (!empty($ans->answer_text)) $ok = true;
                    if (!empty($ans->answer_file_path)) $ok = true;
                }
                if (!$ok) $missingQuestions[] = $qid;
            }

            $out[] = [
                'bid_id' => (int)$b->id,
                'vendor_id' => (int)($b->vendor_id ?? 0),
                'compliant' => count($missingDocs) === 0 && count($missingQuestions) === 0,
                'missing_docs' => $missingDocs,
                'missing_required_questions' => $missingQuestions,
            ];
        }

        return $out;
    }
}