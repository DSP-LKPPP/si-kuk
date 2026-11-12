<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Services\AccountLinkingService;
use App\Services\AssessmentSessionSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Http;

class ListAssessmentSessions extends ListRecords
{
    protected static string $resource = AssessmentSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_mock_api')
                ->label('Sinkronkan API Demo')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Sinkronkan data simulasi API')
                ->modalDescription('Menarik data sesi dan aktor contoh ke database lokal. Data simulasi dapat diulang tanpa membuat sesi duplikat.')
                ->action(function (AssessmentSessionSyncService $sync): void {
                    try {
                        $counts = $sync->syncMock(filament()->auth()->id());
                        Notification::make()
                            ->title('Sinkronisasi API demo berhasil')
                            ->body("{$counts['sessions']} sesi diproses · {$counts['actors']} aktor ditautkan.")
                            ->success()
                            ->send();
                    } catch (\Throwable $exception) {
                        report($exception);
                        Notification::make()
                            ->title('Sinkronisasi API demo gagal')
                            ->body('Periksa konfigurasi dan log aplikasi, lalu coba kembali.')
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('check_demo_api')
                ->label('Uji GET API Demo')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->action(function (): void {
                    try {
                        $response = Http::acceptJson()
                            ->withToken((string) config('services.lkpp_exam.mock_token'))
                            ->connectTimeout(3)
                            ->timeout(10)
                            ->get(rtrim((string) config('services.lkpp_exam.base_url'), '/') . '/api/demo/assessment-sessions')
                            ->throw();

                        Notification::make()
                            ->title('GET API Demo berhasil')
                            ->body('HTTP ' . $response->status() . ' · ' . count($response->json('data', [])) . ' sesi tersedia.')
                            ->success()
                            ->send();
                    } catch (\Throwable $exception) {
                        report($exception);
                        Notification::make()
                            ->title('GET API Demo gagal')
                            ->body('Periksa APP_URL, token demo, dan log aplikasi.')
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('sync_legacy_accounts')
                ->label('Sinkronkan Akun Data Lama')
                ->icon('heroicon-o-link')
                ->color('gray')
                ->modalHeading('Sinkronkan & Kaitkan Akun untuk Data Lama')
                ->modalDescription('Cocokkan seluruh data kuesioner lama (Peserta, Pengawas, dan Penyelenggara) dengan akun pengguna berdasarkan Email, NIK/NIP, atau Nama Terstandarisasi.')
                ->modalWidth('lg')
                ->schema([
                    Toggle::make('auto_create_staff')
                        ->label('Buat akun otomatis untuk Pengawas & Penyelenggara yang belum punya akun')
                        ->default(true)
                        ->helperText('Otomatis membuat akun aktif (password awal: password123) dan menugaskannya ke Data Pelaksana Ujian terkait.'),
                    Toggle::make('auto_create_participants')
                        ->label('Buat akun otomatis untuk Peserta yang belum punya akun')
                        ->default(false)
                        ->helperText('Aktifkan jika ingin membuatkan akun otomatis untuk seluruh peserta dari hasil import lama.'),
                ])
                ->action(function (array $data): void {
                    $stats = AccountLinkingService::syncAllLegacyData(
                        autoCreateStaffAccounts: (bool) ($data['auto_create_staff'] ?? false),
                        autoCreateParticipantAccounts: (bool) ($data['auto_create_participants'] ?? false),
                        actorId: filament()->auth()->id(),
                    );

                    Notification::make()
                        ->title('Sinkronisasi akun data lama berhasil')
                        ->body("{$stats['linked_submissions']} kuesioner dikaitkan · {$stats['linked_sessions']} penugasan program dihubungkan · {$stats['created_users']} akun baru dibuat.")
                        ->success()
                        ->send();
                }),
            Action::make('import_results')
                ->label('Import Hasil Kuesioner')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(fn(): string => SurveySubmissionResource::getUrl('import')),
            CreateAction::make()
                ->label('Buat Data Pelaksana Ujian'),
        ];
    }
}
