<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\ExamResult;
use App\Models\Invoice;
use App\Models\Partner;
use App\Services\ActivityRegistrationService;
use App\Services\GradeTranscriptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesertaPortalController extends Controller
{
    private function partner(): Partner
    {
        /** @var Partner $partner */
        $partner = Auth::guard('partner')->user();

        return $partner;
    }

    public function dashboard(): View
    {
        $partner = $this->partner();

        $stats = [
            'enrollments' => ActivityParticipant::query()->where('partner_id', $partner->id)->count(),
            'competent_results' => ExamResult::query()->where('partner_id', $partner->id)->where('status', 'competent')->count(),
            'active_certificates' => Certificate::query()->where('partner_id', $partner->id)->where('status', 'released')->count(),
            'unread_notifications' => AppNotification::query()->where('partner_id', $partner->id)->where('is_read', false)->count(),
        ];

        $upcoming = ActivityParticipant::query()
            ->with(['activity.tukLocation', 'session', 'certificationScheme', 'testMethod'])
            ->where('partner_id', $partner->id)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->orderByDesc('exam_date')
            ->limit(5)
            ->get();

        $notifications = AppNotification::query()
            ->where('partner_id', $partner->id)
            ->orderByDesc('sent_at')
            ->limit(5)
            ->get();

        return view('portal.peserta.dashboard', compact('partner', 'stats', 'upcoming', 'notifications'));
    }

    public function activities(): View
    {
        $partner = $this->partner();

        $enrollments = ActivityParticipant::query()
            ->with(['activity.tukLocation', 'session', 'certificationScheme', 'testMethod'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->simplePaginate(15);

        $openActivities = Activity::query()
            ->with(['city:id,name', 'tukLocation:id,name', 'sessions', 'schemes.certificationScheme', 'schemes.testMethod'])
            ->where('status', 'approved')
            ->where('visibility', 'public')
            ->where('is_active', true)
            ->where('exam_at', '>=', now()->startOfDay())
            ->orderBy('exam_at')
            ->limit(20)
            ->get();

        return view('portal.peserta.activities', compact('partner', 'enrollments', 'openActivities'));
    }

    public function registerActivity(Request $request, ActivityRegistrationService $service): RedirectResponse
    {
        $partner = $this->partner();

        $validated = $request->validate([
            'activity_id' => ['required', 'integer', 'exists:activities,id'],
            'activity_session_id' => ['required', 'integer', 'exists:activity_sessions,id'],
            'activity_scheme_id' => ['required', 'integer', 'exists:activity_schemes,id'],
        ]);

        $service->register([
            'activity_id' => (int) $validated['activity_id'],
            'activity_session_id' => (int) $validated['activity_session_id'],
            'activity_scheme_id' => (int) $validated['activity_scheme_id'],
            'partner_id' => $partner->id,
            'payment_type' => 'pribadi',
        ]);

        return back()->with('status', 'Pendaftaran kegiatan berhasil diajukan.');
    }

    public function cancelActivity(Request $request, ActivityParticipant $participant, ActivityRegistrationService $service): RedirectResponse
    {
        $partner = $this->partner();
        abort_if($participant->partner_id !== $partner->id, 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->cancelParticipant($participant, $validated['reason'] ?? 'Dibatalkan melalui Portal Peserta');

        return back()->with('status', 'Pendaftaran kegiatan telah dibatalkan.');
    }

    public function examResults(): View
    {
        $partner = $this->partner();

        $results = ExamResult::query()
            ->with(['activity:id,name,exam_at', 'certificationScheme:id,name', 'transcript:id,exam_result_id,overall_score,predicate'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->simplePaginate(15);

        return view('portal.peserta.exam-results', compact('partner', 'results'));
    }

    public function transcript(ExamResult $examResult, GradeTranscriptService $transcriptService): View
    {
        $partner = $this->partner();
        abort_if($examResult->partner_id !== $partner->id, 403);

        $examResult->loadMissing(['activity:id,name,exam_at', 'certificationScheme:id,name']);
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

        return view('portal.peserta.transcript', compact('partner', 'examResult', 'transcript'));
    }

    public function certificates(): View
    {
        $partner = $this->partner();

        $certificates = Certificate::query()
            ->with(['certificationScheme:id,name', 'fieldOfTest:id,name'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->simplePaginate(15);

        return view('portal.peserta.certificates', compact('partner', 'certificates'));
    }

    public function invoices(): View
    {
        $partner = $this->partner();

        $invoices = Invoice::query()
            ->with(['activity:id,name', 'fieldOfTest:id,name', 'confirmations'])
            ->where('customer_partner_id', $partner->id)
            ->orderByDesc('issued_at')
            ->simplePaginate(15);

        return view('portal.peserta.invoices', compact('partner', 'invoices'));
    }

    public function storeConfirmation(Request $request, Invoice $invoice): RedirectResponse
    {
        $partner = $this->partner();
        abort_if($invoice->customer_partner_id !== $partner->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'paid_at' => ['nullable', 'date'],
            'sender_bank_name' => ['nullable', 'string', 'max:128'],
            'sender_account_name' => ['nullable', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:128'],
        ]);

        $invoice->confirmations()->create([
            'partner_id' => $partner->id,
            'paid_at' => $validated['paid_at'] ?? now(),
            'amount' => (float) $validated['amount'],
            'sender_bank_name' => $validated['sender_bank_name'] ?? null,
            'sender_account_name' => $validated['sender_account_name'] ?? null,
            'reference_no' => $validated['reference_no'] ?? null,
            'transaction_type' => 'PY',
            'currency_code' => 'IDR',
            'status' => 'uploaded',
        ]);

        return back()->with('status', 'Konfirmasi pembayaran berhasil dikirim dan menunggu verifikasi.');
    }

    public function markNotificationRead(AppNotification $notification): RedirectResponse
    {
        $partner = $this->partner();
        abort_if($notification->partner_id !== $partner->id, 403);

        $notification->update(['is_read' => true]);

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function profile(): View
    {
        $partner = $this->partner()->loadMissing(['institution:id,name', 'city:id,name']);

        return view('portal.peserta.profile', compact('partner'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $partner = $this->partner();

        $validated = $request->validate([
            'personal_mobile' => ['nullable', 'string', 'max:64'],
            'street' => ['nullable', 'string', 'max:500'],
        ]);

        $partner->update($validated);

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $partner = $this->partner();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], (string) $partner->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $partner->forceFill([
            'password' => Hash::make($validated['password']),
            'must_reset_password' => false,
        ])->save();

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
