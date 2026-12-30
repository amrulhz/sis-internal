<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\ActivityParticipants\ActivityParticipantResource;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Filament\Resources\Institutions\InstitutionResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\Certificate;
use App\Models\ExamBlueprint;
use App\Models\ExamResult;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Question;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SisStatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $totalActivities = Activity::query()->count();
        $approvedActivities = Activity::query()->where('status', 'approved')->count();
        $totalParticipants = ActivityParticipant::query()->count();
        $dptParticipants = ActivityParticipant::query()->where('is_dpt', true)->count();
        $totalBlueprints = ExamBlueprint::query()->count();
        $totalQuestions = Question::query()->count();
        $totalExamResults = ExamResult::query()->count();
        $competentResults = ExamResult::query()->where('status', 'competent')->count();
        $totalInvoices = Invoice::query()->count();
        $paidInvoices = Invoice::query()->where('status', 'paid')->count();
        $totalAsesi = Partner::query()->where('category', 'asesi')->count();
        $totalAsesor = Partner::query()->where('category', 'asesor')->count();
        $totalInstitutions = Institution::query()->count();
        $certReleased = Certificate::query()->where('status', 'released')->count();
        $certExpired = Certificate::query()->where('status', 'expired')->count();

        return [
            Stat::make('Kegiatan', number_format($totalActivities, 0, ',', '.'))
                ->description('Disetujui: '.number_format($approvedActivities, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->url(ActivityResource::getUrl('index'))
                ->color('primary'),
            Stat::make('Peserta Kegiatan', number_format($totalParticipants, 0, ',', '.'))
                ->description('DPT / Tertulis: '.number_format($dptParticipants, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->url(ActivityParticipantResource::getUrl('index'))
                ->color('info'),
            Stat::make('Bank Soal', number_format($totalQuestions, 0, ',', '.'))
                ->description('Skema Uji: '.number_format($totalBlueprints, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedQuestionMarkCircle)
                ->url(QuestionResource::getUrl('index'))
                ->color('warning'),
            Stat::make('Hasil Uji', number_format($totalExamResults, 0, ',', '.'))
                ->description('Kompeten: '.number_format($competentResults, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->url(ExamResultResource::getUrl('index'))
                ->color('success'),
            Stat::make('Invoice', number_format($totalInvoices, 0, ',', '.'))
                ->description('Lunas: '.number_format($paidInvoices, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedDocumentCurrencyDollar)
                ->url(InvoiceResource::getUrl('index'))
                ->color('info'),
            Stat::make('Total Asesi', number_format($totalAsesi, 0, ',', '.'))
                ->description('Asesor: '.number_format($totalAsesor, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedIdentification)
                ->url(PartnerResource::getUrl('index'))
                ->color('primary'),
            Stat::make('Institusi', number_format($totalInstitutions, 0, ',', '.'))
                ->description('Bank / lembaga mitra')
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->url(InstitutionResource::getUrl('index'))
                ->color('gray'),
            Stat::make('Sertifikat Aktif', number_format($certReleased, 0, ',', '.'))
                ->description('Kadaluarsa: '.number_format($certExpired, 0, ',', '.'))
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->url(CertificateResource::getUrl('index'))
                ->color('success'),
        ];
    }
}
