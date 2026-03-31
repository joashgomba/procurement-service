<?php
// ============================================================================
// FILE: app/Http/Controllers/Api/DashboardController.php
// Fix: Read tenant correctly and count rows by company_id.
// IMPORTANT: If your existing records have company_id NULL/0, they will NOT count.
// ============================================================================
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        if ($companyId <= 0) {
            return response()->json(['message' => 'Tenant not resolved (company_id missing).'], 401);
        }

        // Adjust table names/columns to match your migrations.
        $req = DB::table('requisitions')->where('company_id', $companyId);
        $rfq = DB::table('rfqs')->where('company_id', $companyId);
        $po  = DB::table('purchase_orders')->where('company_id', $companyId);
        $pay = DB::table('payments')->where('company_id', $companyId);

        $requisitions = [
            'total' => (int) $req->clone()->count(),
            'draft' => (int) $req->clone()->where('status', 'draft')->count(),
            'submitted' => (int) $req->clone()->whereIn('status', ['submitted', 'pending_approval'])->count(),
        ];

        $rfqs = [
            'total' => (int) $rfq->clone()->count(),
            'published' => (int) $rfq->clone()->where('status', 'published')->count(),
            'closed' => (int) $rfq->clone()->where('status', 'closed')->count(),
        ];

        $purchaseOrders = [
            'total' => (int) $po->clone()->count(),
            'issued' => (int) $po->clone()->whereIn('status', ['issued', 'sent'])->count(),
            'received' => (int) $po->clone()->where('status', 'received')->count(),
        ];

        $payments = [
            'total' => (int) $pay->clone()->count(),
            'pending' => (int) $pay->clone()->where('status', 'pending')->count(),
            'paid' => (int) $pay->clone()->where('status', 'paid')->count(),
        ];

        // Spend by month from PO totals (fallback: amount column)
        $spendByMonth = DB::table('purchase_orders')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COALESCE(SUM(total_amount), 0) as total")
            ->where('company_id', $companyId)
            ->whereNotNull('created_at')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['month' => $r->month, 'total' => (float) $r->total])
            ->values();

        // Top vendors by PO spend
        $topVendors = DB::table('purchase_orders as po')
            ->leftJoin('vendors as v', 'v.id', '=', 'po.vendor_id')
            ->where('po.company_id', $companyId)
            ->groupBy('po.vendor_id', 'v.name')
            ->orderByRaw('SUM(po.total_amount) DESC')
            ->limit(10)
            ->get([
                DB::raw('COALESCE(v.name, "Unknown") as vendor'),
                DB::raw('COALESCE(SUM(po.total_amount), 0) as total'),
            ])
            ->map(fn ($r) => ['vendor' => $r->vendor, 'total' => (float) $r->total])
            ->values();

        return response()->json([
            'requisitions' => $requisitions,
            'rfqs' => $rfqs,
            'purchase_orders' => $purchaseOrders,
            'payments' => $payments,
            'spend_by_month' => $spendByMonth,
            'top_vendors' => $topVendors,
        ]);
    }
}