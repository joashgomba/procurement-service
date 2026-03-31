<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Payment;
use App\Support\Numbers\DocumentNumber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        $q = Payment::query()->with(['vendor', 'purchaseOrder']);

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($approvalStatus = $request->string('approval_status')->toString()) {
            $q->where('approval_status', $approvalStatus);
        }

        if ($integrationStatus = $request->string('integration_status')->toString()) {
            $q->where('integration_status', $integrationStatus);
        }

        if ($vendorId = $request->integer('vendor_id')) {
            $q->where('vendor_id', $vendorId);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('number', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('beneficiary_name', 'like', "%{$search}%")
                    ->orWhereHas('vendor', function ($vq) use ($search) {
                        $vq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->boolean('overdue_only')) {
            $q->whereNotNull('due_date')
                ->whereDate('due_date', '<', Carbon::today())
                ->whereColumn('paid_amount', '<', 'net_amount');
        }

        return response()->json(
            $q->latest('id')->paginate($perPage)->withQueryString()
        );
    }

    public function summary(): JsonResponse
    {
        $today = Carbon::today();

        $base = Payment::query();

        $invoiceAmount = (float) (clone $base)->sum('invoice_amount');
        $netAmount = (float) (clone $base)->sum('net_amount');
        $paidAmount = (float) (clone $base)->sum('paid_amount');
        $balanceAmount = (float) (clone $base)->sum('balance_amount');

        $overdue = (clone $base)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->whereColumn('paid_amount', '<', 'net_amount')
            ->count();

        return response()->json([
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->where('status', 'pending')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'paid' => (clone $base)->where('status', 'paid')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
            'invoice_amount' => $invoiceAmount,
            'net_amount' => $netAmount,
            'paid_amount' => $paidAmount,
            'balance_amount' => $balanceAmount,
            'overdue' => $overdue,
            'failed_pushes' => (clone $base)->where('integration_status', 'failed')->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);

        $data['number'] = DocumentNumber::make('PAY');
        $data['requested_by'] = $request->attributes->get('user_id');
        $this->computeAmounts($data);

        $payment = Payment::create($data);

        return response()->json($payment->load(['vendor', 'purchaseOrder']), 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        return response()->json($payment->load(['vendor', 'purchaseOrder']));
    }

    public function update(Request $request, Payment $payment): JsonResponse
    {
        $data = $this->validated($request, true);

        if (($data['approval_status'] ?? null) === 'approved' && !$payment->approved_at) {
            $data['approved_at'] = now();
            $data['approved_by'] = $request->attributes->get('user_id');
        }

        $merged = array_merge($payment->toArray(), $data);
        $this->computeAmounts($merged);

        $payment->fill(array_merge($data, [
            'net_amount' => $merged['net_amount'],
            'balance_amount' => $merged['balance_amount'],
        ]))->save();

        return response()->json($payment->fresh()->load(['vendor', 'purchaseOrder']));
    }

    public function uploadDocument(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $file = $data['file'];
        $path = $file->store('payment_documents', 'public');

        $docs = $payment->documents ?? [];
        $docs[] = [
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'notes' => $data['notes'] ?? null,
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_at' => now()->toDateTimeString(),
        ];

        $payment->documents = $docs;
        $payment->save();

        return response()->json(['uploaded' => true, 'documents' => $payment->documents], 201);
    }

    public function pushToFms(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate([
            'external_system' => ['required', 'string', 'max:50'],
            'payload' => ['nullable', 'array'],
        ]);

        $payload = $data['payload'] ?? [
            'number' => $payment->number,
            'invoice_number' => $payment->invoice_number,
            'vendor_id' => $payment->vendor_id,
            'purchase_order_id' => $payment->purchase_order_id,
            'currency' => $payment->currency,
            'net_amount' => $payment->net_amount,
            'due_date' => optional($payment->due_date)->toDateString(),
            'beneficiary_name' => $payment->beneficiary_name,
            'beneficiary_account' => $payment->beneficiary_account,
        ];

        $payment->external_system = $data['external_system'];
        $payment->integration_status = 'queued';
        $payment->integration_payload = $payload;
        $payment->integration_error = null;
        $payment->save();

        // Queue/integration hook point.
        $payment->integration_status = 'pushed';
        $payment->integration_reference = 'SIM-' . $payment->number;
        $payment->pushed_at = now();
        $payment->save();

        return response()->json([
            'pushed' => true,
            'integration_status' => $payment->integration_status,
            'integration_reference' => $payment->integration_reference,
        ]);
    }

    public function destroy(Payment $payment): JsonResponse
    {
        $payment->delete();
        return response()->json(['deleted' => true]);
    }

    private function computeAmounts(array &$data): void
    {
        $invoice = (float) ($data['invoice_amount'] ?? 0);
        $tax = (float) ($data['tax_amount'] ?? 0);
        $wht = (float) ($data['withholding_tax_amount'] ?? 0);
        $discount = (float) ($data['discount_amount'] ?? 0);
        $paid = (float) ($data['paid_amount'] ?? 0);

        $net = max(0, $invoice + $tax - $wht - $discount);
        $balance = max(0, $net - $paid);

        $data['net_amount'] = $net;
        $data['balance_amount'] = $balance;
    }

    private function validated(Request $request, bool $updating): array
    {
        return $request->validate([
            'vendor_id' => [$updating ? 'sometimes' : 'required', 'integer', 'exists:vendors,id'],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],

            'invoice_number' => ['nullable', 'string', 'max:100'],
            'payment_type' => ['nullable', 'in:invoice,advance,reimbursement,retention,direct_payment'],
            'payment_method' => ['nullable', 'in:bank_transfer,cheque,cash,mobile_money,card,fms_push'],
            'beneficiary_name' => ['nullable', 'string', 'max:255'],
            'beneficiary_account' => ['nullable', 'string', 'max:255'],
            'beneficiary_bank' => ['nullable', 'string', 'max:255'],
            'beneficiary_bank_branch' => ['nullable', 'string', 'max:255'],

            'status' => ['nullable', 'in:pending,approved,paid,rejected,processing,partially_paid,cancelled'],
            'approval_status' => ['nullable', 'in:draft,submitted,under_review,approved,rejected'],
            'matching_status' => ['nullable', 'in:unmatched,po_matched,grn_matched,exception'],

            'invoice_date' => ['nullable', 'date'],
            'invoice_received_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'payment_date' => ['nullable', 'date'],

            'invoice_amount' => [$updating ? 'nullable' : 'required', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'withholding_tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],

            'external_system' => ['nullable', 'string', 'max:50'],
            'integration_status' => ['nullable', 'in:not_pushed,queued,pushed,failed,synced'],
            'integration_reference' => ['nullable', 'string', 'max:100'],
            'integration_payload' => ['nullable', 'array'],
            'integration_error' => ['nullable', 'string'],

            'documents' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
            'meta' => ['nullable', 'array'],
        ]);
    }
}
