<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessionReports\AssessmentSessionReportResource;
use App\Filament\Resources\AssessmentSessions\Actions\SyncFromMetabaseAction;
use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\AssessmentSession;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;

class ViewAssessmentSession extends ViewRecord
{
    protected static string $resource = AssessmentSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SyncFromMetabaseAction::make(),
            AssessmentSessionReportResource::documentAction(fn (AssessmentSession $record): AssessmentSession => $record),
            EditAction::make()
                ->label('Ubah Kegiatan')
                ->icon('heroicon-o-pencil-square'),
        ];
    }

    /**
     * Seluruh data kegiatan tampil berurutan di satu halaman seperti di PPSDM, tanpa tab.
     */
    public function content(Schema $schema): Schema
    {
        $relationManagers = collect($this->getRelationManagers())->map(fn (string $manager): Livewire => Livewire::make($manager, [
            'ownerRecord' => $this->getRecord(),
            'pageClass' => static::class,
            ...$manager::getDefaultProperties(),
        ])->key($manager));

        return $schema->components([
            $this->getInfolistContentComponent(),
            ...$relationManagers->values()->all(),
        ]);
    }

    public function getTitle(): string
    {
        return 'Detail Kegiatan · '.$this->record->name;
    }
}
