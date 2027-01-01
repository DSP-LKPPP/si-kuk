<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Support\RespondentType;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListSurveyForms extends ListRecords
{
    private const array AUDIENCE_LABELS = RespondentType::LABELS;

    protected static string $resource = SurveyFormResource::class;

    protected ?string $subheading = 'Kuesioner yang diisi responden, dikelompokkan per level ujian.';

    /**
     * Judul tabel hanya muncul saat daftar sedang disaring; selebihnya cukup judul halaman.
     */
    public function getContextualTableHeading(): ?string
    {
        if (! $this->hasActiveTableFilters() && blank($this->tableSearch)) {
            return null;
        }

        $heading = 'Template Kuesioner';

        if ($this->hasActiveTableFilters()) {
            $heading .= ' · Hasil Filter';
        }

        if (filled($this->tableSearch)) {
            $heading .= ' · Hasil Pencarian';
        }

        return $heading;
    }

    public function getContextualTableDescription(): ?string
    {
        $contexts = [];
        $audience = $this->getTableFilterState('audience')['value'] ?? null;

        if (filled($audience)) {
            $contexts[] = 'Pengisi: '.(self::AUDIENCE_LABELS[$audience] ?? (string) $audience);
        }

        $isActive = $this->getTableFilterState('is_active')['value'] ?? null;

        if (in_array($isActive, [true, 1, '1'], true)) {
            $contexts[] = 'Akses: Aktif';
        } elseif (in_array($isActive, [false, 0, '0'], true)) {
            $contexts[] = 'Akses: Nonaktif';
        }

        $assessmentSessionId = $this->getTableFilterState('assessment_session_id')['value'] ?? null;

        if (filled($assessmentSessionId)) {
            $programName = AssessmentSession::query()->whereKey($assessmentSessionId)->value('name');
            $contexts[] = 'Program: '.($programName ?: 'Pilihan tersimpan');
        }

        $dateFilter = $this->getTableFilterState('created_at') ?? [];
        $startDate = $dateFilter['from'] ?? null;
        $endDate = $dateFilter['until'] ?? null;

        if (filled($startDate) && filled($endDate)) {
            $contexts[] = 'Tanggal dibuat: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y')
                .' – '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        } elseif (filled($startDate)) {
            $contexts[] = 'Tanggal dibuat sejak '.Carbon::parse((string) $startDate)->translatedFormat('d M Y').' – hari ini';
        } elseif (filled($endDate)) {
            $contexts[] = 'Tanggal dibuat hingga '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        if (filled($this->tableSearch)) {
            $contexts[] = 'Pencarian: '.str((string) $this->tableSearch)->limit(60)->toString();
        }

        return $contexts === [] ? null : implode(' · ', $contexts);
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => ['label' => 'Semua', 'scope' => fn (Builder $query): Builder => $query],
            'live' => ['label' => 'Tayang', 'scope' => fn (Builder $query): Builder => $query->where('is_active', true)->whereHas('publishedVersion')],
            'draft' => ['label' => 'Ada draf', 'scope' => fn (Builder $query): Builder => $query->whereRelation('latestVersion', 'status', 'draft')],
            'inactive' => ['label' => 'Nonaktif', 'scope' => fn (Builder $query): Builder => $query->where('is_active', false)],
        ];

        return array_map(fn (array $tab): Tab => Tab::make($tab['label'])
            ->badge((string) $tab['scope'](SurveyFormResource::getEloquentQuery())->count())
            ->modifyQueryUsing($tab['scope']), $tabs);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guide')
                ->label('Panduan')
                ->icon('heroicon-o-question-mark-circle')
                ->color('gray')
                ->modalHeading('Panduan Template Kuesioner')
                ->modalContent(view('filament.resources.survey-forms.modals.guide'))
                ->modalWidth(Width::Large)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup'),
            Action::make('importTemplate')
                ->label('Import dari Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->url(SurveyFormResource::getUrl('import'))
                ->visible(fn (): bool => SurveyFormResource::canCreate()),
            Action::make('createTemplate')
                ->label('Buat template')
                ->icon('heroicon-o-plus')
                ->url(url('/admin/survey-forms/create')),
        ];
    }

    private function hasActiveTableFilters(): bool
    {
        return filled($this->getTableFilterState('audience')['value'] ?? null)
            || filled($this->getTableFilterState('is_active')['value'] ?? null)
            || filled($this->getTableFilterState('assessment_session_id')['value'] ?? null)
            || filled($this->getTableFilterState('created_at')['from'] ?? null)
            || filled($this->getTableFilterState('created_at')['until'] ?? null);
    }
}
