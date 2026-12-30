<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivitySession;
use App\Services\ActivityRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Activity::query()
            ->with(['city:id,name', 'tukLocation:id,name,timezone', 'organizer:id,name'])
            ->withCount(['sessions', 'participants'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->string('status')))
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', (string) $request->string('activity_type')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $escaped = addcslashes((string) $request->string('search'), '\\%_');
                $q->where('name', 'ilike', '%'.$escaped.'%');
            })
            ->orderByDesc('exam_at');

        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        return response()->json($query->paginate($perPage));
    }

    public function show(Activity $activity): JsonResponse
    {
        $activity->load([
            'city:id,name',
            'tukLocation:id,name,timezone',
            'organizer:id,name',
            'sessions:id,activity_id,code,name,onsite_reg_window,start_time,end_time,quota,meeting_url',
            'schemes:id,activity_id,activity_session_id,certification_scheme_id,field_of_test_id,test_method_id,code',
            'schemes.certificationScheme:id,code,name,level',
            'schemes.testMethod:id,code,name',
        ])->loadCount(['participants', 'rooms', 'supervisors']);

        return response()->json(['data' => $activity]);
    }

    public function cancelParticipant(
        Request $request,
        Activity $activity,
        ActivityParticipant $participant,
        ActivityRegistrationService $service,
    ): JsonResponse {
        abort_if($participant->activity_id !== $activity->id, 404, 'Peserta tidak terdaftar pada kegiatan ini.');

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $log = $service->cancelParticipant(
            $participant,
            $validated['reason'] ?? null,
            $request->user()?->id,
        );

        return response()->json([
            'message' => 'Peserta berhasil dibatalkan.',
            'data' => [
                'participant_id' => $participant->id,
                'status' => $participant->fresh()->status,
                'change_log_id' => $log->id,
            ],
        ]);
    }

    public function rescheduleParticipant(
        Request $request,
        Activity $activity,
        ActivityParticipant $participant,
        ActivityRegistrationService $service,
    ): JsonResponse {
        abort_if($participant->activity_id !== $activity->id, 404, 'Peserta tidak terdaftar pada kegiatan ini.');

        $validated = $request->validate([
            'new_session_id' => ['required', 'integer', 'exists:activity_sessions,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $newSession = ActivitySession::query()->findOrFail($validated['new_session_id']);

        $newParticipant = $service->rescheduleParticipant(
            $participant,
            $newSession,
            $validated['reason'] ?? null,
            $request->user()?->id,
        );

        return response()->json([
            'message' => 'Peserta berhasil dijadwalkan ulang.',
            'data' => [
                'old_participant_id' => $participant->id,
                'new_participant_id' => $newParticipant->id,
                'new_activity_id' => $newParticipant->activity_id,
                'new_session_id' => $newParticipant->activity_session_id,
                'status' => $newParticipant->status,
            ],
        ]);
    }
}
