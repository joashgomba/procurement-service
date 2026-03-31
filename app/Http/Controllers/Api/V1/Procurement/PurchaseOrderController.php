<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Bid;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Support\Numbers\DocumentNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PurchaseOrderController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $q = PurchaseOrder::query()->with('vendor')->withCount('items');

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($approval = $request->string('approval_status')->toString()) {
            $q->where('approval_status', $approval);
        }

        if ($vendorId = $request->integer('vendor_id')) {
            $q->where('vendor_id', $vendorId);
        }

        if ($rfqId = $request->integer('rfq_id')) {
            $q->where('rfq_id', $rfqId);
        }

        if ($bidId = $request->integer('bid_id')) {
            $q->where('bid_id', $bidId);
        }

        if ($from = $request->string('from')->toString()) {
            $q->whereDate('issue_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $q->whereDate('issue_date', '<=', $to);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('number', 'like', "%{$search}%")
                  ->orWhereHas('vendor', fn ($vv) => $vv->where('name', 'like', "%{$search}%"));
            });
        }

        return response()->json(
            $q->latest('id')->paginate($perPage)->withQueryString()
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $year = (int) $request->integer('year', (int) now()->format('Y'));

        $base = DB::table('purchase_orders')->where('company_id', $companyId);

        $total = (int) (clone $base)->count();
        $pendingApproval = (int) (clone $base)->where('approval_status', 'pending')->count();
        $partial = (int) (clone $base)->where('status', 'partially_received')->count();

        $ytdValue = (float) (clone $base)
            ->whereYear('issue_date', $year)
            ->sum('grand_total');

        return response()->json([
            'total_pos' => $total,
            'pending_approval' => $pendingApproval,
            'partially_received' => $partial,
            'total_value_ytd' => round($ytdValue, 2),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required','integer','exists:vendors,id'],
            'rfq_id' => ['nullable','integer','exists:rfqs,id'],
            'bid_id' => ['nullable','integer','exists:bids,id'],

            'status' => ['nullable','in:draft,issued,acknowledged,partially_received,received,closed,cancelled'],
            'approval_status' => ['nullable','in:draft,pending,approved,rejected'],

            'issue_date' => ['nullable','date'],
            'expected_delivery_date' => ['nullable','date'],
            'delivery_address' => ['nullable','string'],
            'billing_address' => ['nullable','string'],
            'incoterms' => ['nullable','string','max:30'],
            'payment_terms' => ['nullable','string','max:120'],
            'lead_time_days' => ['nullable','integer','min:0'],

            'currency' => ['nullable','string','max:10'],
            'terms' => ['nullable','array'],
            'meta' => ['nullable','array'],

            'tax_amount' => ['nullable','numeric','min:0'],
            'discount_amount' => ['nullable','numeric','min:0'],

            'items' => ['nullable','array','min:1'],
            'items.*.item_code' => ['nullable','string','max:80'],
            'items.*.item_name' => ['required_with:items','string','max:255'],
            'items.*.specification' => ['nullable','string'],
            'items.*.uom' => ['nullable','string','max:50'],
            'items.*.quantity' => ['required_with:items','numeric','min:0.0001'],
            'items.*.unit_price' => ['required_with:items','numeric','min:0'],
            'items.*.tax_rate' => ['nullable','numeric','min:0'],
            'items.*.meta' => ['nullable','array'],
        ]);

        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $po = PurchaseOrder::create(array_merge($data, [
                'number' => DocumentNumber::make('PO'),
            ]));

            // If bid selected and items not provided -> auto-pull bid items
            if ($po->bid_id && !$items) {
                $bid = Bid::with('items')->find($po->bid_id);
                $items = $bid?->items?->map(fn ($i) => [
                    'item_code' => $i->item_code ?? null,
                    'item_name' => $i->item_name,
                    'specification' => $i->specification ?? null,
                    'uom' => $i->uom ?? null,
                    'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price,
                    'tax_rate' => 0,
                ])->toArray();
            }

            $total = 0.0;
            $taxTotal = 0.0;

            if (is_array($items)) {
                foreach ($items as $it) {
                    $qty = (float) $it['quantity'];
                    $price = (float) $it['unit_price'];
                    $lineTotal = $qty * $price;

                    $taxRate = (float) ($it['tax_rate'] ?? 0);
                    $lineTax = ($taxRate > 0) ? ($lineTotal * ($taxRate / 100.0)) : 0.0;

                    $total += $lineTotal;
                    $taxTotal += $lineTax;

                    PurchaseOrderItem::create([
                        'company_id' => $po->company_id,
                        'purchase_order_id' => $po->id,
                        'item_code' => $it['item_code'] ?? null,
                        'item_name' => $it['item_name'],
                        'specification' => $it['specification'] ?? null,
                        'uom' => $it['uom'] ?? null,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $lineTax,
                        'meta' => $it['meta'] ?? null,
                    ]);
                }
            }

            $po->total_amount = $total;
            $po->tax_amount = (float) ($po->tax_amount ?? 0) ?: $taxTotal;
            $po->discount_amount = (float) ($po->discount_amount ?? 0);
            $po->grand_total = ($po->total_amount + $po->tax_amount) - $po->discount_amount;
            $po->save();

            return response()->json($po->load(['items','vendor']), 201);
        });
    }

    public function show(PurchaseOrder $purchase_order): JsonResponse
    {
        $docs = DB::table('purchase_order_documents')->where('purchase_order_id', $purchase_order->id)->get();
        return response()->json($purchase_order->load(['items','vendor'])->setAttribute('documents', $docs));
    }

    public function update(Request $request, PurchaseOrder $purchase_order): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['sometimes','required','integer','exists:vendors,id'],
            'rfq_id' => ['nullable','integer','exists:rfqs,id'],
            'bid_id' => ['nullable','integer','exists:bids,id'],

            'status' => ['nullable','in:draft,issued,acknowledged,partially_received,received,closed,cancelled'],
            'approval_status' => ['nullable','in:draft,pending,approved,rejected'],

            'issue_date' => ['nullable','date'],
            'expected_delivery_date' => ['nullable','date'],
            'delivery_address' => ['nullable','string'],
            'billing_address' => ['nullable','string'],
            'incoterms' => ['nullable','string','max:30'],
            'payment_terms' => ['nullable','string','max:120'],
            'lead_time_days' => ['nullable','integer','min:0'],

            'currency' => ['nullable','string','max:10'],
            'terms' => ['nullable','array'],
            'meta' => ['nullable','array'],

            'tax_amount' => ['nullable','numeric','min:0'],
            'discount_amount' => ['nullable','numeric','min:0'],

            'items' => ['nullable','array','min:1'],
            'items.*.item_code' => ['nullable','string','max:80'],
            'items.*.item_name' => ['required_with:items','string','max:255'],
            'items.*.specification' => ['nullable','string'],
            'items.*.uom' => ['nullable','string','max:50'],
            'items.*.quantity' => ['required_with:items','numeric','min:0.0001'],
            'items.*.unit_price' => ['required_with:items','numeric','min:0'],
            'items.*.tax_rate' => ['nullable','numeric','min:0'],
            'items.*.meta' => ['nullable','array'],
        ]);

        return DB::transaction(function () use ($data, $purchase_order) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            $purchase_order->fill($data)->save();

            if (is_array($items)) {
                $purchase_order->items()->delete();
                $total = 0.0;
                $taxTotal = 0.0;

                foreach ($items as $it) {
                    $qty = (float) $it['quantity'];
                    $price = (float) $it['unit_price'];
                    $lineTotal = $qty * $price;

                    $taxRate = (float) ($it['tax_rate'] ?? 0);
                    $lineTax = ($taxRate > 0) ? ($lineTotal * ($taxRate / 100.0)) : 0.0;

                    $total += $lineTotal;
                    $taxTotal += $lineTax;

                    PurchaseOrderItem::create([
                        'company_id' => $purchase_order->company_id,
                        'purchase_order_id' => $purchase_order->id,
                        'item_code' => $it['item_code'] ?? null,
                        'item_name' => $it['item_name'],
                        'specification' => $it['specification'] ?? null,
                        'uom' => $it['uom'] ?? null,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $lineTax,
                        'meta' => $it['meta'] ?? null,
                    ]);
                }

                $purchase_order->total_amount = $total;
                $purchase_order->tax_amount = (float) ($purchase_order->tax_amount ?? 0) ?: $taxTotal;
                $purchase_order->discount_amount = (float) ($purchase_order->discount_amount ?? 0);
                $purchase_order->grand_total = ($purchase_order->total_amount + $purchase_order->tax_amount) - $purchase_order->discount_amount;
                $purchase_order->save();
            }

            return response()->json($purchase_order->load(['items','vendor']));
        });
    }

    public function uploadDocument(Request $request, PurchaseOrder $purchase_order): JsonResponse
    {
        $data = $request->validate([
            'type' => ['nullable','string','max:50'],
            'title' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'file' => ['required','file','max:20480'],
        ]);

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $file = $data['file'];
        $path = $file->store('purchase_order_docs', 'public');

        DB::table('purchase_order_documents')->insert([
            'company_id' => $companyId,
            'purchase_order_id' => $purchase_order->id,
            'type' => $data['type'] ?? 'attachment',
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $userId ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['uploaded' => true, 'path' => $path], 201);
    }

    public function pdf(PurchaseOrder $purchase_order)
    {
        // Enterprise: use dompdf if installed; otherwise return clear message
        if (!function_exists('app') || !app()->bound('dompdf.wrapper')) {
            return response()->json([
                'message' => 'PDF engine not installed. Install barryvdh/laravel-dompdf and retry.',
            ], 501);
        }

        $po = $purchase_order->load(['items','vendor']);

        $html = view('pdf.purchase_order', ['po' => $po])->render();
        $pdf = app('dompdf.wrapper')->loadHTML($html)->setPaper('A4');

        return $pdf->download($po->number . '.pdf');
    }

    public function destroy(PurchaseOrder $purchase_order): JsonResponse
    {
        $purchase_order->delete();
        return response()->json(['deleted' => true]);
    }
}