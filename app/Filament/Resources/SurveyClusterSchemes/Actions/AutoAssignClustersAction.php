<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Actions;

use App\Models\SurveyClusterScheme;
use App\Models\SurveyForm;
use App\Services\SurveyClusterAssigner;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class AutoAssignClustersAction
{
    public static function make(): Action
    {
        return Action::make('autoAssign')
            ->label('Kelompokkan otomatis')
            ->icon('heroicon-o-sparkles')
            ->color('gray')
            ->authorize('update')
            ->visible(fn (SurveyClusterScheme $record): bool => (int) ($record->forms_count ?? $record->forms()->count()) > 0)
            ->requiresConfirmation()
            ->modalHeading('Kelompokkan pertanyaan secara otomatis?')
            ->modalDescription('Sistem memilihkan kluster untuk pertanyaan yang belum punya kluster, berdasarkan pertanyaan serupa. Kluster yang sudah Anda pilih tidak diubah.')
            ->modalSubmitActionLabel('Ya, kelompokkan')
            ->action(function (SurveyClusterScheme $record): void {
                $assigner = app(SurveyClusterAssigner::class);
                $assigned = $record->forms()
                    ->get()
                    ->sum(fn (SurveyForm $form): int => $assigner->assignForm($form));

                if ($assigned === 0) {
                    Notification::make()
                        ->title('Tidak ada pertanyaan baru yang cocok')
                        ->body('Pertanyaan yang tersisa dapat dipilihkan klusternya di editor template.')
                        ->info()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("{$assigned} pertanyaan dikelompokkan")
                    ->body('Periksa hasilnya pada halaman detail kluster.')
                    ->success()
                    ->send();
            });
    }
}
