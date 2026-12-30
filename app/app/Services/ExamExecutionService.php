<?php

namespace App\Services;

use App\Models\ActivityParticipant;
use App\Models\ExamBlueprint;
use App\Models\ExamResult;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamExecutionService
{
    public const SPECIAL_OUTCOMES = [
        'absent',
        'not_continued',
        'aborted',
        'rescheduled',
    ];

    public function __construct(
        private readonly PassingScoreResolverService $scoreResolver,
        private readonly GradeTranscriptService $transcriptService,
    ) {}

    /**
     * Returns questions for an exam session STRICTLY WITHOUT `is_correct` or answer keys.
     *
     * @return array<string, mixed>
     */
    public function getExamQuestions(ExamBlueprint $blueprint): array
    {
        $blueprint->loadMissing('activeComposition.lines');

        $questions = collect();

        if ($blueprint->has_active_composition && $blueprint->activeComposition !== null) {
            foreach ($blueprint->activeComposition->lines as $line) {
                $chunk = Question::query()
                    ->with(['options' => fn ($q) => $q->where('is_active', true)->select('id', 'question_id', 'answer_text')])
                    ->where('exam_blueprint_id', $blueprint->id)
                    ->where('is_active', true)
                    ->where('competency_unit_id', $line->competency_unit_id)
                    ->where('question_type_id', $line->question_type_id)
                    ->when($blueprint->randomize_questions, fn ($q) => $q->inRandomOrder(), fn ($q) => $q->orderBy('id'))
                    ->limit((int) $line->question_count)
                    ->get();

                $questions = $questions->concat($chunk);
            }
        } else {
            $query = Question::query()
                ->with(['options' => fn ($q) => $q->where('is_active', true)->select('id', 'question_id', 'answer_text')])
                ->where('exam_blueprint_id', $blueprint->id)
                ->where('is_active', true)
                ->when($blueprint->randomize_questions, fn ($q) => $q->inRandomOrder(), fn ($q) => $q->orderBy('id'));

            if ((int) $blueprint->questions_per_session > 0) {
                $query->limit((int) $blueprint->questions_per_session);
            }

            $questions = $query->get();
        }

        if ($blueprint->randomize_questions) {
            $questions = $questions->shuffle()->values();
        }

        $payload = $questions->map(function (Question $question) use ($blueprint): array {
            $options = $question->options;
            if ($blueprint->randomize_answers) {
                $options = $options->shuffle()->values();
            }

            return [
                'id' => $question->id,
                'code' => $question->code,
                'question_text' => $question->question_text,
                'question_format' => $question->question_format,
                // SECURITY: NEVER expose `is_correct` or answer keys to exam clients!
                'options' => $options->map(fn (QuestionOption $opt): array => [
                    'id' => $opt->id,
                    'answer_text' => $opt->answer_text,
                ])->values()->all(),
            ];
        })->all();

        return [
            'exam_blueprint_id' => $blueprint->id,
            'code' => $blueprint->code,
            'duration_hours' => $blueprint->duration_hours,
            'duration_minutes' => (int) round($blueprint->duration_hours * 60),
            'randomize_questions' => (bool) $blueprint->randomize_questions,
            'randomize_answers' => (bool) $blueprint->randomize_answers,
            'total_questions' => count($payload),
            'questions' => $payload,
        ];
    }

    /**
     * Grades submitted answers 100% server-side against question_options.is_correct.
     *
     * @param  array<int, array{question_id: int, option_id?: int|null}>  $submittedAnswers
     */
    public function submitExam(
        ActivityParticipant $participant,
        array $submittedAnswers,
        ?ExamBlueprint $blueprint = null,
        ?Carbon $startedAt = null,
        ?Carbon $finishedAt = null,
    ): ExamResult {
        if ($submittedAnswers === []) {
            throw ValidationException::withMessages([
                'answers' => 'Daftar jawaban tidak boleh kosong.',
            ]);
        }

        return DB::transaction(function () use ($participant, $submittedAnswers, $blueprint, $startedAt, $finishedAt): ExamResult {
            $participant->loadMissing(['activity', 'certificationScheme.fieldOfTest', 'session']);

            $exists = ExamResult::query()
                ->where('activity_id', $participant->activity_id)
                ->where('partner_id', $participant->partner_id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'participant_id' => 'Hasil uji untuk peserta pada kegiatan ini sudah tercatat.',
                ]);
            }

            $blueprint ??= ExamBlueprint::query()
                ->where('certification_scheme_id', $participant->certification_scheme_id)
                ->where('is_active', true)
                ->orderByDesc('id')
                ->first();

            $questionIds = collect($submittedAnswers)->pluck('question_id')->filter()->unique()->values();
            $optionIds = collect($submittedAnswers)->pluck('option_id')->filter()->unique()->values();

            $validQuestions = Question::query()
                ->whereIn('id', $questionIds)
                ->when($blueprint !== null, fn ($q) => $q->where('exam_blueprint_id', $blueprint->id))
                ->pluck('id')
                ->flip();

            $optionsMap = QuestionOption::query()
                ->whereIn('id', $optionIds)
                ->get(['id', 'question_id', 'is_correct'])
                ->keyBy('id');

            $totalCorrect = 0;
            $answerRows = [];
            $seenQuestions = [];

            foreach ($submittedAnswers as $item) {
                $questionId = (int) ($item['question_id'] ?? 0);
                if (! $validQuestions->has($questionId) || isset($seenQuestions[$questionId])) {
                    continue;
                }
                $seenQuestions[$questionId] = true;

                $optionId = isset($item['option_id']) && $item['option_id'] !== null ? (int) $item['option_id'] : null;
                $option = $optionId !== null ? $optionsMap->get($optionId) : null;
                $isCorrect = $option !== null && $option->question_id === $questionId && (bool) $option->is_correct;

                if ($isCorrect) {
                    $totalCorrect++;
                }

                $answerRows[] = [
                    'question_id' => $questionId,
                    'question_option_id' => ($option !== null && $option->question_id === $questionId) ? $optionId : null,
                    'is_correct' => $isCorrect,
                    'is_active' => true,
                ];
            }

            $totalQuestions = count($answerRows);
            if ($totalQuestions === 0) {
                throw ValidationException::withMessages([
                    'answers' => 'Tidak ada jawaban valid yang sesuai dengan skema uji.',
                ]);
            }

            $totalWrong = $totalQuestions - $totalCorrect;
            $score = round(($totalCorrect / $totalQuestions) * 100, 2);

            $resolved = $this->scoreResolver->resolve(
                $blueprint,
                $participant->certificationScheme,
                $participant->institution_id,
                $participant->activity?->exam_at,
            );

            $status = $score >= $resolved['standard_score'] ? 'competent' : 'not_competent';

            $result = ExamResult::query()->create([
                'activity_id' => $participant->activity_id,
                'activity_participant_id' => $participant->id,
                'partner_id' => $participant->partner_id,
                'institution_id' => $participant->institution_id,
                'certification_scheme_id' => $participant->certification_scheme_id,
                'exam_blueprint_id' => $blueprint?->id,
                'passing_score_id' => $resolved['passing_score_id'],
                'assessor_1_id' => $participant->assessor_1_id ?? $participant->session?->assessor_1_id,
                'assessor_2_id' => $participant->assessor_2_id ?? $participant->session?->assessor_2_id,
                'reviewer_id' => $participant->reviewer_id,
                'score' => $score,
                'standard_score' => $resolved['standard_score'],
                'total_correct' => $totalCorrect,
                'total_wrong' => $totalWrong,
                'started_at' => $startedAt ?? now(),
                'finished_at' => $finishedAt ?? now(),
                'status' => $status,
                'is_approved' => false,
                'is_visible' => $resolved['is_visible'],
                'is_fast_track' => (bool) $participant->is_fast_track,
                'is_dpt' => (bool) $participant->is_dpt,
                'is_active' => true,
            ]);

            foreach ($answerRows as $row) {
                $result->answers()->create($row);
            }

            $participant->update([
                'is_taken' => true,
                'is_being_taken' => false,
            ]);

            $this->transcriptService->generateForExamResult($result);

            return $result->load(['transcript.unitScores', 'transcript.questionTypeScores']);
        });
    }

    /**
     * Records an explicit non-graded exam outcome (replaces legacy magic scores 0.1/0.2/0.3/0.5).
     */
    public function recordSpecialOutcome(
        ActivityParticipant $participant,
        string $status,
        ?string $notes = null,
    ): ExamResult {
        if (! in_array($status, self::SPECIAL_OUTCOMES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Status hasil khusus tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($participant, $status, $notes): ExamResult {
            $participant->loadMissing(['session', 'activity', 'certificationScheme.fieldOfTest']);

            $resolved = $this->scoreResolver->resolve(
                null,
                $participant->certificationScheme,
                $participant->institution_id,
                $participant->activity?->exam_at,
            );

            $result = ExamResult::query()->updateOrCreate(
                [
                    'activity_id' => $participant->activity_id,
                    'partner_id' => $participant->partner_id,
                ],
                [
                    'activity_participant_id' => $participant->id,
                    'institution_id' => $participant->institution_id,
                    'certification_scheme_id' => $participant->certification_scheme_id,
                    'assessor_1_id' => $participant->assessor_1_id ?? $participant->session?->assessor_1_id,
                    'assessor_2_id' => $participant->assessor_2_id ?? $participant->session?->assessor_2_id,
                    'reviewer_id' => $participant->reviewer_id,
                    'score' => 0,
                    'standard_score' => $resolved['standard_score'],
                    'total_correct' => 0,
                    'total_wrong' => 0,
                    'status' => $status,
                    'is_approved' => false,
                    'is_visible' => false,
                    'is_fast_track' => (bool) $participant->is_fast_track,
                    'is_dpt' => (bool) $participant->is_dpt,
                    'notes' => $notes,
                    'is_active' => true,
                ],
            );

            $participant->update([
                'is_taken' => true,
                'is_being_taken' => false,
            ]);

            return $result;
        });
    }
}
