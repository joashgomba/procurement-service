<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WarehouseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        $q = Warehouse::query();

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('manager', 'like', "%{$search}%");
            });
        }

        return response()->json($q->orderBy('name')->paginate($perPage)->withQueryString());
    }

    public function summary(): JsonResponse
    {
        $base = Warehouse::query();

        $stockQty = DB::table('inventory_stock_balances')->sum('quantity_on_hand');
        $reservedQty = DB::table('inventory_stock_balances')->sum('quantity_reserved');
        $lowStockItems = DB::table('inventory_stock_balances as b')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->whereColumn('b.quantity_on_hand', '<=', 'i.reorder_level')
            ->count();

        return response()->json([
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('status', 'active')->count(),
            'inactive' => (clone $base)->where('status', 'inactive')->count(),
            'temperature_controlled' => (clone $base)->where('temperature_controlled', true)->count(),
            'stock_qty' => (float) $stockQty,
            'reserved_qty' => (float) $reservedQty,
            'low_stock_items' => (int) $lowStockItems,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);
        $wh = Warehouse::create($data);

        return response()->json($wh, 201);
    }

    public function show(Warehouse $warehouse): JsonResponse
    {
        $balances = DB::table('inventory_stock_balances as b')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.warehouse_id', $warehouse->id)
            ->select([
                'b.id',
                'i.sku',
                'i.name',
                'i.uom',
                'b.quantity_on_hand',
                'b.quantity_reserved',
                'b.average_unit_cost',
            ])
            ->orderBy('i.name')
            ->limit(100)
            ->get();

        return response()->json(
            $warehouse->setAttribute('stock_balances', $balances)
        );
    }

    public function update(Request $request, Warehouse $warehouse): JsonResponse
    {
        $data = $this->validated($request, true);
        $warehouse->fill($data)->save();

        return response()->json($warehouse->fresh());
    }

    public function destroy(Warehouse $warehouse): JsonResponse
    {
        $warehouse->delete();
        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request, bool $updating): array
    {
        return $request->validate([
            'code' => [$updating ? 'sometimes' : 'required', 'string', 'max:50'],
            'name' => [$updating ? 'sometimes' : 'required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'manager' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive,maintenance'],
            'warehouse_type' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'capacity_units' => ['nullable', 'numeric', 'min:0'],
            'temperature_controlled' => ['nullable', 'boolean'],
            'allow_negative_stock' => ['nullable', 'boolean'],
            'zones' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
        ]);
    }
}