<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\AssessmentSession;
use App\Models\SurveyImportBatch;
use App\Models\SurveySubmission;
use App\Models\User;
use Carbon\Carbon;
use Filament\Pages\Dashboard as BaseDashboard;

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
        ];
    }
}
