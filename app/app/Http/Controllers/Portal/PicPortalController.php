<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\ExamResult;
use App\Models\InstitutionPic;
use App\Models\Invoice;
use App\Models\Partner;
use App\Services\ActivityRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PicPortalController extends Controller
{
    private function pic(): InstitutionPic
    {
        /** @var InstitutionPic $pic */
        $pic = Auth::guard('pic')->user();

        abort_if($pic->institution_id === null, 403, 'Akun PIC belum terhubung dengan institusi.');

        return $pic;
    }

    public function dashboard(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');
        $instId = $pic->institution_id;

        $stats = [
            'employees' => Partner::query()->where('institution_id', $instId)->where('category', 'asesi')->count(),
            'enrollments' => ActivityParticipant::query()->where('registered_by_institution_id', $instId)->count(),
            'unpaid_invoices' => Invoice::query()->where('institution_id', $instId)->whereIn('status', ['draft', 'open'])->count(),
            'active_certificates' => Certificate::query()->where('institution_id', $instId)->where('status', 'released')->count(),
            'unread_notifications' => AppNotification::query()->where('pic_id', $pic->id)->where('is_read', false)->count(),
        ];

        $recentInvoices = Invoice::query()
            ->with('fieldOfTest:id,code,name')
            ->where('institution_id', $instId)
            ->orderByDesc('issued_at')
            ->limit(5)
            ->get();

        $recentEnrollments = ActivityParticipant::query()
            ->with(['partner:id,nia,name', 'activity:id,name,exam_at', 'certificationScheme:id,name'])
            ->where('registered_by_institution_id', $instId)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('portal.pic.dashboard', compact('pic', 'stats', 'recentInvoices', 'recentEnrollments'));
    }

    public function employees(Request $request): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');
        $search = trim((string) $request->string('search'));

        $employees = Partner::query()
            ->where('institution_id', $pic->institution_id)
            ->where('category', 'asesi')
            ->when($search !== '', function ($q) use ($search): void {
                $escaped = addcslashes($search, '\\%_');
                $q->where(function ($sub) use ($escaped): void {
                    $sub->where('name', 'ilike', "%{$escaped}%")
                        ->orWhere('nia', 'ilike', "%{$escaped}%")
                        ->orWhere('email', 'ilike', "%{$escaped}%");
                });
            })
            ->orderByDesc('id')
            ->simplePaginate(20);

        return view('portal.pic.employees', compact('pic', 'employees', 'search'));
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $pic = $this->pic();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nik' => ['nullable', 'string', 'max:64'],
            'nia' => ['nullable', 'string', 'max:64'],
            'personal_mobile' => ['nullable', 'string', 'max:64'],
        ]);

        Partner::query()->create([
            'category' => 'asesi',
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'nik' => $validated['nik'] ?? null,
            'nia' => $validated['nia'] ?? null,
            'personal_mobile' => $validated['personal_mobile'] ?? null,
            'institution_id' => $pic->institution_id,
            'registered_by_institution_id' => $pic->institution_id,
            'registered_by_pic_id' => $pic->id,
            'password' => null,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        return back()->with('status', 'Data pegawai/peserta berhasil ditambahkan. Peserta dapat mengaktifkan akun melalui menu Aktivasi Akun.');
    }

    public function activities(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');

        $openActivities = Activity::query()
            ->with(['city:id,name', 'tukLocation:id,name', 'sessions', 'schemes.certificationScheme', 'schemes.testMethod'])
            ->where('status', 'approved')
            ->where('visibility', 'public')
            ->where('is_active', true)
            ->where('exam_at', '>=', now()->startOfDay())
            ->orderBy('exam_at')
            ->limit(20)
            ->get();

        $employees = Partner::query()
            ->where('institution_id', $pic->institution_id)
            ->where('category', 'asesi')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'nia', 'name']);

        $enrollments = ActivityParticipant::query()
            ->with(['partner:id,nia,name', 'activity:id,name,exam_at', 'certificationScheme:id,name', 'testMethod:id,code'])
            ->where('registered_by_institution_id', $pic->institution_id)
            ->orderByDesc('id')
            ->simplePaginate(15);

        return view('portal.pic.activities', compact('pic', 'openActivities', 'employees', 'enrollments'));
    }

    public function enrollEmployee(Request $request, ActivityRegistrationService $service): RedirectResponse
    {
        $pic = $this->pic();

        $validated = $request->validate([
            'partner_id' => ['required', 'integer', 'exists:partners,id'],
            'activity_id' => ['required', 'integer', 'exists:activities,id'],
            'activity_session_id' => ['required', 'integer', 'exists:activity_sessions,id'],
            'activity_scheme_id' => ['required', 'integer', 'exists:activity_schemes,id'],
        ]);

        $employee = Partner::query()->findOrFail($validated['partner_id']);
        abort_if($employee->institution_id !== $pic->institution_id, 403);

        $service->register([
            'activity_id' => (int) $validated['activity_id'],
            'activity_session_id' => (int) $validated['activity_session_id'],
            'activity_scheme_id' => (int) $validated['activity_scheme_id'],
            'partner_id' => $employee->id,
            'institution_id' => $pic->institution_id,
            'registered_by_institution_id' => $pic->institution_id,
            'pic_id' => $pic->id,
            'payment_type' => 'perusahaan',
        ]);

        return back()->with('status', 'Pegawai berhasil didaftarkan ke kegiatan.');
    }

    public function approveEnrollment(ActivityParticipant $participant, ActivityRegistrationService $service): RedirectResponse
    {
        $pic = $this->pic();
        abort_if($participant->registered_by_institution_id !== $pic->institution_id, 403);

        $result = $service->approve($participant, 'institusi');

        return back()->with('status', 'Peserta disetujui PIC. No. Surat Penegasan: '.$result['letter_number']);
    }

    public function results(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');

        $results = ExamResult::query()
            ->with(['partner:id,nia,name', 'activity:id,name,exam_at', 'certificationScheme:id,name'])
            ->where('institution_id', $pic->institution_id)
            ->orderByDesc('id')
            ->simplePaginate(20);

        return view('portal.pic.results', compact('pic', 'results'));
    }

    public function certificates(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');

        $certificates = Certificate::query()
            ->with(['partner:id,nia,name', 'certificationScheme:id,name', 'fieldOfTest:id,name'])
            ->where('institution_id', $pic->institution_id)
            ->orderByDesc('id')
            ->simplePaginate(20);

        return view('portal.pic.certificates', compact('pic', 'certificates'));
    }

    public function invoices(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');

        $invoices = Invoice::query()
            ->with(['activity:id,name', 'fieldOfTest:id,code,name'])
            ->where('institution_id', $pic->institution_id)
            ->orderByDesc('issued_at')
            ->simplePaginate(20);

        return view('portal.pic.invoices', compact('pic', 'invoices'));
    }

    public function showInvoice(Invoice $invoice): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');
        abort_if($invoice->institution_id !== $pic->institution_id, 403);

        $invoice->load([
            'activity:id,name,exam_at',
            'fieldOfTest:id,code,name',
            'tukLocation:id,name',
            'items.certificationScheme:id,code,name',
            'participants',
            'confirmations',
            'payments',
        ]);

        return view('portal.pic.invoice-show', compact('pic', 'invoice'));
    }

    public function printInvoice(Invoice $invoice): View
    {
        $pic = $this->pic();
        abort_if($invoice->institution_id !== $pic->institution_id, 403);

        $invoice->load([
            'activity:id,name,exam_at',
            'fieldOfTest:id,code,name',
            'certificationScheme:id,code,name',
            'tukLocation:id,name',
            'city:id,name',
            'institution:id,name,street,zip',
            'pic:id,name,email,street_invoice',
            'customer:id,name,nia,email',
            'items.certificationScheme:id,code,name',
            'participants',
        ]);

        return view('invoices.print', ['invoice' => $invoice]);
    }

    public function storeConfirmation(Request $request, Invoice $invoice): RedirectResponse
    {
        $pic = $this->pic();
        abort_if($invoice->institution_id !== $pic->institution_id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'paid_at' => ['nullable', 'date'],
            'sender_bank_name' => ['nullable', 'string', 'max:128'],
            'sender_account_name' => ['nullable', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:128'],
            'withhold_pph' => ['nullable', 'boolean'],
            'pph_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $invoice->confirmations()->create([
            'pic_id' => $pic->id,
            'paid_at' => $validated['paid_at'] ?? now(),
            'amount' => (float) $validated['amount'],
            'sender_bank_name' => $validated['sender_bank_name'] ?? null,
            'sender_account_name' => $validated['sender_account_name'] ?? null,
            'reference_no' => $validated['reference_no'] ?? null,
            'withhold_pph' => (bool) ($validated['withhold_pph'] ?? false),
            'pph_amount' => (float) ($validated['pph_amount'] ?? 0),
            'transaction_type' => 'PY',
            'currency_code' => 'IDR',
            'status' => 'uploaded',
        ]);

        return back()->with('status', 'Konfirmasi pembayaran perusahaan berhasil dikirim.');
    }

    public function profile(): View
    {
        $pic = $this->pic()->loadMissing('institution:id,name');

        return view('portal.pic.profile', compact('pic'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $pic = $this->pic();

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:64'],
            'mobile' => ['nullable', 'string', 'max:64'],
            'street_invoice' => ['nullable', 'string', 'max:500'],
        ]);

        $pic->update($validated);

        return back()->with('status', 'Profil PIC berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $pic = $this->pic();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], (string) $pic->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $pic->forceFill([
            'password' => Hash::make($validated['password']),
            'must_reset_password' => false,
        ])->save();

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
