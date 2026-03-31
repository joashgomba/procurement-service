<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ApprovalController
{
    public function inbox(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $rows = ApprovalRequest::query()
            ->with('workflow.steps', 'actions')
            ->where('company_id', $companyId)
            ->latest('id')
            ->paginate(20);

        return response()->json($rows);
    }

    public function workflows(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $rows = ApprovalWorkflow::query()
            ->with('steps')
            ->where('company_id', $companyId)
            ->orWhereNull('company_id')
            ->orderBy('module')
            ->orderBy('name')
            ->get();

        return response()->json($rows);
    }

    public function storeWorkflow(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $data = $request->validate([
            'module' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'conditions' => ['nullable', 'array'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.step_order' => ['required', 'integer', 'min:1'],
            'steps.*.approval_type' => ['required', 'in:role,user'],
            'steps.*.role_id' => ['nullable', 'integer'],
            'steps.*.user_id' => ['nullable', 'integer'],
            'steps.*.min_amount' => ['nullable', 'numeric', 'min:0'],
            'steps.*.max_amount' => ['nullable', 'numeric', 'min:0'],
            'steps.*.is_mandatory' => ['nullable', 'boolean'],
        ]);

        $workflow = DB::transaction(function () use ($data, $companyId) {
            $workflow = ApprovalWorkflow::create([
                'company_id' => $companyId,
                'module' => $data['module'],
                'name' => $data['name'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'conditions' => $data['conditions'] ?? null,
            ]);

            foreach ($data['steps'] as $step) {
                $workflow->steps()->create([
                    'step_order' => $step['step_order'],
                    'approval_type' => $step['approval_type'],
                    'role_id' => $step['role_id'] ?? null,
                    'user_id' => $step['user_id'] ?? null,
                    'min_amount' => $step['min_amount'] ?? null,
                    'max_amount' => $step['max_amount'] ?? null,
                    'is_mandatory' => (bool) ($step['is_mandatory'] ?? true),
                ]);
            }

            return $workflow->load('steps');
        });

        return response()->json($workflow, 201);
    }

    public function submit(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $data = $request->validate([
            'module' => ['required', 'string', 'max:100'],
            'record_id' => ['required', 'integer'],
            'record_number' => ['nullable', 'string', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'snapshot' => ['nullable', 'array'],
            'remarks' => ['nullable', 'string'],
        ]);

        $workflow = ApprovalWorkflow::query()
            ->where('company_id', $companyId)
            ->where('module', $data['module'])
            ->where('is_active', true)
            ->with('steps')
            ->first();

        if (!$workflow || $workflow->steps->isEmpty()) {
            return response()->json(['message' => 'No active workflow configured for this module.'], 422);
        }

        $firstStep = $workflow->steps->sortBy('step_order')->first();

        $approval = ApprovalRequest::updateOrCreate(
            ['module' => $data['module'], 'record_id' => $data['record_id']],
            [
                'company_id' => $companyId,
                'record_number' => $data['record_number'] ?? null,
                'workflow_id' => $workflow->id,
                'requested_by' => $userId,
                'current_step_id' => $firstStep->id,
                'status' => 'pending',
                'amount' => $data['amount'] ?? 0,
                'snapshot' => $data['snapshot'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'submitted_at' => now(),
            ]
        );

        ApprovalAction::create([
            'approval_request_id' => $approval->id,
            'step_id' => $firstStep->id,
            'acted_by' => $userId,
            'action' => 'submitted',
            'comments' => $data['remarks'] ?? null,
            'acted_at' => now(),
        ]);

        return response()->json($approval->load('workflow.steps', 'actions'));
    }

    public function approve(Request $request, ApprovalRequest $approvalRequest): JsonResponse
    {
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $data = $request->validate([
            'comments' => ['nullable', 'string'],
        ]);

        $workflow = $approvalRequest->workflow()->with('steps')->first();
        $steps = $workflow->steps->sortBy('step_order')->values();
        $currentIndex = $steps->search(fn ($s) => (int) $s->id === (int) $approvalRequest->current_step_id);
        $nextStep = $steps->get($currentIndex + 1);

        ApprovalAction::create([
            'approval_request_id' => $approvalRequest->id,
            'step_id' => $approvalRequest->current_step_id,
            'acted_by' => $userId,
            'action' => 'approved',
            'comments' => $data['comments'] ?? null,
            'acted_at' => now(),
        ]);

        if ($nextStep) {
            $approvalRequest->current_step_id = $nextStep->id;
            $approvalRequest->status = 'pending';
        } else {
            $approvalRequest->current_step_id = null;
            $approvalRequest->status = 'approved';
            $approvalRequest->resolved_at = now();
        }

        $approvalRequest->save();

        return response()->json($approvalRequest->fresh()->load('workflow.steps', 'actions'));
    }

    public function reject(Request $request, ApprovalRequest $approvalRequest): JsonResponse
    {
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        $data = $request->validate([
            'comments' => ['nullable', 'string'],
        ]);

        ApprovalAction::create([
            'approval_request_id' => $approvalRequest->id,
            'step_id' => $approvalRequest->current_step_id,
            'acted_by' => $userId,
            'action' => 'rejected',
            'comments' => $data['comments'] ?? null,
            'acted_at' => now(),
        ]);

        $approvalRequest->current_step_id = null;
        $approvalRequest->status = 'rejected';
        $approvalRequest->resolved_at = now();
        $approvalRequest->save();

        return response()->json($approvalRequest->fresh()->load('workflow.steps', 'actions'));
    }
}
