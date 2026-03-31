<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Bid;
use App\Models\BidItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BidController
{
    public function index(Request $request): JsonResponse
    {
        $q = Bid::query()->with(['vendor','rfq'])->withCount('items');

        if ($rfqId = $request->integer('rfq_id')) {
            $q->where('rfq_id', $rfqId);
        }

        return response()->json($q->latest('id')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rfq_id' => ['required','integer','exists:rfqs,id'],
            'vendor_id' => ['required','integer','exists:vendors,id'],
            'status' => ['nullable','in:submitted,withdrawn,under_review,shortlisted,rejected,awarded'],
            'commercial' => ['nullable','array'],
            'meta' => ['nullable','array'],
            'items' => ['required','array','min:1'],
            'items.*.item_name' => ['required','string','max:255'],
            'items.*.quantity' => ['required','numeric','min:0.0001'],
            'items.*.unit_price' => ['required','numeric','min:0'],
            'items.*.delivery_lead_time' => ['nullable','string','max:100'],
        ]);

        return DB::transaction(function () use ($data) {
            $items = $data['items'];
            unset($data['items']);

            $bid = Bid::create($data);

            $total = 0.0;
            foreach ($items as $it) {
                $lineTotal = (float) $it['quantity'] * (float) $it['unit_price'];
                $total += $lineTotal;

                BidItem::create([
                    'company_id' => $bid->company_id,
                    'bid_id' => $bid->id,
                    'item_name' => $it['item_name'],
                    'quantity' => $it['quantity'],
                    'unit_price' => $it['unit_price'],
                    'line_total' => $lineTotal,
                    'delivery_lead_time' => $it['delivery_lead_time'] ?? null,
                ]);
            }

            $bid->total_amount = $total;
            $bid->save();

            return response()->json($bid->load(['items','vendor','rfq']), 201);
        });
    }

    public function show(Bid $bid): JsonResponse
    {
        return response()->json($bid->load(['items','vendor','rfq']));
    }

    public function update(Request $request, Bid $bid): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable','in:submitted,withdrawn,under_review,shortlisted,rejected,awarded'],
            'commercial' => ['nullable','array'],
            'meta' => ['nullable','array'],
            'items' => ['nullable','array','min:1'],
            'items.*.item_name' => ['required_with:items','string','max:255'],
            'items.*.quantity' => ['required_with:items','numeric','min:0.0001'],
            'items.*.unit_price' => ['required_with:items','numeric','min:0'],
            'items.*.delivery_lead_time' => ['nullable','string','max:100'],
        ]);

        return DB::transaction(function () use ($data, $bid) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $bid->fill($data)->save();

            if (is_array($items)) {
                $bid->items()->delete();
                $total = 0.0;

                foreach ($items as $it) {
                    $lineTotal = (float) $it['quantity'] * (float) $it['unit_price'];
                    $total += $lineTotal;

                    BidItem::create([
                        'company_id' => $bid->company_id,
                        'bid_id' => $bid->id,
                        'item_name' => $it['item_name'],
                        'quantity' => $it['quantity'],
                        'unit_price' => $it['unit_price'],
                        'line_total' => $lineTotal,
                        'delivery_lead_time' => $it['delivery_lead_time'] ?? null,
                    ]);
                }

                $bid->total_amount = $total;
                $bid->save();
            }

            return response()->json($bid->load(['items','vendor','rfq']));
        });
    }
}
