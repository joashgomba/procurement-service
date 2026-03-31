<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Models\Bid;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BidManagementController
{
    public function uploadDocument(Request $request, Bid $bid): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required','string','max:50'],
            'title' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'file' => ['required','file','max:20480'],
        ]);

        $file = $data['file'];
        $path = $file->store('bid_documents', 'public');

        $id = DB::table('bid_documents')->insertGetId([
            'company_id' => $bid->company_id,
            'bid_id' => $bid->id,
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->attributes->get('user_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Keep convenience fields in bids for proposals
        if ($data['type'] === 'financial_proposal') {
            $bid->financial_proposal_path = $path;
            $bid->save();
        }
        if ($data['type'] === 'technical_proposal') {
            $bid->technical_proposal_path = $path;
            $bid->save();
        }

        $doc = DB::table('bid_documents')->where('id', $id)->first();

        return response()->json(['uploaded' => true, 'path' => $path, 'document' => $doc], 201);
    }

    public function getDocuments(Bid $bid): JsonResponse
    {
        $rows = DB::table('bid_documents')
            ->where('bid_id', $bid->id)
            ->orderByDesc('id')
            ->get();

        return response()->json($rows);
    }

    public function getAnswers(Bid $bid): JsonResponse
    {
        $rows = DB::table('rfq_questions as q')
            ->leftJoin('bid_question_answers as a', function ($j) use ($bid) {
                $j->on('a.rfq_question_id', '=', 'q.id')
                  ->where('a.bid_id', '=', $bid->id);
            })
            ->where('q.rfq_id', $bid->rfq_id)
            ->orderBy('q.sort_order')
            ->select([
                'q.id as rfq_question_id',
                'q.type',
                'q.question',
                'q.required',
                'q.help_text',
                'q.sort_order',
                'a.answer_text',
                'a.answer_bool',
                'a.answer_file_path',
                'a.mime',
                'a.size_bytes',
                'a.updated_at',
            ])
            ->get();

        return response()->json($rows);
    }

    public function saveAnswers(Request $request, Bid $bid): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required','array'],
            'answers.*.rfq_question_id' => ['required','integer','exists:rfq_questions,id'],
            'answers.*.answer_text' => ['nullable','string'],
            'answers.*.answer_bool' => ['nullable','boolean'],
        ]);

        DB::transaction(function () use ($bid, $data) {
            foreach ($data['answers'] as $a) {
                DB::table('bid_question_answers')->updateOrInsert(
                    ['bid_id' => $bid->id, 'rfq_question_id' => $a['rfq_question_id']],
                    [
                        'company_id' => $bid->company_id,
                        'answer_text' => $a['answer_text'] ?? null,
                        'answer_bool' => array_key_exists('answer_bool', $a) ? $a['answer_bool'] : null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return response()->json(['saved' => true]);
    }

    public function uploadAnswerFile(Request $request, Bid $bid): JsonResponse
    {
        $data = $request->validate([
            'rfq_question_id' => ['required','integer','exists:rfq_questions,id'],
            'file' => ['required','file','max:20480'],
        ]);

        $file = $data['file'];
        $path = $file->store('bid_answer_files', 'public');

        DB::table('bid_question_answers')->updateOrInsert(
            ['bid_id' => $bid->id, 'rfq_question_id' => $data['rfq_question_id']],
            [
                'company_id' => $bid->company_id,
                'answer_file_path' => $path,
                'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['uploaded' => true, 'path' => $path], 201);
    }
}