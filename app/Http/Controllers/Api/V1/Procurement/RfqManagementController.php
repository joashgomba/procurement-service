<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Rfq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class RfqManagementController
{
    public function uploadDocument(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'type' => ['nullable','string','max:50'],
            'title' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'file' => ['required','file','max:20480'], // 20MB
        ]);

        $file = $data['file'];
        $path = $file->store('rfq_documents', 'public');

        DB::table('rfq_documents')->insert([
            'company_id' => $rfq->company_id,
            'rfq_id' => $rfq->id,
            'type' => $data['type'] ?? 'rfq_document',
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->attributes->get('user_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['uploaded' => true, 'path' => $path], 201);
    }

    public function getQuestions(Rfq $rfq): JsonResponse
    {
        $rows = DB::table('rfq_questions')
            ->where('rfq_id', $rfq->id)
            ->orderBy('sort_order')
            ->get();

        return response()->json($rows);
    }

    public function saveQuestions(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'questions' => ['required','array'],
            'questions.*.type' => ['required','in:text,yes_no,file'],
            'questions.*.question' => ['required','string','max:255'],
            'questions.*.required' => ['nullable','boolean'],
            'questions.*.help_text' => ['nullable','string'],
            'questions.*.sort_order' => ['nullable','integer','min:1'],
        ]);

        DB::transaction(function () use ($rfq, $data) {
            DB::table('rfq_questions')->where('rfq_id', $rfq->id)->delete();
            foreach ($data['questions'] as $i => $q) {
                DB::table('rfq_questions')->insert([
                    'company_id' => $rfq->company_id,
                    'rfq_id' => $rfq->id,
                    'type' => $q['type'],
                    'question' => $q['question'],
                    'required' => (bool)($q['required'] ?? false),
                    'help_text' => $q['help_text'] ?? null,
                    'sort_order' => (int)($q['sort_order'] ?? ($i + 1)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['saved' => true]);
    }

    public function getEvaluation(Rfq $rfq): JsonResponse
    {
        $criteria = DB::table('rfq_evaluation_criteria')
            ->where('rfq_id', $rfq->id)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'technical_weight' => $rfq->technical_weight,
            'financial_weight' => $rfq->financial_weight,
            'evaluation_mode' => $rfq->evaluation_mode,
            'scoring_formula' => $rfq->scoring_formula,
            'criteria' => $criteria,
        ]);
    }

    public function saveEvaluation(Request $request, Rfq $rfq): JsonResponse
    {
        $data = $request->validate([
            'technical_weight' => ['required','numeric','min:0','max:100'],
            'financial_weight' => ['required','numeric','min:0','max:100'],
            'evaluation_mode' => ['required','in:weighted_sum,pass_fail,qcbs'],
            'scoring_formula' => ['nullable','array'],
            'criteria' => ['required','array'],
            'criteria.*.category' => ['required','in:technical,financial'],
            'criteria.*.criterion' => ['required','string','max:255'],
            'criteria.*.max_marks' => ['required','numeric','min:0'],
            'criteria.*.weight' => ['nullable','numeric','min:0'],
            'criteria.*.guideline' => ['nullable','string'],
            'criteria.*.sort_order' => ['nullable','integer','min:1'],
        ]);

        DB::transaction(function () use ($rfq, $data) {
            $rfq->technical_weight = $data['technical_weight'];
            $rfq->financial_weight = $data['financial_weight'];
            $rfq->evaluation_mode = $data['evaluation_mode'];
            $rfq->scoring_formula = $data['scoring_formula'] ?? null;
            $rfq->save();

            DB::table('rfq_evaluation_criteria')->where('rfq_id', $rfq->id)->delete();
            foreach ($data['criteria'] as $i => $c) {
                DB::table('rfq_evaluation_criteria')->insert([
                    'company_id' => $rfq->company_id,
                    'rfq_id' => $rfq->id,
                    'category' => $c['category'],
                    'criterion' => $c['criterion'],
                    'max_marks' => $c['max_marks'],
                    'weight' => $c['weight'] ?? null,
                    'guideline' => $c['guideline'] ?? null,
                    'sort_order' => (int)($c['sort_order'] ?? ($i + 1)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['saved' => true]);
    }
}