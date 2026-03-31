<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VendorController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        $q = Vendor::query();

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('tax_pin', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($tier = $request->string('risk_tier')->toString()) {
            $q->where('risk_tier', $tier);
        }

        if ($rag = $request->string('board_rag')->toString()) {
            $q->where('board_rag', $rag);
        }

        if ($request->boolean('overdue_only')) {
            $q->where('overdue_flag', true);
        }

        if ($category = $request->string('category')->toString()) {
            $q->where('category', $category);
        }

        return response()->json(
            $q->orderBy('name')->paginate($perPage)->withQueryString()
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $soon = Carbon::today()->addDays(30);

        $base = Vendor::query();

        $total = (clone $base)->count();
        $active = (clone $base)->where('status', 'active')->count();
        $suspended = (clone $base)->where('status', 'suspended')->count();
        $blacklisted = (clone $base)->where('status', 'blacklisted')->count();

        $highRisk = (clone $base)->whereIn('risk_tier', ['high', 'critical'])->count();
        $overdue = (clone $base)->where('overdue_flag', true)->count();

        $reviewsDue = (clone $base)
            ->whereNotNull('next_review_at')
            ->whereDate('next_review_at', '<=', $today)
            ->count();

        $contractsExpiring = (clone $base)
            ->whereNotNull('contract_end_at')
            ->whereBetween('contract_end_at', [$today, $soon])
            ->count();

        return response()->json([
            'total' => $total,
            'active' => $active,
            'suspended' => $suspended,
            'blacklisted' => $blacklisted,
            'high_risk' => $highRisk,
            'overdue' => $overdue,
            'reviews_due' => $reviewsDue,
            'contracts_expiring' => $contractsExpiring,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);

        $vendor = Vendor::create($data);

        return response()->json($vendor->fresh(), 201);
    }

    public function show(Vendor $vendor): JsonResponse
    {
        return response()->json($vendor);
    }

    public function update(Request $request, Vendor $vendor): JsonResponse
    {
        $data = $this->validated($request, true);

        $vendor->fill($data)->save();

        return response()->json($vendor->fresh());
    }

    public function destroy(Vendor $vendor): JsonResponse
    {
        $vendor->delete();

        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request, bool $updating): array
    {
        $base = [
            'code' => [$updating ? 'sometimes' : 'required', 'string', 'max:50'],
            'name' => [$updating ? 'sometimes' : 'required', 'string', 'max:255'],
            'tax_pin' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,suspended,blacklisted'],
            'meta' => ['nullable', 'array'],

            'category' => ['nullable', 'string', 'max:150'],
            'service_description' => ['nullable', 'string', 'max:500'],
            'risk_tier' => ['nullable', 'in:low,medium,high,critical'],
            'board_rag' => ['nullable', 'in:green,amber,red'],
            'business_owner' => ['nullable', 'string', 'max:255'],
            'vendor_manager' => ['nullable', 'string', 'max:255'],

            'handles_systems_data' => ['nullable', 'boolean'],
            'handles_personal_data' => ['nullable', 'boolean'],
            'cross_border' => ['nullable', 'boolean'],
            'systems_data_notes' => ['nullable', 'string'],

            'contract_start_at' => ['nullable', 'date'],
            'contract_end_at' => ['nullable', 'date', 'after_or_equal:contract_start_at'],
            'sla' => ['nullable', 'string', 'max:255'],
            'has_security_clauses' => ['nullable', 'boolean'],
            'last_due_diligence_at' => ['nullable', 'date'],
            'next_review_at' => ['nullable', 'date'],
            'incident_history' => ['nullable', 'string'],
            'exit_plan' => ['nullable', 'string'],

            'payment_terms' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'max:10'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:255'],
            'swift_code' => ['nullable', 'string', 'max:50'],
            'iban' => ['nullable', 'string', 'max:50'],

            'onboarding_status' => ['nullable', 'in:draft,invited,verified,approved,rejected'],
            'performance_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'incidents_count' => ['nullable', 'integer', 'min:0'],
            'overdue_flag' => ['nullable', 'boolean'],

            'contacts' => ['nullable', 'array'],
            'contacts.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
            'contacts.*.role' => ['nullable', 'string', 'max:100'],
            'contacts.*.is_primary' => ['nullable', 'boolean'],

            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['nullable', 'string', 'max:100'],
            'documents.*.ref' => ['nullable', 'string', 'max:255'],
            'documents.*.expiry_at' => ['nullable', 'date'],
            'documents.*.notes' => ['nullable', 'string'],

            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],

            'comments' => ['nullable', 'string'],
        ];

        return $request->validate($base);
    }
}