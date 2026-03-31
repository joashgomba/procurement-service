<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class InventoryController
{
    public function summary(): JsonResponse
    {
        $stockQty = (float) DB::table('inventory_stock_balances')->sum('quantity_on_hand');
        $reservedQty = (float) DB::table('inventory_stock_balances')->sum('quantity_reserved');
        $itemCount = (int) DB::table('inventory_items')->count();
        $warehouseCount = (int) DB::table('warehouses')->count();

        $lowStock = (int) DB::table('inventory_stock_balances as b')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->whereColumn('b.quantity_on_hand', '<=', 'i.reorder_level')
            ->count();

        return response()->json([
            'items' => $itemCount,
            'warehouses' => $warehouseCount,
            'quantity_on_hand' => $stockQty,
            'quantity_reserved' => $reservedQty,
            'low_stock_items' => $lowStock,
        ]);
    }

    public function stock(Request $request): JsonResponse
    {
        $q = DB::table('inventory_stock_balances as b')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('warehouses as w', 'w.id', '=', 'b.warehouse_id')
            ->select([
                'b.id',
                'i.id as inventory_item_id',
                'i.sku',
                'i.name',
                'i.uom',
                'i.category',
                'i.reorder_level',
                'w.id as warehouse_id',
                'w.name as warehouse_name',
                'b.quantity_on_hand',
                'b.quantity_reserved',
                'b.average_unit_cost',
            ]);

        if ($warehouseId = $request->integer('warehouse_id')) {
            $q->where('b.warehouse_id', $warehouseId);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('i.sku', 'like', "%{$search}%")
                    ->orWhere('i.name', 'like', "%{$search}%");
            });
        }

        $rows = $q->orderBy('i.name')->paginate(50);

        return response()->json($rows);
    }

    public function items(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'uom' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_qty' => ['nullable', 'numeric', 'min:0'],
            'track_batches' => ['nullable', 'boolean'],
            'track_serials' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
        ]);

        $id = DB::table('inventory_items')->insertGetId([
            'company_id' => (int) ($request->attributes->get('company_id') ?? 0),
            'sku' => $data['sku'],
            'name' => $data['name'],
            'uom' => $data['uom'] ?? null,
            'category' => $data['category'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'reorder_qty' => $data['reorder_qty'] ?? 0,
            'track_batches' => (bool) ($data['track_batches'] ?? false),
            'track_serials' => (bool) ($data['track_serials'] ?? false),
            'is_active' => true,
            'meta' => isset($data['meta']) ? json_encode($data['meta']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(DB::table('inventory_items')->where('id', $id)->first(), 201);
    }

    public function receive(Request $request): JsonResponse
    {
        return $this->moveStock($request, 'receipt');
    }

    public function issue(Request $request): JsonResponse
    {
        return $this->moveStock($request, 'issue');
    }

    public function transfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'integer', 'different:warehouse_id', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference_type' => ['nullable', 'string', 'max:50'],
            'reference_id' => ['nullable', 'integer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($request, $data) {
            $this->applyBalance($request, $data['inventory_item_id'], $data['warehouse_id'], -1 * (float) $data['quantity'], (float) ($data['unit_cost'] ?? 0), false);
            $this->applyBalance($request, $data['inventory_item_id'], $data['to_warehouse_id'], (float) $data['quantity'], (float) ($data['unit_cost'] ?? 0), true);

            DB::table('inventory_movements')->insert([
                [
                    'company_id' => (int) ($request->attributes->get('company_id') ?? 0),
                    'inventory_item_id' => $data['inventory_item_id'],
                    'warehouse_id' => $data['warehouse_id'],
                    'to_warehouse_id' => $data['to_warehouse_id'],
                    'movement_type' => 'transfer',
                    'quantity' => $data['quantity'],
                    'unit_cost' => $data['unit_cost'] ?? 0,
                    'reference_type' => $data['reference_type'] ?? null,
                    'reference_id' => $data['reference_id'] ?? null,
                    'reference_number' => $data['reference_number'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            return response()->json(['moved' => true]);
        });
    }

    public function movements(Request $request): JsonResponse
    {
        $q = DB::table('inventory_movements as m')
            ->join('inventory_items as i', 'i.id', '=', 'm.inventory_item_id')
            ->leftJoin('warehouses as w', 'w.id', '=', 'm.warehouse_id')
            ->leftJoin('warehouses as tw', 'tw.id', '=', 'm.to_warehouse_id')
            ->select([
                'm.*',
                'i.sku',
                'i.name as item_name',
                'w.name as warehouse_name',
                'tw.name as to_warehouse_name',
            ]);

        return response()->json($q->latest('m.id')->paginate(50));
    }

    private function moveStock(Request $request, string $type): JsonResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference_type' => ['nullable', 'string', 'max:50'],
            'reference_id' => ['nullable', 'integer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($request, $data, $type) {
            $delta = $type === 'issue' ? -1 * (float) $data['quantity'] : (float) $data['quantity'];
            $this->applyBalance($request, $data['inventory_item_id'], $data['warehouse_id'], $delta, (float) ($data['unit_cost'] ?? 0), $type === 'receipt');

            DB::table('inventory_movements')->insert([
                'company_id' => (int) ($request->attributes->get('company_id') ?? 0),
                'inventory_item_id' => $data['inventory_item_id'],
                'warehouse_id' => $data['warehouse_id'],
                'movement_type' => $type,
                'quantity' => $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? 0,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['moved' => true]);
        });
    }

    private function applyBalance(Request $request, int $itemId, int $warehouseId, float $deltaQty, float $unitCost, bool $repriceOnIncrease): void
    {
        $row = DB::table('inventory_stock_balances')
            ->where('inventory_item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (!$row) {
            $rowId = DB::table('inventory_stock_balances')->insertGetId([
                'company_id' => (int) ($request->attributes->get('company_id') ?? 0),
                'inventory_item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'quantity_on_hand' => 0,
                'quantity_reserved' => 0,
                'average_unit_cost' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('inventory_stock_balances')->where('id', $rowId)->first();
        }

        $newQty = (float) $row->quantity_on_hand + $deltaQty;
        if ($newQty < 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'quantity' => ['Insufficient stock for this movement.'],
            ]);
        }

        $newAvg = (float) $row->average_unit_cost;
        if ($repriceOnIncrease && $deltaQty > 0) {
            $existingQty = (float) $row->quantity_on_hand;
            $existingVal = $existingQty * (float) $row->average_unit_cost;
            $incomingVal = $deltaQty * $unitCost;
            $newAvg = ($existingQty + $deltaQty) > 0 ? (($existingVal + $incomingVal) / ($existingQty + $deltaQty)) : $unitCost;
        }

        DB::table('inventory_stock_balances')
            ->where('id', $row->id)
            ->update([
                'quantity_on_hand' => $newQty,
                'average_unit_cost' => $newAvg,
                'updated_at' => now(),
            ]);
    }
}