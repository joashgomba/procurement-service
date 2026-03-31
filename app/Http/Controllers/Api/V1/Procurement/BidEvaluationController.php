<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Bid;
use App\Models\BidEvaluation;
use App\Models\BidEvaluationLine;
use App\Support\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BidEvaluationController
{
    public function index(Request $request): JsonResponse
    {
        $q = BidEvaluation::query()->with('rfq');

        if ($rfqId = $request->integer('rfq_id')) {
            $q->where('rfq_id', $rfqId);
        }

        return response()->json($q->latest('id')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rfq_id' => ['required','integer','exists:rfqs,id'],
            'criteria' => ['nullable','array'], // { technical_weight: 60, commercial_weight: 40 }
            'lines' => ['required','array','min:1'],
            'lines.*.bid_id' => ['required','integer','exists:bids,id'],
            'lines.*.technical_score' => ['required','numeric','min:0','max:100'],
            'lines.*.commercial_score' => ['required','numeric','min:0','max:100'],
            'lines.*.recommendation' => ['nullable','in:award,shortlist,reject'],
            'lines.*.notes' => ['nullable','string'],
        ]);

        return DB::transaction(function () use ($data) {
            $criteria = $data['criteria'] ?? ['technical_weight' => 60, 'commercial_weight' => 40];
            $tw = (float) ($criteria['technical_weight'] ?? 60);
            $cw = (float) ($criteria['commercial_weight'] ?? 40);

            $eval = BidEvaluation::create([
                'rfq_id' => $data['rfq_id'],
                'status' => 'in_progress',
                'created_by' => TenantManager::userId(),
                'criteria' => $criteria,
            ]);

            foreach ($data['lines'] as $line) {
                $overall = (($line['technical_score'] * $tw) + ($line['commercial_score'] * $cw)) / max(1, ($tw + $cw));
                BidEvaluationLine::create([
                    'company_id' => $eval->company_id,
                    'bid_evaluation_id' => $eval->id,
                    'bid_id' => $line['bid_id'],
                    'technical_score' => $line['technical_score'],
                    'commercial_score' => $line['commercial_score'],
                    'overall_score' => $overall,
                    'recommendation' => $line['recommendation'] ?? null,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            return response()->json($eval->load(['lines.bid.vendor','rfq']), 201);
        });
    }

    public function show(BidEvaluation $bid_evaluation): JsonResponse
    {
        return response()->json($bid_evaluation->load(['lines.bid.vendor','rfq']));
    }

    public function update(Request $request, BidEvaluation $bid_evaluation): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable','in:in_progress,completed'],
            'criteria' => ['nullable','array'],
            'lines' => ['nullable','array','min:1'],
            'lines.*.bid_id' => ['required_with:lines','integer','exists:bids,id'],
            'lines.*.technical_score' => ['required_with:lines','numeric','min:0','max:100'],
            'lines.*.commercial_score' => ['required_with:lines','numeric','min:0','max:100'],
            'lines.*.recommendation' => ['nullable','in:award,shortlist,reject'],
            'lines.*.notes' => ['nullable','string'],
        ]);

        return DB::transaction(function () use ($data, $bid_evaluation) {
            $criteria = $data['criteria'] ?? $bid_evaluation->criteria ?? ['technical_weight' => 60, 'commercial_weight' => 40];
            $tw = (float) ($criteria['technical_weight'] ?? 60);
            $cw = (float) ($criteria['commercial_weight'] ?? 40);

            $bid_evaluation->fill([
                'status' => $data['status'] ?? $bid_evaluation->status,
                'criteria' => $criteria,
            ])->save();

            if (isset($data['lines']) && is_array($data['lines'])) {
                $bid_evaluation->lines()->delete();
                foreach ($data['lines'] as $line) {
                    $overall = (($line['technical_score'] * $tw) + ($line['commercial_score'] * $cw)) / max(1, ($tw + $cw));
                    BidEvaluationLine::create([
                        'company_id' => $bid_evaluation->company_id,
                        'bid_evaluation_id' => $bid_evaluation->id,
                        'bid_id' => $line['bid_id'],
                        'technical_score' => $line['technical_score'],
                        'commercial_score' => $line['commercial_score'],
                        'overall_score' => $overall,
                        'recommendation' => $line['recommendation'] ?? null,
                        'notes' => $line['notes'] ?? null,
                    ]);
                }
            }

            return response()->json($bid_evaluation->load(['lines.bid.vendor','rfq']));
        });
    }
}
