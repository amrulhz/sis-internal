<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityChangeLog;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\Certificate;
use App\Models\DocumentSequence;
use App\Models\ExamResult;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivityRegistrationService
{
    public const ETEST_LATE_LIMIT_MINUTES = 21;

    public function validateEnrollment(
        Activity $activity,
        ActivitySession $session,
        ActivityScheme $activityScheme,
        Partner $partner,
        ?int $ignoreParticipantId = null,
        bool $isFastTrack = false,
    ): void {
        $activityScheme->loadMissing(['certificationScheme.fieldOfTest', 'testMethod']);

        if ($session->activity_id !== $activity->id) {
            throw ValidationException::withMessages([
                'activity_session_id' => 'Sesi yang dipilih tidak termasuk dalam kegiatan ini.',
            ]);
        }

        if ($activityScheme->activity_session_id !== $session->id) {
            throw ValidationException::withMessages([
                'activity_scheme_id' => 'Skema kegiatan tidak sesuai dengan sesi yang dipilih.',
            ]);
        }

        // 1. Session quota check
        if ($session->quota > 0) {
            $currentCount = ActivityParticipant::query()
                ->where('activity_id', $activity->id)
                ->where('activity_session_id', $session->id)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->when($ignoreParticipantId !== null, fn ($q) => $q->whereKeyNot($ignoreParticipantId))
                ->count();

            if ($currentCount >= $session->quota) {
                throw ValidationException::withMessages([
                    'activity_session_id' => 'Kuota sesi tidak mencukupi.',
                ]);
            }
        }

        // 2. Duplicate check inside the same session
        $duplicateExists = ActivityParticipant::query()
            ->where('activity_session_id', $session->id)
            ->where('partner_id', $partner->id)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->when($ignoreParticipantId !== null, fn ($q) => $q->whereKeyNot($ignoreParticipantId))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'partner_id' => 'Peserta sudah terdaftar di sesi ini.',
            ]);
        }

        // 3. Active certificate hierarchy rule (non-refreshment only)
        $targetScheme = $activityScheme->certificationScheme;
        $targetFieldId = $activityScheme->field_of_test_id ?? $targetScheme?->field_of_test_id;

        if ($activity->activity_type !== 'refreshment' && $targetScheme !== null && $targetFieldId !== null) {
            $certificates = Certificate::query()
                ->with('certificationScheme:id,priority,name')
                ->where('partner_id', $partner->id)
                ->where('field_of_test_id', $targetFieldId)
                ->where('is_active', true)
                ->where('status', '!=', 'cancelled')
                ->get();

            foreach ($certificates as $certificate) {
                $certPriority = (int) ($certificate->certificationScheme?->priority ?? 0);
                $targetPriority = (int) $targetScheme->priority;

                if ($certPriority > $targetPriority) {
                    throw ValidationException::withMessages([
                        'partner_id' => 'Peserta sudah memiliki sertifikat aktif pada level lebih tinggi ('.($certificate->code ?? '#'.$certificate->id).').',
                    ]);
                }

                if (
                    $certPriority === $targetPriority
                    && $certificate->expires_at !== null
                    && $certificate->expires_at->isFuture()
                ) {
                    throw ValidationException::withMessages([
                        'partner_id' => 'Peserta masih memiliki sertifikat aktif untuk skema yang sama ('.($certificate->code ?? '#'.$certificate->id).').',
                    ]);
                }
            }
        }

        // 4. Fast-track rule for Risk Management (MR)
        if ($isFastTrack && strtoupper((string) ($targetScheme?->fieldOfTest?->code ?? '')) === 'MR') {
            $hadFastTrackResult = ExamResult::query()
                ->where('partner_id', $partner->id)
                ->where('is_fast_track', true)
                ->whereHas('certificationScheme.fieldOfTest', fn ($q) => $q->where('code', 'MR'))
                ->when($ignoreParticipantId !== null, fn ($q) => $q->where(function ($sub) use ($ignoreParticipantId): void {
                    $sub->whereNull('activity_participant_id')
                        ->orWhere('activity_participant_id', '!=', $ignoreParticipantId);
                }))
                ->exists();

            $hadFastTrack = $hadFastTrackResult || ActivityParticipant::query()
                ->where('partner_id', $partner->id)
                ->where('is_fast_track', true)
                ->where('status', 'attend')
                ->whereHas('fieldOfTest', fn ($q) => $q->where('code', 'MR'))
                ->when($ignoreParticipantId !== null, fn ($q) => $q->whereKeyNot($ignoreParticipantId))
                ->exists();

            if ($hadFastTrack) {
                throw ValidationException::withMessages([
                    'is_fast_track' => 'Peserta sudah pernah mengikuti jalur fast track pada bidang Manajemen Risiko (MR).',
                ]);
            }
        }
    }

    public function resolveDefaultETestAssessorId(): ?int
    {
        $employment = PartnerEmployment::query()
            ->select('partner_employments.partner_id')
            ->join('institutions', 'institutions.id', '=', 'partner_employments.institution_id')
            ->whereRaw('LOWER(institutions.alias) = ?', ['lspp'])
            ->whereRaw('LOWER(partner_employments.position_title) LIKE ?', ['%direktur bidang sertifikasi & surveilan%'])
            ->orderByDesc('partner_employments.id')
            ->first();

        return $employment?->partner_id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, ?int $ignoreParticipantId = null): ActivityParticipant
    {
        return DB::transaction(function () use ($data, $ignoreParticipantId): ActivityParticipant {
            $activity = Activity::query()->with('tukLocation:id,timezone')->findOrFail($data['activity_id']);
            $session = ActivitySession::query()->findOrFail($data['activity_session_id']);
            $activityScheme = ActivityScheme::query()
                ->with(['certificationScheme.fieldOfTest', 'testMethod'])
                ->findOrFail($data['activity_scheme_id']);
            $partner = Partner::query()->findOrFail($data['partner_id']);

            $isFastTrack = (bool) ($data['is_fast_track'] ?? false);
            $this->validateEnrollment($activity, $session, $activityScheme, $partner, $ignoreParticipantId, $isFastTrack);

            $methodCode = strtoupper((string) ($activityScheme->testMethod?->code ?? ''));
            $methodName = (string) ($activityScheme->testMethod?->name ?? '');
            $isETest = $methodCode === 'ETS' || strcasecmp($methodName, 'E-Test') === 0;
            $dptMethod = isset($data['dpt_method']) && trim((string) $data['dpt_method']) !== ''
                ? trim((string) $data['dpt_method'])
                : null;
            $isDpt = ($dptMethod !== null) || $methodCode === 'TLS';

            $assessor1Id = $data['assessor_1_id'] ?? null;
            if ($assessor1Id === null && $isETest) {
                $assessor1Id = $this->resolveDefaultETestAssessorId();
            }

            return ActivityParticipant::query()->create([
                'activity_id' => $activity->id,
                'activity_session_id' => $session->id,
                'activity_scheme_id' => $activityScheme->id,
                'certification_scheme_id' => $activityScheme->certification_scheme_id,
                'field_of_test_id' => $activityScheme->field_of_test_id ?? $activityScheme->certificationScheme?->field_of_test_id,
                'test_method_id' => $activityScheme->test_method_id,
                'partner_id' => $partner->id,
                'institution_id' => $data['institution_id'] ?? $partner->institution_id,
                'registered_by_institution_id' => $data['registered_by_institution_id'] ?? null,
                'pic_id' => $data['pic_id'] ?? null,
                'assessor_1_id' => $assessor1Id,
                'assessor_2_id' => $data['assessor_2_id'] ?? null,
                'expert_id' => $data['expert_id'] ?? null,
                'reviewer_id' => $data['reviewer_id'] ?? null,
                'scheme_priority' => (int) ($activityScheme->certificationScheme?->priority ?? 0),
                'payment_type' => $data['payment_type'] ?? null,
                'approved_by' => $data['approved_by'] ?? null,
                'is_fast_track' => $isFastTrack,
                'is_e_test' => $isETest,
                'is_dpt' => $isDpt,
                'dpt_method' => $dptMethod,
                'participant_note_id' => $data['participant_note_id'] ?? null,
                'meeting_url' => $data['meeting_url'] ?? $session->meeting_url,
                'meeting_description' => $data['meeting_description'] ?? $session->meeting_description,
                'sector' => $data['sector'] ?? null,
                'status' => $data['status'] ?? 'registered',
                'exam_date' => $activity->exam_at?->toDateString(),
                'session_start_time' => $session->start_time,
                'tuk_timezone' => $activity->tukLocation?->timezone,
            ]);
        });
    }

    /**
     * @return array{participant: ActivityParticipant, letter_number: string}
     */
    public function approve(ActivityParticipant $participant, string $approvedBy = 'lspp'): array
    {
        return DB::transaction(function () use ($participant, $approvedBy): array {
            $now = Carbon::now();
            $year = $now->format('Y');

            $sequence = DocumentSequence::query()
                ->where('scope', 'affirmation')
                ->where('code', 'UK')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = DocumentSequence::query()->create([
                    'scope' => 'affirmation',
                    'code' => 'UK',
                    'year' => $year,
                    'month' => 0,
                    'last_number' => 1,
                ]);
            } else {
                $sequence->increment('last_number');
                $sequence->refresh();
            }

            $participant->update([
                'status' => 'approved',
                'approved_by' => $approvedBy,
            ]);

            $letterNumber = sprintf('%04d/LSPP/UK/%d/%s', $sequence->last_number, $now->month, $year);

            return [
                'participant' => $participant->fresh(),
                'letter_number' => $letterNumber,
            ];
        });
    }

    public function markAttendance(
        ActivityParticipant $participant,
        bool $enforceLateWindow = true,
        ?Carbon $now = null,
    ): ActivityParticipant {
        $participant->loadMissing(['activity', 'session']);

        if ($enforceLateWindow && $participant->is_e_test && $participant->activity?->exam_at !== null) {
            $tz = 'Asia/Jakarta';
            $current = ($now ?? Carbon::now($tz))->copy()->timezone($tz);
            $examDateStr = $participant->activity->exam_at->toDateString();
            $todayStr = $current->toDateString();

            if ($examDateStr < $todayStr) {
                throw ValidationException::withMessages([
                    'status' => 'Tanggal ujian E-Test sudah terlewat.',
                ]);
            }

            if ($examDateStr === $todayStr && $participant->session !== null) {
                $startHours = (float) $participant->session->start_time;
                if ($startHours >= 0 && $startHours <= 24) {
                    $startMinutes = (int) round($startHours * 60);
                    $deadline = Carbon::parse($examDateStr, $tz)->startOfDay()->addMinutes($startMinutes + self::ETEST_LATE_LIMIT_MINUTES);
                    if ($current->gt($deadline)) {
                        throw ValidationException::withMessages([
                            'status' => 'Peserta gagal diabsen karena ujian E-Test sudah dimulai lebih dari 20 menit.',
                        ]);
                    }
                }
            }
        }

        $participant->update(['status' => 'attend']);

        return $participant->fresh();
    }

    public function cancelParticipant(
        ActivityParticipant $participant,
        ?string $reason = null,
        ?int $performedByUserId = null,
    ): ActivityChangeLog {
        return DB::transaction(function () use ($participant, $reason, $performedByUserId): ActivityChangeLog {
            $participant->update([
                'status' => 'cancelled',
                'is_taken' => true,
                'is_being_taken' => false,
            ]);

            return ActivityChangeLog::query()->create([
                'partner_id' => $participant->partner_id,
                'old_activity_id' => $participant->activity_id,
                'old_session_id' => $participant->activity_session_id,
                'certification_scheme_id' => $participant->certification_scheme_id,
                'change_type' => 'cancel',
                'reason' => $reason,
                'performed_by_user_id' => $performedByUserId,
            ]);
        });
    }

    public function rescheduleParticipant(
        ActivityParticipant $participant,
        ActivitySession $newSession,
        ?string $reason = null,
        ?int $performedByUserId = null,
    ): ActivityParticipant {
        return DB::transaction(function () use ($participant, $newSession, $reason, $performedByUserId): ActivityParticipant {
            $participant->loadMissing(['activity', 'partner']);
            $newSession->loadMissing('activity.tukLocation');

            if ($participant->activity_session_id === $newSession->id) {
                throw ValidationException::withMessages([
                    'new_session_id' => 'Harap pilih sesi yang berbeda dengan sesi saat ini.',
                ]);
            }

            $oldActivity = $participant->activity;
            $newActivity = $newSession->activity;

            if ($oldActivity === null || $newActivity === null) {
                throw ValidationException::withMessages([
                    'new_session_id' => 'Kegiatan asal atau tujuan tidak ditemukan.',
                ]);
            }

            $oldDate = $oldActivity->exam_at->toDateString();
            $newDate = $newActivity->exam_at->toDateString();

            if ($oldDate > $newDate) {
                throw ValidationException::withMessages([
                    'new_session_id' => 'Sesi yang dipilih sudah lewat dari jadwal asal.',
                ]);
            }

            $targetScheme = ActivityScheme::query()
                ->with(['certificationScheme.fieldOfTest', 'testMethod'])
                ->where('activity_id', $newActivity->id)
                ->where('activity_session_id', $newSession->id)
                ->where('certification_scheme_id', $participant->certification_scheme_id)
                ->first();

            if ($targetScheme === null) {
                throw ValidationException::withMessages([
                    'new_session_id' => 'Skema sertifikasi peserta tidak tersedia pada sesi tujuan.',
                ]);
            }

            $sameDay = $oldDate === $newDate;
            $newStatus = $sameDay ? 'attend' : 'registered';

            $newParticipant = $this->register([
                'activity_id' => $newActivity->id,
                'activity_session_id' => $newSession->id,
                'activity_scheme_id' => $targetScheme->id,
                'partner_id' => $participant->partner_id,
                'institution_id' => $participant->institution_id,
                'registered_by_institution_id' => $participant->registered_by_institution_id,
                'pic_id' => $participant->pic_id,
                'assessor_1_id' => $participant->assessor_1_id,
                'assessor_2_id' => $participant->assessor_2_id,
                'expert_id' => $participant->expert_id,
                'reviewer_id' => $participant->reviewer_id,
                'payment_type' => $participant->payment_type,
                'approved_by' => $participant->approved_by,
                'is_fast_track' => $participant->is_fast_track,
                'dpt_method' => $participant->dpt_method,
                'participant_note_id' => $participant->participant_note_id,
                'sector' => $participant->sector,
                'status' => $newStatus,
            ], $participant->id);

            ActivityChangeLog::query()->create([
                'partner_id' => $participant->partner_id,
                'old_activity_id' => $oldActivity->id,
                'new_activity_id' => $newActivity->id,
                'old_session_id' => $participant->activity_session_id,
                'new_session_id' => $newSession->id,
                'certification_scheme_id' => $participant->certification_scheme_id,
                'change_type' => 'reschedule',
                'reason' => $reason,
                'performed_by_user_id' => $performedByUserId,
            ]);

            if ($sameDay) {
                $participant->delete();
            } else {
                $participant->update(['status' => 'cancelled']);
            }

            return $newParticipant;
        });
    }
}
