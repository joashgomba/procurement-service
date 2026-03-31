<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Support\Numbers\DocumentNumber;
use App\Support\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RequisitionController
{
    public function index(Request $request): JsonResponse
    {
        $q = Requisition::query()->withCount('items');

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        return response()->json($q->latest('id')->paginate(20));
    }


    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request);

        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['number'] = DocumentNumber::make('PR');

            //allow UI-provided requested_by, fallback to tenant user id
            $data['requested_by'] = $data['requested_by'] ?? TenantManager::userId();

            $req = Requisition::create($data);

            $total = 0.0;
            foreach ($items as $it) {
                $lineTotal = (float) $it['quantity'] * (float) $it['unit_price'];
                $total += $lineTotal;

                RequisitionItem::create([
                    'company_id' => $req->company_id,
                    'requisition_id' => $req->id,
                    'item_code' => $it['item_code'] ?? null,
                    'item_name' => $it['item_name'],
                    'uom' => $it['uom'] ?? null,
                    'quantity' => $it['quantity'],
                    'unit_price' => $it['unit_price'],
                    'line_total' => $lineTotal,
                    'specification' => $it['specification'] ?? null,
                    'budget_line' => $it['budget_line'] ?? null,
                ]);
            }

            $req->total_amount = $total;
            $req->save();

            return response()->json($req->load('items'), 201);
        });
    }

    public function show(Requisition $requisition): JsonResponse
    {
        return response()->json($requisition->load('items'));
    }

    public function update(Request $request, Requisition $requisition): JsonResponse
    {
        $data = $this->validatePayload($request, isUpdate: true);

        return DB::transaction(function () use ($data, $requisition) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $requisition->fill($data)->save();

            if (is_array($items)) {
                $requisition->items()->delete();
                $total = 0.0;

                foreach ($items as $it) {
                    $lineTotal = (float) $it['quantity'] * (float) $it['unit_price'];
                    $total += $lineTotal;

                    RequisitionItem::create([
                        'company_id' => $requisition->company_id,
                        'requisition_id' => $requisition->id,
                        'item_code' => $it['item_code'] ?? null,
                        'item_name' => $it['item_name'],
                        'uom' => $it['uom'] ?? null,
                        'quantity' => $it['quantity'],
                        'unit_price' => $it['unit_price'],
                        'line_total' => $lineTotal,
                        'specification' => $it['specification'] ?? null,
                        'budget_line' => $it['budget_line'] ?? null,
                    ]);
                }

                $requisition->total_amount = $total;
                $requisition->save();
            }

            return response()->json($requisition->load('items'));
        });
    }

    public function destroy(Requisition $requisition): JsonResponse
    {
        $requisition->delete();

        return response()->json(['deleted' => true]);
    }


    private function validatePayload(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'required_date' => ['nullable', 'date'], 
            'priority' => ['nullable', 'in:low,medium,high,critical'],
            'status' => ['nullable', 'in:draft,submitted,pending_approval,approved,rejected,closed'],
            'currency' => ['nullable', 'string', 'max:10'],

            'gl_account' => ['nullable', 'string', 'max:64'], 
            'description' => ['nullable', 'string'],
            'requested_by' => ['nullable'], 
            'meta' => ['nullable', 'array'],

            'items' => [$isUpdate ? 'sometimes' : 'required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.item_code' => ['nullable', 'string', 'max:64'],
            'items.*.uom' => ['nullable', 'string', 'max:32'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.specification' => ['nullable', 'string'],
            'items.*.budget_line' => ['nullable', 'string', 'max:120'],
        ];

        return $request->validate($rules);
    }


    public function summary(Request $request)
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        if ($companyId <= 0) {
            return response()->json(['message' => 'Tenant not resolved (company_id missing).'], 401);
        }

        if (!Schema::hasTable('requisitions')) {
            return response()->json([
                'total' => 0,
                'pending_approval' => 0,
                'high_critical' => 0,
                'total_value' => 0,
            ]);
        }

        $q = DB::table('requisitions')->where('company_id', $companyId);

        // Optional filters (mirror what the UI sends)
        if ($request->filled('q')) {
            $term = '%' . trim((string) $request->query('q')) . '%';
            $q->where(function ($w) use ($term) {
                // best-effort fields
                if (Schema::hasColumn('requisitions', 'number')) $w->orWhere('number', 'like', $term);
                if (Schema::hasColumn('requisitions', 'requisition_number')) $w->orWhere('requisition_number', 'like', $term);
                if (Schema::hasColumn('requisitions', 'title')) $w->orWhere('title', 'like', $term);
                if (Schema::hasColumn('requisitions', 'subject')) $w->orWhere('subject', 'like', $term);
            });
        }

        if ($request->filled('status') && Schema::hasColumn('requisitions', 'status')) {
            $q->where('status', (string) $request->query('status'));
        }

        if ($request->filled('priority') && Schema::hasColumn('requisitions', 'priority')) {
            $q->where('priority', (string) $request->query('priority'));
        }

        if ($request->filled('department') && Schema::hasColumn('requisitions', 'department')) {
            $q->where('department', (string) $request->query('department'));
        }

        $total = (int) $q->clone()->count();

        $pendingApproval = 0;
        if (Schema::hasColumn('requisitions', 'status')) {
            $pendingApproval = (int) $q->clone()
                ->whereIn('status', ['pending_approval', 'submitted', 'pending'])
                ->count();
        }

        $highCritical = 0;
        if (Schema::hasColumn('requisitions', 'priority')) {
            $highCritical = (int) $q->clone()
                ->whereIn('priority', ['high', 'critical'])
                ->count();
        }

        // Total value best-effort:
        // 1) sum total_amount/total/amount if exists
        // 2) else join requisition_items and sum qty*unit_price
        $totalValue = 0.0;

        $valueColumn = null;
        foreach (['total_amount', 'total', 'amount'] as $col) {
            if (Schema::hasColumn('requisitions', $col)) {
                $valueColumn = $col;
                break;
            }
        }

        if ($valueColumn) {
            $totalValue = (float) ($q->clone()->selectRaw("COALESCE(SUM(COALESCE($valueColumn,0)),0) as v")->value('v') ?? 0);
        } elseif (Schema::hasTable('requisition_items')) {
            $qtyCol = Schema::hasColumn('requisition_items', 'quantity') ? 'quantity' : (Schema::hasColumn('requisition_items', 'qty') ? 'qty' : null);
            $priceCol = Schema::hasColumn('requisition_items', 'unit_price') ? 'unit_price' : (Schema::hasColumn('requisition_items', 'price') ? 'price' : null);

            if ($qtyCol && $priceCol && Schema::hasColumn('requisition_items', 'requisition_id')) {
                $ids = $q->clone()->pluck('id');
                if ($ids->isNotEmpty()) {
                    $totalValue = (float) (DB::table('requisition_items')
                        ->whereIn('requisition_id', $ids->all())
                        ->where('company_id', $companyId)
                        ->selectRaw("COALESCE(SUM(COALESCE($qtyCol,0) * COALESCE($priceCol,0)),0) as v")
                        ->value('v') ?? 0);
                }
            }
        }

        return response()->json([
            'total' => $total,
            'pending_approval' => $pendingApproval,
            'high_critical' => $highCritical,
            'total_value' => round($totalValue, 2),
        ]);
    }
}
