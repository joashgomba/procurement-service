<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        if ($companyId <= 0) {
            return response()->json(['message' => 'Tenant not resolved (company_id missing).'], 401);
        }

        [$from, $to, $filterMeta] = $this->resolveDateRange($request);

        $filters = [
            'company_id' => $companyId,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'year' => $filterMeta['year'],
            'from_month' => $filterMeta['from_month'],
            'to_month' => $filterMeta['to_month'],
            'department' => $request->query('department'),
            'supplier_id' => $this->toNullableInt($request->query('supplier_id')),
            'warehouse_id' => $this->toNullableInt($request->query('warehouse_id')),
        ];

        $requisitions = $this->requisitionCounts($companyId, $from, $to, $filters);
        $rfqs = $this->rfqCounts($companyId, $from, $to, $filters);
        $purchaseOrders = $this->poCounts($companyId, $from, $to, $filters);
        $payments = $this->paymentCounts($companyId, $from, $to, $filters);

        $kpis = [
            'spend_ytd' => $this->spend($companyId, $from, $to, $filters),
            'inventory_value' => $this->inventoryValue($companyId, $from, $to, $filters),
            'bid_savings' => $this->bidSavings($companyId, $from, $to, $filters),
            'supplier_otd' => $this->supplierOnTimeDelivery($companyId, $from, $to, $filters)['overall'],
            'active_contracts' => $this->activeContractsCount($companyId, $from, $to, $filters),
        ];

        return response()->json([
            'filters' => $filters,
            'requisitions' => $requisitions,
            'rfqs' => $rfqs,
            'purchase_orders' => $purchaseOrders,
            'payments' => $payments,
            'kpis' => $kpis,

            'spend_by_month' => $this->spendByMonth($companyId, $from, $to, $filters),
            'spend_trend_year' => $this->spendTrendYear($companyId, (int) $filterMeta['year'], $filters),
            'spend_by_category' => $this->spendByCategory($companyId, $from, $to, $filters),
            'top_vendors' => $this->topVendorsBySpend($companyId, $from, $to, $filters),
            'supplier_otd' => $this->supplierOnTimeDelivery($companyId, $from, $to, $filters),
        ]);
    }

    private function resolveDateRange(Request $request): array
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $fromMonth = $request->query('from_month'); // YYYY-MM
        $toMonth = $request->query('to_month');     // YYYY-MM

        if ($fromMonth && $toMonth) {
            $from = Carbon::createFromFormat('Y-m', $fromMonth)->startOfMonth();
            $to = Carbon::createFromFormat('Y-m', $toMonth)->endOfMonth();
        } elseif ($fromMonth && !$toMonth) {
            $from = Carbon::createFromFormat('Y-m', $fromMonth)->startOfMonth();
            $to = $from->copy()->endOfMonth();
            $toMonth = $from->format('Y-m');
        } elseif (!$fromMonth && $toMonth) {
            $to = Carbon::createFromFormat('Y-m', $toMonth)->endOfMonth();
            $from = $to->copy()->startOfMonth();
            $fromMonth = $to->format('Y-m');
        } else {
            $from = Carbon::create($year, 1, 1)->startOfDay();
            $to = Carbon::create($year, 12, 31)->endOfDay();
        }

        return [$from, $to, [
            'year' => $year,
            'from_month' => $fromMonth,
            'to_month' => $toMonth,
        ]];
    }

    private function toNullableInt($v): ?int
    {
        if ($v === null || $v === '') return null;
        $i = (int) $v;
        return $i > 0 ? $i : null;
    }

    private function applyCommonFilters($q, array $filters, string $tableAlias = ''): void
    {
        $p = $tableAlias ? ($tableAlias . '.') : '';

        // Department filter (only where the column exists)
        $department = $filters['department'] ?? null;
        if ($department && Schema::hasColumn(ltrim($tableAlias ?: $q->from, $p), 'department')) {
            $q->where($p . 'department', $department);
        }

        // Supplier filter (vendor_id)
        if (($filters['supplier_id'] ?? null) && Schema::hasColumn(ltrim($tableAlias ?: $q->from, $p), 'vendor_id')) {
            $q->where($p . 'vendor_id', $filters['supplier_id']);
        }

        // Warehouse filter
        if (($filters['warehouse_id'] ?? null) && Schema::hasColumn(ltrim($tableAlias ?: $q->from, $p), 'warehouse_id')) {
            $q->where($p . 'warehouse_id', $filters['warehouse_id']);
        }
    }

    private function requisitionCounts(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('requisitions')) return ['total' => 0, 'draft' => 0, 'submitted' => 0];

        $q = DB::table('requisitions')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);
        if (Schema::hasColumn('requisitions', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return [
            'total' => (int) $q->clone()->count(),
            'draft' => Schema::hasColumn('requisitions', 'status') ? (int) $q->clone()->where('status', 'draft')->count() : 0,
            'submitted' => Schema::hasColumn('requisitions', 'status') ? (int) $q->clone()->whereIn('status', ['submitted', 'pending_approval'])->count() : 0,
        ];
    }

    private function rfqCounts(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('rfqs')) return ['total' => 0, 'published' => 0, 'closed' => 0];

        $q = DB::table('rfqs')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);
        if (Schema::hasColumn('rfqs', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return [
            'total' => (int) $q->clone()->count(),
            'published' => Schema::hasColumn('rfqs', 'status') ? (int) $q->clone()->where('status', 'published')->count() : 0,
            'closed' => Schema::hasColumn('rfqs', 'status') ? (int) $q->clone()->where('status', 'closed')->count() : 0,
        ];
    }

    private function poCounts(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('purchase_orders')) return ['total' => 0, 'issued' => 0, 'received' => 0];

        $q = DB::table('purchase_orders')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);
        if (Schema::hasColumn('purchase_orders', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return [
            'total' => (int) $q->clone()->count(),
            'issued' => Schema::hasColumn('purchase_orders', 'status') ? (int) $q->clone()->whereIn('status', ['issued', 'sent'])->count() : 0,
            'received' => Schema::hasColumn('purchase_orders', 'status') ? (int) $q->clone()->whereIn('status', ['received', 'closed'])->count() : 0,
        ];
    }

    private function paymentCounts(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('payments')) return ['total' => 0, 'pending' => 0, 'paid' => 0];

        $q = DB::table('payments')->where('company_id', $companyId);
        // supplier filter works here via vendor_id if present
        $this->applyCommonFilters($q, $filters);

        $dateCol = Schema::hasColumn('payments', 'payment_date')
            ? 'payment_date'
            : (Schema::hasColumn('payments', 'paid_at') ? 'paid_at' : 'created_at');

        $q->whereBetween($dateCol, [$from, $to]);

        return [
            'total' => (int) $q->clone()->count(),
            'pending' => Schema::hasColumn('payments', 'status') ? (int) $q->clone()->where('status', 'pending')->count() : 0,
            'paid' => Schema::hasColumn('payments', 'status') ? (int) $q->clone()->where('status', 'paid')->count() : 0,
        ];
    }

    private function spend(int $companyId, Carbon $from, Carbon $to, array $filters): float
    {
        // Prefer payments
        if (Schema::hasTable('payments')) {
            $amountCol = Schema::hasColumn('payments', 'amount') ? 'amount' : null;
            $dateCol = Schema::hasColumn('payments', 'payment_date')
                ? 'payment_date'
                : (Schema::hasColumn('payments', 'paid_at') ? 'paid_at' : null);

            if ($amountCol && $dateCol) {
                $q = DB::table('payments')->where('company_id', $companyId);
                $this->applyCommonFilters($q, $filters);
                $q->whereBetween($dateCol, [$from, $to]);

                return (float) ($q->selectRaw("COALESCE(SUM(COALESCE($amountCol,0)),0) as v")->value('v') ?? 0);
            }
        }

        // Fallback purchase_orders
        if (!Schema::hasTable('purchase_orders')) return 0.0;

        $amountCol = Schema::hasColumn('purchase_orders', 'total_amount')
            ? 'total_amount'
            : (Schema::hasColumn('purchase_orders', 'amount') ? 'amount' : null);

        if (!$amountCol) return 0.0;

        $q = DB::table('purchase_orders')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);
        $q->whereBetween('created_at', [$from, $to]);

        return (float) ($q->selectRaw("COALESCE(SUM(COALESCE($amountCol,0)),0) as v")->value('v') ?? 0);
    }

    private function spendByMonth(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('purchase_orders')) return [];

        $amountCol = Schema::hasColumn('purchase_orders', 'total_amount')
            ? 'total_amount'
            : (Schema::hasColumn('purchase_orders', 'amount') ? 'amount' : null);

        if (!$amountCol) return [];

        $q = DB::table('purchase_orders')
            ->where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to]);

        $this->applyCommonFilters($q, $filters);

        return $q
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COALESCE(SUM($amountCol), 0) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($r) => ['month' => (string) $r->month, 'total' => (float) $r->total])
            ->values()
            ->all();
    }

    private function spendTrendYear(int $companyId, int $year, array $filters): array
    {
        if (!Schema::hasTable('purchase_orders')) return [];

        $amountCol = Schema::hasColumn('purchase_orders', 'total_amount')
            ? 'total_amount'
            : (Schema::hasColumn('purchase_orders', 'amount') ? 'amount' : null);

        if (!$amountCol) return [];

        $q = DB::table('purchase_orders')
            ->where('company_id', $companyId)
            ->whereYear('created_at', $year);

        $this->applyCommonFilters($q, $filters);

        $rows = $q
            ->selectRaw("MONTH(created_at) as m, COALESCE(SUM($amountCol), 0) as total")
            ->groupBy('m')
            ->orderBy('m')
            ->get()
            ->keyBy('m');

        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $out[] = [
                'month' => sprintf('%04d-%02d', $year, $m),
                'total' => (float) (($rows[$m]->total ?? 0)),
            ];
        }
        return $out;
    }

    private function spendByCategory(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        // Uses purchase_order_items.category if present
        if (!Schema::hasTable('purchase_order_items')) return [];

        $amountCol = Schema::hasColumn('purchase_order_items', 'line_total')
            ? 'line_total'
            : (Schema::hasColumn('purchase_order_items', 'total') ? 'total' : null);

        $catCol = Schema::hasColumn('purchase_order_items', 'category')
            ? 'category'
            : (Schema::hasColumn('purchase_order_items', 'item_category') ? 'item_category' : null);

        if (!$amountCol || !$catCol) return [];

        $q = DB::table('purchase_order_items')->where('company_id', $companyId);
        // supplier/warehouse might be on PO, not item; apply only if columns exist here
        $this->applyCommonFilters($q, $filters);

        // if item has created_at; else no date filter
        if (Schema::hasColumn('purchase_order_items', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return $q
            ->selectRaw("COALESCE($catCol, 'Uncategorized') as category, COALESCE(SUM($amountCol),0) as total")
            ->groupBy('category')
            ->orderByRaw("SUM($amountCol) DESC")
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['category' => (string) $r->category, 'total' => (float) $r->total])
            ->values()
            ->all();
    }

    private function topVendorsBySpend(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('purchase_orders') || !Schema::hasTable('vendors')) return [];

        $amountCol = Schema::hasColumn('purchase_orders', 'total_amount')
            ? 'total_amount'
            : (Schema::hasColumn('purchase_orders', 'amount') ? 'amount' : null);

        if (!$amountCol) return [];

        $q = DB::table('purchase_orders as po')
            ->leftJoin('vendors as v', 'v.id', '=', 'po.vendor_id')
            ->where('po.company_id', $companyId)
            ->whereBetween('po.created_at', [$from, $to]);

        // supplier filter (vendor_id)
        if (!empty($filters['supplier_id'])) $q->where('po.vendor_id', $filters['supplier_id']);
        // warehouse filter
        if (!empty($filters['warehouse_id']) && Schema::hasColumn('purchase_orders', 'warehouse_id')) {
            $q->where('po.warehouse_id', $filters['warehouse_id']);
        }
        // department filter (if on PO)
        if (!empty($filters['department']) && Schema::hasColumn('purchase_orders', 'department')) {
            $q->where('po.department', $filters['department']);
        }

        return $q
            ->groupBy('po.vendor_id', 'v.name')
            ->orderByRaw("SUM(po.$amountCol) DESC")
            ->limit(10)
            ->get([
                DB::raw('COALESCE(v.name, "Unknown") as vendor'),
                DB::raw("COALESCE(SUM(po.$amountCol), 0) as total"),
            ])
            ->map(fn ($r) => ['vendor' => (string) $r->vendor, 'total' => (float) $r->total])
            ->values()
            ->all();
    }

    private function inventoryValue(int $companyId, Carbon $from, Carbon $to, array $filters): float
    {
        // Preferred: inventory_items (if exists)
        if (Schema::hasTable('inventory_items')) {
            $qtyCol = Schema::hasColumn('inventory_items', 'qty_on_hand')
                ? 'qty_on_hand'
                : (Schema::hasColumn('inventory_items', 'quantity') ? 'quantity' : null);

            $costCol = Schema::hasColumn('inventory_items', 'unit_cost')
                ? 'unit_cost'
                : (Schema::hasColumn('inventory_items', 'average_cost') ? 'average_cost' : null);

            if ($qtyCol && $costCol) {
                $q = DB::table('inventory_items')->where('company_id', $companyId);
                $this->applyCommonFilters($q, $filters);
                return (float) ($q->selectRaw("COALESCE(SUM(COALESCE($qtyCol,0) * COALESCE($costCol,0)),0) as v")->value('v') ?? 0);
            }
        }

        // Fallback: PO received value (filtered by date on PO item if present)
        if (!Schema::hasTable('purchase_order_items')) return 0.0;

        $qtyCol = Schema::hasColumn('purchase_order_items', 'received_qty')
            ? 'received_qty'
            : (Schema::hasColumn('purchase_order_items', 'qty_received') ? 'qty_received' : null);

        $priceCol = Schema::hasColumn('purchase_order_items', 'unit_price')
            ? 'unit_price'
            : (Schema::hasColumn('purchase_order_items', 'price') ? 'price' : null);

        if (!$qtyCol || !$priceCol) return 0.0;

        $q = DB::table('purchase_order_items')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);

        if (Schema::hasColumn('purchase_order_items', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return (float) ($q->selectRaw("COALESCE(SUM(COALESCE($qtyCol,0) * COALESCE($priceCol,0)),0) as v")->value('v') ?? 0);
    }

    private function bidSavings(int $companyId, Carbon $from, Carbon $to, array $filters): float
    {
        // Best effort: only if schema supports it
        if (!Schema::hasTable('rfq_items') || !Schema::hasTable('bid_items')) return 0.0;

        $baselineCol = Schema::hasColumn('rfq_items', 'baseline_unit_cost')
            ? 'baseline_unit_cost'
            : (Schema::hasColumn('rfq_items', 'estimated_unit_cost') ? 'estimated_unit_cost' : null);

        $qtyCol = Schema::hasColumn('rfq_items', 'quantity') ? 'quantity' : null;

        $winnerFlag = Schema::hasColumn('bid_items', 'is_winner') ? 'is_winner' : null;
        $priceCol = Schema::hasColumn('bid_items', 'unit_price')
            ? 'unit_price'
            : (Schema::hasColumn('bid_items', 'price') ? 'price' : null);

        if ($baselineCol === null || $qtyCol === null || $winnerFlag === null || $priceCol === null) return 0.0;

        $q = DB::table('bid_items as bi')
            ->join('rfq_items as ri', 'ri.id', '=', 'bi.rfq_item_id')
            ->where('ri.company_id', $companyId)
            ->where('bi.company_id', $companyId)
            ->where('bi.' . $winnerFlag, 1);

        // filter by date if rfq_items has created_at
        if (Schema::hasColumn('rfq_items', 'created_at')) {
            $q->whereBetween('ri.created_at', [$from, $to]);
        }

        // department filter if rfq_items has department
        if (!empty($filters['department']) && Schema::hasColumn('rfq_items', 'department')) {
            $q->where('ri.department', $filters['department']);
        }

        $val = $q->selectRaw("COALESCE(SUM(GREATEST(COALESCE(ri.$baselineCol,0) - COALESCE(bi.$priceCol,0), 0) * COALESCE(ri.$qtyCol,0)),0) as s")->value('s');

        return (float) ($val ?? 0);
    }

    private function supplierOnTimeDelivery(int $companyId, Carbon $from, Carbon $to, array $filters): array
    {
        if (!Schema::hasTable('purchase_orders') || !Schema::hasTable('goods_receipts') || !Schema::hasTable('vendors')) {
            return ['overall' => 0.0, 'top' => []];
        }

        $expectedCol = Schema::hasColumn('purchase_orders', 'expected_delivery_date') ? 'expected_delivery_date' : null;
        $receiptCol = Schema::hasColumn('goods_receipts', 'received_at')
            ? 'received_at'
            : (Schema::hasColumn('goods_receipts', 'receipt_date') ? 'receipt_date' : null);

        if ($expectedCol === null || $receiptCol === null) {
            return ['overall' => 0.0, 'top' => []];
        }

        $q = DB::table('goods_receipts as gr')
            ->join('purchase_orders as po', 'po.id', '=', 'gr.purchase_order_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'po.vendor_id')
            ->where('po.company_id', $companyId)
            ->where('gr.company_id', $companyId)
            ->whereNotNull('po.' . $expectedCol)
            ->whereNotNull('gr.' . $receiptCol)
            ->whereBetween('gr.' . $receiptCol, [$from, $to]);

        if (!empty($filters['supplier_id'])) $q->where('po.vendor_id', $filters['supplier_id']);
        if (!empty($filters['warehouse_id']) && Schema::hasColumn('purchase_orders', 'warehouse_id')) {
            $q->where('po.warehouse_id', $filters['warehouse_id']);
        }
        if (!empty($filters['department']) && Schema::hasColumn('purchase_orders', 'department')) {
            $q->where('po.department', $filters['department']);
        }

        $rows = $q
            ->selectRaw("
                COALESCE(v.name,'Unknown') as vendor,
                COUNT(*) as deliveries,
                SUM(CASE WHEN DATE(gr.$receiptCol) <= DATE(po.$expectedCol) THEN 1 ELSE 0 END) as on_time
            ")
            ->groupBy('vendor')
            ->orderByRaw("COUNT(*) DESC")
            ->limit(10)
            ->get();

        $totalDeliveries = (int) $rows->sum('deliveries');
        $totalOnTime = (int) $rows->sum('on_time');
        $overall = $totalDeliveries > 0 ? round(($totalOnTime / $totalDeliveries) * 100, 2) : 0.0;

        $top = $rows->map(function ($r) {
            $deliveries = (int) $r->deliveries;
            $onTime = (int) $r->on_time;
            $pct = $deliveries > 0 ? round(($onTime / $deliveries) * 100, 2) : 0.0;
            return ['vendor' => (string) $r->vendor, 'deliveries' => $deliveries, 'on_time' => $onTime, 'pct' => $pct];
        })->values()->all();

        return ['overall' => $overall, 'top' => $top];
    }

    private function activeContractsCount(int $companyId, Carbon $from, Carbon $to, array $filters): int
    {
        if (!Schema::hasTable('contracts')) return 0;

        $statusCol = Schema::hasColumn('contracts', 'status') ? 'status' : null;
        if ($statusCol === null) return 0;

        $q = DB::table('contracts')->where('company_id', $companyId);
        $this->applyCommonFilters($q, $filters);
        if (Schema::hasColumn('contracts', 'created_at')) {
            $q->whereBetween('created_at', [$from, $to]);
        }

        return (int) $q->whereIn($statusCol, ['active', 'running'])->count();
    }
}