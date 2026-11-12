<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\AssessmentSession;
use App\Models\SurveyImportBatch;
use App\Models\SurveySubmission;
use App\Models\User;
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
        $totalSubmissions = SurveySubmission::query()->count();
        $audienceCounts = [
            'peserta' => SurveySubmission::query()->where('respondent_type', 'peserta')->count(),
            'pengawas' => SurveySubmission::query()->where('respondent_type', 'pengawas')->count(),
            'pelaksana' => SurveySubmission::query()->where('respondent_type', 'pelaksana')->count(),
        ];

        // Sesi ujian
        $totalSessions = AssessmentSession::query()->count();
        $activeSessions = AssessmentSession::query()->whereIn('status', ['active', 'in_progress', 'scheduled'])->count();

        // Isu & kendala
        $issueCount = SurveySubmission::query()->where('has_issue', true)->count();
        $issueRate = $totalSubmissions > 0 ? round(($issueCount / $totalSubmissions) * 100, 1) : 0.0;

        // Pelaksana & lokasi
        $totalPelaksana = SurveySubmission::query()
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->distinct('execution_label')
            ->count('execution_label');

        $topPelaksana = SurveySubmission::query()
            ->whereNotNull('execution_label')
            ->where('execution_label', '!=', '')
            ->selectRaw('execution_label, COUNT(*) as total')
            ->groupBy('execution_label')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Data operasional admin
        $latestImportBatch = SurveyImportBatch::query()
            ->with('uploader')
            ->latest('id')
            ->first();

        $recentSessions = AssessmentSession::query()
            ->latest('id')
            ->limit(5)
            ->get();

        $totalUsers = User::query()->count();
        $approvedUsers = User::query()->where('account_status', 'approved')->count();

        $calendarSessions = AssessmentSession::query()
            ->with(['questionnaireLevel:id,name', 'questionnaireType:id,name'])
            ->withCount([
                'submissions as peserta_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'peserta'),
                'submissions as pengawas_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pengawas'),
                'submissions as pelaksana_submissions_count' => fn (Builder $q) => $q->where('respondent_type', 'pelaksana'),
                'issues as issues_count' => fn (Builder $q) => $q->where('has_issue', true),
            ])
            ->orderByRaw('COALESCE(starts_at, created_at) DESC')
            ->limit(500)
            ->get();

        $nowJakarta = Carbon::now('Asia/Jakarta');

        $calendarEvents = $calendarSessions->map(function (AssessmentSession $session) use ($nowJakarta): array {
            $start = $session->starts_at
                ? Carbon::parse($session->starts_at)->timezone('Asia/Jakarta')
                : ($session->created_at ? Carbon::parse($session->created_at)->timezone('Asia/Jakarta')->setTime(8, 0) : $nowJakarta->copy()->setTime(8, 0));

            $end = $session->ends_at
                ? Carbon::parse($session->ends_at)->timezone('Asia/Jakarta')
                : $start->copy()->addHours(4);

            if ($end->lessThan($start)) {
                $end = $start->copy()->addHours(2);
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

            return [
                'id' => $session->id,
                'title' => $session->name,
                'code' => $session->code,
                'start' => $start->format('Y-m-d\TH:i:s'),
                'end' => $end->format('Y-m-d\TH:i:s'),
                'startDate' => $start->format('Y-m-d'),
                'endDate' => $end->format('Y-m-d'),
                'startTime' => $start->format('H:i'),
                'endTime' => $end->format('H:i'),
                'startFormatted' => $start->translatedFormat('d M Y, H:i'),
                'endFormatted' => $end->translatedFormat('d M Y, H:i'),
                'dateRangeFormatted' => $start->isSameDay($end)
                    ? $start->translatedFormat('d F Y').' · '.$start->format('H:i').' – '.$end->format('H:i').' WIB'
                    : $start->translatedFormat('d M Y, H:i').' – '.$end->translatedFormat('d M Y, H:i').' WIB',
                'durationDays' => (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1,
                'status' => $status,
                'statusLabel' => $statusLabel,
                'deliveryMode' => $deliveryMode,
                'deliveryModeLabel' => $deliveryMode === 'online' ? 'Online · Daring' : 'Ujian Daerah · Onsite',
                'location' => $session->location ?: ($deliveryMode === 'online' ? 'Daring (Online)' : 'Lokasi TUK Daerah'),
                'level' => $session->questionnaireLevel?->name ?? 'Semua Level',
                'type' => $session->questionnaireType?->name ?? 'Uji Kompetensi',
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
        })->values()->all();

        $currentMonthPrefix = $nowJakarta->format('Y-m');
        $hasEventInCurrentMonth = collect($calendarEvents)->contains(
            fn (array $ev): bool => str_starts_with($ev['startDate'], $currentMonthPrefix) || str_starts_with($ev['endDate'], $currentMonthPrefix)
        );
        $initialCalendarDate = (! $hasEventInCurrentMonth && isset($calendarEvents[0]['startDate']))
            ? $calendarEvents[0]['startDate']
            : $nowJakarta->format('Y-m-d');

        return [
            'user' => $user,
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
            'latestImportBatch' => $latestImportBatch,
            'recentSessions' => $recentSessions,
            'totalUsers' => $totalUsers,
            'approvedUsers' => $approvedUsers,
            'calendarEvents' => $calendarEvents,
            'initialCalendarDate' => $initialCalendarDate,
            'todayDate' => $nowJakarta->format('Y-m-d'),
        ];
    }
}
