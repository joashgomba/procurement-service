<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BidEvaluationSummaryController
{
    public function summary(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $under = (int) DB::table('bid_evaluations')->where('company_id', $companyId)->where('status', 'in_progress')->count();
        $evaluated = (int) DB::table('bid_evaluations')->where('company_id', $companyId)->where('status', 'completed')->count();
        $analysed = (int) DB::table('bid_evaluation_lines')->where('company_id', $companyId)->count();

        // Avg savings: (PR total - awarded bid total)/PR total averaged across awards with PR links
        $rows = DB::table('rfq_awards as a')
            ->join('rfqs as r', 'r.id', '=', 'a.rfq_id')
            ->join('bids as b', 'b.id', '=', 'a.bid_id')
            ->leftJoin('requisitions as pr', 'pr.id', '=', 'r.requisition_id')
            ->where('a.company_id', $companyId)
            ->whereNotNull('a.bid_id')
            ->whereNotNull('r.requisition_id')
            ->selectRaw('COALESCE(pr.total_amount,0) as pr_total, COALESCE(b.bid_amount, b.total_amount, 0) as bid_total')
            ->get();

        $sumPct = 0.0;
        $cnt = 0;
        foreach ($rows as $x) {
            $pr = (float) $x->pr_total;
            $bt = (float) $x->bid_total;
            if ($pr > 0 && $bt > 0 && $bt <= $pr) {
                $sumPct += (($pr - $bt) / $pr) * 100.0;
                $cnt++;
            }
        }

        return response()->json([
            'bids_under_evaluation' => $under,
            'evaluated' => $evaluated,
            'bids_analysed' => $analysed,
            'avg_savings_pct' => $cnt ? round($sumPct / $cnt, 2) : 0,
        ]);
    }
}