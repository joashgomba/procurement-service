<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Contract;
use App\Support\Numbers\DocumentNumber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class ContractController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        $q = Contract::query()->with('vendor');

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($vendorId = $request->integer('vendor_id')) {
            $q->where('vendor_id', $vendorId);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('title', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhere('contract_type', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('expiring_soon')) {
            $today = Carbon::today();
            $soon = Carbon::today()->addDays(60);
            $q->whereNotNull('end_date')->whereBetween('end_date', [$today, $soon]);
        }

        return response()->json($q->latest('id')->paginate($perPage)->withQueryString());
    }

    public function summary(): JsonResponse
    {
        $today = Carbon::today();
        $soon = Carbon::today()->addDays(60);

        return response()->json([
            'total' => Contract::query()->count(),
            'active' => Contract::query()->where('status', 'active')->count(),
            'draft' => Contract::query()->where('status', 'draft')->count(),
            'expired' => Contract::query()->where('status', 'expired')->count(),
            'terminated' => Contract::query()->where('status', 'terminated')->count(),
            'expiring_soon' => Contract::query()
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$today, $soon])
                ->count(),
            'auto_renew' => Contract::query()->where('auto_renew', true)->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);
        $data['number'] = DocumentNumber::make('CTR');
        $data['amount_remaining'] = max(0, (float) ($data['contract_value'] ?? 0) - (float) ($data['amount_paid'] ?? 0));

        $contract = Contract::create($data);

        return response()->json($contract->load('vendor'), 201);
    }

    public function show(Contract $contract): JsonResponse
    {
        return response()->json($contract->load('vendor'));
    }

    public function update(Request $request, Contract $contract): JsonResponse
    {
        $data = $this->validated($request, true);

        $nextValue = array_key_exists('contract_value', $data) ? (float) $data['contract_value'] : (float) $contract->contract_value;
        $paidValue = array_key_exists('amount_paid', $data) ? (float) $data['amount_paid'] : (float) $contract->amount_paid;
        $data['amount_remaining'] = max(0, $nextValue - $paidValue);

        $contract->fill($data)->save();

        return response()->json($contract->fresh()->load('vendor'));
    }

    public function uploadDocument(Request $request, Contract $contract): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $file = $data['file'];
        $path = $file->store('contract_documents', 'public');

        $docs = $contract->supporting_documents ?? [];
        $docs[] = [
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'notes' => $data['notes'] ?? null,
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_at' => now()->toDateTimeString(),
        ];

        if ($data['type'] === 'signed_contract') {
            $contract->signed_contract_path = $path;
        }

        $contract->supporting_documents = $docs;
        $contract->save();

        return response()->json(['uploaded' => true, 'path' => $path, 'documents' => $contract->supporting_documents], 201);
    }

    public function destroy(Contract $contract): JsonResponse
    {
        $contract->delete();
        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request, bool $updating): array
    {
        return $request->validate([
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'title' => [$updating ? 'sometimes' : 'required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contract_type' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'signed_date' => ['nullable', 'date'],
            'contract_value' => [$updating ? 'nullable' : 'required', 'numeric', 'min:0'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'in:draft,active,expired,terminated'],
            'summary' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'auto_renew' => ['nullable', 'boolean'],
            'renewal_term_months' => ['nullable', 'integer', 'min:1'],
            'renewal_notice_days' => ['nullable', 'integer', 'min:0'],
            'next_renewal_date' => ['nullable', 'date'],
            'expiry_alert_date' => ['nullable', 'date'],
            'owner' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'counterparty_reference' => ['nullable', 'string', 'max:255'],
            'signed_contract_path' => ['nullable', 'string', 'max:255'],
            'supporting_documents' => ['nullable', 'array'],
            'milestones' => ['nullable', 'array'],
            'milestones.*.title' => ['nullable', 'string', 'max:255'],
            'milestones.*.date' => ['nullable', 'date'],
            'milestones.*.amount' => ['nullable', 'numeric', 'min:0'],
            'milestones.*.notes' => ['nullable', 'string'],
            'milestones.*.status' => ['nullable', 'string', 'max:50'],
            'clauses' => ['nullable', 'array'],
            'terms' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
        ]);
    }
}