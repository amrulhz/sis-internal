<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityParticipant;
use App\Models\CertificationScheme;
use App\Models\ExamBlueprint;
use App\Models\ExamResult;
use App\Services\ExamExecutionService;
use App\Services\GradeTranscriptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ExamController extends Controller
{
    public function blueprint(CertificationScheme $certificationScheme, ExamExecutionService $examService): JsonResponse
    {
        $blueprint = ExamBlueprint::query()
            ->where('certification_scheme_id', $certificationScheme->id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        abort_if($blueprint === null, 404, 'Skema uji aktif tidak ditemukan.');

        return response()->json([
            'data' => $examService->getExamQuestions($blueprint),
        ]);
    }

    public function intro(ActivityParticipant $participant): JsonResponse
    {
        $participant->load([
            'partner:id,name,nia',
            'institution:id,name',
            'activity:id,name,exam_at,tuk_location_id',
            'activity.tukLocation:id,name,timezone',
            'session:id,name,start_time,end_time',
            'certificationScheme:id,code,name,level',
            'assessor1:id,name',
            'assessor2:id,name',
        ]);

        $blueprint = ExamBlueprint::query()
            ->where('certification_scheme_id', $participant->certification_scheme_id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'data' => [
                'participant_id' => $participant->id,
                'status' => $participant->status,
                'is_e_test' => $participant->is_e_test,
                'is_dpt' => $participant->is_dpt,
                'participant' => [
                    'id' => $participant->partner?->id,
                    'name' => $participant->partner?->name,
                    'nia' => $participant->partner?->nia,
                ],
                'institution' => [
                    'id' => $participant->institution?->id,
                    'name' => $participant->institution?->name,
                ],
                'activity' => [
                    'id' => $participant->activity?->id,
                    'name' => $participant->activity?->name,
                    'exam_at' => $participant->activity?->exam_at?->toIso8601String(),
                ],
                'tuk' => [
                    'id' => $participant->activity?->tukLocation?->id,
                    'name' => $participant->activity?->tukLocation?->name,
                    'timezone' => $participant->activity?->tukLocation?->timezone,
                ],
                'session' => [
                    'id' => $participant->session?->id,
                    'name' => $participant->session?->name,
                    'start_time' => $participant->session?->start_time,
                    'end_time' => $participant->session?->end_time,
                ],
                'scheme' => [
                    'id' => $participant->certificationScheme?->id,
                    'code' => $participant->certificationScheme?->code,
                    'name' => $participant->certificationScheme?->name,
                    'level' => $participant->certificationScheme?->level,
                ],
                'assessors' => [
                    'assessor_1' => $participant->assessor1?->name,
                    'assessor_2' => $participant->assessor2?->name,
                ],
                'exam_blueprint' => $blueprint ? [
                    'id' => $blueprint->id,
                    'code' => $blueprint->code,
                    'total_questions' => $blueprint->questions_per_session,
                    'duration_minutes' => (int) round($blueprint->duration_hours * 60),
                    'terms_html' => $blueprint->terms_html,
                ] : null,
            ],
        ]);
    }

    public function submit(
        Request $request,
        ActivityParticipant $participant,
        ExamExecutionService $examService,
    ): JsonResponse {
        $validated = $request->validate([
            'exam_blueprint_id' => ['nullable', 'integer', 'exists:exam_blueprints,id'],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.option_id' => ['nullable', 'integer', 'exists:question_options,id'],
        ]);

        $blueprint = isset($validated['exam_blueprint_id'])
            ? ExamBlueprint::query()->find($validated['exam_blueprint_id'])
            : null;

        $result = $examService->submitExam(
            $participant,
            $validated['answers'],
            $blueprint,
            isset($validated['started_at']) ? Carbon::parse($validated['started_at']) : null,
            isset($validated['finished_at']) ? Carbon::parse($validated['finished_at']) : null,
        );

        return response()->json([
            'message' => 'Jawaban ujian berhasil dinilai.',
            'data' => [
                'exam_result_id' => $result->id,
                'verification_token' => $result->verification_token,
                'score' => $result->score,
                'standard_score' => $result->standard_score,
                'total_correct' => $result->total_correct,
                'total_wrong' => $result->total_wrong,
                'status' => $result->status,
                'is_competent' => $result->status === 'competent',
            ],
        ], 201);
    }

    public function transcript(ExamResult $examResult, GradeTranscriptService $transcriptService): JsonResponse
    {
        $transcript = $examResult->transcript()->with([
            'unitScores.competencyUnit:id,code,name',
            'questionTypeScores.questionType:id,code,name',
        ])->first();

        if ($transcript === null) {
            $transcript = $transcriptService->generateForExamResult($examResult);
            $transcript?->load([
                'unitScores.competencyUnit:id,code,name',
                'questionTypeScores.questionType:id,code,name',
            ]);
        }

        abort_if($transcript === null, 404, 'Transkrip nilai belum tersedia.');

        $examResult->loadMissing(['partner:id,name,nia', 'certificationScheme:id,name']);

        return response()->json([
            'data' => [
                'exam_result_id' => $examResult->id,
                'verification_token' => $examResult->verification_token,
                'participant' => [
                    'id' => $examResult->partner?->id,
                    'name' => $examResult->partner?->name,
                    'nia' => $examResult->partner?->nia,
                ],
                'scheme' => [
                    'id' => $examResult->certificationScheme?->id,
                    'name' => $examResult->certificationScheme?->name,
                ],
                'overall_score' => $transcript->overall_score,
                'predicate' => $transcript->predicate,
                'unit_scores' => $transcript->unitScores->map(fn ($u) => [
                    'competency_unit_id' => $u->competency_unit_id,
                    'code' => $u->unit_code ?? $u->competencyUnit?->code,
                    'name' => $u->competencyUnit?->name,
                    'score' => $u->score,
                    'grade' => $u->grade,
                ])->values(),
                'question_type_scores' => $transcript->questionTypeScores->map(fn ($t) => [
                    'question_type_id' => $t->question_type_id,
                    'code' => $t->questionType?->code,
                    'name' => $t->questionType?->name,
                    'score' => $t->score,
                    'grade' => $t->grade,
                ])->values(),
            ],
        ]);
    }

    public function verify(string $token): JsonResponse
    {
        $token = trim($token);
        if ($token === '') {
            return response()->json(['found' => false, 'message' => 'Hasil uji tidak ditemukan.'], 404);
        }

        $query = ExamResult::query()
            ->with([
                'partner:id,name,nia',
                'institution:id,name',
                'activity:id,name',
                'certificationScheme:id,name',
            ]);

        $result = Str::isUuid($token)
            ? (clone $query)->where('verification_token', $token)->first()
            : null;

        $result ??= $query->where('legacy_hash', $token)->first();

        if ($result === null) {
            return response()->json([
                'found' => false,
                'message' => 'Hasil uji tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'data' => $result->toPublicArray(),
        ]);
    }
}
