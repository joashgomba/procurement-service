<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Support\Numbers\DocumentNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class GoodsReceiptController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $q = GoodsReceipt::query()
            ->with('purchaseOrder.vendor')
            ->withCount('items');

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($inspection = $request->string('inspection_status')->toString()) {
            $q->where('inspection_status', $inspection);
        }

        if ($poId = $request->integer('purchase_order_id')) {
            $q->where('purchase_order_id', $poId);
        }

        if ($warehouse = $request->string('warehouse')->toString()) {
            $q->where('warehouse', $warehouse);
        }

        if ($from = $request->string('from')->toString()) {
            $q->whereDate('receipt_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $q->whereDate('receipt_date', '<=', $to);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('number', 'like', "%{$search}%")
                  ->orWhere('delivery_note_number', 'like', "%{$search}%");
            });
        }

        return response()->json($q->latest('id')->paginate($perPage)->withQueryString());
    }

    public function summary(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $base = DB::table('goods_receipts')->where('company_id', $companyId);

        $pending = (int) (clone $base)->where('inspection_status', 'pending')->count();
        $inInspection = (int) (clone $base)->where('inspection_status', 'in_inspection')->count();
        $rejectedOrPartial = (int) (clone $base)->whereIn('inspection_status', ['rejected','partial','failed'])->count();
        $readyForPayment = (int) (clone $base)->where('ready_for_payment', true)->count();

        return response()->json([
            'pending_receipts' => $pending,
            'in_inspection' => $inInspection,
            'rejected_partial' => $rejectedOrPartial,
            'ready_for_payment' => $readyForPayment,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'purchase_order_id' => ['required','integer','exists:purchase_orders,id'],
            'receipt_date' => ['nullable','date'],
            'delivery_date' => ['nullable','date'],
            'status' => ['nullable','in:received,qc_pending,qc_passed,qc_failed,returned'],
            'inspection_status' => ['nullable','in:pending,in_inspection,passed,failed,partial,rejected'],
            'warehouse' => ['nullable','string','max:120'],
            'delivery_note_number' => ['nullable','string','max:120'],
            'delivery_note_file' => ['nullable','file','max:20480'],
            'notes' => ['nullable','string'],
            'qc_checklist' => ['nullable','array'],
            'meta' => ['nullable','array'],

            'items' => ['required','array','min:1'],
            'items.*.purchase_order_item_id' => ['nullable','integer'],
            'items.*.item_name' => ['required','string','max:255'],
            'items.*.uom' => ['nullable','string','max:50'],
            'items.*.ordered_qty' => ['nullable','numeric','min:0'],
            'items.*.received_qty' => ['required','numeric','min:0'],
            'items.*.accepted_qty' => ['nullable','numeric','min:0'],
            'items.*.rejected_qty' => ['nullable','numeric','min:0'],
            'items.*.unit_price' => ['nullable','numeric','min:0'],
            'items.*.qc_notes' => ['nullable','string'],
            'items.*.qc_checklist' => ['nullable','array'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $items = $data['items'];
            unset($data['items']);

            // delivery note upload
            if ($request->hasFile('delivery_note_file')) {
                $path = $request->file('delivery_note_file')->store('delivery_notes', 'public');
                $data['delivery_note_path'] = $path;
            }

            $data['number'] = DocumentNumber::make('GRN');
            $data['inspection_status'] = $data['inspection_status'] ?? 'pending';
            $data['ready_for_payment'] = false;

            $grn = GoodsReceipt::create($data);

            $lineTotal = 0.0;
            foreach ($items as $it) {
                $received = (float) $it['received_qty'];
                $unit = (float) ($it['unit_price'] ?? 0);
                $lt = $received * $unit;
                $lineTotal += $lt;

                GoodsReceiptItem::create([
                    'company_id' => $grn->company_id,
                    'goods_receipt_id' => $grn->id,
                    'purchase_order_item_id' => $it['purchase_order_item_id'] ?? null,
                    'item_name' => $it['item_name'],
                    'uom' => $it['uom'] ?? null,
                    'ordered_qty' => $it['ordered_qty'] ?? 0,
                    'unit_price' => $unit,
                    'line_total' => $lt,
                    'received_qty' => $received,
                    'accepted_qty' => $it['accepted_qty'] ?? 0,
                    'rejected_qty' => $it['rejected_qty'] ?? 0,
                    'qc_notes' => $it['qc_notes'] ?? null,
                    'qc_checklist' => $it['qc_checklist'] ?? null,
                ]);
            }

            // Update PO received qty (match by PO item id if present, else by item name)
            $po = PurchaseOrder::with('items')->find($grn->purchase_order_id);
            $grn->load('items');

            foreach ($grn->items as $rIt) {
                $poItem = null;

                if ($rIt->purchase_order_item_id) {
                    $poItem = $po->items->firstWhere('id', $rIt->purchase_order_item_id);
                }
                if (!$poItem) {
                    $poItem = $po->items->firstWhere('item_name', $rIt->item_name);
                }

                if ($poItem) {
                    $poItem->received_qty = (float) $poItem->received_qty + (float) $rIt->received_qty;
                    $poItem->save();
                }
            }

            $po->status = $po->items->every(fn ($i) => (float) $i->received_qty >= (float) $i->quantity)
                ? 'received'
                : 'partially_received';
            $po->save();

            return response()->json($grn->load(['items','purchaseOrder.vendor']), 201);
        });
    }

    public function show(GoodsReceipt $goods_receipt): JsonResponse
    {
        return response()->json($goods_receipt->load(['items','purchaseOrder.vendor']));
    }

    public function update(Request $request, GoodsReceipt $goods_receipt): JsonResponse
    {
        $data = $request->validate([
            'receipt_date' => ['nullable','date'],
            'delivery_date' => ['nullable','date'],
            'status' => ['nullable','in:received,qc_pending,qc_passed,qc_failed,returned'],
            'inspection_status' => ['nullable','in:pending,in_inspection,passed,failed,partial,rejected'],
            'warehouse' => ['nullable','string','max:120'],
            'delivery_note_number' => ['nullable','string','max:120'],
            'delivery_note_file' => ['nullable','file','max:20480'],
            'notes' => ['nullable','string'],
            'qc_checklist' => ['nullable','array'],
            'meta' => ['nullable','array'],
            'ready_for_payment' => ['nullable','boolean'],
        ]);

        if ($request->hasFile('delivery_note_file')) {
            $path = $request->file('delivery_note_file')->store('delivery_notes', 'public');
            $data['delivery_note_path'] = $path;
        }

        $goods_receipt->fill($data)->save();

        return response()->json($goods_receipt->fresh()->load(['items','purchaseOrder.vendor']));
    }


    public function pdf(GoodsReceipt $goods_receipt)
    {
        if (!app()->bound('dompdf.wrapper')) {
            return response()->json([
                'message' => 'PDF engine not installed. Install barryvdh/laravel-dompdf and retry.',
            ], 501);
        }

        $grn = $goods_receipt->load(['items', 'purchaseOrder.vendor']);
        $html = view('pdf.goods_receipt', ['grn' => $grn])->render();
        $pdf = app('dompdf.wrapper')->loadHTML($html)->setPaper('A4');

        return $pdf->download($grn->number . '.pdf');
    }

    public function destroy(GoodsReceipt $goods_receipt): JsonResponse
    {
        $goods_receipt->delete();
        return response()->json(['deleted' => true]);
    }
}