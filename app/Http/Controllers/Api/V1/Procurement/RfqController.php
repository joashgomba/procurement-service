<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\Requisition;
use App\Support\Numbers\DocumentNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class RfqController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        $q = Rfq::query()->withCount(['items', 'bids']);

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $q->latest('id')
            ->paginate($perPage)
            ->withQueryString()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'requisition_id' => ['nullable','integer','exists:requisitions,id'],
            'title' => ['required','string','max:255'],
            'issue_date' => ['nullable','date'],
            'closing_date' => ['nullable','date','after_or_equal:issue_date'],
            'status' => ['nullable','in:draft,published,closed,evaluated,awarded,cancelled'],
            'currency' => ['nullable','string','max:10'],
            'notes' => ['nullable','string'],
            'meta' => ['nullable','array'],
            'items' => ['nullable','array'],
            'items.*.item_code' => ['nullable','string','max:100'],
            'items.*.item_name' => ['required_with:items','string','max:255'],
            'items.*.uom' => ['nullable','string','max:50'],
            'items.*.quantity' => ['required_with:items','numeric','min:0.0001'],
            'items.*.specification' => ['nullable','string'],
        ]);

        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $rfq = Rfq::create(array_merge($data, ['number' => DocumentNumber::make('RFQ')]));

            if ($rfq->requisition_id && !$items) {
                $req = Requisition::with('items')->find($rfq->requisition_id);
                $items = $req?->items?->map(fn ($i) => [
                    'item_code' => $i->item_code,
                    'item_name' => $i->item_name,
                    'uom' => $i->uom,
                    'quantity' => $i->quantity,
                    'specification' => $i->specification,
                ])->toArray();
            }

            if (is_array($items)) {
                foreach ($items as $it) {
                    RfqItem::create([
                        'company_id' => $rfq->company_id,
                        'rfq_id' => $rfq->id,
                        'item_code' => $it['item_code'] ?? null,
                        'item_name' => $it['item_name'],
                        'uom' => $it['uom'] ?? null,
                        'quantity' => $it['quantity'],
                        'specification' => $it['specification'] ?? null,
                    ]);
                }
            }

            return response()->json($rfq->load('items'), 201);
        });
    }

    public function show(Rfq $rfq): JsonResponse
    {

        return response()->json(
            $rfq->load(['items','bids.vendor'])
                ->setAttribute('documents', DB::table('rfq_documents')->where('rfq_id',$rfq->id)->get())
                ->setAttribute('questions', DB::table('rfq_questions')->where('rfq_id',$rfq->id)->orderBy('sort_order')->get())
                ->setAttribute('criteria', DB::table('rfq_evaluation_criteria')->where('rfq_id',$rfq->id)->orderBy('sort_order')->get())
        );
    }

    public function update(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes','required','string','max:255'],
            'issue_date' => ['nullable','date'],
            'closing_date' => ['nullable','date','after_or_equal:issue_date'],
            'status' => ['nullable','in:draft,published,closed,evaluated,awarded,cancelled'],
            'currency' => ['nullable','string','max:10'],
            'notes' => ['nullable','string'],
            'meta' => ['nullable','array'],
            'items' => ['nullable','array'],
            'items.*.item_code' => ['nullable','string','max:100'],
            'items.*.item_name' => ['required_with:items','string','max:255'],
            'items.*.uom' => ['nullable','string','max:50'],
            'items.*.quantity' => ['required_with:items','numeric','min:0.0001'],
            'items.*.specification' => ['nullable','string'],
        ]);

        return DB::transaction(function () use ($data, $rfq) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $rfq->fill($data)->save();

            if (is_array($items)) {
                $rfq->items()->delete();
                foreach ($items as $it) {
                    RfqItem::create([
                        'company_id' => $rfq->company_id,
                        'rfq_id' => $rfq->id,
                        'item_code' => $it['item_code'] ?? null,
                        'item_name' => $it['item_name'],
                        'uom' => $it['uom'] ?? null,
                        'quantity' => $it['quantity'],
                        'specification' => $it['specification'] ?? null,
                    ]);
                }
            }

            return response()->json($rfq->load('items'));
        });
    }

    public function destroy(Rfq $rfq): JsonResponse
    {
        $rfq->delete();
        return response()->json(['deleted' => true]);
    }
}
