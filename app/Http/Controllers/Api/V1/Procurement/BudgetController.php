<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Budget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BudgetController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 50);
        if ($perPage < 1) $perPage = 50;
        if ($perPage > 100) $perPage = 100;

        $q = Budget::query();

        if ($fy = $request->string('fiscal_year')->toString()) {
            $q->where('fiscal_year', $fy);
        }

        if ($dept = $request->string('department')->toString()) {
            $q->where('department', $dept);
        }

        if ($cc = $request->string('cost_center')->toString()) {
            $q->where('cost_center', $cc);
        }

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        if ($search = $request->string('q')->toString()) {
            $q->where(function ($w) use ($search) {
                $w->where('budget_line', 'like', "%{$search}%")
                    ->orWhere('account_code', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        return response()->json($q->orderBy('budget_line')->paginate($perPage)->withQueryString());
    }

    public function summary(): JsonResponse
    {
        $rows = Budget::query()->get();

        $allocated = (float) $rows->sum(fn ($r) => $r->revised_allocated > 0 ? $r->revised_allocated : $r->allocated);
        $committed = (float) $rows->sum('committed');
        $encumbered = (float) $rows->sum('encumbered');
        $spent = (float) $rows->sum('spent');

        return response()->json([
            'total_lines' => $rows->count(),
            'allocated' => $allocated,
            'committed' => $committed,
            'encumbered' => $encumbered,
            'spent' => $spent,
            'available' => max(0, $allocated - $committed - $encumbered - $spent),
            'approved' => $rows->where('status', 'approved')->count(),
            'draft' => $rows->where('status', 'draft')->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);
        $b = Budget::create($data);

        return response()->json($b->fresh(), 201);
    }

    public function show(Budget $budget): JsonResponse
    {
        return response()->json($budget);
    }

    public function update(Request $request, Budget $budget): JsonResponse
    {
        $data = $this->validated($request, true);
        $budget->fill($data)->save();

        return response()->json($budget->fresh());
    }

    public function destroy(Budget $budget): JsonResponse
    {
        $budget->delete();
        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request, bool $updating): array
    {
        return $request->validate([
            'fiscal_year' => [$updating ? 'sometimes' : 'required', 'string', 'max:10'],
            'budget_line' => [$updating ? 'sometimes' : 'required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'cost_center' => ['nullable', 'string', 'max:100'],
            'account_code' => ['nullable', 'string', 'max:100'],
            'owner' => ['nullable', 'string', 'max:255'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'allocated' => [$updating ? 'nullable' : 'required', 'numeric', 'min:0'],
            'revised_allocated' => ['nullable', 'numeric', 'min:0'],
            'committed' => ['nullable', 'numeric', 'min:0'],
            'encumbered' => ['nullable', 'numeric', 'min:0'],
            'spent' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:draft,submitted,approved,locked,closed'],
            'carry_forward_allowed' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}