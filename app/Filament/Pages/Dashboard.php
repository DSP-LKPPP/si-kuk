<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Services\IpsPbjTrend;
use Carbon\Carbon;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Database\Eloquent\Builder;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    protected static ?string $title = 'Dasbor';

    protected static ?string $navigationLabel = 'Dasbor';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = -2;

    /**
     * Kosongkan widget bawaan agar dashboard sepenuhnya dikendalikan oleh
     * tampilan custom blade adaptif berbasis role.
     *
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $user = auth()->user();

        $hour = (int) Carbon::now('Asia/Jakarta')->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $isPimpinan = (bool) $user?->hasAnyRole(['pimpinan', 'stakeholder']);
        $isAdmin = (bool) $user?->hasAnyRole(['admin', 'super_admin']);
        $isSuperAdmin = (bool) $user?->hasRole('super_admin');

        $roleBadge = match (true) {
            $isSuperAdmin => 'Super Administrator',
            $user?->hasRole('admin') => 'Administrator',
            $isPimpinan => 'Pimpinan Eksekutif',
            default => 'Operator Sistem',
        };

        // Metrik survei & responden
        $submissionTotals = SurveySubmission::query()->toBase()->selectRaw(<<<'SQL'
            COUNT(*) as total,
            SUM(CASE WHEN respondent_type = 'peserta' THEN 1 ELSE 0 END) as peserta,
            SUM(CASE WHEN respondent_type = 'pengawas' THEN 1 ELSE 0 END) as pengawas,
            SUM(CASE WHEN respondent_type = 'pelaksana' THEN 1 ELSE 0 END) as pelaksana,
            SUM(CASE WHEN has_issue = 1 THEN 1 ELSE 0 END) as issues,
            COUNT(DISTINCT NULLIF(execution_label, '')) as execution_labels
            SQL)->first();
        $totalSubmissions = (int) $submissionTotals->total;
        $audienceCounts = [
            'peserta' => (int) $submissionTotals->peserta,
            'pengawas' => (int) $submissionTotals->pengawas,
            'pelaksana' => (int) $submissionTotals->pelaksana,
        ];

        // Sesi ujian
        $sessionTotals = AssessmentSession::query()->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status IN ('active', 'in_progress', 'scheduled') THEN 1 ELSE 0 END) as active")
            ->first();
        $totalSessions = (int) $sessionTotals->total;
        $activeSessions = (int) $sessionTotals->active;

        // Isu & kendala
        $issueCount = (int) $submissionTotals->issues;
        $issueRate = $totalSubmissions > 0 ? round(($issueCount / $totalSubmissions) * 100, 1) : 0.0;

        // Pelaksana & lokasi
        $totalPelaksana = (int) $submissionTotals->execution_labels;

        $topPelaksana = SurveySubmission::query()
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->selectRaw('execution_label, COUNT(*) as total')
            ->groupBy('execution_label')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $recentSessions = AssessmentSession::query()
            ->latest('id')
            ->limit(5)
            ->get();

        $userTotals = User::query()->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN account_status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->first();
        $totalUsers = (int) $userTotals->total;
        $approvedUsers = (int) $userTotals->approved;

        $calendarSessions = AssessmentSession::query()
            ->with(['questionnaireLevel:id,code,name', 'report'])
            ->withCount([
                'submissions as peserta_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'peserta'),
                'submissions as pengawas_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pengawas'),
                'submissions as pelaksana_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pelaksana'),
                'issues as issues_count' => fn (Builder $q) => $q->where('has_issue', true),
            ])
            ->withMin('submissions', 'assessment_date')
            ->withMax('submissions', 'assessment_date')
            ->orderByRaw('COALESCE(starts_at, created_at) DESC')
            ->limit(500)
            ->get();

        $nowJakarta = Carbon::now('Asia/Jakarta');

        $calendarEvents = $calendarSessions->map(function (AssessmentSession $session): ?array {
            $hasExplicitTime = $session->starts_at !== null;
            $metaStartDate = is_string($session->metadata['assessment_date'] ?? null) ? trim($session->metadata['assessment_date']) : '';
            $metaEndDate = is_string($session->metadata['assessment_date_end'] ?? null) ? trim($session->metadata['assessment_date_end']) : '';

            if ($hasExplicitTime) {
                $start = Carbon::parse($session->starts_at)->timezone('Asia/Jakarta');
                $end = $session->ends_at
                    ? Carbon::parse($session->ends_at)->timezone('Asia/Jakarta')
                    : $start->copy()->addHours(4);
                if ($end->lessThan($start)) {
                    $end = $start->copy()->addHours(2);
                }
            } elseif ($metaStartDate !== '') {
                $start = Carbon::parse($metaStartDate)->timezone('Asia/Jakarta')->startOfDay();
                $end = $metaEndDate !== ''
                    ? Carbon::parse($metaEndDate)->timezone('Asia/Jakarta')->endOfDay()
                    : $start->copy()->endOfDay();
            } else {
                $minSubmissionDate = $session->submissions_min_assessment_date;
                $maxSubmissionDate = $session->submissions_max_assessment_date;
                if (! $minSubmissionDate) {
                    return null;
                }
                $start = Carbon::parse((string) $minSubmissionDate)->timezone('Asia/Jakarta')->startOfDay();
                $end = $maxSubmissionDate
                    ? Carbon::parse((string) $maxSubmissionDate)->timezone('Asia/Jakarta')->endOfDay()
                    : $start->copy()->endOfDay();
            }

            $status = (string) ($session->status ?: 'open');
            $statusLabel = match ($status) {
                'scheduled' => 'Terjadwal',
                'open', 'active', 'in_progress' => 'Dibuka',
                'closed', 'completed' => 'Selesai / Ditutup',
                'cancelled' => 'Dibatalkan',
                default => 'Draft',
            };

            $deliveryMode = (string) ($session->delivery_mode ?: 'ujian_daerah');
            $proctors = is_array($session->metadata['proctors'] ?? null)
                ? array_values(array_filter(array_map('strval', $session->metadata['proctors'])))
                : [];

            $pesertaCount = (int) ($session->peserta_submissions_count ?? 0);
            $participationRate = $session->participationRate($pesertaCount);

            $dateRangeFormatted = $hasExplicitTime
                ? ($start->isSameDay($end)
                    ? $start->translatedFormat('d F Y').' · '.$start->format('H:i').' – '.$end->format('H:i').' WIB'
                    : $start->translatedFormat('d M Y, H:i').' – '.$end->translatedFormat('d M Y, H:i').' WIB')
                : ($start->isSameDay($end)
                    ? $start->translatedFormat('d F Y').' · Tanggal Pelaksanaan (Waktu mulai/selesai belum diatur)'
                    : $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').' · Tanggal Pelaksanaan');

            return [
                'id' => $session->id,
                'title' => $session->name,
                'code' => $session->code,
                'hasExplicitTime' => $hasExplicitTime,
                'start' => $start->format('Y-m-d\TH:i:s'),
                'end' => $end->format('Y-m-d\TH:i:s'),
                'startDate' => $start->format('Y-m-d'),
                'endDate' => $end->format('Y-m-d'),
                'startTime' => $hasExplicitTime ? $start->format('H:i') : 'Seharian',
                'endTime' => $hasExplicitTime ? $end->format('H:i') : 'Tanggal Pelaksanaan',
                'startFormatted' => $hasExplicitTime ? $start->translatedFormat('d M Y, H:i') : $start->translatedFormat('d M Y'),
                'endFormatted' => $hasExplicitTime ? $end->translatedFormat('d M Y, H:i') : $end->translatedFormat('d M Y'),
                'dateRangeFormatted' => $dateRangeFormatted,
                'durationDays' => (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1,
                'status' => $status,
                'statusLabel' => $statusLabel,
                'deliveryMode' => $deliveryMode,
                'deliveryModeLabel' => TukType::labelFor($deliveryMode),
                'isOnline' => TukType::isOnline($deliveryMode),
                'location' => $session->displayLocation() ?? 'Lokasi belum diisi',
                'scheme' => (string) $session->exam_scheme,
                'schemeLabel' => $session->examSchemeLabel() ?? ExamScheme::labelFor(null),
                'registered' => $session->registered_participants,
                'present' => $session->present_participants,
                'participationRate' => $participationRate,
                'pesertaCount' => $pesertaCount,
                'pengawasCount' => (int) ($session->pengawas_submissions_count ?? 0),
                'pelaksanaCount' => (int) ($session->pelaksana_submissions_count ?? 0),
                'issuesCount' => (int) ($session->issues_count ?? 0),
                'proctors' => array_slice($proctors, 0, 5),
                'proctorsTotal' => count($proctors),
                'editUrl' => route('filament.admin.resources.assessment-sessions.edit', ['record' => $session->id]),
                'pesertaUrl' => route('filament.admin.resources.assessment-sessions.edit', ['record' => $session->id, 'relation' => '0']),
                'issuesUrl' => route('filament.admin.resources.assessment-sessions.edit', [
                    'record' => $session->id,
                    'relation' => $deliveryMode === 'online' ? '1' : '3',
                ]),
            ];
        })->filter()->values()->all();

        $currentMonthPrefix = $nowJakarta->format('Y-m');
        $hasEventInCurrentMonth = collect($calendarEvents)->contains(
            fn (array $ev): bool => str_starts_with($ev['startDate'], $currentMonthPrefix) || str_starts_with($ev['endDate'], $currentMonthPrefix)
        );
        $initialCalendarDate = (! $hasEventInCurrentMonth && isset($calendarEvents[0]['startDate']))
            ? $calendarEvents[0]['startDate']
            : $nowJakarta->format('Y-m-d');

        return [
            'user' => $user,
            'reportTabs' => QuestionnaireReport::reportTabs(),
            'greeting' => $greeting,
            'currentDateFormatted' => Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y'),
            'roleBadge' => $roleBadge,
            'isPimpinan' => $isPimpinan,
            'isAdmin' => $isAdmin,
            'isSuperAdmin' => $isSuperAdmin,
            'totalSubmissions' => $totalSubmissions,
            'audienceCounts' => $audienceCounts,
            'totalSessions' => $totalSessions,
            'activeSessions' => $activeSessions,
            'issueCount' => $issueCount,
            'issueRate' => $issueRate,
            'totalPelaksana' => $totalPelaksana,
            'topPelaksana' => $topPelaksana,
            'recentSessions' => $recentSessions,
            'totalUsers' => $totalUsers,
            'approvedUsers' => $approvedUsers,
            'calendarEvents' => $calendarEvents,
            'initialCalendarDate' => $initialCalendarDate,
            'todayDate' => $nowJakarta->format('Y-m-d'),
            'ipsPbj' => collect(IpsPbjReport::accessibleLevels())->keys()->map(function (string $levelCode): array {
                $trend = new IpsPbjTrend($levelCode);
                $ips = $trend->current();

                return [...$ips, 'trend' => $trend->dashboardSummary($ips)];
            })->values()->all(),
        ];
    }
}
