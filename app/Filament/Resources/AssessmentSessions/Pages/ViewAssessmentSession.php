<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessionReports\AssessmentSessionReportResource;
use App\Filament\Resources\AssessmentSessions\Actions\SyncFromMetabaseAction;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\AssessmentSessions\RelationManagers\SessionRespondentRelationManager;
use App\Models\AssessmentSession;
use App\Support\RespondentType;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Livewire\Attributes\Locked;

class ViewAssessmentSession extends ViewRecord
{
    /** Berisi jenis responden, atau "semua": buka halaman dengan daftar orang tersaring ke yang sudah mengisi kuesioner. */
    public const RESPONSES_PARAMETER = 'kuesioner';

    protected static string $resource = AssessmentSessionResource::class;

    #[Locked]
    public ?string $responsesOf = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $requested = request()->query(self::RESPONSES_PARAMETER);
        $this->responsesOf = is_string($requested) && ($requested === 'semua' || RespondentType::isValid($requested)) ? $requested : null;
    }

    public function getSubheading(): ?string
    {
        return $this->responsesOf !== null ? 'Hanya menampilkan orang yang sudah mengisi kuesioner. Klik "Lihat jawaban" untuk membaca isinya.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('show_everyone')
                ->label('Tampilkan semua orang')
                ->icon('heroicon-o-users')
                ->color('gray')
                ->visible(fn (): bool => $this->responsesOf !== null)
                ->url(fn (AssessmentSession $record): string => AssessmentSessionResource::getUrl('view', ['record' => $record])),
            SyncFromMetabaseAction::make(),
            AssessmentSessionReportResource::documentAction(fn (AssessmentSession $record): AssessmentSession => $record),
            EditAction::make()
                ->label('Ubah Kegiatan')
                ->icon('heroicon-o-pencil-square'),
        ];
    }

    /**
     * Seluruh data kegiatan tampil berurutan di satu halaman seperti di PPSDM, tanpa tab. Saat dibuka untuk melihat
     * kuesioner, daftar orangnya didahulukan.
     */
    public function content(Schema $schema): Schema
    {
        $relationManagers = collect($this->getRelationManagers())
            ->sortByDesc(fn (string $manager): bool => $this->responsesOf !== null && $this->showsResponsesOf($manager))
            ->map(fn (string $manager): Livewire => Livewire::make($manager, [
                'ownerRecord' => $this->getRecord(),
                'pageClass' => static::class,
                ...$manager::getDefaultProperties(),
                ...($this->responsesOf !== null && is_subclass_of($manager, SessionRespondentRelationManager::class)
                    ? ['tableFilters' => ['questionnaire_status' => ['value' => 'submitted']]]
                    : []),
            ])->key($manager));

        return $schema->components([
            ...($this->responsesOf === null ? [$this->getInfolistContentComponent()] : []),
            ...$relationManagers->values()->all(),
            ...($this->responsesOf !== null ? [$this->getInfolistContentComponent()] : []),
        ]);
    }

    private function showsResponsesOf(string $manager): bool
    {
        return is_subclass_of($manager, SessionRespondentRelationManager::class) && $manager::respondentType() === $this->responsesOf;
    }

    public function getTitle(): string
    {
        return 'Detail Kegiatan · '.$this->record->name;
    }
}
